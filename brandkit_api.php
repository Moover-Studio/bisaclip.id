<?php
// API halaman Brand kit (brandkit.php): akun (room) berisi template headline & logo dari tim desain, plus ekspor / impor
// file kit per akun supaya laptop tim lain cukup mengimpor satu file. Gambar diunggah lewat api.php?action=overlay_upload.
require __DIR__ . '/config.php';
require_once __DIR__ . '/brandkit_lib.php';
require_local();
ensure_dirs();
header('Content-Type: application/json; charset=utf-8');

function bk_respond(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function bk_input(): array
{
    $body = json_decode((string) file_get_contents('php://input'), true);
    return is_array($body) ? $body : $_POST;
}

function bk_save(array $kit): void
{
    try {
        brandkit_write($kit);
    } catch (Throwable $e) {
        bk_respond(['error' => $e->getMessage()], 500);
    }
}

/** Id akun yang masih aktif. */
function bk_kit_ids(array $kit): array
{
    return array_column(array_filter($kit['kits'], fn($k) => empty($k['deleted'])), 'id');
}

$action = (string) ($_GET['action'] ?? '');
// Laptop tim hanya boleh melihat & menerima Brand kit (impor file dari developer), tidak membuat / mengubah / mengekspor
if (!in_array($action, ['list', 'import'], true) && !brandkit_can_edit()) {
    bk_respond(['error' => 'Brand kit hanya bisa diubah dari laptop developer utama.'], 403);
}
switch ($action) {
    case 'list':
        bk_respond(brandkit_public());

    case 'kit_create':
        $name = brandkit_kit_name((string) (bk_input()['name'] ?? ''));
        if ($name === '') {
            bk_respond(['error' => 'Isi nama akun dulu.'], 400);
        }
        $kit = brandkit_read();
        foreach ($kit['kits'] as $k) {
            if (empty($k['deleted']) && mb_strtolower($k['name']) === mb_strtolower($name)) {
                bk_respond(['error' => "Akun \"$name\" sudah ada."], 400);
            }
        }
        $new = ['id' => bin2hex(random_bytes(4)), 'name' => $name, 'updated' => time()] + brandkit_logo_opts(bk_input());
        $kit['kits'][] = $new;
        bk_save($kit);
        bk_respond(['kit' => $new] + brandkit_public());

    case 'kit_rename':
        $in = bk_input();
        $name = brandkit_kit_name((string) ($in['name'] ?? ''));
        if ($name === '') {
            bk_respond(['error' => 'Isi nama akun dulu.'], 400);
        }
        $kit = brandkit_read();
        $kit['kits'] = array_map(fn($k) => $k['id'] === ($in['id'] ?? '') ? ['name' => $name, 'updated' => time()] + $k : $k, $kit['kits']);
        bk_save($kit);
        bk_respond(brandkit_public());

    case 'kit_logo':
        // Logo kecil di atas template akun: aktif / posisi / ukuran
        $in = bk_input();
        $kit = brandkit_read();
        $kid = (string) ($in['id'] ?? '');
        $kit['kits'] = array_map(fn($k) => $k['id'] === $kid ? brandkit_logo_opts($in, $k) + ['updated' => time()] + $k : $k, $kit['kits']);
        // Template frame menyimpan logonya sendiri: nyalakan / matikan di semua design akun ini sekaligus.
        // Design yang belum punya posisi logo memakai posisi & ukuran dari pengaturan logo itu sendiri.
        $on = !empty($in['logo_on']);
        $logo = array_values(array_filter($kit['items'], fn($it) => ($it['kit'] ?? '') === $kid && ($it['kind'] ?? '') === 'logo'))[0] ?? null;
        $kit['items'] = array_map(function ($it) use ($kid, $on, $logo) {
            if (($it['kit'] ?? '') !== $kid || ($it['kind'] ?? '') !== 'headline' || empty($it['frame']) || !empty($it['deleted'])) {
                return $it;
            }
            $lg = (array) ($it['logo'] ?? []);
            if (empty($lg['id']) && $logo) {
                $lg = ['id' => $logo['id'], 'x' => $logo['place']['x'], 'y' => $logo['place']['y'], 'w' => $logo['place']['w'], 'opacity' => $logo['opacity'] ?? 100];
            }
            $it['logo'] = ['on' => $on] + $lg;
            $it['updated'] = time();
            return $it;
        }, $kit['items']);
        bk_save($kit);
        bk_respond(brandkit_public());

    case 'kit_delete':
        // Logo akun dilepas; template ditandai terhapus (grafik di clip lama tetap bisa diedit)
        $id = (string) (bk_input()['id'] ?? '');
        $kit = brandkit_read();
        $kit['kits'] = array_map(fn($k) => $k['id'] === $id ? ['deleted' => true, 'updated' => time()] + $k : $k, $kit['kits']);
        $kit['items'] = array_values(array_filter(array_map(fn($it) => ($it['kit'] ?? '') !== $id ? $it
            : (($it['kind'] ?? '') === 'headline' ? ['deleted' => true, 'updated' => time()] + $it : null), $kit['items'])));
        bk_save($kit);
        bk_respond(brandkit_public());

    case 'save':
        $kit = brandkit_read();
        $item = brandkit_clean((array) (bk_input()['item'] ?? []), bk_kit_ids($kit));
        if (!$item || !is_file(OVERLAY_DIR . '/' . $item['file'])) {
            bk_respond(['error' => 'Data belum lengkap: unggah gambarnya dan buat minimal satu kotak teks.'], 400);
        }
        $kit['items'] = array_values(array_filter($kit['items'], fn($it) => ($it['id'] ?? '') !== $item['id']));
        $kit['items'][] = $item;
        bk_save($kit);
        bk_respond(['item' => $item] + brandkit_public());

    case 'delete':
        // Logo dilepas dari akun; template headline ditandai terhapus (grafik di clip lama tetap bisa diedit)
        $id = (string) (bk_input()['id'] ?? '');
        $kit = brandkit_read();
        $kit['items'] = array_values(array_filter(array_map(fn($it) => ($it['id'] ?? '') !== $id ? $it
            : (($it['kind'] ?? '') === 'headline' ? ['deleted' => true, 'updated' => time()] + $it : null), $kit['items'])));
        bk_save($kit);
        bk_respond(brandkit_public());

    case 'export':
        // Satu file .zip per akun: brandkit.json + gambar. Template yang sudah dihapus tidak ikut.
        $pub = brandkit_public();
        $k = array_values(array_filter($pub['kits'], fn($x) => $x['id'] === ($_GET['kit'] ?? '')))[0] ?? null;
        $items = $k ? array_values(array_filter($pub['items'], fn($it) => $it['kit'] === $k['id'] && empty($it['deleted']))) : [];
        if (!$items) {
            bk_respond(['error' => 'Akun ini belum punya template atau logo.'], 400);
        }
        @mkdir(TMP_DIR, 0777, true);
        $tmp = TMP_DIR . '/brandkit-export-' . bin2hex(random_bytes(4)) . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            bk_respond(['error' => 'File kit gagal dibuat.'], 500);
        }
        $zip->addFromString('brandkit.json', json_encode(['app' => 'bisaclip-brandkit', 'v' => 2, 'kits' => [$k], 'items' => $items],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        foreach (array_unique(array_column($items, 'file')) as $file) {
            $zip->addFile(OVERLAY_DIR . "/$file", "overlays/$file");
        }
        $zip->close();
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($k['name'])), '-') ?: 'akun';
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="brandkit-' . $slug . '.zip"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        @unlink($tmp);
        exit;

    case 'import':
        // Gabungkan file kit dari laptop lain. Akun dicocokkan lewat id, lalu nama; item yang sama (id) diganti kalau versi file lebih baru
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            $big = $f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            bk_respond(['error' => $big ? 'File kit terlalu besar.' : 'File kit gagal diunggah.'], 400);
        }
        $zip = new ZipArchive();
        $data = $zip->open($f['tmp_name']) === true ? json_decode((string) $zip->getFromName('brandkit.json'), true) : null;
        if (($data['app'] ?? '') !== 'bisaclip-brandkit') {
            bk_respond(['error' => 'Ini bukan file Brand kit BisaClip (.zip hasil Ekspor).'], 400);
        }
        // Gambar di dalam zip: hanya yang bernama sha1 isinya
        @mkdir(TMP_DIR, 0777, true);
        $ok = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (!preg_match('#^overlays/([a-f0-9]{40})\.(png|jpg|webp)$#', (string) $zip->getNameIndex($i), $m)) {
                continue;
            }
            $path = TMP_DIR . "/bk-$m[1].$m[2]";
            file_put_contents($path, $zip->getFromIndex($i));
            $dest = OVERLAY_DIR . "/$m[1].$m[2]";
            if (sha1_file($path) === $m[1] && @getimagesize($path) && (is_file($dest) || @copy($path, $dest))) {
                @chmod($dest, 0666);
                $ok["$m[1].$m[2]"] = true;
            }
            @unlink($path);
        }
        $zip->close();

        $kit = brandkit_read();
        $map = [];   // id akun di file => id akun di laptop ini
        $kitsIn = (array) ($data['kits'] ?? []) ?: [['id' => 'import', 'name' => $data['items'][0]['name'] ?? 'Akun impor']];
        $newKits = 0;
        foreach ($kitsIn as $ki) {
            $name = brandkit_kit_name((string) ($ki['name'] ?? '')) ?: 'Akun impor';
            $idx = array_search($ki['id'] ?? '', array_column($kit['kits'], 'id'), true);
            if ($idx === false) {
                foreach ($kit['kits'] as $j => $k) {
                    if (empty($k['deleted']) && mb_strtolower($k['name']) === mb_strtolower($name)) {
                        $idx = $j;
                        break;
                    }
                }
            }
            if ($idx === false) {
                $id = preg_match('/^[a-f0-9]{8}$/', (string) ($ki['id'] ?? '')) ? $ki['id'] : bin2hex(random_bytes(4));
                $kit['kits'][] = ['id' => $id, 'name' => $name, 'updated' => time()] + brandkit_logo_opts((array) $ki);
                $newKits++;
            } else {
                $id = $kit['kits'][$idx]['id'];
                unset($kit['kits'][$idx]['deleted']);
                $kit['kits'][$idx] = brandkit_logo_opts((array) $ki, $kit['kits'][$idx]) + $kit['kits'][$idx];
            }
            $map[$ki['id'] ?? 'import'] = $id;
        }
        [$added, $updated] = [0, 0];
        foreach ((array) ($data['items'] ?? []) as $raw) {
            $raw['kit'] = $map[$raw['kit'] ?? 'import'] ?? reset($map);
            if (!isset($ok[$raw['file'] ?? '']) || !($item = brandkit_clean((array) $raw, bk_kit_ids($kit)))) {
                continue;
            }
            $item['updated'] = (int) ($raw['updated'] ?? time());
            $idx = array_search($item['id'], array_column($kit['items'], 'id'), true);
            if ($idx === false) {
                $kit['items'][] = $item;
                $added++;
            } elseif ($item['updated'] >= (int) ($kit['items'][$idx]['updated'] ?? 0) || !empty($kit['items'][$idx]['deleted'])) {
                $kit['items'][$idx] = $item;
                $updated++;
            }
        }
        bk_save($kit);
        bk_respond(['kit' => reset($map), 'kits_added' => $newKits, 'added' => $added, 'updated' => $updated] + brandkit_public());
}
bk_respond(['error' => 'Aksi tidak dikenal.'], 400);
