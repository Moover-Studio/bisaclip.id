<?php
// Brand kit: room per akun (mis. "Sinema Update") berisi template headline hook & logo dari tim desain, dipakai langsung
// di editor (panel Grafik → kategori nama akun, panel Media → Logo). Ekspor / impor file kit per akun supaya laptop tim lain
// memakai aset yang sama tanpa input ulang. brandkit.php = daftar akun, brandkit.php?kit=<id> = room akun.
// API: brandkit_api.php (data), api.php?action=overlay_upload (gambar). Penggambar template: kitCanvas() di assets/gfx.js.
require __DIR__ . '/config.php';
require_once __DIR__ . '/brandkit_lib.php';
require_local();
ensure_dirs();
$canEdit = brandkit_can_edit();   // laptop developer utama; laptop tim hanya melihat
$kitId = preg_match('/^[a-f0-9]{8}$/', (string) ($_GET['kit'] ?? '')) ? $_GET['kit'] : '';
$fonts = [];
foreach (SUB_FONT_LIST as $k => [$label, $cat]) {
    $fonts[] = ['k' => $k, 'label' => $label, 'cat' => $cat, 'family' => sub_font_family($k), 'w' => sub_font_weights($k), 'wf' => 'ClipW ' . $label];
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#0a0b0d">
<link rel="icon" type="image/png" href="assets/favicon-32.png">
<title>Brand kit · BisaClip</title>
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
<style>
<?php foreach (SUB_FONT_LIST as $k => $_): if ($k !== 'arial-black'): ?>
  @font-face { font-family: "<?= sub_font_family($k) ?>"; src: url("assets/fonts/<?= $k ?>.ttf") format("truetype"); font-display: swap; }
<?php endif; endforeach ?>
<?php foreach (SUB_FONT_LIST as $k => [$label]): foreach (sub_font_weights($k) as $w): ?>
  @font-face { font-family: "ClipW <?= $label ?>"; src: url("assets/fonts/<?= $k ?>-w<?= $w ?>.ttf") format("truetype"); font-weight: <?= $w ?>; font-display: swap; }
<?php endforeach; endforeach ?>
  .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; margin-top: 14px; }
  .grid.tpl { grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); }
  .kc { position: relative; display: flex; flex-direction: column; gap: 8px; padding: 8px; border: 1px solid var(--border); border-radius: 14px; background: var(--surface-2);
    cursor: pointer; text-align: left; font: inherit; color: inherit; transition: border-color .15s; }
  .kc:hover { border-color: var(--border-strong); }
  .kc .th { display: grid; place-items: center; aspect-ratio: 1; border-radius: 10px; overflow: hidden;
    background: repeating-conic-gradient(#2a2d33 0 25%, #1f2227 0 50%) 50% / 16px 16px; }
  .grid.tpl .kc .th { aspect-ratio: 9 / 16; background: linear-gradient(160deg, #3a4150, #1b1f26 60%, #101216); }
  .kc .th img, .kc .th canvas { max-width: 90%; max-height: 90%; object-fit: contain; }
  .grid.tpl .kc .th img, .grid.tpl .kc .th canvas { max-width: 100%; max-height: 100%; }
  .kc .nm { padding: 0 4px; font-size: 13.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .kc .sub { padding: 0 4px 2px; margin-top: -6px; font-size: 11.5px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .kc .del { position: absolute; top: 12px; right: 12px; width: 28px; height: 28px; display: grid; place-items: center; border: 0; border-radius: 8px;
    background: rgba(10, 12, 15, .75); color: #fff; cursor: pointer; opacity: 0; transition: opacity .15s; }
  .kc:hover .del, .kc .del:focus-visible { opacity: 1; }
  @media (hover: none) { .kc .del { opacity: 1; } }
  .kc .del:hover { background: #c53030; }
  .kc .del .i { width: 15px; height: 15px; }
  .kc.add { align-items: center; justify-content: center; min-height: 150px; border-style: dashed; color: var(--muted); gap: 6px; }
  .kc.add:hover { border-color: var(--accent); color: var(--text); }
  .kc.add .i { width: 22px; height: 22px; color: var(--accent-fg); }
  .kc.add b { color: var(--text); font-size: 13.5px; }
  .kc.add small { font-size: 11.5px; text-align: center; padding: 0 6px; line-height: 1.4; }
  /* Judul halaman (tanpa kartu) */
  .ph { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin: 6px 0 18px; }
  .ph h1 { display: inline; margin: 0; font-size: 24px; letter-spacing: -.01em; }
  .ph-sub { margin-left: 10px; font-size: 13px; color: var(--muted); }
  .ph-eye { display: block; margin-bottom: 2px; font-size: 11.5px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--accent-fg); }
  .ph-acts { display: flex; gap: 8px; align-items: center; }
  .ib { width: 36px; height: 36px; display: grid; place-items: center; border: 1px solid var(--border); border-radius: 10px; background: var(--surface); color: var(--text-2); cursor: pointer; }
  .ib:hover { border-color: var(--border-strong); color: var(--text); }
  .ib.danger:hover { border-color: rgba(255, 107, 107, .5); color: var(--err); }
  .ib .i { width: 16px; height: 16px; }
  /* Daftar akun */
  .accs { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px; }
  .acc { display: flex; flex-direction: column; color: inherit; text-decoration: none; overflow: hidden; padding: 0; transition: border-color .15s, transform .15s; }
  .acc:hover { border-color: var(--border-strong); transform: translateY(-2px); }
  .acc .cov { position: relative; display: grid; place-items: center; aspect-ratio: 4 / 3; padding: 14px; background: linear-gradient(160deg, #2c3240, #15181e 70%); }
  .acc .cov canvas { max-width: 100%; max-height: 100%; border-radius: 4px; }
  .acc .cov .nil { color: var(--muted); font-size: 12px; }
  .acc .meta { display: flex; align-items: center; gap: 10px; padding: 12px 14px; }
  .acc .av { flex: none; width: 34px; height: 34px; display: grid; place-items: center; border-radius: 9px; overflow: hidden; background: var(--surface-3); font-weight: 700; color: var(--text-2); }
  .acc .av img { width: 100%; height: 100%; object-fit: contain; padding: 3px; }
  .acc .tx { min-width: 0; display: flex; flex-direction: column; gap: 1px; }
  .acc .an { font-size: 14.5px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .acc .am { font-size: 12px; color: var(--muted); }
  .acc.new { align-items: center; justify-content: center; gap: 6px; min-height: 200px; border-style: dashed; background: transparent; color: var(--muted); font: inherit; font-size: 13.5px; cursor: pointer; }
  .acc.new:hover { border-color: var(--accent); color: var(--text); }
  .acc.new .i { width: 24px; height: 24px; color: var(--accent-fg); }
  .empty-acc { grid-column: 1 / -1; padding: 48px 20px; text-align: center; color: var(--muted); font-size: 13.5px; }
  /* Room */
  .opt-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 14px 16px; margin-bottom: 8px; }
  .opt-row b { display: block; font-size: 14px; }
  .opt-row small { font-size: 12px; color: var(--muted); }
  .opt-row.in-modal { margin: 14px 0 0; padding: 12px 14px; border: 1px solid var(--border); border-radius: 12px; background: var(--surface-2); }
  .opt-row.in-modal.off { opacity: .5; }
  .tgl { flex: none; width: 34px; height: 20px; border-radius: 999px; border: 0; padding: 2px; background: var(--surface-3); cursor: pointer; transition: background .15s; }
  .tgl i { display: block; width: 16px; height: 16px; border-radius: 50%; background: #fff; transition: transform .15s; }
  .tgl[aria-pressed="true"] { background: var(--accent); }
  .tgl[aria-pressed="true"] i { transform: translateX(14px); }
  .tgl:disabled { cursor: not-allowed; }
  .sec2 { margin-top: 22px; }
  .sec2 h2 { margin: 0 0 10px; font-size: 13px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--muted); }
  .sec2 .grid { margin-top: 0; }
  /* Modal buat brand kit */
  .nk .np-card { max-width: 520px; }
  .nk h3 { margin: 0 0 4px; font-size: 18px; }
  .nk .sub { margin: 0 0 6px; font-size: 13px; color: var(--muted); line-height: 1.5; }
  .nk .ups { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .up { position: relative; display: grid; place-items: center; gap: 6px; height: 190px; padding: 10px; border: 1.5px dashed var(--border-strong); border-radius: 14px;
    text-align: center; color: var(--muted); font-size: 12px; cursor: pointer; overflow: hidden; transition: border-color .15s, background .15s; }
  .up:hover, .up.over { border-color: var(--accent); background: var(--accent-soft); }
  .up .i { width: 24px; height: 24px; color: var(--accent-fg); }
  .up b { color: var(--text); font-size: 13px; }
  .up img { position: absolute; inset: 8px; width: calc(100% - 16px); height: calc(100% - 16px); object-fit: contain; }
  .up.has { border-style: solid; background: repeating-conic-gradient(#2a2d33 0 25%, #1f2227 0 50%) 50% / 14px 14px; }
  .up.has > :not(img):not(.x) { display: none; }
  .up .x { position: absolute; top: 6px; right: 6px; z-index: 1; width: 26px; height: 26px; display: none; place-items: center; border: 0; border-radius: 8px; background: rgba(10, 12, 15, .8); color: #fff; cursor: pointer; }
  .up.has .x { display: grid; }
  .up .x .i { width: 14px; height: 14px; color: #fff; }
  @media (max-width: 520px) { .nk .ups { grid-template-columns: 1fr; } }

  /* Editor item (layar penuh) */
  .ked { position: fixed; inset: 0; z-index: 60; display: grid; grid-template-columns: minmax(0, 1fr) 360px; background: rgba(5, 6, 8, .94); backdrop-filter: blur(6px); }
  .ked[hidden] { display: none; }
  .ked-stage { display: grid; place-items: center; min-height: 0; padding: 20px; overflow: hidden; }
  .stage { position: relative; height: min(calc(100vh - 80px), 860px); aspect-ratio: 9 / 16; border-radius: 14px; overflow: hidden; touch-action: none; user-select: none;
    box-shadow: 0 0 0 1px var(--border-strong), 0 20px 50px rgba(0, 0, 0, .5); }
  .stage canvas { position: absolute; inset: 0; width: 100%; height: 100%; }
  .stage .itembox { position: absolute; cursor: move; outline: 1px dashed rgba(255, 255, 255, .35); }
  .stage .slot { position: absolute; cursor: move; border: 2px dashed rgba(255, 255, 255, .7); border-radius: 4px; background: rgba(91, 155, 255, .08); }
  .stage .slot.on { border: 2px solid #5B9BFF; background: rgba(91, 155, 255, .14); }
  .stage .slot .tg { position: absolute; left: -2px; top: -22px; padding: 2px 7px; border-radius: 6px 6px 6px 0; background: #5B9BFF; color: #fff; font-size: 11px; font-weight: 700; white-space: nowrap; }
  .stage .slot:not(.on) .tg { background: rgba(20, 24, 30, .85); }
  .stage .slot .pd { position: absolute; top: 0; bottom: 0; border-left: 1px dotted rgba(255, 255, 255, .8); border-right: 1px dotted rgba(255, 255, 255, .8); pointer-events: none; }
  .stage .slot .rs { position: absolute; right: -7px; bottom: -7px; width: 14px; height: 14px; border-radius: 4px; background: #fff; border: 2px solid #5B9BFF; cursor: nwse-resize; }
  .stage-note { position: absolute; left: 50%; bottom: 10px; transform: translateX(-50%); padding: 4px 10px; border-radius: 999px; background: rgba(0, 0, 0, .6);
    font-size: 11.5px; color: #cfd5dc; white-space: nowrap; pointer-events: none; }
  .ked-side { display: flex; flex-direction: column; min-height: 0; background: var(--surface); border-left: 1px solid var(--border); }
  .ked-h { display: flex; align-items: center; gap: 10px; padding: 16px 18px; border-bottom: 1px solid var(--border); }
  .ked-h h3 { flex: 1; margin: 0; font-size: 16px; }
  .ked-b { flex: 1; min-height: 0; overflow-y: auto; padding: 4px 18px 18px; }
  .ked-f { display: flex; gap: 8px; justify-content: flex-end; padding: 14px 18px; border-top: 1px solid var(--border); }
  .f { margin-top: 14px; }
  .f > label, .f .l { display: flex; justify-content: space-between; align-items: center; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 6px; }
  .f .l small { font-weight: 500; }
  .f .input { width: 100%; padding: 8px 11px; font-size: 13.5px; }
  .f textarea.input { resize: vertical; min-height: 54px; line-height: 1.4; }
  .seg { display: flex; gap: 3px; padding: 3px; border: 1px solid var(--border); border-radius: 10px; background: var(--surface-2); }
  .seg button { flex: 1; padding: 6px 8px; border: 0; border-radius: 7px; background: transparent; color: var(--muted); font: inherit; font-size: 12.5px; cursor: pointer; white-space: nowrap; }
  .seg button:hover { color: var(--text); }
  .seg button.on { background: var(--accent-soft); color: var(--accent-fg); font-weight: 600; }
  .seg .i { width: 15px; height: 15px; vertical-align: -3px; }
  .rrow { display: flex; align-items: center; gap: 10px; }
  .rrow input[type=range] { flex: 1; }
  .rrow output { min-width: 42px; text-align: right; font-size: 12.5px; font-variant-numeric: tabular-nums; color: var(--text-2); }
  .two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .colr { display: flex; align-items: center; gap: 8px; padding: 4px 8px 4px 4px; border: 1px solid var(--border); border-radius: 10px; background: var(--surface-2); }
  .colr input[type=color] { width: 28px; height: 28px; padding: 0; border: 0; border-radius: 7px; background: none; cursor: pointer; }
  .colr input[type=text] { flex: 1; min-width: 0; border: 0; background: none; color: var(--text); font: inherit; font-size: 12.5px; font-family: ui-monospace, monospace; outline: none; }
  .chk { display: flex; align-items: center; gap: 8px; margin-top: 10px; font-size: 13px; color: var(--text-2); cursor: pointer; }
  .slot-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
  .slot-tabs button { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid var(--border); border-radius: 999px; background: var(--surface-2);
    color: var(--text-2); font: inherit; font-size: 12.5px; cursor: pointer; }
  .slot-tabs button.on { border-color: #5B9BFF; background: var(--accent-soft); color: var(--accent-fg); font-weight: 600; }
  .slot-tabs .i { width: 13px; height: 13px; }
  .hr { height: 1px; margin: 18px 0 4px; background: var(--border); }
  .gt { font-size: 13px; font-weight: 700; margin-top: 16px; }
  .hint { margin-top: 6px; font-size: 11.5px; color: var(--muted); line-height: 1.5; }
  .pos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px; }
  .pos button { padding: 7px 4px; border: 1px solid var(--border); border-radius: 8px; background: var(--surface-2); color: var(--text-2); font: inherit; font-size: 11.5px; cursor: pointer; }
  .pos button:hover { border-color: var(--accent); color: var(--text); }
  select.input { appearance: none; cursor: pointer; }
  @media (max-width: 860px) {
    .ked { grid-template-columns: 1fr; grid-template-rows: minmax(0, 55vh) minmax(0, 1fr); }
    .stage { height: calc(55vh - 30px); }
    .ked-side { border-left: 0; border-top: 1px solid var(--border); }
  }
</style>
</head>
<body>
<div class="wrap narrow">
  <header class="topbar">
    <a class="back" href="<?= $kitId ? 'brandkit.php' : 'index.php' ?>" title="Kembali" aria-label="Kembali"><?= icon('arrow-left') ?></a>
    <a class="brand" href="index.php"><img src="assets/logo-96.png" alt=""><span><b>Bisa</b>Clip</span></a>
  </header>

<?php if (!$kitId): ?>
  <div class="ph">
    <div><h1>Brand kit</h1><span class="ph-sub" id="kit-count"></span></div>
    <div class="ph-acts">
      <button class="btn ghost sm" id="imp" title="Impor file kit (.zip)"><?= icon('upload') ?> Impor</button>
<?php if ($canEdit): ?>
      <button class="btn primary sm" id="new-kit"><?= icon('plus') ?> Buat brand kit</button>
<?php endif ?>
    </div>
  </div>
  <div class="accs" id="accs"></div>
<?php else: ?>
  <div class="ph">
    <div><span class="ph-eye">Brand kit</span><h1 id="kit-name"></h1></div>
<?php if ($canEdit): ?>
    <div class="ph-acts">
      <button class="ib" id="kit-ren" title="Ganti nama"><?= icon('pencil') ?></button>
      <button class="ib" id="kit-exp" title="Ekspor file kit (.zip)"><?= icon('download') ?></button>
      <button class="ib danger" id="kit-del" title="Hapus brand kit"><?= icon('trash') ?></button>
    </div>
<?php endif ?>
  </div>
<?php if ($canEdit): ?>
  <div class="card opt-row">
    <div><b>Logo di atas template</b><small>Logo kecil di kiri atas tiap design headline</small></div>
    <button type="button" class="tgl" id="kit-logo-on" aria-pressed="false" aria-label="Pasang logo di atas template"><i></i></button>
  </div>
<?php endif ?>

  <section class="sec2">
    <h2>Design headline</h2>
    <div class="grid tpl" id="tpls"></div>
  </section>
  <section class="sec2">
    <h2>Logo</h2>
    <div class="grid" id="logos"></div>
  </section>
<?php endif ?>
</div>

<div class="np-modal nk" id="nk" hidden>
  <form class="np-card" id="nk-form" autocomplete="off">
    <h3>Buat brand kit</h3>
    <p class="sub">Satu brand kit untuk satu akun.</p>
    <div class="f"><label for="nk-name">Nama akun</label><input class="input" id="nk-name" maxlength="50" placeholder="mis. Sinema Update"></div>
    <div class="ups f">
      <div><div class="l">Design headline</div><label class="up" id="up-h"><?= icon('upload') ?><b>Pilih PNG design</b><span>Grafik headline hook, 1080×1920</span>
        <button type="button" class="x" data-clear="h" title="Hapus"><?= icon('x') ?></button><input type="file" accept="image/png,image/jpeg,image/webp" hidden></label></div>
      <div><div class="l">Logo</div><label class="up" id="up-l"><?= icon('upload') ?><b>Pilih logo</b><span>PNG transparan, atau JPG berlatar polos</span>
        <button type="button" class="x" data-clear="l" title="Hapus"><?= icon('x') ?></button><input type="file" accept="image/png,image/jpeg,image/webp" hidden></label></div>
    </div>
    <div class="opt-row in-modal" id="nk-logo-row">
      <div><b>Pasang logo di atas template</b><small>Logo kecil di kiri atas design headline</small></div>
      <button type="button" class="tgl" id="nk-logo-on" aria-pressed="false" aria-label="Pasang logo di atas template" disabled><i></i></button>
    </div>
    <div class="np-foot"><button type="button" class="btn ghost" id="nk-cancel">Batal</button><button type="submit" class="btn primary" id="nk-ok"><?= icon('check') ?> Buat</button></div>
  </form>
</div>
<input type="file" id="imp-file" accept=".zip,application/zip" hidden>

<div class="ked" id="ked" hidden>
  <div class="ked-stage"><div class="stage" id="stage"><canvas id="cv"></canvas><div id="boxes"></div><div class="stage-note" id="stage-note"></div></div></div>
  <aside class="ked-side">
    <div class="ked-h"><h3 id="ked-t">Template</h3><button class="btn sm" id="ked-x" title="Tutup"><?= icon('x') ?></button></div>
    <div class="ked-b" id="ked-b"></div>
    <div class="ked-f"><button class="btn" id="ked-cancel">Batal</button><button class="btn primary" id="ked-save"><?= icon('check') ?> Simpan</button></div>
  </aside>
</div>
<input type="file" id="img-file" accept="image/png,image/jpeg,image/webp" hidden>

<script src="assets/common.js?v=<?= filemtime(__DIR__ . '/assets/common.js') ?>"></script>
<script>const FONTS = <?= json_encode($fonts, JSON_UNESCAPED_UNICODE) ?>;</script>
<?= brandkit_script() ?>
<script src="assets/gfx.js?v=<?= filemtime(__DIR__ . '/assets/gfx.js') ?>"></script>
<script>
const BK = 'brandkit_api.php';
const KIT_ID = <?= json_encode($kitId) ?>;
const CAN_EDIT = <?= json_encode($canEdit) ?>;   // false = laptop tim: daftar baca saja
const WEIGHTS = { 400: 'Regular', 500: 'Medium', 600: 'Semi Bold', 700: 'Bold', 800: 'Extra Bold', 900: 'Black' };
const DEMO = { text: 'Headline hook kamu di sini, *kata penting* bisa disorot', label: 'Judul Film' };
async function bk(action, body, q = '') {
  const res = await fetch(`${BK}?action=${action}${q}`, body instanceof FormData ? { method: 'POST', body }
    : body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : {});
  const d = await res.json().catch(() => ({ error: 'Respons server tidak valid.' }));
  if (!res.ok || d.error) throw new Error(d.error || 'Terjadi kesalahan.');
  if (d.items) Object.assign(KIT, { items: d.items, kits: d.kits, kits_all: d.kits_all });
  return d;
}
const kitOf = id => KIT.kits.find(k => k.id === id);
const live = (kind, kit = KIT_ID) => KIT.items.filter(it => it.kind === kind && !it.deleted && it.kit === kit);
const sampleOf = K => ({ text: K.slots?.find(s => s.src === 'text')?.sample || DEMO.text, label: K.slots?.find(s => s.src === 'label')?.sample || DEMO.label });
const preview = async (K, sel, crop) => { try { const c = await kitCanvas({ ...sampleOf(K) }, 0.4, K); document.querySelector(sel)?.replaceChildren(crop ? kitCrop(c) : c); } catch {} };

/* ---------- Daftar akun ---------- */
function paintAccounts() {
  $('kit-count').textContent = KIT.kits.length ? `${KIT.kits.length} akun` : '';
  $('accs').innerHTML = KIT.kits.map(k => {
    const t = live('headline', k.id), l = live('logo', k.id);
    return `<a class="card acc" href="?kit=${k.id}"><div class="cov" data-cov="${k.id}">${t.length ? '' : '<span class="nil">Belum ada design</span>'}</div>
      <div class="meta"><span class="av">${l.length ? `<img src="previews/overlays/${l[0].file}" alt="">` : esc(k.name.slice(0, 1).toUpperCase())}</span>
        <span class="tx"><span class="an">${esc(k.name)}</span><span class="am">${t.length} design · ${l.length} logo</span></span></div></a>`;
  }).join('') + (CAN_EDIT ? `<button class="card acc new" type="button" data-open-new>${ic('plus')}Buat brand kit</button>`
    : KIT.kits.length ? '' : '<div class="empty-acc">Belum ada brand kit.</div>');
  // Sampul: design headline pertama (bagian transparan dipotong); logo tampil di pojok kiri atas sampul
  KIT.kits.forEach(async k => {
    const t = live('headline', k.id)[0];
    if (!t) return;
    try { document.querySelector(`[data-cov="${k.id}"]`)?.prepend(kitCrop(await kitCanvas({ ...sampleOf(t), thumb: true }, 0.4, t))); } catch {}
  });
}

/* ---------- Room akun ---------- */
function paint() {
  if (!KIT_ID) return paintAccounts();
  const k = kitOf(KIT_ID);
  if (!k) { location.href = 'brandkit.php'; return; }
  $('kit-name').textContent = k.name;
  if (CAN_EDIT) {
    const has = live('logo').length;
    $('kit-logo-on').setAttribute('aria-pressed', String(!!k.logo_on));
    $('kit-logo-on').disabled = !has;
    $('kit-logo-on').title = has ? '' : 'Tambah logo dulu';
  }
  document.title = `${k.name} · Brand kit · BisaClip`;
  const tpls = live('headline'), logos = live('logo');
  // Laptop tim: kartu tanpa tombol edit / hapus / tambah
  const ed = id => CAN_EDIT ? ` data-edit="${id}" role="button" tabindex="0"` : ' style="cursor:default"';
  const none = t => CAN_EDIT ? '' : `<div class="hint" style="margin:0">${t}</div>`;
  $('tpls').innerHTML = (tpls.map(K => `<div class="kc"${ed(K.id)}><div class="th" data-prev="${K.id}"></div>
      <div class="nm">${esc(K.name)}</div><div class="sub">${K.slots.map(s => esc(s.name)).join(' + ')} · ${K.show === 'hook' ? 'detik awal' : 'sepanjang clip'}</div>
      ${CAN_EDIT ? `<button class="del" data-del="${K.id}" title="Hapus design">${ic('trash')}</button>` : ''}</div>`).join('') || none('Belum ada design headline.'))
    + (CAN_EDIT ? `<button class="kc add" data-new="headline">${ic('plus')}<b>Tambah design</b></button>` : '');
  $('logos').innerHTML = (logos.map(L => `<div class="kc"${ed(L.id)}><div class="th"><img src="previews/overlays/${L.file}" alt=""></div>
      <div class="nm">${esc(L.name)}</div>${CAN_EDIT ? `<button class="del" data-del="${L.id}" title="Hapus logo">${ic('trash')}</button>` : ''}</div>`).join('') || none('Belum ada logo.'))
    + (CAN_EDIT ? `<button class="kc add" data-new="logo">${ic('plus')}<b>Tambah logo</b></button>` : '');
  tpls.forEach(K => preview(K, `[data-prev="${K.id}"]`));
}

document.addEventListener('click', async e => {
  const del = e.target.closest('[data-del]');
  if (del) {
    e.stopPropagation();
    const it = KIT.items.find(x => x.id === del.dataset.del);
    if (!await bcConfirm({ title: `Hapus ${it.kind === 'logo' ? 'logo' : 'design'} "${it.name}"?`,
      text: it.kind === 'logo' ? 'Logo yang sudah terpasang di clip tidak ikut terhapus.' : 'Grafik yang sudah terpasang di clip tetap ada dan masih bisa diedit.' })) return;
    try { await bk('delete', { id: it.id }); paint(); toast('Dihapus.'); } catch (err) { toast(err.message); }
    return;
  }
  if (e.target.closest('[data-open-new]')) return openNew();
  const nw = e.target.closest('[data-new]');
  if (nw) { pendingKind = nw.dataset.new; $('img-file').value = ''; $('img-file').click(); return; }
  const ed = e.target.closest('[data-edit]');
  if (ed) openEditor(structuredClone(KIT.items.find(x => x.id === ed.dataset.edit)));
});
document.addEventListener('keydown', e => { if ((e.key === 'Enter' || e.key === ' ') && e.target.matches?.('.kc[data-edit]')) { e.preventDefault(); e.target.click(); } });

/* ---------- Unggah gambar ---------- */
let pendingKind = 'headline';
async function uploadImage(blob, name) {
  const fd = new FormData();
  fd.append('file', blob, name);
  const res = await fetch('api.php?action=overlay_upload', { method: 'POST', body: fd });
  const d = await res.json().catch(() => ({ error: 'Respons server tidak valid.' }));
  if (!res.ok || d.error) throw new Error(d.error || 'Gambar gagal diunggah.');
  return d;
}
const imgOk = f => {
  if (!/^image\/(png|jpeg|webp)$/.test(f.type)) { toast('Format gambar harus PNG, JPG, atau WEBP.'); return false; }
  if (f.size > 20 * 1048576) { toast('Ukuran gambar maksimal 20 MB.'); return false; }
  return true;
};
// Item baru dari gambar yang sudah diunggah: design = 1 kotak headline bawaan, logo = pojok kiri atas (latar polos langsung dihapus)
async function newItem(kind, f, d, kit) {
  const name = kind === 'logo' ? 'Logo' : 'Headline';
  const it = { kit, kind, name, file: d.file, iw: d.w, ih: d.h };
  if (kind === 'logo') {
    Object.assign(it, { opacity: 100, place: { x: 0.5, y: 0.5, w: 0.24 }, _key: !(await hasAlpha(f)) });
    logoPos(it, 'tl');
  } else {
    const full = Math.abs(d.w / d.h - 9 / 16) < 0.03;
    Object.assign(it, { show: 'all', place: full ? { x: 0.5, y: 0.5, w: 1 } : { x: 0.5, y: 0.72, w: 0.9 },
      slots: [newSlot('text', full ? { x: 0.06, y: 0.7, w: 0.88, h: 0.14 } : { x: 0.08, y: 0.25, w: 0.84, h: 0.5 })] });
  }
  return it;
}
$('img-file').addEventListener('change', async () => {
  const f = $('img-file').files[0];
  if (!f || !imgOk(f)) return;
  toast('Mengunggah gambar…');
  try { openEditor(await newItem(pendingKind, f, await uploadImage(f, f.name), KIT_ID)); } catch (err) { toast(err.message); }
});

/* ---------- Modal buat brand kit: nama akun, design headline, logo ---------- */
const nkFiles = { h: null, l: null };
function openNew() {
  nkFiles.h = nkFiles.l = null;
  $('nk-name').value = '';
  ['h', 'l'].forEach(setUp);
  $('nk').hidden = false;
  requestAnimationFrame(() => $('nk').classList.add('show'));
  setTimeout(() => $('nk-name').focus(), 40);
}
function closeNew() { $('nk').classList.remove('show'); setTimeout(() => { $('nk').hidden = true; }, 200); }
function setUp(k) {
  if (k === 'l') {
    // Logo di atas template hanya bisa aktif kalau logo dipilih
    const t = $('nk-logo-on');
    t.disabled = !nkFiles.l;
    if (!nkFiles.l) t.setAttribute('aria-pressed', 'false');
    $('nk-logo-row').classList.toggle('off', !nkFiles.l);
  }
  const box = $('up-' + k), f = nkFiles[k];
  box.querySelector('img')?.remove();
  box.classList.toggle('has', !!f);
  if (f) { const im = new Image(); im.src = URL.createObjectURL(f); box.prepend(im); }
}
['h', 'l'].forEach(k => {
  const box = $('up-' + k), inp = box.querySelector('input');
  inp.addEventListener('change', () => { const f = inp.files[0]; if (f && imgOk(f)) { nkFiles[k] = f; setUp(k); } inp.value = ''; });
  ['dragenter', 'dragover'].forEach(ev => box.addEventListener(ev, e => { e.preventDefault(); box.classList.add('over'); }));
  ['dragleave', 'drop'].forEach(ev => box.addEventListener(ev, e => { e.preventDefault(); box.classList.remove('over'); }));
  box.addEventListener('drop', e => { const f = e.dataTransfer.files[0]; if (f && imgOk(f)) { nkFiles[k] = f; setUp(k); } });
});
$('nk').addEventListener('click', e => {
  const x = e.target.closest('[data-clear]');
  if (x) { e.preventDefault(); nkFiles[x.dataset.clear] = null; setUp(x.dataset.clear); return; }
  if (e.target === $('nk')) closeNew();
});
$('nk-cancel').onclick = closeNew;
$('nk-logo-on').onclick = () => { const t = $('nk-logo-on'); t.setAttribute('aria-pressed', String(t.getAttribute('aria-pressed') !== 'true')); };
document.addEventListener('keydown', e => { if (e.key === 'Escape' && !$('nk').hidden && !document.querySelector('.bc-dlg')) closeNew(); });
$('nk-form').addEventListener('submit', async e => {
  e.preventDefault();
  const name = $('nk-name').value.trim();
  if (!name) return $('nk-name').focus();
  const b = $('nk-ok');
  b.disabled = true;
  try {
    const { kit } = await bk('kit_create', { name, logo_on: !!nkFiles.l && $('nk-logo-on').getAttribute('aria-pressed') === 'true', logo_pos: 'tl' });
    let editId = '';
    if (nkFiles.h) {
      toast('Mengunggah design headline…');
      const it = await newItem('headline', nkFiles.h, await uploadImage(nkFiles.h, nkFiles.h.name), kit.id);
      editId = (await bk('save', { item: it })).item.id;
    }
    if (nkFiles.l) {
      toast('Mengunggah logo…');
      const it = await newItem('logo', nkFiles.l, await uploadImage(nkFiles.l, nkFiles.l.name), kit.id);
      await saveLogo(it);
    }
    // Design headline baru langsung dibuka untuk menandai kotak teksnya
    location.href = `?kit=${kit.id}${editId ? '&edit=' + editId : ''}`;
  } catch (err) { toast(err.message); b.disabled = false; }
});

function newSlot(src, box) {
  return { src, name: src === 'text' ? 'Headline' : 'Judul film', ...box, font: src === 'text' ? 'montserrat' : 'poppins', weight: src === 'text' ? '800' : '500',
    size: src === 'text' ? 70 : 44, lh: 1.15, color: '#FFFFFF', hc: '#FFD43B', align: 'left', valign: src === 'text' ? 'middle' : 'top', upper: false, shadow: false, sample: '' };
}
async function hasAlpha(file) {
  if (file.type === 'image/jpeg') return false;
  const im = await loadImg(URL.createObjectURL(file));
  const c = document.createElement('canvas'), w = Math.min(400, im.naturalWidth), h = Math.round(im.naturalHeight * w / im.naturalWidth);
  c.width = w; c.height = h;
  const g = c.getContext('2d'); g.drawImage(im, 0, 0, w, h);
  const d = g.getImageData(0, 0, w, h).data;
  for (let i = 3; i < d.length; i += 4) if (d[i] < 250) return true;
  return false;
}
const loadImg = src => new Promise((res, rej) => { const im = new Image(); im.onload = () => res(im); im.onerror = () => rej(new Error('Gambar tidak bisa dibuka.')); im.src = src; });

/* ---------- Hapus latar logo (flood fill dari tepi) & rapikan tepi transparan ---------- */
let keyCache = null;
async function keyedLogo(it) {
  const sig = it.file + '|' + (it._key ? it._tol ?? 28 : 'off');
  if (keyCache?.sig === sig) return keyCache.c;
  const im = await loadImg('previews/overlays/' + it.file);
  const W = im.naturalWidth, H = im.naturalHeight, c = document.createElement('canvas');
  c.width = W; c.height = H;
  const g = c.getContext('2d', { willReadFrequently: true });
  g.drawImage(im, 0, 0);
  const img = g.getImageData(0, 0, W, H), d = img.data;
  if (it._key) {
    // Warna latar = rata-rata 4 pojok; piksel mirip yang tersambung ke tepi dibuat transparan, pinggirannya dihaluskan
    const px = (x, y) => (y * W + x) * 4, cs = [px(0, 0), px(W - 1, 0), px(0, H - 1), px(W - 1, H - 1)];
    const key = [0, 1, 2].map(k => cs.reduce((a, i) => a + d[i + k], 0) / 4);
    const tol = (it._tol ?? 28) * 4.4, soft = 40;
    const dist = i => Math.hypot(d[i] - key[0], d[i + 1] - key[1], d[i + 2] - key[2]);
    const seen = new Uint8Array(W * H), stack = [];
    for (let x = 0; x < W; x++) stack.push(x, (H - 1) * W + x);
    for (let y = 0; y < H; y++) stack.push(y * W, y * W + W - 1);
    while (stack.length) {
      const p = stack.pop();
      if (seen[p]) continue;
      seen[p] = 1;
      const i = p * 4, dd = dist(i);
      if (dd > tol + soft) continue;
      d[i + 3] = dd <= tol ? 0 : Math.min(d[i + 3], Math.round((dd - tol) / soft * 255));
      if (dd > tol) continue;
      const x = p % W;
      if (x > 0) stack.push(p - 1);
      if (x < W - 1) stack.push(p + 1);
      if (p >= W) stack.push(p - W);
      if (p < W * (H - 1)) stack.push(p + W);
    }
    g.putImageData(img, 0, 0);
  }
  // Potong tepi yang sepenuhnya transparan supaya posisi logo pas
  let x0 = W, y0 = H, x1 = -1, y1 = -1;
  for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) if (d[(y * W + x) * 4 + 3] > 8) { if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y; }
  let out = c;
  if (x1 >= 0 && (x0 > 0 || y0 > 0 || x1 < W - 1 || y1 < H - 1)) {
    out = document.createElement('canvas');
    out.width = x1 - x0 + 1; out.height = y1 - y0 + 1;
    out.getContext('2d').drawImage(c, x0, y0, out.width, out.height, 0, 0, out.width, out.height);
  }
  out._changed = out !== c || !!it._key;
  keyCache = { sig, c: out };
  return out;
}

/* ---------- Editor item ---------- */
let cur = null, slotI = 0, drawGen = 0;
const isLogo = () => cur.kind === 'logo';
async function openEditor(it) {
  cur = it; slotI = 0; keyCache = null;
  if (isLogo() && it._key == null) it._key = false;
  $('ked-t').textContent = it.id ? (isLogo() ? 'Edit logo' : 'Edit template') : (isLogo() ? 'Logo baru' : 'Template baru');
  $('ked').hidden = false;
  document.body.style.overflow = 'hidden';
  if (isLogo()) { await syncLogoSize(); if (!it.id) logoPos(it, 'tl'); }
  side();
  draw();
}
function closeEditor() { $('ked').hidden = true; document.body.style.overflow = ''; cur = null; }
$('ked-x').onclick = $('ked-cancel').onclick = closeEditor;
document.addEventListener('keydown', e => { if (e.key === 'Escape' && cur && !document.querySelector('.bc-dlg')) closeEditor(); });

// Ukuran logo setelah latar dihapus / tepi dipotong: rasio tinggi ikut gambar hasil
async function syncLogoSize() {
  const c = await keyedLogo(cur);
  cur._w = c.width; cur._h = c.height;
}
const itemH = () => (isLogo() ? (cur._h || cur.ih) / (cur._w || cur.iw) : cur.ih / cur.iw) * cur.place.w * 1080;  // tinggi tampil, px video
function logoPos(it, where) {
  const w = it.place.w * 1080, h = w * (it._h || it.ih) / (it._w || it.iw), m = 48, top = 110, bottom = 300;
  it.place.x = +((where[1] === 'l' ? m + w / 2 : where[1] === 'r' ? 1080 - m - w / 2 : 540) / 1080).toFixed(4);
  it.place.y = +((where[0] === 't' ? top + h / 2 : where[0] === 'b' ? 1920 - bottom - h / 2 : 960) / 1920).toFixed(4);
}

const rng = (k, v, lo, hi, st, fmt) => `<div class="rrow"><input type="range" data-r="${k}" min="${lo}" max="${hi}" step="${st}" value="${v}"><output>${fmt(v)}</output></div>`;
const colr = (k, v) => `<div class="colr"><input type="color" data-c="${k}" value="${v.toLowerCase()}"><input type="text" data-ch="${k}" value="${v}" maxlength="7" spellcheck="false"></div>`;
const seg = (k, v, opts) => `<div class="seg" data-seg="${k}">${opts.map(([val, t]) => `<button type="button" data-v="${val}" class="${String(v) === String(val) ? 'on' : ''}">${t}</button>`).join('')}</div>`;
function fontOptions(sel) {
  return `<option value="" ${!sel ? 'selected' : ''}>Montserrat (bawaan)</option>`
    + FONTS.filter(f => f.k !== 'arial-black').map(f => `<option value="${f.k}" ${sel === f.k ? 'selected' : ''}>${esc(f.label)}</option>`).join('');
}
function weightOptions(s) {
  const F = FONTS.find(f => f.k === s.font), ws = F ? F.w : [400, 500, 600, 700, 800, 900];
  return `<option value="">Bawaan</option>` + ws.map(w => `<option value="${w}" ${s.weight === String(w) ? 'selected' : ''}>${WEIGHTS[w]}</option>`).join('');
}
function side() {
  const it = cur;
  let h = `<div class="f"><label>Nama</label><input class="input" data-f="name" value="${esc(it.name)}" maxlength="60"></div>`;
  if (isLogo()) {
    h += `<label class="chk"><input type="checkbox" data-key ${it._key ? 'checked' : ''}> Hapus latar warna polos</label>
      ${it._key ? `<div class="f"><div class="l">Toleransi warna latar</div>${rng('tol', it._tol ?? 28, 4, 80, 1, v => v)}</div>
        <div class="hint">Warna latar diambil dari pojok gambar. Naikkan kalau masih ada sisa latar, turunkan kalau bagian logo ikut hilang.</div>` : ''}
      <div class="f"><div class="l">Posisi cepat</div><div class="pos">${[['tl', 'Kiri atas'], ['tc', 'Tengah atas'], ['tr', 'Kanan atas'], ['bl', 'Kiri bawah'], ['bc', 'Tengah bawah'], ['br', 'Kanan bawah']]
        .map(([k, t]) => `<button type="button" data-pos="${k}">${t}</button>`).join('')}</div><div class="hint">Atau geser logonya langsung di pratinjau.</div></div>
      <div class="f"><div class="l">Ukuran</div>${rng('pw', Math.round(it.place.w * 100), 5, 80, 1, v => v + '%')}</div>
      <div class="f"><div class="l">Opacity</div>${rng('op', it.opacity ?? 100, 10, 100, 1, v => v + '%')}</div>`;
  } else {
    const s = it.slots[slotI], hasLabel = it.slots.some(x => x.src === 'label');
    h += `<div class="f"><div class="l">Tampil di clip</div>${seg('show', it.show, [['all', 'Sepanjang clip'], ['hook', 'Detik awal saja']])}</div>
      <div class="f"><div class="l">Ukuran di video <small>geser gambarnya di pratinjau untuk memindah</small></div>${rng('pw', Math.round(it.place.w * 100), 20, 100, 1, v => v + '%')}</div>
      ${Math.abs(it.iw / it.ih - 9 / 16) < 0.03 ? `<button class="btn sm" type="button" data-full style="margin-top:8px">${ic('maximize')} Penuh layar</button>` : ''}
      <div class="hr"></div>
      <div class="gt">Kotak teks</div>
      <div class="hint" style="margin-bottom:10px">Geser & tarik pojok kotak di pratinjau sampai pas dengan area teks di desain.</div>
      <div class="slot-tabs">${it.slots.map((x, i) => `<button type="button" data-slot="${i}" class="${i === slotI ? 'on' : ''}">${esc(x.name)}</button>`).join('')}
        ${hasLabel ? '' : `<button type="button" data-add-label>${ic('plus')} Teks tambahan</button>`}</div>
      <div class="f"><div class="l">Nama kotak <small>${s.src === 'text' ? 'diisi hook / judul clip' : 'diisi manual di editor, mis. judul film'}</small></div><input class="input" data-s="name" value="${esc(s.name)}" maxlength="30"></div>
      <div class="f"><div class="l">${s.src === 'text' ? 'Contoh teks (pratinjau)' : 'Teks bawaan'}</div><textarea class="input" data-s="sample" rows="2" maxlength="200" placeholder="${s.src === 'text' ? esc(DEMO.text) : 'mis. Agak Laen 2'}">${esc(s.sample)}</textarea>
        ${s.src === 'text' ? '<div class="hint">Apit kata dengan *bintang* untuk warna sorotan.</div>' : '<div class="hint">Bisa diganti per clip di editor.</div>'}</div>
      <div class="f"><div class="l">Font</div><select class="input" data-s="font">${fontOptions(s.font)}</select></div>
      <div class="two"><div class="f"><div class="l">Ketebalan</div><select class="input" data-s="weight">${weightOptions(s)}</select></div>
        <div class="f"><div class="l">Warna</div>${colr('color', s.color)}</div></div>
      <div class="f"><div class="l">Ukuran huruf maks. <small>mengecil otomatis kalau tidak muat</small></div>${rng('size', s.size, 12, 300, 1, v => v)}</div>
      <div class="f"><div class="l">Jarak baris</div>${rng('lh', s.lh, 0.8, 2, 0.05, v => (+v).toFixed(2))}</div>
      <div class="f"><div class="l">Padding kiri & kanan <small>jarak teks dari tepi kotak</small></div>${rng('pad', s.pad || 0, 0, 200, 1, v => v + ' px')}</div>
      <div class="f"><div class="l">Rata teks</div>${seg('align', s.align, [['left', ic('align-left')], ['center', ic('align-center')], ['right', ic('align-right')]])}</div>
      <div class="f"><div class="l">Posisi vertikal di kotak</div>${seg('valign', s.valign, [['top', 'Atas'], ['middle', 'Tengah'], ['bottom', 'Bawah']])}</div>
      ${s.src === 'text' ? `<div class="f"><div class="l">Warna sorotan *kata*</div>${colr('hc', s.hc)}</div>` : ''}
      <label class="chk"><input type="checkbox" data-sb="upper" ${s.upper ? 'checked' : ''}> HURUF BESAR semua</label>
      <label class="chk"><input type="checkbox" data-sb="shadow" ${s.shadow ? 'checked' : ''}> Bayangan teks</label>
      ${s.src === 'label' ? `<button class="btn sm danger" type="button" data-rm-label style="margin-top:14px">${ic('trash')} Hapus kotak ini</button>` : ''}`;
  }
  $('ked-b').innerHTML = h;
  $('stage-note').textContent = isLogo() ? 'Geser logo untuk mengatur posisi' : 'Geser gambar / kotak teks · tarik pojok kotak untuk ubah ukuran';
}

$('ked-b').addEventListener('input', async e => {
  const t = e.target, s = cur.slots?.[slotI];
  if (t.dataset.f) cur[t.dataset.f] = t.value;
  else if (t.dataset.s && t.tagName !== 'SELECT') { s[t.dataset.s] = t.value; if (t.dataset.s === 'name') document.querySelector(`[data-slot="${slotI}"]`).textContent = t.value || '…'; }
  else if (t.dataset.r) {
    const v = +t.value;
    t.nextElementSibling.textContent = { pw: v + '%', op: v + '%', lh: v.toFixed(2), pad: v + ' px' }[t.dataset.r] ?? v;
    if (t.dataset.r === 'pw') {
      // Ukuran berubah dari titik tengah; logo menempel ke pojok terdekat
      const old = cur.place.w;
      cur.place.w = v / 100;
      if (isLogo()) { const nx = cur.place.x < 0.4 ? 'l' : cur.place.x > 0.6 ? 'r' : 'c', ny = cur.place.y < 0.4 ? 't' : cur.place.y > 0.6 ? 'b' : 'c'; if (nx !== 'c' || ny !== 'c') logoPos(cur, ny + nx); }
      else if (old === 1 && v < 100) cur.place.y = Math.min(cur.place.y, 0.9);
    } else if (t.dataset.r === 'op') cur.opacity = v;
    else if (t.dataset.r === 'tol') { cur._tol = v; await syncLogoSize(); }
    else s[t.dataset.r] = v;
  } else if (t.dataset.c || t.dataset.ch) {
    const k = t.dataset.c || t.dataset.ch, v = t.dataset.c ? t.value.toUpperCase() : ('#' + t.value.replace(/[^0-9a-f]/gi, '')).toUpperCase();
    if (!/^#[0-9A-F]{6}$/.test(v)) return;
    s[k] = v;
    const box = t.closest('.colr'); box.querySelector('[data-c]').value = v.toLowerCase(); if (t.dataset.c) box.querySelector('[data-ch]').value = v;
  }
  draw();
});
$('ked-b').addEventListener('change', async e => {
  const t = e.target, s = cur.slots?.[slotI];
  if (t.matches('select[data-s]')) {
    s[t.dataset.s] = t.value;
    if (t.dataset.s === 'font') { const F = FONTS.find(f => f.k === t.value); if (!F || !F.w.includes(+s.weight)) s.weight = ''; side(); }
  } else if (t.dataset.sb) s[t.dataset.sb] = t.checked;
  else if (t.matches('[data-key]')) { cur._key = t.checked; await syncLogoSize(); if (!cur.id) logoPos(cur, 'tl'); side(); }
  draw();
});
$('ked-b').addEventListener('click', e => {
  const b = e.target.closest('button');
  if (!b) return;
  if (b.closest('[data-seg]')) {
    const k = b.closest('[data-seg]').dataset.seg;
    if (k === 'show') cur.show = b.dataset.v; else cur.slots[slotI][k] = b.dataset.v;
    b.parentElement.querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b));
  } else if (b.dataset.slot != null) { slotI = +b.dataset.slot; side(); }
  else if (b.matches('[data-add-label]')) {
    const m = cur.slots[0];
    cur.slots.push(newSlot('label', { x: m.x, y: Math.min(0.9, m.y + m.h + 0.01), w: m.w * 0.6, h: Math.min(0.06, 0.99 - Math.min(0.9, m.y + m.h + 0.01)) }));
    slotI = cur.slots.length - 1; side();
  } else if (b.matches('[data-rm-label]')) { cur.slots = cur.slots.filter(x => x.src !== 'label'); slotI = 0; side(); }
  else if (b.dataset.pos) logoPos(cur, b.dataset.pos);
  else if (b.matches('[data-full]')) { cur.place = { x: 0.5, y: 0.5, w: 1 }; side(); }
  else return;
  draw();
});

// Pratinjau 1080x1920: latar contoh video + item di posisinya; kotak teks bisa digeser
async function draw() {
  if (!cur) return;
  const gen = ++drawGen, st = $('stage'), W = st.clientWidth, H = st.clientHeight, dpr = devicePixelRatio || 1, cv = $('cv');
  let art;
  try { art = isLogo() ? await keyedLogo(cur) : await kitCanvas(sampleOf(cur), 1, cur); } catch (err) { toast(err.message); return; }
  if (gen !== drawGen || !cur) return;
  cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
  const g = cv.getContext('2d'), k = W / 1080 * dpr;
  const bg = g.createLinearGradient(0, 0, cv.width * 0.4, cv.height);
  bg.addColorStop(0, '#59647a'); bg.addColorStop(0.55, '#262b35'); bg.addColorStop(1, '#0d0f13');
  g.fillStyle = bg; g.fillRect(0, 0, cv.width, cv.height);
  g.fillStyle = 'rgba(255,255,255,.07)'; g.font = `700 ${70 * k}px "Clip Montserrat", sans-serif`; g.textAlign = 'center';
  g.fillText('VIDEO CLIP', cv.width / 2, cv.height * 0.32);
  const w = cur.place.w * 1080, h = itemH(), x = cur.place.x * 1080 - w / 2, y = cur.place.y * 1920 - h / 2;
  g.globalAlpha = isLogo() ? (cur.opacity ?? 100) / 100 : 1;
  g.drawImage(art, x * k, y * k, w * k, h * k);
  g.globalAlpha = 1;
  // Kotak interaksi (px CSS)
  const s = W / 1080;
  let html = `<div class="itembox" data-drag="item" style="left:${x * s}px;top:${y * s}px;width:${w * s}px;height:${h * s}px"></div>`;
  if (!isLogo()) html += cur.slots.map((sl, i) => `<div class="slot${i === slotI ? ' on' : ''}" data-drag="slot" data-i="${i}"
      style="left:${(x + sl.x * w) * s}px;top:${(y + sl.y * h) * s}px;width:${sl.w * w * s}px;height:${sl.h * h * s}px"><span class="tg">${esc(sl.name)}</span>${sl.pad ? `<span class="pd" style="left:${Math.min(sl.pad, sl.w * cur.iw * 0.45) / cur.iw * w * s}px;right:${Math.min(sl.pad, sl.w * cur.iw * 0.45) / cur.iw * w * s}px"></span>` : ''}<span class="rs" data-rs></span></div>`).join('');
  $('boxes').innerHTML = html;
}
addEventListener('resize', () => draw());

let drag = null;
$('stage').addEventListener('pointerdown', e => {
  const el = e.target.closest('[data-drag]');
  if (!el || !cur) return;
  e.preventDefault();
  const s = $('stage').clientWidth / 1080;
  if (el.dataset.drag === 'slot') {
    const i = +el.dataset.i;
    if (i !== slotI) { slotI = i; side(); }
    drag = { kind: e.target.matches('[data-rs]') ? 'rs' : 'slot', sx: e.clientX, sy: e.clientY, o: { ...cur.slots[i] }, s, w: cur.place.w * 1080, h: itemH() };
  } else drag = { kind: 'item', sx: e.clientX, sy: e.clientY, o: { ...cur.place }, s };
  $('stage').setPointerCapture(e.pointerId);
});
$('stage').addEventListener('pointermove', e => {
  if (!drag) return;
  const dx = (e.clientX - drag.sx) / drag.s, dy = (e.clientY - drag.sy) / drag.s, r4 = v => Math.round(v * 1e4) / 1e4;
  if (drag.kind === 'item') {
    cur.place.x = r4(Math.max(-0.2, Math.min(1.2, drag.o.x + dx / 1080)));
    cur.place.y = r4(Math.max(-0.2, Math.min(1.2, drag.o.y + dy / 1920)));
  } else {
    const sl = cur.slots[slotI], o = drag.o;
    if (drag.kind === 'slot') {
      sl.x = r4(Math.max(0, Math.min(1 - o.w, o.x + dx / drag.w)));
      sl.y = r4(Math.max(0, Math.min(1 - o.h, o.y + dy / drag.h)));
    } else {
      sl.w = r4(Math.max(0.03, Math.min(1 - o.x, o.w + dx / drag.w)));
      sl.h = r4(Math.max(0.015, Math.min(1 - o.y, o.h + dy / drag.h)));
    }
  }
  draw();
});
['pointerup', 'pointercancel'].forEach(ev => $('stage').addEventListener(ev, () => { drag = null; }));

// Logo yang latarnya dihapus / tepinya dipotong disimpan sebagai PNG baru; logo baru diletakkan ulang sesuai ukuran hasil
async function saveLogo(src) {
  const c = await keyedLogo(src);
  if (!src.id && (src._w !== c.width || src._h !== c.height)) { src._w = c.width; src._h = c.height; logoPos(src, 'tl'); }
  const it = structuredClone(src);
  if (c._changed) {
    const blob = await new Promise(r => c.toBlob(r, 'image/png'));
    const d = await uploadImage(blob, 'logo.png');
    Object.assign(it, { file: d.file, iw: d.w, ih: d.h });
  }
  Object.keys(it).filter(k => k.startsWith('_')).forEach(k => delete it[k]);
  return bk('save', { item: it });
}
$('ked-save').onclick = async () => {
  const b = $('ked-save');
  if (!cur.name.trim()) return toast('Isi nama dulu.');
  b.disabled = true;
  try {
    if (isLogo()) await saveLogo(cur);
    else await bk('save', { item: cur });
    closeEditor();
    paint();
    toast('Tersimpan. Sudah bisa dipakai di editor (buka ulang editor yang sedang terbuka).');
  } catch (err) { toast(err.message); }
  finally { b.disabled = false; }
};

/* ---------- Akun: ganti nama, ekspor, hapus; impor kit ---------- */
if (KIT_ID && CAN_EDIT) {
  $('kit-logo-on').onclick = async () => {
    const on = $('kit-logo-on').getAttribute('aria-pressed') !== 'true';
    try { await bk('kit_logo', { id: KIT_ID, logo_on: on, logo_pos: 'tl' }); paint(); toast(on ? 'Logo dipasang di kiri atas tiap design.' : 'Logo di atas template dimatikan.'); }
    catch (err) { toast(err.message); }
  };
  $('kit-ren').onclick = async () => {
    const name = await bcPrompt({ title: 'Ganti nama akun', value: kitOf(KIT_ID)?.name || '', max: 50 });
    if (name == null) return;
    try { await bk('kit_rename', { id: KIT_ID, name }); paint(); } catch (err) { toast(err.message); }
  };
  $('kit-exp').onclick = () => {
    if (!live('headline').length && !live('logo').length) return toast('Akun ini belum punya design atau logo.');
    location.href = `${BK}?action=export&kit=${KIT_ID}`;
  };
  $('kit-del').onclick = async () => {
    if (!await bcConfirm({ title: `Hapus brand kit "${kitOf(KIT_ID)?.name}"?`, text: 'Design & logo akun ini hilang dari editor. Grafik dan logo yang sudah terpasang di clip tetap ada.' })) return;
    try { await bk('kit_delete', { id: KIT_ID }); location.href = 'brandkit.php'; } catch (err) { toast(err.message); }
  };
} else if (!KIT_ID) {
  if (CAN_EDIT) $('new-kit').onclick = openNew;
  $('imp').onclick = () => { $('imp-file').value = ''; $('imp-file').click(); };
  $('imp-file').addEventListener('change', async () => {
    const f = $('imp-file').files[0];
    if (!f) return;
    const fd = new FormData();
    fd.append('file', f);
    toast('Mengimpor kit…');
    try {
      const d = await bk('import', fd);
      paint();
      toast(d.kits_added ? `Akun "${kitOf(d.kit)?.name}" ditambahkan.` : d.added || d.updated
        ? `"${kitOf(d.kit)?.name}" diperbarui: ${d.added} baru, ${d.updated} diganti.` : 'Semua isi kit ini sudah ada.');
    } catch (err) { toast(err.message); }
  });
}

paint();
// Dari modal Buat brand kit: design headline baru langsung dibuka untuk menandai kotak teksnya
const editQ = new URLSearchParams(location.search).get('edit');
if (KIT_ID && editQ && CAN_EDIT) {
  history.replaceState(null, '', '?kit=' + KIT_ID);
  const it = KIT.items.find(x => x.id === editQ);
  if (it) { openEditor(structuredClone(it)).then(() => toast('Geser kotak "Headline" ke area teks di design, lalu Simpan.')); }
}
</script>
</body>
</html>
