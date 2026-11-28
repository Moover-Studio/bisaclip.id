<?php
// Gabungkan Brand kit dari folder brandkit/ (ikut kode aplikasi lewat git, dibuat install/publish-brandkit.sh)
// ke Brand kit laptop ini. Dipanggil install/update-mac.sh:   php install/merge-brandkit.php <folder aplikasi>
// - Gambar: brandkit/overlays/* disalin ke previews/overlays/ (yang sudah ada tidak ditimpa).
// - Akun dicocokkan lewat id, lalu nama (huruf besar/kecil diabaikan). Akun & item yang sama diganti kalau versi kiriman lebih baru,
//   termasuk tanda hapus. Akun / item buatan laptop ini sendiri tidak disentuh.
$app = rtrim($argv[1] ?? '', '/');
$src = "$app/brandkit";
$from = json_decode((string) @file_get_contents("$src/brandkit.json"), true);
if (!is_array($from) || empty($from['kits'])) {
    exit(0);   // belum ada Brand kit yang dibagikan
}
@mkdir("$app/previews/overlays", 0777, true);
$copied = 0;
foreach (glob("$src/overlays/*.{png,jpg,webp}", GLOB_BRACE) ?: [] as $f) {
    $dest = "$app/previews/overlays/" . basename($f);
    if (!is_file($dest) && @copy($f, $dest)) {
        @chmod($dest, 0666);
        $copied++;
    }
}
$path = "$app/storage/brandkit.json";
$cur = json_decode((string) @file_get_contents($path), true);
$cur = ['kits' => array_values((array) ($cur['kits'] ?? [])), 'items' => array_values((array) ($cur['items'] ?? []))];
$lower = fn($s) => function_exists('mb_strtolower') ? mb_strtolower((string) $s) : strtolower((string) $s);

$map = [];
[$kNew, $kUpd, $iNew, $iUpd] = [0, 0, 0, 0];
foreach ($from['kits'] as $k) {
    $idx = array_search($k['id'] ?? '', array_column($cur['kits'], 'id'), true);
    if ($idx === false) {
        foreach ($cur['kits'] as $j => $c) {
            if (empty($c['deleted']) && $lower($c['name'] ?? '') === $lower($k['name'] ?? '')) {
                $idx = $j;
                break;
            }
        }
    }
    if ($idx === false) {
        $cur['kits'][] = $k;
        $map[$k['id']] = $k['id'];
        $kNew += empty($k['deleted']) ? 1 : 0;
        continue;
    }
    $map[$k['id']] = $cur['kits'][$idx]['id'];
    if ((int) ($k['updated'] ?? 0) > (int) ($cur['kits'][$idx]['updated'] ?? 0)) {
        $cur['kits'][$idx] = ['id' => $cur['kits'][$idx]['id']] + $k;
        $kUpd++;
    }
}
foreach ((array) ($from['items'] ?? []) as $it) {
    if (!isset($map[$it['kit'] ?? '']) || !is_file("$app/previews/overlays/" . ($it['file'] ?? ''))) {
        continue;
    }
    $it['kit'] = $map[$it['kit']];
    $idx = array_search($it['id'] ?? '', array_column($cur['items'], 'id'), true);
    if ($idx === false) {
        $cur['items'][] = $it;
        $iNew += empty($it['deleted']) ? 1 : 0;
    } elseif ((int) ($it['updated'] ?? 0) > (int) ($cur['items'][$idx]['updated'] ?? 0)) {
        $cur['items'][$idx] = $it;
        $iUpd++;
    }
}
if ($kNew + $kUpd + $iNew + $iUpd === 0) {
    printf("    Brand kit: sudah paling baru\n");
    exit(0);
}
// Tulis lewat file sementara lalu rename: tetap bisa walau file lama dibuat Apache (milik user lain)
$tmp = "$path.tmp" . getmypid();
file_put_contents($tmp, json_encode($cur, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
@chmod($tmp, 0666);
if (!@rename($tmp, $path)) {
    @unlink($tmp);
    fwrite(STDERR, "Gagal menulis $path\n");
    exit(1);
}
printf("    Brand kit: +%d akun, %d akun diperbarui, +%d template/logo, %d diperbarui\n", $kNew, $kUpd, $iNew, $iUpd);
