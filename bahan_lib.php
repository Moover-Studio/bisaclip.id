<?php
// Cari bahan: temukan video YouTube yang cocok jadi bahan clip untuk satu "profil" akun (mis. clip motivasi gaya quote).
// Alur: AI + Google Search mencari channel / podcast sejenis & kata kunci → yt-dlp mengambil video terbaru tiap channel & hasil
// pencarian (tanpa unduh) → disaring (durasi, umur, sudah pernah tampil / disembunyikan / channel diblokir / sudah di-clip) → AI
// menilai & menulis alasan singkat. Data per profil di storage/bahan/. API: bahan_* di api.php, halaman: bahan.php.

const BH_LANGS = ['en', 'id', 'any'];
const BH_DURS = [10, 20, 30, 60];          // durasi minimal (menit)
const BH_AGES = [7, 14, 30, 90, 180, 365, 0]; // umur maksimal (hari, 0 = semua)
const BH_CH_PER_RUN = 6;                   // channel yang diambil video terbarunya per pencarian (bergiliran)
const BH_Q_PER_RUN = 3;                    // kata kunci per pencarian (bergiliran)

function bh_dir(): string
{
    $d = STORAGE_DIR . '/bahan';
    if (!is_dir($d)) {
        @mkdir($d, 0777, true);
        @chmod($d, 0777);
    }
    return $d;
}

function bh_read(string $file, array $def = []): array
{
    $p = bh_dir() . "/$file.json";
    $d = is_file($p) ? json_decode((string) file_get_contents($p), true) : null;
    return is_array($d) ? $d : $def;
}

function bh_write(string $file, array $data): void
{
    $p = bh_dir() . "/$file.json";
    $tmp = $p . '.' . getmypid() . '.tmp';
    file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    @chmod($tmp, 0666);
    rename($tmp, $p);
}

function bh_valid_id(string $id): bool
{
    return (bool) preg_match('/^[a-f0-9]{12}$/', $id);
}

function bh_profiles(): array
{
    return array_values(bh_read('profiles', ['list' => []])['list'] ?? []);
}

function bh_profile(string $id): ?array
{
    foreach (bh_profiles() as $p) {
        if ($p['id'] === $id) {
            return $p;
        }
    }
    return null;
}

/** Profil dari input user (dibersihkan). */
function bh_profile_clean(array $in, ?array $cur = null): array
{
    $cut = fn($s, $n) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $s)), 0, $n);
    $refs = [];
    foreach ((array) ($in['refs'] ?? []) as $r) {
        $r = $cut($r, 80);
        if ($r !== '' && !in_array(mb_strtolower($r), array_map('mb_strtolower', $refs), true)) {
            $refs[] = $r;
        }
    }
    $p = [
        'id' => $cur['id'] ?? bin2hex(random_bytes(6)),
        'name' => $cut($in['name'] ?? '', 60),
        'desc' => mb_substr(trim((string) ($in['desc'] ?? '')), 0, 600),
        'refs' => array_slice($refs, 0, 8),
        'lang' => in_array($in['lang'] ?? '', BH_LANGS, true) ? $in['lang'] : 'en',
        'min_dur' => in_array((int) ($in['min_dur'] ?? 0), BH_DURS, true) ? (int) $in['min_dur'] : 20,
        'max_age' => in_array((int) ($in['max_age'] ?? -1), BH_AGES, true) ? (int) $in['max_age'] : 365,
        'created' => $cur['created'] ?? time(),
    ];
    if ($p['name'] === '') {
        throw new InvalidArgumentException('Isi nama profil dulu.');
    }
    if (mb_strlen($p['desc']) < 8 && !$p['refs']) {
        throw new InvalidArgumentException('Tulis gaya kontennya, atau isi minimal satu channel referensi.');
    }
    return $p;
}

function bh_profile_save(array $in): array
{
    $list = bh_profiles();
    $cur = null;
    foreach ($list as $i => $x) {
        if ($x['id'] === ($in['id'] ?? '')) {
            $cur = $x;
            $idx = $i;
        }
    }
    $p = bh_profile_clean($in, $cur);
    if ($cur) {
        // Gaya / referensi / bahasa berubah: channel & kata kunci dicari ulang di pencarian berikutnya
        if ($cur['desc'] !== $p['desc'] || $cur['refs'] !== $p['refs'] || $cur['lang'] !== $p['lang']) {
            $st = bh_state($p['id']);
            $st['plan'] = null;
            bh_state_save($p['id'], $st);
        }
        $list[$idx] = $p;
    } else {
        $list[] = $p;
    }
    bh_write('profiles', ['list' => array_values($list)]);
    return $p;
}

function bh_profile_delete(string $id): void
{
    bh_write('profiles', ['list' => array_values(array_filter(bh_profiles(), fn($p) => $p['id'] !== $id))]);
    @unlink(bh_dir() . "/state-$id.json");
}

/** State per profil: hasil, video yang pernah tampil / disembunyikan, channel diblokir, rencana pencarian (channel + kata kunci). */
function bh_state(string $id): array
{
    $s = bh_read("state-$id");
    return $s + ['results' => [], 'seen' => [], 'hidden' => [], 'blocked' => [], 'plan' => null, 'cursor' => ['ch' => 0, 'q' => 0], 'last' => 0];
}

function bh_state_save(string $id, array $s): void
{
    bh_write("state-$id", $s);
}

/** ID video YouTube yang sudah pernah dibuat clip-nya (dari data analisa). */
function bh_clipped_ids(): array
{
    $ids = [];
    foreach (glob(STORAGE_DIR . '/analyses/*.json') ?: [] as $f) {
        // Cukup baca awal file: id video ada di bagian depan
        $head = (string) file_get_contents($f, false, null, 0, 600);
        if (preg_match('/"video":\{"id":"([A-Za-z0-9_-]{11})"/', $head, $m)) {
            $ids[$m[1]] = true;
        }
    }
    foreach (glob(STORAGE_DIR . '/jobs/*.json') ?: [] as $f) {
        $j = (string) file_get_contents($f, false, null, 0, 900);
        if (str_contains($j, '"kind":"analyze"') && preg_match('/watch\?v=([A-Za-z0-9_-]{11})/', $j, $m)) {
            $ids[$m[1]] = true;
        }
    }
    // Video yang dikirim ke "Lanjut clip" dari halaman Cari bahan
    return $ids + array_fill_keys(array_keys(bh_read('used')), true);
}

/** Jalankan beberapa perintah sekaligus, kembalikan stdout tiap perintah (key sama dengan $cmds). */
function bh_parallel(array $cmds, int $timeout = 40): array
{
    $procs = $pipes = $out = [];
    foreach ($cmds as $k => $cmd) {
        $p = proc_open('exec ' . $cmd . ' 2>/dev/null', [1 => ['pipe', 'w']], $pp);
        if (!is_resource($p)) {
            $out[$k] = '';
            continue;
        }
        stream_set_blocking($pp[1], false);
        $procs[$k] = $p;
        $pipes[$k] = $pp[1];
        $out[$k] = '';
    }
    $deadline = microtime(true) + $timeout;
    while ($pipes && microtime(true) < $deadline) {
        $read = array_values($pipes);
        $w = $e = null;
        if (@stream_select($read, $w, $e, 0, 300000) > 0) {
            foreach ($pipes as $k => $s) {
                if (in_array($s, $read, true)) {
                    $c = fread($s, 1 << 20);
                    if ($c !== false && $c !== '') {
                        $out[$k] .= $c;
                    }
                    if (feof($s)) {
                        fclose($s);
                        unset($pipes[$k]);
                        proc_close($procs[$k]);
                        unset($procs[$k]);
                    }
                }
            }
        }
    }
    foreach ($procs as $k => $p) {
        proc_terminate($p, 9);
        @fclose($pipes[$k]);
        proc_close($p);
    }
    return $out;
}

/** Jawaban teks Gemini yang benar-benar memakai Google Search. */
function bh_grounded(string $prompt): string
{
    require_once __DIR__ . '/gemini.php';
    $payload = json_encode(['contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]], 'tools' => [['google_search' => new stdClass()]],
        'generationConfig' => ['temperature' => 0.6]], JSON_UNESCAPED_UNICODE);
    $blocked = gemini_quota_blocked();
    foreach (array_slice(GEMINI_MODELS, 0, 6) as $model) {
        if (isset($blocked[$model])) {
            continue;
        }
        try {
            [$code, $body] = gemini_http('POST', GEMINI_BASE . "/v1beta/models/$model:generateContent", ['Content-Type: application/json'], $payload, '', 90);
        } catch (Throwable $e) {
            continue;
        }
        $d = json_decode($body, true);
        $text = '';
        foreach ($d['candidates'][0]['content']['parts'] ?? [] as $p) {
            $text .= empty($p['thought']) ? ($p['text'] ?? '') : '';
        }
        if ($code === 200 && trim($text) !== '') {
            return trim($text);
        }
    }
    throw new RuntimeException('AI sedang sibuk, coba lagi sebentar.');
}

function bh_lang_name(string $l): string
{
    return ['en' => 'Inggris', 'id' => 'Indonesia', 'any' => 'bahasa apa saja'][$l] ?? 'Inggris';
}

/**
 * Rencana pencarian: channel / podcast YouTube sejenis + kata kunci, dicari AI lewat Google.
 * $more = true: minta channel tambahan di luar yang sudah ada.
 */
function bh_plan(array $p, array $st, bool $more = false): array
{
    require_once __DIR__ . '/gemini.php';
    $known = array_map(fn($c) => $c['name'], $st['plan']['channels'] ?? []);
    $blocked = array_values($st['blocked']);
    $prompt = "Kamu membantu kreator akun clip (TikTok / Reels / Shorts) mencari BAHAN video YouTube long-form untuk dipotong jadi clip.\n"
        . 'Gaya akun: ' . ($p['desc'] ?: '-') . "\n"
        . ($p['refs'] ? 'Channel yang biasa dipakai sebagai bahan: ' . implode(', ', $p['refs']) . "\n" : '')
        . 'Bahasa video bahan: ' . bh_lang_name($p['lang']) . "\n"
        . "WAJIB cari di Google / YouTube dulu. Sebutkan 14 channel YouTube yang MASIH AKTIF upload dan isinya cocok jadi bahan clip dengan gaya itu "
        . "(mis. podcast / wawancara / ceramah / talk panjang yang banyak kalimat kuat). Jangan sebut channel yang sama dengan referensi"
        . ($known && $more ? ', dan jangan sebut channel ini: ' . implode(', ', $known) : '')
        . ($blocked ? '. Jangan sebut channel ini juga: ' . implode(', ', $blocked) : '') . ".\n"
        . "Untuk tiap channel: nama channel persis seperti di YouTube, handle @ kalau tahu, dan alasan singkat kenapa cocok.\n"
        . 'Lalu beri 12 kata kunci pencarian YouTube (dalam bahasa video bahan) untuk menemukan episode / video bahan yang cocok, '
        . 'misalnya tema yang sering jadi clip viral di gaya ini.';
    $report = bh_grounded($prompt);
    $r = gemini_quick("Laporan:\n$report\n\nUbah laporan di atas jadi data, tanpa menambah informasi. why: Bahasa Indonesia, maks. 90 karakter.",
        ['type' => 'OBJECT', 'properties' => [
            'channels' => ['type' => 'ARRAY', 'items' => ['type' => 'OBJECT', 'properties' => [
                'name' => ['type' => 'STRING'], 'handle' => ['type' => 'STRING'], 'why' => ['type' => 'STRING']], 'required' => ['name', 'handle', 'why']]],
            'queries' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
        ], 'required' => ['channels', 'queries']], 0.2);
    if (!$r || empty($r['channels'])) {
        throw new RuntimeException('AI tidak berhasil menemukan channel. Coba lagi sebentar.');
    }
    $cut = fn($s, $n) => mb_substr(trim((string) $s), 0, $n);
    $chs = $more ? ($st['plan']['channels'] ?? []) : [];
    $have = array_map(fn($c) => mb_strtolower($c['name']), $chs);
    // Channel referensi user selalu ikut dipantau (episode barunya juga bahan)
    foreach ($more ? [] : $p['refs'] as $ref) {
        $chs[] = ['name' => $ref, 'handle' => str_starts_with($ref, '@') ? $ref : '', 'why' => 'Channel referensi', 'ref' => true];
        $have[] = mb_strtolower($ref);
    }
    foreach ((array) $r['channels'] as $c) {
        $n = $cut($c['name'] ?? '', 80);
        if ($n === '' || in_array(mb_strtolower($n), $have, true) || in_array(mb_strtolower($n), array_map('mb_strtolower', $blocked), true)) {
            continue;
        }
        $h = $cut($c['handle'] ?? '', 60);
        $chs[] = ['name' => $n, 'handle' => preg_match('/^@[\w.\-]{2,}$/u', $h = rtrim($h, '.')) ? $h : '', 'why' => $cut($c['why'] ?? '', 120)];
        $have[] = mb_strtolower($n);
    }
    $qs = array_values(array_unique(array_filter(array_map(fn($q) => $cut($q, 80), (array) $r['queries']))));
    return ['channels' => array_slice($chs, 0, 40), 'queries' => array_slice($qs ?: ($st['plan']['queries'] ?? []), 0, 16), 'at' => time()];
}

/**
 * URL pencarian YouTube dengan filter bawaan YouTube: tanggal upload (minggu / bulan / tahun ini) & durasi panjang (> 20 menit),
 * supaya hasil pencarian kata kunci sudah sesuai umur & durasi profil sebelum disaring lagi di sini.
 */
function bh_search_url(string $q, int $maxAge, int $minDur): string
{
    $f = '';
    if ($maxAge) {
        $f .= "\x08" . chr($maxAge <= 7 ? 3 : ($maxAge <= 31 ? 4 : 5)); // 3 = minggu ini, 4 = bulan ini, 5 = tahun ini
    }
    $f .= "\x10\x01"; // hanya video
    if ($minDur >= 20) {
        $f .= "\x18\x02"; // durasi > 20 menit
    }
    $sp = base64_encode("\x12" . chr(strlen($f)) . $f);
    return 'https://www.youtube.com/results?search_query=' . rawurlencode($q) . '&sp=' . rawurlencode($sp);
}

/** Ubah entri flat yt-dlp jadi item kandidat. */
function bh_item(array $e, string $src, string $via, array $ch = []): ?array
{
    $id = (string) ($e['id'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id) || ($e['live_status'] ?? '') === 'is_upcoming' || ($e['live_status'] ?? '') === 'is_live') {
        return null;
    }
    return [
        'id' => $id, 'url' => "https://www.youtube.com/watch?v=$id", 'title' => mb_substr(trim((string) ($e['title'] ?? '')), 0, 200),
        'channel' => mb_substr((string) ($e['channel'] ?? $e['uploader'] ?? $ch['name'] ?? ''), 0, 80),
        'channel_id' => (string) ($e['channel_id'] ?? $ch['cid'] ?? ''),
        'duration' => (int) ($e['duration'] ?? 0), 'views' => (int) ($e['view_count'] ?? 0), 'ts' => ($t = (int) ($e['timestamp'] ?? 0)) > 1e9 ? $t : 0,
        'thumb' => "https://i.ytimg.com/vi/$id/mqdefault.jpg", 'src' => $src, 'via' => $via,
    ];
}

/** Lengkapi tanggal upload yang belum diketahui (dibaca per video dari YouTube, paralel). */
function bh_fill_dates(array &$items): void
{
    $cmds = [];
    foreach ($items as $k => $it) {
        if (empty($it['ts'])) {
            $cmds[$k] = ytdlp_cmd() . ' --skip-download --no-warnings --socket-timeout 15 --print "%(timestamp)s %(upload_date)s" -- ' . escapeshellarg($it['url']);
        }
    }
    foreach (array_chunk($cmds, 8, true) as $chunk) {
        foreach (bh_parallel($chunk, 40) as $k => $out) {
            // Video premiere / live kadang tanpa jam upload, hanya tanggal (YYYYMMDD): pakai tanggalnya
            [$t, $d] = array_pad(preg_split('/\s+/', trim((string) $out)), 2, '');
            $ts = ctype_digit($t) ? (int) $t : (preg_match('/^\d{8}$/', $d) ? (int) strtotime($d . ' 12:00') : 0);
            if ($ts > 1e9) {
                $items[$k]['ts'] = $ts;
            }
        }
    }
}

/** Cocokkan nama channel dari AI dengan channel sungguhan di YouTube → channel_id (disimpan di rencana). */
function bh_resolve_channels(array &$chs): void
{
    $cmds = [];
    foreach ($chs as $i => $c) {
        if (empty($c['cid']) && empty($c['bad'])) {
            $cmds[$i] = ytdlp_cmd() . ' --flat-playlist -J --no-warnings --socket-timeout 15 -- ' . escapeshellarg('ytsearch6:' . ($c['handle'] ?: $c['name']));
        }
    }
    if (!$cmds) {
        return;
    }
    $norm = fn($s) => preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $s));
    foreach (bh_parallel($cmds, 40) as $i => $raw) {
        $d = json_decode($raw, true);
        $want = $norm($chs[$i]['name']);
        $wantH = $norm($chs[$i]['handle']);
        $best = null;
        foreach ($d['entries'] ?? [] as $e) {
            $n = $norm($e['channel'] ?? '');
            $h = $norm($e['uploader_id'] ?? '');
            if (empty($e['channel_id']) || $n === '') {
                continue;
            }
            if (($wantH !== '' && $h === $wantH) || $n === $want || ($want !== '' && strlen($want) >= 5 && (str_contains($n, $want) || str_contains($want, $n)))) {
                $best = $e;
                break;
            }
        }
        if ($best) {
            $chs[$i]['cid'] = $best['channel_id'];
            $chs[$i]['name'] = mb_substr((string) $best['channel'], 0, 80);
            $chs[$i]['handle'] = (string) ($best['uploader_id'] ?? $chs[$i]['handle']);
        } else {
            $chs[$i]['bad'] = true; // tidak ketemu di YouTube: tidak dipakai
        }
    }
}

/**
 * Cari bahan baru untuk profil. $moreChannels = minta AI mencari channel tambahan.
 * Hasil baru ditaruh paling atas; video yang sudah pernah tampil tidak muncul lagi.
 */
function bh_search(string $pid, bool $moreChannels = false): array
{
    require_once __DIR__ . '/gemini.php';
    $p = bh_profile($pid);
    if (!$p) {
        throw new InvalidArgumentException('Profil tidak ditemukan.');
    }
    $st = bh_state($pid);
    if (!$st['plan'] || $moreChannels || ($st['plan']['at'] ?? 0) < time() - 14 * 86400) {
        $st['plan'] = bh_plan($p, $st, $moreChannels && $st['plan']);
    }
    $chs = &$st['plan']['channels'];
    bh_resolve_channels($chs);
    $blockedIds = array_keys($st['blocked']);
    $usable = array_keys(array_filter($chs, fn($c) => !empty($c['cid']) && !in_array($c['cid'], $blockedIds, true)));
    if (!$usable && !$st['plan']['queries']) {
        throw new RuntimeException('Channel yang disarankan AI tidak ditemukan di YouTube. Coba ubah gaya / referensi, lalu cari lagi.');
    }
    // Giliran: tiap pencarian mengambil channel & kata kunci berikutnya, supaya "Cari lagi" memberi bahan berbeda
    $pickCh = [];
    // Batas umur pendek (mingguan): tiap channel hanya punya sedikit video baru, jadi semua channel diperiksa sekaligus
    $perRun = $p['max_age'] && $p['max_age'] <= 14 ? count($usable) : BH_CH_PER_RUN;
    for ($i = 0; $i < min($perRun, count($usable)); $i++) {
        $pickCh[] = $usable[($st['cursor']['ch'] + $i) % count($usable)];
    }
    $st['cursor']['ch'] = $usable ? ($st['cursor']['ch'] + count($pickCh)) % count($usable) : 0;
    $qs = $st['plan']['queries'];
    $pickQ = [];
    for ($i = 0; $i < min(BH_Q_PER_RUN, count($qs)); $i++) {
        $pickQ[] = $qs[($st['cursor']['q'] + $i) % count($qs)];
    }
    $st['cursor']['q'] = $qs ? ($st['cursor']['q'] + count($pickQ)) % count($qs) : 0;

    $cmds = [];
    foreach ($pickCh as $i) {
        $cmds["c$i"] = ytdlp_cmd() . ' --flat-playlist -J --no-warnings --socket-timeout 15 --playlist-end 30 --extractor-args youtubetab:approximate_date -- '
            . escapeshellarg("https://www.youtube.com/channel/{$chs[$i]['cid']}/videos");
    }
    foreach ($pickQ as $j => $q) {
        $cmds["q$j"] = ytdlp_cmd() . ' --flat-playlist -J --no-warnings --socket-timeout 15 --playlist-end 25 --extractor-args youtube:approximate_date -- '
            . escapeshellarg(bh_search_url($q, $p['max_age'], $p['min_dur']));
    }
    $raw = bh_parallel($cmds, 45);

    $clipped = bh_clipped_ids();
    $minDur = $p['min_dur'] * 60;
    $minTs = $p['max_age'] ? time() - $p['max_age'] * 86400 : 0;
    $cands = [];
    $perCh = [];
    foreach ($raw as $k => $out) {
        $d = json_decode($out, true);
        $isCh = $k[0] === 'c';
        $ch = $isCh ? $chs[(int) substr($k, 1)] : [];
        foreach ($d['entries'] ?? [] as $e) {
            $it = bh_item($e, $isCh ? 'channel' : 'search', $isCh ? $ch['name'] : $pickQ[(int) substr($k, 1)], $isCh ? $ch : []);
            if (!$it || isset($cands[$it['id']]) || isset($st['seen'][$it['id']]) || isset($st['hidden'][$it['id']]) || isset($clipped[$it['id']])
                || in_array($it['channel_id'], $blockedIds, true) || $it['duration'] < $minDur || ($minTs && $it['ts'] && $it['ts'] < $minTs)) {
                continue;
            }
            $key = $it['channel_id'] ?: $it['channel'];
            if (($perCh[$key] = ($perCh[$key] ?? 0) + 1) > 5) {
                continue; // maks. 5 kandidat per channel supaya bervariasi
            }
            $cands[$it['id']] = $it;
        }
    }
    $cands = array_values($cands);
    $new = [];
    if ($cands) {
        $cands = array_slice($cands, 0, 70);
        $lines = [];
        foreach ($cands as $i => $c) {
            $lines[] = "$i. {$c['title']} — {$c['channel']} · " . round($c['duration'] / 60) . ' mnt'
                . ($c['views'] ? ' · ' . number_format($c['views']) . ' views' : '') . ($c['ts'] ? ' · ' . date('M Y', $c['ts']) : '');
        }
        $r = gemini_quick("Kamu kurator bahan untuk akun clip (TikTok / Reels / Shorts).\nGaya akun: " . ($p['desc'] ?: '-') . "\n"
            . ($p['refs'] ? 'Referensi bahan yang biasa dipakai: ' . implode(', ', $p['refs']) . "\n" : '')
            . 'Bahasa video yang dicari: ' . bh_lang_name($p['lang']) . "\n"
            . "Kandidat video YouTube:\n" . implode("\n", $lines) . "\n\n"
            . 'Nilai tiap kandidat 1–10: seberapa besar kemungkinan video itu berisi banyak momen yang bisa dipotong jadi clip dengan gaya akun di atas '
            . '(topik cocok, format obrolan / talk yang kalimatnya kuat, bukan kompilasi / reupload / trailer / musik / berita singkat). '
            . 'Utamakan video ASLI dari channel pemilik acara / podcast. Beri nilai maks. 5 untuk video yang kelihatannya reupload / kompilasi '
            . 'potongan tokoh terkenal oleh channel lain (mis. "Jordan Peterson on …" atau "Carl Jung …" dari channel fan / motivasi), '
            . 'video AI voice-over, atau video belajar bahasa. '
            . 'Beri nilai 1 kalau bahasanya jelas bukan ' . bh_lang_name($p['lang']) . '. '
            . 'Kembalikan hanya kandidat dengan nilai 6 ke atas. why: 1 kalimat Bahasa Indonesia (maks. 90 karakter) kenapa cocok, sebut tema / momen spesifik yang kemungkinan ada.',
            ['type' => 'OBJECT', 'properties' => ['picks' => ['type' => 'ARRAY', 'items' => ['type' => 'OBJECT', 'properties' => [
                'i' => ['type' => 'INTEGER'], 'score' => ['type' => 'INTEGER'], 'why' => ['type' => 'STRING']], 'required' => ['i', 'score', 'why']]]],
             'required' => ['picks']], 0.3);
        if (!$r) {
            throw new RuntimeException('AI sedang sibuk, coba lagi sebentar.');
        }
        foreach ((array) $r['picks'] as $x) {
            $c = $cands[(int) ($x['i'] ?? -1)] ?? null;
            if ($c && (int) $x['score'] >= 6 && !isset($new[$c['id']])) {
                $new[$c['id']] = $c + ['score' => min(10, (int) $x['score']), 'why' => mb_substr(trim((string) $x['why']), 0, 140), 'at' => time()];
            }
        }
        usort($new, fn($a, $b) => $b['score'] <=> $a['score'] ?: $b['views'] <=> $a['views']);
        $new = array_slice($new, 0, 24);
        bh_fill_dates($new);
        // Tanggal baru ketahuan setelah dilengkapi: yang ternyata lebih tua dari batas umur profil dibuang
        $new = array_values(array_filter($new, fn($x) => !$minTs || !$x['ts'] || $x['ts'] >= $minTs));
        // Semua kandidat yang sudah dinilai dianggap sudah tampil: yang tidak lolos juga tidak diulang
        foreach ($cands as $c) {
            $st['seen'][$c['id']] = time();
        }
    }
    if (count($st['seen']) > 4000) {
        asort($st['seen']);
        $st['seen'] = array_slice($st['seen'], -3000, null, true);
    }
    $st['results'] = array_slice([...$new, ...$st['results']], 0, 240);
    // Bahan lama yang belum punya tanggal upload ikut dilengkapi (maks. 16 per pencarian)
    $miss = array_slice(array_filter($st['results'], fn($x) => empty($x['ts'])), 0, 16, true);
    if ($miss) {
        bh_fill_dates($miss);
        foreach ($miss as $k => $x) {
            $st['results'][$k]['ts'] = $x['ts'];
        }
    }
    $st['last'] = time();
    unset($chs);
    bh_state_save($pid, $st);
    return ['added' => count($new), 'checked' => count($cands)];
}

/** Data untuk halaman: profil + hasil (tandai yang sudah di-clip) + channel yang dipantau. */
function bh_view(string $pid): array
{
    $st = bh_state($pid);
    $clipped = bh_clipped_ids();
    // Batas umur profil berlaku juga untuk bahan lama (mis. setelah batasnya diperketat)
    $age = (int) (bh_profile($pid)['max_age'] ?? 0);
    $minTs = $age ? time() - $age * 86400 : 0;
    $res = [];
    foreach ($st['results'] as $r) {
        if (!isset($st['hidden'][$r['id']]) && !in_array($r['channel_id'], array_keys($st['blocked']), true) && (!$minTs || !$r['ts'] || $r['ts'] >= $minTs)) {
            $res[] = $r + ['clipped' => isset($clipped[$r['id']])];
        }
    }
    $chs = array_values(array_map(fn($c) => ['name' => $c['name'], 'handle' => $c['handle'] ?? '', 'cid' => $c['cid'] ?? '', 'why' => $c['why'] ?? '', 'ref' => !empty($c['ref'])],
        array_filter($st['plan']['channels'] ?? [], fn($c) => !empty($c['cid']) && !isset($st['blocked'][$c['cid']]))));
    return ['results' => $res, 'channels' => $chs, 'queries' => $st['plan']['queries'] ?? [], 'blocked' => $st['blocked'],
        'hidden' => count($st['hidden']), 'last' => $st['last']];
}

function bh_hide(string $pid, string $vid, bool $on): void
{
    $st = bh_state($pid);
    if ($on) {
        $st['hidden'][$vid] = time();
    } else {
        unset($st['hidden'][$vid]);
    }
    bh_state_save($pid, $st);
}

function bh_block(string $pid, string $cid, string $name, bool $on): void
{
    $st = bh_state($pid);
    if ($on) {
        $st['blocked'][$cid] = mb_substr($name, 0, 80);
    } else {
        unset($st['blocked'][$cid]);
    }
    bh_state_save($pid, $st);
}

function bh_mark_used(array $vids): void
{
    $u = bh_read('used');
    foreach ($vids as $v) {
        if (is_string($v) && preg_match('/^[A-Za-z0-9_-]{11}$/', $v)) {
            $u[$v] = time();
        }
    }
    bh_write('used', array_slice($u, -5000, null, true));
}

function bh_clear(string $pid): void
{
    $st = bh_state($pid);
    $st['results'] = [];
    bh_state_save($pid, $st);
}
