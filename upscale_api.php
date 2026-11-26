<?php
// API halaman Upscale gambar (upscale.php): unggah gambar, proses AI 2x / 4x di latar belakang (tools/upscale_image.py),
// pantau status, unduh / hapus hasil. Tiap gambar disimpan di storage/upscale/<id>/ (in.<ext>, out.<ext>, meta.json, status.json).
require __DIR__ . '/config.php';
require_local();
ensure_dirs();
setup_env();

define('UPSCALE_DIR', STORAGE_DIR . '/upscale');
const UPSCALE_MAX_MB = 30;
const UPSCALE_MAX_SIDE = 8192;  // sisi terpanjang hasil
const UPSCALE_MAX_MP = 60;      // megapiksel input maksimal

function up_respond(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function up_dir(string $id): string
{
    if (!preg_match('/^[a-f0-9]{12}$/', $id) || !is_dir(UPSCALE_DIR . "/$id")) {
        up_respond(['error' => 'Gambar tidak ditemukan.'], 404);
    }
    return UPSCALE_DIR . "/$id";
}

/** Perintah super-resolution + ukuran tile maksimal: Mac = tools/superres (Apple, maks. 1920x1080 sekali proses), lainnya Real-ESRGAN. */
function up_superres(): array
{
    if (IS_MAC) {
        $bin = APP_DIR . '/tools/superres';
        return is_executable($bin) ? [[$bin], 1920, 1080] : [[], 1920, 1080];
    }
    return is_file(PYTHON) && is_file(STORAGE_DIR . '/models/realesr-general-x4v3.pth')
        ? [[PYTHON, APP_DIR . '/tools/superres.py'], 512, 512] : [[], 512, 512];
}

/** Satu item untuk daftar: meta + status (proses yang mati tanpa kabar dianggap gagal). */
function up_item(string $id): ?array
{
    $dir = UPSCALE_DIR . "/$id";
    $meta = json_decode((string) @file_get_contents("$dir/meta.json"), true);
    if (!is_array($meta)) {
        return null;
    }
    $st = json_decode((string) @file_get_contents("$dir/status.json"), true) ?: ['state' => 'queued', 'progress' => 0, 'msg' => 'Menunggu…'];
    $fresh = max((float) ($st['t'] ?? 0), (float) ($meta['created'] ?? 0));
    if (in_array($st['state'], ['queued', 'running'], true) && time() - $fresh > 180) {
        $st = ['state' => 'error', 'msg' => 'Proses berhenti tanpa kabar. Coba lagi.'] + $st;
    }
    return $meta + ['id' => $id, 'state' => $st['state'], 'progress' => (float) ($st['progress'] ?? 0), 'msg' => (string) ($st['msg'] ?? ''),
        'ai' => !empty($st['ai']), 'ow' => (int) ($st['ow'] ?? 0), 'oh' => (int) ($st['oh'] ?? 0), 'size' => (int) ($st['size'] ?? 0)];
}

function up_start(string $id): void
{
    $dir = UPSCALE_DIR . "/$id";
    $meta = json_decode((string) file_get_contents("$dir/meta.json"), true);
    [$sr, $tw, $th] = up_superres();
    @unlink("$dir/out.{$meta['ext']}");
    file_put_contents("$dir/status.json", json_encode(['state' => 'queued', 'progress' => 0, 'msg' => 'Menunggu antrean…', 't' => time()]));
    $args = array_map('escapeshellarg', [PYTHON, APP_DIR . '/tools/upscale_image.py', "$dir/in.{$meta['ext']}", "$dir/out.{$meta['ext']}",
        (string) $meta['scale'], "$dir/status.json", json_encode($sr, JSON_UNESCAPED_SLASHES), (string) $tw, (string) $th, (string) UPSCALE_MAX_SIDE]);
    exec(implode(' ', $args) . ' < /dev/null >> ' . escapeshellarg(STORAGE_DIR . '/upscale.log') . ' 2>&1 &');
}

$action = (string) ($_GET['action'] ?? '');
switch ($action) {
    case 'upload':
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            $big = $f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            up_respond(['error' => $big ? 'Ukuran gambar terlalu besar.' : 'Gambar gagal diunggah.'], 400);
        }
        if ($f['size'] > UPSCALE_MAX_MB * 1024 * 1024) {
            up_respond(['error' => 'Ukuran gambar maksimal ' . UPSCALE_MAX_MB . ' MB.'], 400);
        }
        $info = @getimagesize($f['tmp_name']);
        $ext = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
        if (!$ext) {
            up_respond(['error' => 'Format gambar harus JPG, PNG, atau WEBP.'], 400);
        }
        [$w, $h] = [(int) $info[0], (int) $info[1]];
        if ($w * $h > UPSCALE_MAX_MP * 1e6) {
            up_respond(['error' => 'Gambar terlalu besar (maks. ' . UPSCALE_MAX_MP . ' megapiksel).'], 400);
        }
        $scale = (int) ($_POST['scale'] ?? 2) === 4 ? 4 : 2;
        if (max($w, $h) >= UPSCALE_MAX_SIDE) {
            up_respond(['error' => 'Gambar sudah sangat besar (' . $w . '×' . $h . '), tidak perlu di-upscale.'], 400);
        }
        $id = bin2hex(random_bytes(6));
        $dir = UPSCALE_DIR . "/$id";
        @mkdir($dir, 0777, true);
        @chmod(UPSCALE_DIR, 0777);
        @chmod($dir, 0777);
        if (!move_uploaded_file($f['tmp_name'], "$dir/in.$ext")) {
            up_respond(['error' => 'Gambar gagal disimpan.'], 500);
        }
        @chmod("$dir/in.$ext", 0666);
        $name = trim(preg_replace('/[^\pL\pN ._-]+/u', '', pathinfo((string) $f['name'], PATHINFO_FILENAME))) ?: 'gambar';
        file_put_contents("$dir/meta.json", json_encode(['name' => mb_substr($name, 0, 80), 'ext' => $ext, 'scale' => $scale,
            'w' => $w, 'h' => $h, 'bytes' => (int) $f['size'], 'created' => time()], JSON_UNESCAPED_UNICODE));
        up_start($id);
        up_respond(['item' => up_item($id)]);

    case 'list':
        $items = [];
        foreach (glob(UPSCALE_DIR . '/*', GLOB_ONLYDIR) ?: [] as $d) {
            if ($it = up_item(basename($d))) {
                $items[] = $it;
            }
        }
        usort($items, fn($a, $b) => $b['created'] <=> $a['created']);
        up_respond(['items' => $items, 'ai' => (bool) up_superres()[0]]);

    case 'retry':
        $id = (string) ($_POST['id'] ?? '');
        $dir = up_dir($id);
        $meta = json_decode((string) file_get_contents("$dir/meta.json"), true);
        if (in_array($_POST['scale'] ?? '', ['2', '4'], true)) {
            $meta['scale'] = (int) $_POST['scale'];
            file_put_contents("$dir/meta.json", json_encode($meta, JSON_UNESCAPED_UNICODE));
        }
        up_start($id);
        up_respond(['item' => up_item($id)]);

    case 'delete':
        $dir = up_dir((string) ($_POST['id'] ?? ''));
        foreach (glob("$dir/*") ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
        up_respond(['ok' => true]);

    case 'file':
        // which=in (gambar asli, juga untuk thumbnail) | out (hasil); dl=1 = unduh dengan nama yang rapi
        $id = (string) ($_GET['id'] ?? '');
        $dir = up_dir($id);
        $meta = json_decode((string) file_get_contents("$dir/meta.json"), true);
        $out = ($_GET['which'] ?? '') === 'out';
        $path = "$dir/" . ($out ? 'out' : 'in') . ".{$meta['ext']}";
        if (!is_file($path)) {
            up_respond(['error' => 'File belum tersedia.'], 404);
        }
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'][$meta['ext']] ?? 'application/octet-stream';
        header("Content-Type: $mime");
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, max-age=3600');
        if (!empty($_GET['dl'])) {
            $fn = $meta['name'] . ($out ? "-upscale-{$meta['scale']}x" : '') . ".{$meta['ext']}";
            header('Content-Disposition: attachment; filename="' . addcslashes(preg_replace('/[^\x20-\x7E]/', '_', $fn), '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($fn));
        }
        readfile($path);
        exit;
}
up_respond(['error' => 'Aksi tidak dikenal.'], 400);
