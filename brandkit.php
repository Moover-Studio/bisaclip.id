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
  /* Penanda hanya di lapisan terpilih; lapisan lain tak terlihat, samar saat disorot */
  .stage .itembox { position: absolute; cursor: move; outline: 1px dashed transparent; }
  .stage .itembox:hover { outline-color: rgba(255, 255, 255, .45); }
  .stage .itembox.on { outline: 2px solid #5B9BFF; }
  .stage .itembox.on, .stage .slot.on { z-index: 2; }   /* lapisan terpilih selalu di depan supaya bisa digeser */
  .stage .itembox.part.hid.on { background: repeating-linear-gradient(45deg, rgba(255, 107, 107, .18) 0 6px, transparent 6px 12px); }
  .stage .itembox:not(.on) .tg, .stage .itembox:not(.on) .re, .stage .itembox:not(.on) .rb { display: none; }
  .stage .re, .stage .rb { position: absolute; width: 12px; height: 12px; border-radius: 50%; background: #fff; border: 2px solid #5B9BFF; }
  .stage .re { right: -7px; top: calc(50% - 6px); cursor: ew-resize; }
  .stage .rb { bottom: -7px; left: calc(50% - 6px); cursor: ns-resize; }
  .stage .cutbox { position: absolute; border: 2px dashed #FFD43B; background: rgba(255, 212, 59, .12); pointer-events: none; }
  .stage.cutting, .stage.cutting * { cursor: crosshair !important; }
  .stage .itembox .tg { position: absolute; left: 0; top: -20px; padding: 1px 7px; border-radius: 6px 6px 6px 0; background: rgba(20, 24, 30, .85); color: #fff; font-size: 10.5px; font-weight: 700; white-space: nowrap; pointer-events: none; }
  .stage .itembox.on .tg { background: #5B9BFF; }
  .stage .itembox:not(.on) .rs { display: none; }
  .stage .itembox .rs { position: absolute; right: -7px; bottom: -7px; width: 14px; height: 14px; border-radius: 4px; background: #fff; border: 2px solid #5B9BFF; cursor: nwse-resize; }
  .stage .slot { position: absolute; cursor: move; border: 2px dashed transparent; border-radius: 4px; }
  .stage .slot:not(.on):hover { border-color: rgba(255, 255, 255, .45); }
  .stage .slot:not(.on) .tg, .stage .slot:not(.on) .rs, .stage .slot:not(.on) .pd { display: none; }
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
  .two > * { min-width: 0; }
  .colr { display: flex; align-items: center; gap: 8px; padding: 4px 8px 4px 4px; border: 1px solid var(--border); border-radius: 10px; background: var(--surface-2); }
  .colr input[type=color] { width: 28px; height: 28px; padding: 0; border: 0; border-radius: 7px; background: none; cursor: pointer; }
  .colr input[type=text] { flex: 1; min-width: 0; border: 0; background: none; color: var(--text); font: inherit; font-size: 12.5px; font-family: ui-monospace, monospace; outline: none; }
  .chk { display: flex; align-items: center; gap: 8px; margin-top: 10px; font-size: 13px; color: var(--text-2); cursor: pointer; }
  .slot-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
  .slot-tabs button { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid var(--border); border-radius: 999px; background: var(--surface-2);
    color: var(--text-2); font: inherit; font-size: 12.5px; cursor: pointer; }
  .slot-tabs button.on { border-color: #5B9BFF; background: var(--accent-soft); color: var(--accent-fg); font-weight: 600; }
  .slot-tabs .i { width: 13px; height: 13px; }
  .vec-cta { display: grid; gap: 6px; margin-top: 14px; padding: 12px; border: 1px solid #5B9BFF55; border-radius: 12px; background: var(--accent-soft); font-size: 12.5px; line-height: 1.45; }
  .vec-cta span { color: var(--muted); }
  .vec-cta .btn { justify-self: start; margin-top: 4px; }
  .vec-busy { position: absolute; inset: 0; z-index: 20; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 24px;
    background: rgba(8,10,14,.78); backdrop-filter: blur(3px); color: #fff; text-align: center; font-size: 13px; line-height: 1.5; }
  .vec-busy span { color: rgba(255,255,255,.7); max-width: 280px; }
  .vec-busy .spin { width: 34px; height: 34px; border: 3px solid rgba(255,255,255,.2); border-top-color: #5B9BFF; border-radius: 50%; animation: vspin .9s linear infinite; }
  @keyframes vspin { to { transform: rotate(360deg); } }
  .slot-tabs .shp { flex: none; width: 13px; height: 13px; border-radius: 3px; border: 1px solid rgba(127,127,127,.5); }
  .hr { height: 1px; margin: 18px 0 4px; background: var(--border); }
  .gt { font-size: 13px; font-weight: 700; margin-top: 16px; }
  .hint { margin-top: 6px; font-size: 11.5px; color: var(--muted); line-height: 1.5; }
  .pos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px; }
  .slot-tabs .i { flex: none; }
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
    <div><b>Logo di semua design</b><small>Nyalakan / matikan sekaligus. Posisi & ukuran logo diatur per design (buka design → lapisan Logo).</small></div>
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
      <div><div class="l">Design headline</div><label class="up" id="up-h" for="up-h-file"><?= icon('upload') ?><b>Pilih PNG design</b><span>Grafik headline hook, 1080×1920</span>
        <button type="button" class="x" data-clear="h" title="Hapus"><?= icon('x') ?></button><input type="file" id="up-h-file" accept="image/png,image/jpeg,image/webp" hidden></label></div>
      <div><div class="l">Logo</div><label class="up" id="up-l" for="up-l-file"><?= icon('upload') ?><b>Pilih logo</b><span>PNG transparan, atau JPG berlatar polos</span>
        <button type="button" class="x" data-clear="l" title="Hapus"><?= icon('x') ?></button><input type="file" id="up-l-file" accept="image/png,image/jpeg,image/webp" hidden></label></div>
    </div>
    <div class="opt-row in-modal" id="nk-logo-row">
      <div><b>Pasang logo di design</b><small>Bisa digeser ke mana saja nanti di editor design</small></div>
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
// Item baru dari gambar yang sudah diunggah: design = frame 9:16 dengan 1 kotak headline bawaan (+ logo akun kalau aktif),
// logo = pojok kiri atas (latar polos langsung dihapus)
async function newItem(kind, f, d, kit, logoOn) {
  const name = kind === 'logo' ? 'Logo' : 'Headline';
  const it = { kit, kind, name, file: d.file, iw: d.w, ih: d.h };
  if (kind === 'logo') {
    Object.assign(it, { opacity: 100, place: { x: 0.5, y: 0.5, w: 0.24 }, _key: !(await hasAlpha(f)) });
    logoPos(it, 'tl');
  } else {
    const full = Math.abs(d.w / d.h - 9 / 16) < 0.03;
    Object.assign(it, { show: 'all', place: full ? { x: 0.5, y: 0.5, w: 1 } : { x: 0.5, y: 0.72, w: 0.9 },
      slots: [newSlot('text', full ? { x: 0.06, y: 0.7, w: 0.88, h: 0.14 } : { x: 0.08, y: 0.25, w: 0.84, h: 0.5 })] });
    toFrame(it, logoOn);
  }
  return it;
}
$('img-file').addEventListener('change', async () => {
  const f = $('img-file').files[0];
  if (!f || !imgOk(f)) return;
  toast('Mengunggah gambar…');
  try {
    const it = await newItem(pendingKind, f, await uploadImage(f, f.name), KIT_ID);
    await openEditor(it);
    if (it.kind === 'headline') autoVector();   // design baru langsung diubah jadi kode
  } catch (err) { toast(err.message); }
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
    // Logo dulu supaya design headline pertama langsung bisa memakainya
    if (nkFiles.l) {
      toast('Mengunggah logo…');
      const it = await newItem('logo', nkFiles.l, await uploadImage(nkFiles.l, nkFiles.l.name), kit.id);
      await saveLogo(it);
    }
    if (nkFiles.h) {
      toast('Mengunggah design headline…');
      const it = await newItem('headline', nkFiles.h, await uploadImage(nkFiles.h, nkFiles.h.name), kit.id, kit.logo_on);
      editId = (await bk('save', { item: it })).item.id;
    }
    // Design headline baru langsung dibuka untuk menandai kotak teksnya
    location.href = `?kit=${kit.id}${editId ? '&edit=' + editId + '&vec=1' : ''}`;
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
// Template headline = frame layar penuh 9:16 dengan 3 jenis lapisan yang bebas posisinya: gambar design, logo, kotak teks.
// layer: 'img' | 'logo' | 'text' (kotak teks ke-slotI) | 'part' (bagian design ke-partI) | 'shape' (bentuk kode ke-shapeI)
//        | null (tidak ada yang dipilih: penanda disembunyikan)
let cur = null, slotI = 0, partI = 0, shapeI = 0, layer = 'text', cutting = false, drawGen = 0;
// Bentuk baru: panel gelap di bawah layar (mis. tempat headline), bisa diubah jadi kotak / strip / garis
const newShape = n => ({ name: 'Bentuk ' + n, x: 0, y: 0.66, w: 1, h: 0.34, c: '#131313', a: 100, g: '', c2: '#131313', a2: 0, r: 0, bc: '#FFFFFF', bw: 0, top: false });
const isLogo = () => cur.kind === 'logo';
const r4 = v => Math.round(v * 1e4) / 1e4;
// Logo bawaan untuk design: posisi & ukuran dari pengaturan logo itu sendiri (default kiri atas, area aman Reels)
function defaultLogo(kit, on) {
  const L = live('logo', kit)[0];
  return L ? { on: !!on, id: L.id, x: L.place.x, y: L.place.y, w: L.place.w, opacity: L.opacity ?? 100 } : { on: false, id: '', x: 0.16, y: 0.08, w: 0.24, opacity: 100 };
}
// Template lama (kanvas = gambar design) → frame layar penuh: posisi gambar & kotak teks dihitung ulang ke koordinat layar
function toFrame(K, logoOn) {
  if (!K.frame) {
    const pl = K.place || { x: 0.5, y: 0.5, w: 1 }, vk = 1080 * pl.w / K.iw;
    const x0 = pl.x * 1080 - K.iw * vk / 2, y0 = pl.y * 1920 - K.ih * vk / 2;
    K.slots = K.slots.map(s => ({ ...s, x: r4((x0 + s.x * K.iw * vk) / 1080), y: r4((y0 + s.y * K.ih * vk) / 1920),
      w: r4(s.w * K.iw * vk / 1080), h: r4(s.h * K.ih * vk / 1920), size: Math.round(s.size * vk), pad: Math.round((s.pad || 0) * vk) }));
    K.img = { x: pl.x, y: pl.y, w: pl.w };
    K.place = { x: 0.5, y: 0.5, w: 1 };
    K.frame = true;
  }
  if (!K.logo || !K.logo.id) K.logo = defaultLogo(K.kit, logoOn ?? (K.logo?.on || !!kitOf(K.kit)?.logo_on));
  return K;
}
async function openEditor(it) {
  cur = it; slotI = 0; keyCache = null;
  if (isLogo() && it._key == null) it._key = false;
  if (!isLogo()) {
    // Template lama disimpan sebagai design baru (clip lama tetap memakai versi lamanya)
    if (!it.frame && it.id) it._legacy = it.id;
    toFrame(it);
    layer = 'text';
    cutting = false;
    it.parts ||= [];
    it.shapes ||= [];
    shapeI = 0;
  }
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

/* ---------- Ubah gambar design jadi kode (otomatis) ----------
 * 1. Gemini membaca struktur design: bentuk (panel / gradasi / garis), teks (headline / teks tambahan / teks tetap) & elemen gambar.
 * 2. Setiap elemen diukur ulang dari piksel asli: warna & transparansi bentuk (gradasi dicari titik mulai & selesainya),
 *    kotak ketat, warna & warna sorotan teks, ukuran huruf (diukur dengan font yang sama) & jarak baris.
 * 3. Hasil: bentuk kode + kotak teks; logo / ikon jadi "bagian" dari gambar asli, gambar design-nya sendiri tidak digambar lagi.
 */
const hex2 = v => Math.round(Math.max(0, Math.min(255, v))).toString(16).padStart(2, '0');
const toHex = p => ('#' + hex2(p[0]) + hex2(p[1]) + hex2(p[2])).toUpperCase();
const cdist = (p, q) => Math.hypot(p[0] - q[0], p[1] - q[1], p[2] - q[2], (p[3] - q[3]) * 1.2);
const median = arr => { const s = [...arr].sort((a, b) => a - b); return s.length ? s[s.length >> 1] : 0; };
async function vectorize(it) {
  const im = await loadImg('previews/overlays/' + it.file);
  const iw = im.naturalWidth, ih = im.naturalHeight;
  const sc = Object.assign(document.createElement('canvas'), { width: iw, height: ih }), sg = sc.getContext('2d', { willReadFrequently: true });
  sg.drawImage(im, 0, 0);
  const D = sg.getImageData(0, 0, iw, ih).data;
  const px = (x, y) => { const i = (Math.max(0, Math.min(ih - 1, Math.round(y))) * iw + Math.max(0, Math.min(iw - 1, Math.round(x)))) * 4; return [D[i], D[i + 1], D[i + 2], D[i + 3]]; };
  // Untuk AI: bagian transparan jadi abu-abu rata (dijelaskan di prompt), maks. 1600 px
  const f = Math.min(1, 1600 / Math.max(iw, ih)), fc = Object.assign(document.createElement('canvas'), { width: Math.round(iw * f), height: Math.round(ih * f) });
  const fg = fc.getContext('2d');
  fg.fillStyle = '#808080'; fg.fillRect(0, 0, fc.width, fc.height); fg.drawImage(im, 0, 0, fc.width, fc.height);
  const { elements } = await bk('vectorize', { image: fc.toDataURL('image/jpeg', 0.9), fonts: FONTS.map(F => F.k) });
  if (!elements?.length) throw new Error('AI tidak menemukan elemen di design ini.');

  // Koordinat gambar (px) → layar 1080x1920, ikut posisi & regangan gambar design di template
  // Hasil kode dipetakan ke posisi baku: design selebar layar & rata bawah (overlay lower-third); design 9:16 = layar penuh.
  // Posisi gambar lama tidak dipakai (sering hanya posisi bawaan 90% yang setengah keluar layar).
  const kx = Math.min(1080 / iw, 1920 / ih), ox = (1080 - iw * kx) / 2, oy = 1920 - ih * kx;
  const S = (x, y) => [ox + x * kx, oy + y * kx];
  const bx = e => {
    let [y0, x0, y1, x1] = e.box_2d.map(Number);
    [x0, x1] = [Math.min(x0, x1), Math.max(x0, x1)].map(v => Math.max(0, Math.min(iw, v * iw / 1000)));
    [y0, y1] = [Math.min(y0, y1), Math.max(y0, y1)].map(v => Math.max(0, Math.min(ih, v * ih / 1000)));
    return [x0, y0, x1, y1];
  };
  const scr = (x0, y0, x1, y1) => { const [a, b] = S(x0, y0), [c, d] = S(x1, y1); return { x: a, y: b, w: c - a, h: d - b }; };
  const frac = r => ({ x: r4(r.x / 1080), y: r4(r.y / 1920), w: r4(r.w / 1080), h: r4(r.h / 1920) });

  // ---- Bentuk ----
  const shapes = [], covered = [];   // covered = kotak (px gambar) yang sudah jadi bentuk
  const addShape = (name, x0, y0, x1, y1, fill) => {
    // Menempel ke tepi gambar kalau hampir menyentuh (kotak AI sering kurang beberapa piksel)
    if (x0 < iw * 0.015) x0 = 0; if (x1 > iw * 0.985) x1 = iw; if (y0 < ih * 0.01) y0 = 0; if (y1 > ih * 0.99) y1 = ih;
    if (x1 - x0 < 2 || y1 - y0 < 1) return;
    covered.push([x0, y0, x1, y1]);
    const S1 = { ...newShape(0), name, ...frac(scr(x0, y0, x1, y1)), ...fill };
    // AI kadang mengembalikan bentuk yang sama dua kali (mis. dua lapis gradasi): kalau ≥60% bentuk ini sudah tertutup bentuk
    // lain berwarna sama, digabung ke bentuk yang lebih besar (ditumpuk akan menggandakan kegelapannya & muncul garis tepi)
    const rgb = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16)).concat(0);
    const ov = (a, b) => Math.max(0, Math.min(a.x + a.w, b.x + b.w) - Math.max(a.x, b.x)) * Math.max(0, Math.min(a.y + a.h, b.y + b.h) - Math.max(a.y, b.y));
    for (let i = 0; i < shapes.length; i++) {
      const T = shapes[i], small = S1.w * S1.h <= T.w * T.h ? S1 : T, big = small === S1 ? T : S1;
      if (cdist(rgb(S1.c), rgb(T.c)) < 30 && cdist(rgb(S1.c2), rgb(T.c2)) < 30 && ov(S1, T) / Math.max(1e-6, small.w * small.h) > 0.6) {
        // Yang lebih besar dipakai; kalau sama-sama gradasi / polos, ambil rentang gabungannya
        if (big === S1) shapes[i] = S1;
        if (!!S1.g === !!T.g) {
          const x = Math.min(S1.x, T.x), y = Math.min(S1.y, T.y);
          Object.assign(shapes[i], { x, y, w: r4(Math.max(S1.x + S1.w, T.x + T.w) - x), h: r4(Math.max(S1.y + S1.h, T.y + T.h) - y) });
        }
        return;
      }
    }
    shapes.push(S1);
  };
  const medPx = pts => [0, 1, 2, 3].map(c => median(pts.map(p => p[c])));
  for (const e of elements.filter(e => e.type === 'shape')) {
    let [x0, y0, x1, y1] = bx(e);
    const name = (e.name || 'Bentuk').replace(/_/g, ' ').replace(/^./, c => c.toUpperCase()).slice(0, 30);
    // Tepi bentuk diambil dari piksel, bukan dari kotak AI: setiap sisi digeser keluar selama warna di luarnya masih sama dengan
    // bentuk ini, atau masuk kalau ternyata bukan bagian bentuk. Gradasi: hanya sisi yang sejajar arah gradasinya.
    {
      const sig = (axisX, v, a0, a1) => { const s = []; for (let j = 1; j <= 7; j++) { const u = a0 + (a1 - a0) * j / 8; s.push(axisX ? px(v, u) : px(u, v)); } return s; };
      const same = (s, t) => s.filter((p, i) => cdist(p, t[i]) < 20).length >= 5;   // teks / logo yang menimpa 1–2 titik tidak menghentikan
      const gradV = e.fill === 'gradient' && e.direction !== 'left' && e.direction !== 'right';
      const gradH = e.fill === 'gradient' && !gradV;
      const st = Math.max(2, Math.round(iw / 270));
      if (!gradH) {   // sisi kiri & kanan
        const ref = sig(true, (x0 + x1) / 2, y0, y1);
        while (x0 > 0 && same(sig(true, x0 - st, y0, y1), ref)) x0 -= st;
        while (x1 < iw && same(sig(true, x1 + st - 1, y0, y1), ref)) x1 += st;
        while (x1 - x0 > st * 4 && !same(sig(true, x0 + 1, y0, y1), ref)) x0 += st;
        while (x1 - x0 > st * 4 && !same(sig(true, x1 - 2, y0, y1), ref)) x1 -= st;
        x0 = Math.max(0, x0); x1 = Math.min(iw, x1);
      }
      if (!gradV) {   // sisi atas & bawah
        const ref = sig(false, (y0 + y1) / 2, x0, x1);
        while (y0 > 0 && same(sig(false, y0 - st, x0, x1), ref)) y0 -= st;
        while (y1 < ih && same(sig(false, y1 + st - 1, x0, x1), ref)) y1 += st;
        while (y1 - y0 > st * 4 && !same(sig(false, y0 + 1, x0, x1), ref)) y0 += st;
        while (y1 - y0 > st * 4 && !same(sig(false, y1 - 2, x0, x1), ref)) y1 -= st;
        y0 = Math.max(0, y0); y1 = Math.min(ih, y1);
      }
    }
    const r = Math.round((e.corner_radius || 0) * kx), bw = Math.round((e.border || 0) * kx);
    const border = bw > 0 ? { bw, bc: toHex(px(x0 + (e.border || 1) / 2, (y0 + y1) / 2)) } : {};
    // Profil warna sepanjang satu arah (median dari 9 titik melintang, supaya teks / logo di atasnya tidak ikut)
    const N = 48, profile = vert => Array.from({ length: N }, (_, i) => {
      const t = (i + 0.5) / N, pts = [];
      for (let j = 1; j <= 9; j++) {
        const u = j / 10;
        pts.push(vert ? px(x0 + (x1 - x0) * u, y0 + (y1 - y0) * t) : px(x0 + (x1 - x0) * t, y0 + (y1 - y0) * u));
      }
      return medPx(pts);
    });
    // Arah gradasi: dari AI kalau ada; kalau tidak, arah yang warnanya paling berubah (AI kadang menyebut gradasi sebagai polos)
    const pv = profile(true), ph = profile(false), spanOf = p => cdist(p[0], p[N - 1]);
    const vert = e.direction === 'down' || e.direction === 'up' ? true : e.direction === 'left' || e.direction === 'right' ? false : spanOf(pv) >= spanOf(ph);
    let prof = vert ? pv : ph;
    if (e.fill === 'gradient' || cdist(prof[0], prof[N - 1]) >= 40) {
      // Kotak AI sering memotong gradasi: perpanjang ujung-ujungnya selama warnanya masih terus berubah ke arah yang sama
      const line = v => { const pts = []; for (let j = 1; j <= 9; j++) pts.push(vert ? px(x0 + (x1 - x0) * j / 10, v) : px(v, y0 + (y1 - y0) * j / 10)); return medPx(pts); };
      const lim = vert ? ih : iw, step = Math.max(2, lim / 400);
      const grow = (v, dir, away) => {
        let cur = line(v), stall = 0;
        for (let t = v + dir * step; t >= 0 && t <= lim - 1 && stall < 3; t += dir * step) {
          const p = line(t);
          if (cdist(p, away) > cdist(cur, away) + 0.6) { v = t; cur = p; stall = 0; } else stall++;
        }
        return v;
      };
      const a = vert ? y0 : x0, b = vert ? y1 : x1, A0 = prof[0], B0 = prof[N - 1];
      const na = grow(a, -1, B0), nb = grow(b - 1, 1, A0) + 1;
      if (vert) { y0 = na; y1 = nb; } else { x0 = na; x1 = nb; }
      prof = profile(vert);
    }
    const A = prof[0], B = prof[N - 1], span = cdist(A, B);
    const col = p => ({ c: toHex(p), a: Math.round(p[3] / 2.55) });
    if (span < (e.fill === 'gradient' ? 14 : 40)) {
      const p = medPx(prof);
      if (p[3] > 6) addShape(name, x0, y0, x1, y1, { ...col(p), r, ...border });
      continue;
    }
    // Gradasi: cari titik mulai & selesai perubahan; bagian rata sebelum / sesudahnya jadi bentuk polos
    const tol = span * 0.06 + 3;
    let i0 = 0, i1 = N - 1;
    while (i0 < N - 2 && cdist(prof[i0 + 1], A) < tol) i0++;
    while (i1 > i0 + 1 && cdist(prof[i1 - 1], B) < tol) i1--;
    const at = i => (i + 0.5) / N, pos = t => vert ? y0 + (y1 - y0) * t : x0 + (x1 - x0) * t;
    const seg = (ta, tb) => vert ? [x0, pos(ta), x1, pos(tb)] : [pos(ta), y0, pos(tb), y1];
    const P = prof[i0], Q = prof[i1];
    // Ujung yang transparan memakai warna ujung lainnya (tanpa rona abu-abu di tengah)
    const g = { g: vert ? 'v' : 'h', c: toHex(P[3] < 8 ? Q : P), a: Math.round(P[3] / 2.55), c2: toHex(Q[3] < 8 ? P : Q), a2: Math.round(Q[3] / 2.55) };
    // Gradasi yang melengkung (ease): simpan opacity titik tengah kalau jauh dari garis lurus antara kedua ujung
    const ts = i0 > 1 ? at(i0) : 0, te = i1 < N - 2 ? at(i1) : 1, mid = prof[Math.min(N - 1, Math.floor((ts + te) / 2 * N))];
    const am = Math.round(mid[3] / 2.55);
    if (Math.abs(am - (g.a + g.a2) / 2) > 6) g.am = am;
    if (i0 > 1 && A[3] > 6) addShape(name, ...seg(0, at(i0)), { ...col(A) });
    addShape(name, ...seg(ts, te), { ...g, r, ...border });
    if (i1 < N - 2 && B[3] > 6) addShape(name + ' (rata)', ...seg(at(i1), 1), { ...col(B) });
  }

  // Cadangan dari piksel: pita latar selebar design (panel / gradasi pudar) yang terlihat tapi tidak dikembalikan AI.
  // Tiap baris diambil median warnanya (teks & logo yang tipis tidak ikut); baris terlihat yang belum tertutup bentuk
  // dikelompokkan, lalu dijadikan bentuk polos atau gradasi ↓ (dengan titik tengah kalau melengkung).
  {
    const nAi = shapes.length, step = Math.max(1, Math.floor(ih / 600));
    const rowMed = y => { const pts = []; for (let i = 0; i <= 24; i++) pts.push(px(iw * (0.02 + 0.96 * i / 24), y)); return medPx(pts); };
    const isCov = y => covered.some(b => y >= b[1] && y < b[3] && b[2] - b[0] >= iw * 0.8);
    const runs = [];
    let run = null;
    for (let y = 0; y < ih; y += step) {
      const p = rowMed(y), vis = p[3] > 8 && !isCov(y);
      if (vis) { if (run && y - run.y1 <= step * 3) { run.y1 = y + step; run.rows.push(p); } else runs.push(run = { y0: y, y1: y + step, rows: [p] }); }
    }
    for (const R of runs) {
      if (R.y1 - R.y0 < ih * 0.005) continue;
      const P = R.rows, n = P.length, A = P[0], B = P[n - 1];
      if (cdist(A, B) < 14) { const m = medPx(P); addShape('Latar', 0, R.y0, iw, Math.min(ih, R.y1), { c: toHex(m), a: Math.round(m[3] / 2.55) }); continue; }
      const tol = cdist(A, B) * 0.06 + 3;
      let i0 = 0, i1 = n - 1;
      while (i0 < n - 2 && cdist(P[i0 + 1], A) < tol) i0++;
      while (i1 > i0 + 1 && cdist(P[i1 - 1], B) < tol) i1--;
      const yAt = i => R.y0 + i * step, Pa = P[i0], Pb = P[i1];
      const g = { g: 'v', c: toHex(Pa[3] < 8 ? Pb : Pa), a: Math.round(Pa[3] / 2.55), c2: toHex(Pb[3] < 8 ? Pa : Pb), a2: Math.round(Pb[3] / 2.55) };
      const am = Math.round(P[(i0 + i1) >> 1][3] / 2.55);
      if (Math.abs(am - (g.a + g.a2) / 2) > 6) g.am = am;
      if (i0 > 1 && A[3] > 6) addShape('Latar', 0, R.y0, iw, yAt(i0), { c: toHex(A), a: Math.round(A[3] / 2.55) });
      addShape('Gradasi', 0, i0 > 1 ? yAt(i0) : R.y0, iw, i1 < n - 2 ? yAt(i1) : Math.min(ih, R.y1), g);
      if (i1 < n - 2 && B[3] > 6) addShape('Latar', 0, yAt(i1), iw, Math.min(ih, R.y1), { c: toHex(B), a: Math.round(B[3] / 2.55) });
    }
    // Pita latar selalu paling belakang
    shapes.unshift(...shapes.splice(nAi));
  }
  // Sambungan mulus: ujung gradasi yang menempel ke bentuk polos berwarna sama disamakan opacity-nya & dirapatkan tanpa celah
  // (selisih kecil, mis. 93% vs 100%, terlihat sebagai garis)
  for (const G of shapes.filter(s => s.g === 'v')) {
    for (const P of shapes.filter(s => !s.g && s.c === G.c2 && Math.abs(s.x - G.x) < 0.02 && Math.abs(s.w - G.w) < 0.04)) {
      if (Math.abs(P.y - (G.y + G.h)) < 0.012) { G.h = r4(P.y - G.y); if (Math.abs(G.a2 - P.a) <= 12) G.a2 = P.a; }
    }
    for (const P of shapes.filter(s => !s.g && s.c === G.c && Math.abs(s.x - G.x) < 0.02 && Math.abs(s.w - G.w) < 0.04)) {
      if (Math.abs(P.y + P.h - G.y) < 0.012) { G.h = r4(G.y + G.h - (P.y + P.h)); G.y = r4(P.y + P.h); if (Math.abs(G.a - P.a) <= 12) G.a = P.a; }
    }
  }

  // ---- Elemen gambar (logo, ikon): jadi bagian dari gambar asli ----
  const parts = [], blocks = [], imgBoxes = [];
  // Piksel "isi" (logo / ikon / garis hiasnya): cukup terlihat & warnanya beda dari semua warna bentuk di design
  const shapeRgb = shapes.flatMap(s => [s.c, s.c2]).map(h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16)));
  const isFg = p => p[3] > 14 && shapeRgb.every(c => Math.hypot(p[0] - c[0], p[1] - c[1], p[2] - c[2]) > 70);
  for (const e of elements.filter(e => e.type === 'image')) {
    let [x0, y0, x1, y1] = bx(e);
    // Kotak AI kadang memotong bagian logo (mis. garis hias di kiri-kanannya): lebarkan selama di luar tepinya masih ada isi
    const hasFg = (ax, ay, bx2, by2) => { for (let y = ay; y < by2; y += 2) for (let x = ax; x < bx2; x += 2) if (isFg(px(x, y))) return true; return false; };
    const capX = iw * 0.4, capY = ih * 0.15, ox0 = x0, ox1 = x1, oy0 = y0, oy1 = y1;
    // Jendela 24 px: celah kecil antara ikon & garis hiasnya tetap dilompati; berhenti di 4 px setelah isi terakhir
    const gap = Math.max(12, Math.round(iw / 45));
    while (x0 > 0 && ox0 - x0 < capX && hasFg(x0 - gap, y0, x0, y1)) x0 -= 4;
    while (x1 < iw && x1 - ox1 < capX && hasFg(x1, y0, x1 + gap, y1)) x1 += 4;
    while (y0 > 0 && oy0 - y0 < capY && hasFg(x0, y0 - gap / 2, x1, y0)) y0 -= 4;
    while (y1 < ih && y1 - oy1 < capY && hasFg(x0, y1, x1, y1 + gap / 2)) y1 += 4;
    // Rapatkan lagi ke isi terakhir (jendela tadi bisa menyisakan pinggiran kosong)
    while (x1 - x0 > 8 && !hasFg(x0, y0, x0 + 4, y1)) x0 += 2;
    while (x1 - x0 > 8 && !hasFg(x1 - 4, y0, x1, y1)) x1 -= 2;
    imgBoxes.push([x0, y0, x1, y1]);
    const m = iw * 0.006;
    [x0, y0, x1, y1] = [Math.max(0, x0 - m), Math.max(0, y0 - m), Math.min(iw, x1 + m), Math.min(ih, y1 + m)];
    if (x1 - x0 < 4 || y1 - y0 < 4) continue;
    // Latar di dalam potongan (panel / gradasi yang sudah jadi bentuk kode) dihapus, supaya tidak dobel gelap & berbentuk kotak
    const behind = [px(x0, y0), px(x1 - 1, y0), px(x0, y1 - 1), px(x1 - 1, y1 - 1)].some(p => p[3] > 10);
    const P = { sx: r4(x0 / iw), sy: r4(y0 / ih), sw: r4((x1 - x0) / iw), sh: r4((y1 - y0) / ih), hide: false, fill: false, key: behind ? 24 : 0 };
    const R = scr(x0, y0, x1, y1);
    Object.assign(P, { x: r4((R.x + R.w / 2) / 1080), y: r4((R.y + R.h / 2) / 1920), w: r4(R.w / 1080), h: r4(R.h / 1920) });
    parts.push(P); blocks.push(R);
  }

  // ---- Teks ----
  const fontKeys = new Set(FONTS.map(F => F.k));
  const meas = document.createElement('canvas').getContext('2d');
  const texts = [];
  const inter = (a, b) => Math.max(0, Math.min(a[2], b[2]) - Math.max(a[0], b[0])) * Math.max(0, Math.min(a[3], b[3]) - Math.max(a[1], b[1]));
  const alphaIn = ([x0, y0, x1, y1]) => { let s = 0, n = 0; for (let j = 1; j < 10; j++) for (let i = 1; i < 10; i++) { s += px(x0 + (x1 - x0) * i / 10, y0 + (y1 - y0) * j / 10)[3]; n++; } return s / n; };
  for (const e of elements.filter(e => e.type === 'text')) {
    let [x0, y0, x1, y1] = bx(e);
    // Tulisan yang sebenarnya bagian logo / gambar (mis. tagline di bawah logo) sudah ikut di bagian gambar itu
    const area = Math.max(1, (x1 - x0) * (y1 - y0));
    if (imgBoxes.some(b => inter([x0, y0, x1, y1], b) / area > 0.5)) continue;
    // Headline kosong yang diletakkan AI di area transparan (area video): abaikan, pakai cadangan di bawah
    if (e.role === 'headline' && !(e.text || '').trim() && alphaIn([x0, y0, x1, y1]) < 60) continue;
    const pad = iw * 0.02;
    [x0, y0, x1, y1] = [Math.max(0, x0 - pad), Math.max(0, y0 - pad * 0.6), Math.min(iw, x1 + pad), Math.min(ih, y1 + pad * 0.6)];
    // Latar = warna paling banyak di area; piksel teks = yang jelas beda dari latar
    const step = Math.max(1, Math.round(Math.sqrt((x1 - x0) * (y1 - y0) / 90000)));
    const hist = new Map();
    for (let y = y0; y < y1; y += step) for (let x = x0; x < x1; x += step) {
      const p = px(x, y), k = `${p[0] >> 4},${p[1] >> 4},${p[2] >> 4},${p[3] >> 6}`;
      const h = hist.get(k) || { n: 0, s: [0, 0, 0, 0] }; h.n++; p.forEach((v, i) => h.s[i] += v); hist.set(k, h);
    }
    const top = [...hist.values()].sort((a, b) => b.n - a.n)[0], bg = top.s.map(v => v / top.n);
    let tx0 = Infinity, ty0 = Infinity, tx1 = -1, ty1 = -1, cnt = 0;
    const th = new Map();
    for (let y = Math.floor(y0); y < y1; y++) for (let x = Math.floor(x0); x < x1; x++) {
      const p = px(x, y);
      const isText = bg[3] < 60 ? p[3] > 170 : p[3] > 100 && Math.hypot(p[0] - bg[0], p[1] - bg[1], p[2] - bg[2]) > 90;
      if (!isText) continue;
      cnt++;
      if (x < tx0) tx0 = x; if (x > tx1) tx1 = x; if (y < ty0) ty0 = y; if (y > ty1) ty1 = y;
      const k = `${p[0] >> 5},${p[1] >> 5},${p[2] >> 5}`;
      const h = th.get(k) || { n: 0, s: [0, 0, 0] }; h.n++; h.s[0] += p[0]; h.s[1] += p[1]; h.s[2] += p[2]; th.set(k, h);
    }
    const found = cnt > 40;
    if (!found) [tx0, ty0, tx1, ty1] = bx(e);
    const cols = [...th.values()].sort((a, b) => b.n - a.n).map(h => [h.s[0] / h.n, h.s[1] / h.n, h.s[2] / h.n, 255, h.n]);
    const color = cols[0] ? toHex(cols[0]) : '#FFFFFF';
    const hi = cols.slice(1).find(c => c[4] > cnt * 0.1 && cdist(c, cols[0]) > 120);
    // Font: pilihan AI (kalau ada di aplikasi), ketebalan terdekat yang tersedia — cadangan kalau pencocokan di bawah gagal
    let key = fontKeys.has(e.font) ? e.font : 'montserrat';
    const F = FONTS.find(x => x.k === key), ws = F?.w?.length ? F.w : [400, 500, 600, 700, 800, 900];
    let weight = String(ws.reduce((a, b) => Math.abs(b - (e.weight || 700)) < Math.abs(a - (e.weight || 700)) ? b : a));
    const lines = (e.lines?.length ? e.lines : [e.text || '']).map(l => e.uppercase ? l.toUpperCase() : l).filter(l => l.trim());
    const n = Math.max(1, lines.length), al = e.align || 'left';
    const R = scr(tx0, ty0, tx1 + 1, ty1 + 1);
    let size, lh = 1.15, topOff = null;
    // Pencocokan font: tulis teks yang sama dengan setiap font & ketebalan di aplikasi, bandingkan bentuknya dengan piksel design
    // (IoU). Yang paling mirip menentukan font, ketebalan, ukuran huruf, jarak baris & posisi garis dasar secara presisi.
    const best = found && lines.length ? await matchFont(lines, al, [tx0, ty0, tx1, ty1], p => bg[3] < 60 ? p[3] > 170
      : p[3] > 100 && Math.hypot(p[0] - bg[0], p[1] - bg[1], p[2] - bg[2]) > 90, px, key) : null;
    if (best && best.iou > 0.4) {
      ({ k: key, w: weight } = best);
      size = best.sz * kx;
      if (n > 1) lh = Math.max(0.7, Math.min(2.5, best.pitch / best.sz));
      topOff = best.asc0 * kx - 0.8 * size;   // kitDrawSlot: garis dasar baris pertama = atas kotak + 0.8 × ukuran
    } else {
      meas.font = (await kitFont(key, weight))(100);
      const wide = Math.max(0, ...lines.map(l => meas.measureText(l).width));
      size = found && wide > 0 ? R.w / wide * 100 : R.h / n / 1.2;
      if (!found || !(size > 6)) size = Math.max(24, Math.min(90, R.h / n / 1.2));
      size = Math.min(size, R.h / (n * 0.75));   // AI salah memecah baris: batasi dengan tinggi teks
      if (n > 1) lh = Math.max(0.8, Math.min(2, (R.h - size * 0.95) / (n - 1) / size));
    }
    texts.push({ e, R, size: Math.round(size), lh: Math.round(lh * 100) / 100, topOff, color, hc: hi ? toHex(hi) : '#FFD43B', key, weight, found, iou: best?.iou });
  }
  // Peran: satu headline (pertama yang ditandai, atau teks terbesar), satu teks tambahan; sisanya teks tetap
  let head = texts.find(t => t.e.role === 'headline') || [...texts].sort((a, b) => b.size * b.R.w - a.size * a.R.w).find(t => t.e.placeholder);
  const label = texts.find(t => t !== head && t.e.role === 'label');
  const all = [...texts.map(t => t.R), ...blocks];
  const slots = [];
  for (const t of texts) {
    const src = t === head ? 'text' : t === label ? 'label' : 'static';
    const al = t.e.align || 'left', R = t.R;
    let x = R.x, w = R.w + 6;
    if (src !== 'static') {
      // Headline & teks tambahan: lebar sampai margin yang sama di sisi lain (teks clip bisa lebih panjang dari contoh)
      if (al === 'left') w = Math.max(w, 1080 - 2 * R.x);
      else if (al === 'right') { w = Math.max(w, 1080 - 2 * (1080 - R.x - R.w)); x = R.x + R.w - w; }
      else { const c = R.x + R.w / 2; w = Math.max(w, 2 * Math.min(c, 1080 - c) - 120); x = c - w / 2; }
    } else if (al === 'center') x = R.x - 3; else if (al === 'right') x = R.x - 6;
    const y = R.y + (t.topOff ?? -0.06 * t.size);
    let h = Math.max(R.h * 1.05, t.size * 1.25);
    if (src === 'text') {
      // Ruang ke bawah sampai elemen berikutnya: headline clip boleh lebih banyak baris dari contoh (maks. 3)
      const below = all.filter(b => b !== R && b.y > R.y + R.h * 0.5 && b.x < R.x + w && b.x + b.w > R.x).map(b => b.y);
      const avail = Math.min(1920, ...below) - y - t.size * 0.15;
      h = Math.max(R.h * 1.05, Math.min(t.size * (1 + t.lh * 2), avail));
    }
    // Selalu di dalam layar (bagian design yang keluar layar ikut digeser masuk)
    x = Math.max(0, x); w = Math.min(1080 - x, w);
    h = Math.min(h, 1900); const yy = Math.max(0, Math.min(1920 - h, y));
    slots.push({ src, name: src === 'text' ? 'Headline' : src === 'label' ? (t.e.name || 'Teks tambahan').slice(0, 30) : (t.e.text || 'Teks tetap').slice(0, 30),
      x: r4(x / 1080), y: r4(yy / 1920), w: r4(w / 1080), h: r4(h / 1920),
      font: t.key, weight: t.weight, size: t.size, lh: t.lh, pad: 0, color: t.color, hc: t.hc, align: al, valign: 'top',
      upper: !!t.e.uppercase, shadow: false, under: false,
      sample: src === 'text' ? (t.e.placeholder || !t.found ? '' : (t.e.text || '')) : (t.e.text || '') });
  }
  if (!slots.some(s => s.src === 'text')) {
    // Tidak ada area headline yang jelas: pakai posisi headline lama (template yang sudah pernah diatur), atau ruang kosong
    // di panel padat terbesar, di bawah logo / teks yang ada di panel itu
    // (posisi headline lama tidak dipakai: koordinatnya ikut posisi gambar lama)
    const prev = null;
    let box = null;
    // Area gelap/padat: bentuk polos ≥80% opacity + bagian gradasi vertikal yang sudah ≥80%, digabung kalau bersambung
    const dark = shapes.map(s => {
      if (!s.g) return s.a >= 80 ? { x: s.x, y: s.y, w: s.w, y2: s.y + s.h } : null;
      if (s.g !== 'v' || Math.max(s.a, s.a2) < 80) return null;
      const t = s.a2 >= s.a ? (80 - s.a) / Math.max(1, s.a2 - s.a) : 0, t2 = s.a2 >= s.a ? 1 : (s.a - 80) / Math.max(1, s.a - s.a2);
      return { x: s.x, y: s.y + s.h * Math.max(0, t), w: s.w, y2: s.y + s.h * Math.min(1, t2) };
    }).filter(Boolean).sort((a, b) => a.y - b.y);
    const zones = [];
    for (const d of dark) { const z = zones.at(-1); if (z && d.y <= z.y2 + 0.005 && Math.abs(d.x - z.x) < 0.02) z.y2 = Math.max(z.y2, d.y2); else zones.push({ ...d }); }
    const panel = zones.sort((a, b) => b.w * (b.y2 - b.y) - a.w * (a.y2 - a.y))[0];
    if (!box && panel) {
      const P = { x: panel.x * 1080, y: Math.max(0, panel.y * 1920), w: panel.w * 1080, h: Math.min(1920, panel.y2 * 1920) - Math.max(0, panel.y * 1920) };
      const inside = all.filter(b => b.x < P.x + P.w && b.x + b.w > P.x && b.y < P.y + P.h && b.y + b.h > P.y);
      const top = Math.max(P.y, ...inside.filter(b => b.y < P.y + P.h * 0.5).map(b => b.y + b.h)) + 40;
      const bottom = Math.min(P.y + P.h, ...inside.filter(b => b.y >= top).map(b => b.y)) - 40;
      // Margin kiri = kanan: 50 px dari tepi panel, minimal 60 px dari tepi layar
      const left = Math.max(P.x + 50, 60), right = Math.min(P.x + P.w - 50, 1020), w = right - left;
      if (bottom - top > 120 && w > 200) box = { x: r4(left / 1080), y: r4(top / 1920), w: r4(w / 1080), h: r4(Math.min(bottom - top, 330) / 1920) };
    }
    const S0 = newSlot('text', box || { x: 0.06, y: 0.7, w: 0.88, h: 0.14 });
    const ref = slots[0];
    if (prev) Object.assign(S0, { font: prev.font, weight: prev.weight, size: prev.size, lh: prev.lh, color: prev.color, hc: prev.hc, align: prev.align, valign: prev.valign });
    else if (ref) Object.assign(S0, { font: ref.font, weight: String(Math.max(700, +ref.weight || 700)), valign: 'top', size: 70 });
    slots.unshift(S0);
  }
  slots.sort((a, b) => (a.src === 'text' ? -1 : 0) - (b.src === 'text' ? -1 : 0));
  return { shapes, slots, parts, img: { x: 0.5, y: r4((oy + ih * kx / 2) / 1920), w: r4(iw * kx / 1080), off: true } };
}
// Cari font & ketebalan yang paling mirip dengan teks di design. box = kotak ketat teks (px gambar), isText(p) = piksel teks.
// Hasil: { k, w, iou, sz (ukuran huruf, px gambar), asc0 (tinggi atas teks → garis dasar baris 1), pitch (jarak antar garis dasar) }
async function matchFont(lines, al, [x0, y0, x1, y1], isText, px, prefer) {
  const tw = x1 - x0 + 1, th = y1 - y0 + 1, n = lines.length;
  const s = Math.min(1, 200 / Math.max(tw, th)), mw = Math.max(4, Math.round(tw * s)), mh = Math.max(4, Math.round(th * s));
  const mask = new Uint8Array(mw * mh);
  for (let j = 0; j < mh; j++) for (let i = 0; i < mw; i++) mask[j * mw + i] = isText(px(x0 + (i + 0.5) / s, y0 + (j + 0.5) / s)) ? 1 : 0;
  const rc = Object.assign(document.createElement('canvas'), { width: mw, height: mh }).getContext('2d', { willReadFrequently: true });
  const mc = document.createElement('canvas').getContext('2d');
  const cands = [];
  for (const F of FONTS) for (const w of (F.w?.length ? F.w : [400, 500, 600, 700, 800, 900])) cands.push([F.k, String(w)]);
  cands.sort((a, b) => (b[0] === prefer) - (a[0] === prefer));
  let best = null;
  for (const [k, w] of cands) {
    const ff = await kitFont(k, w);
    mc.font = ff(100);
    const ms = lines.map(l => mc.measureText(l)), wides = ms.map(m => m.actualBoundingBoxLeft + m.actualBoundingBoxRight);
    const wmax = Math.max(...wides);
    if (!(wmax > 0)) continue;
    const sz = tw / wmax * 100, f = sz / 100;
    const asc0 = ms[0].actualBoundingBoxAscent * f, descL = ms[n - 1].actualBoundingBoxDescent * f;
    const pitch = n > 1 ? (th - asc0 - descL) / (n - 1) : 0;
    if (n > 1 && pitch < sz * 0.6) continue;
    rc.clearRect(0, 0, mw, mh);
    rc.save(); rc.scale(s, s); rc.font = ff(sz); rc.fillStyle = '#fff';
    lines.forEach((l, i) => {
      const lw = wides[i] * f, lx = ms[i].actualBoundingBoxLeft * f;
      rc.fillText(l, al === 'center' ? (tw - lw) / 2 + lx : al === 'right' ? tw - lw + lx : lx, asc0 + i * pitch);
    });
    rc.restore();
    const d = rc.getImageData(0, 0, mw, mh).data;
    let inter = 0, uni = 0;
    for (let i = 0; i < mask.length; i++) { const a = d[i * 4 + 3] > 110 ? 1 : 0; inter += a & mask[i]; uni += a | mask[i]; }
    const iou = uni ? inter / uni : 0;
    if (!best || iou > best.iou) best = { k, w, iou, sz, asc0, pitch };
  }
  return best;
}
// Jalankan konversi pada template yang sedang dibuka (dengan tampilan proses di pratinjau)
async function autoVector() {
  if (!cur || isLogo() || !cur.file) return;
  const st = $('stage'), save = $('ked-save');
  const busy = Object.assign(document.createElement('div'), { className: 'vec-busy',
    innerHTML: `<div class="spin"></div><b>Mengubah design jadi kode…</b><span>AI membaca panel, gradasi, teks & logo, lalu warna dan ukurannya diukur dari piksel. Bisa ±20–60 detik.</span>` });
  st.appendChild(busy); save.disabled = true;
  const it = cur;
  try {
    const r = await vectorize(it);
    if (cur !== it) return;
    Object.assign(it, { shapes: r.shapes, slots: r.slots, parts: r.parts });
    if (r.parts.length) it.img = r.img;
    else { it.file = ''; it.iw = 1080; it.ih = 1920; it.img = { x: 0.5, y: 0.5, w: 1 }; }
    layer = 'text'; slotI = 0; shapeI = 0; partI = 0; cutting = false;
    side(); draw();
    toast(`Selesai: ${r.shapes.length} bentuk, ${r.slots.length} kotak teks${r.parts.length ? `, ${r.parts.length} logo / gambar` : ''}. Cek & rapikan, lalu Simpan.`);
  } catch (err) {
    toast('Konversi otomatis gagal: ' + err.message + ' Design tetap dipakai sebagai gambar.');
  } finally { busy.remove(); save.disabled = false; }
}

// Ukuran logo setelah latar dihapus / tepi dipotong: rasio tinggi ikut gambar hasil
async function syncLogoSize() {
  const c = await keyedLogo(cur);
  cur._w = c.width; cur._h = c.height;
}
const itemH = () => (cur._h || cur.ih) / (cur._w || cur.iw) * cur.place.w * 1080;  // tinggi tampil item logo, px video
// Letakkan kotak {x, y, w} (titik tengah & lebar, pecahan layar) di pojok / tepi layar, dengan area aman Reels / TikTok
function placeAt(p, aspect, where) {
  const w = p.w * 1080, h = w * aspect, m = 48, top = 110, bottom = 300;
  p.x = +((where[1] === 'l' ? m + w / 2 : where[1] === 'r' ? 1080 - m - w / 2 : 540) / 1080).toFixed(4);
  p.y = +((where[0] === 't' ? top + h / 2 : where[0] === 'b' ? 1920 - bottom - h / 2 : 960) / 1920).toFixed(4);
}
const logoPos = (it, where) => placeAt(it.place, (it._h || it.ih) / (it._w || it.iw), where);
// Ubah lebar dengan tetap menempel ke pojok / tepi terdekat (atau tetap di tengah)
function resizeKeep(p, aspect, w) {
  const nx = p.x < 0.4 ? 'l' : p.x > 0.6 ? 'r' : 'c', ny = p.y < 0.4 ? 't' : p.y > 0.6 ? 'b' : 'c';
  p.w = w;
  if (nx !== 'c' || ny !== 'c') placeAt(p, aspect, ny + nx);
}
const tplLogo = () => cur && !isLogo() && cur.logo?.on ? kitLogoItem(cur) : null;
const logoAspect = L => L ? L.ih / L.iw : 0.3;
const imgAspect = () => cur.ih / cur.iw;
const imgH = () => cur.img.h ?? cur.img.w * 1080 * imgAspect() / 1920;   // tinggi gambar design, pecahan tinggi layar
// Lepas rasio gambar design: tinggi jadi tetap & skala isi (logo / teks di design) dikunci di ukurannya sekarang
function unlockImg() {
  const I = cur.img;
  if (I.h == null) I.h = r4(imgH());
  if (I.k == null) I.k = r4(I.w * 1080 / cur.iw);
}
// Skala isi design (logo / teks di dalam gambar design), px layar per px gambar
const imgK = () => cur.img.k ?? cur.img.w * 1080 / cur.iw;
// Kotak gambar design di layar (px 1080x1920)
const imgRect = () => { const I = cur.img, w = I.w * 1080, h = imgH() * 1920; return { x: I.x * 1080 - w / 2, y: I.y * 1920 - h / 2, w, h }; };

const rng = (k, v, lo, hi, st, fmt) => `<div class="rrow"><input type="range" data-r="${k}" min="${lo}" max="${hi}" step="${st}" value="${v}"><output>${fmt(v)}</output></div>`;
const colr = (k, v) => `<div class="colr"><input type="color" data-c="${k}" value="${v.toLowerCase()}"><input type="text" data-ch="${k}" value="${v}" maxlength="7" spellcheck="false"></div>`;
const seg = (k, v, opts) => `<div class="seg" data-seg="${k}">${opts.map(([val, t]) => `<button type="button" data-v="${val}" class="${String(v) === String(val) ? 'on' : ''}">${t}</button>`).join('')}</div>`;
const POS6 = [['tl', 'Kiri atas'], ['tc', 'Tengah atas'], ['tr', 'Kanan atas'], ['bl', 'Kiri bawah'], ['bc', 'Tengah bawah'], ['br', 'Kanan bawah']];
const posGrid = attr => `<div class="pos">${POS6.map(([k, t]) => `<button type="button" ${attr}="${k}">${t}</button>`).join('')}</div>`;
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
      <div class="f"><div class="l">Posisi cepat <small>posisi bawaan di design & editor</small></div>${posGrid('data-pos')}<div class="hint">Atau geser logonya langsung di pratinjau.</div></div>
      <div class="f"><div class="l">Ukuran</div>${rng('pw', Math.round(it.place.w * 100), 5, 80, 1, v => v + '%')}</div>
      <div class="f"><div class="l">Opacity</div>${rng('op', it.opacity ?? 100, 10, 100, 1, v => v + '%')}</div>`;
    $('ked-b').innerHTML = h;
    $('stage-note').textContent = 'Geser logo · tarik pojoknya untuk ubah ukuran';
    return;
  }
  const hasLabel = it.slots.some(x => x.src === 'label'), logos = live('logo', it.kit);
  h += `<div class="f"><div class="l">Tampil di clip</div>${seg('show', it.show, [['all', 'Sepanjang clip'], ['hook', 'Detik awal saja']])}</div>
    <div class="f"><div class="l">Lapisan <small>klik juga bisa langsung di pratinjau</small></div>
    <div class="slot-tabs">
      ${it.file && !it.img?.off ? `<button type="button" data-layer="img" class="${layer === 'img' ? 'on' : ''}">${ic('image')} Design</button>` : ''}
      ${it.shapes.map((x, i) => `<button type="button" data-shape="${i}" class="${layer === 'shape' && i === shapeI ? 'on' : ''}"><span class="shp" style="background:${shapeCss(x)}"></span>${esc(x.name)}</button>`).join('')}
      <button type="button" data-layer="logo" class="${layer === 'logo' ? 'on' : ''}">${ic('star')} Logo${it.logo?.on ? '' : ' (mati)'}</button>
      ${it.parts.map((x, i) => `<button type="button" data-part="${i}" class="${layer === 'part' && i === partI ? 'on' : ''}">${ic('scissors')} Bagian ${i + 1}${x.hide ? ' (disembunyikan)' : ''}</button>`).join('')}
      ${it.slots.map((x, i) => `<button type="button" data-slot="${i}" class="${layer === 'text' && i === slotI ? 'on' : ''}">${esc(x.name)}</button>`).join('')}
      <button type="button" data-add-shape>${ic('plus')} Bentuk</button>
      ${hasLabel ? '' : `<button type="button" data-add-label>${ic('plus')} Teks tambahan</button>`}</div></div>
    ${it.file && !it.img?.off ? `<div class="vec-cta"><b>Design ini masih dipakai sebagai gambar utuh.</b>
      <span>Ubah otomatis jadi kode: panel, gradasi, kotak & teks bisa diedit; logo & ikon tetap gambar. Butuh internet, ±20–60 detik.</span>
      <button class="btn sm primary" type="button" data-vec>${ic('sparkles')} Ubah jadi kode otomatis</button></div>` : ''}
    <div class="hr"></div>`;
  if (!layer) {
    h += `<div class="hint">Klik lapisan di pratinjau atau di atas untuk mengeditnya. Penanda hanya muncul di lapisan yang dipilih.</div>`;
  } else if (layer === 'img') {
    h += `<div class="gt">Gambar design</div>
      <div class="hint">Geser gambar di pratinjau. Titik pojok / kanan / bawah = ubah panjang & tinggi latar. Boleh keluar sebagian dari layar.</div>
      <div class="hint">Panjang & tinggi hanya mengubah latar polos / gradasi (bagian gelap transparan & garis). Logo, teks & ikon di design tetap ukurannya; ukurannya diatur sendiri lewat "Ukuran logo & isi design".</div>
      <div class="f"><div class="l">Panjang (lebar)</div>${rng('iw', Math.round(it.img.w * 100), 5, 300, 1, v => v + '%')}</div>
      <div class="f"><div class="l">Tinggi</div>${rng('ih', Math.round(imgH() * 100), 1, 200, 1, v => v + '%')}</div>
      <div class="f"><div class="l">Ukuran logo & isi design</div>${rng('ik', Math.round(imgK() * 100), 20, 250, 1, v => v + '%')}</div>
      ${it.img.h != null ? `<button class="btn sm" type="button" data-ipos="ratio" style="margin-top:8px">${ic('reset')} Kembalikan bentuk asli</button>` : ''}
      <div class="f"><div class="l">Posisi cepat</div><div class="pos">
        <button type="button" data-ipos="t">Atas</button><button type="button" data-ipos="c">Tengah</button><button type="button" data-ipos="b">Bawah</button>
        <button type="button" data-ipos="h">Tengahkan ↔</button><button type="button" data-ipos="full">Latar penuh layar</button></div></div>
      <div class="hr"></div>
      <div class="gt">Pisahkan bagian design</div>
      <div class="hint">Untuk memindah elemen yang menyatu di gambar, mis. teks <b>Source:</b> atau logo di dalam design: klik tombol ini, lalu tarik kotak di sekitar elemennya di pratinjau. Bagian itu jadi lapisan sendiri yang bisa digeser, diubah ukurannya, atau disembunyikan.</div>
      <button class="btn sm${cutting ? ' primary' : ''}" type="button" data-cut style="margin-top:8px">${ic('scissors')} ${cutting ? 'Tarik kotak di pratinjau… (klik untuk batal)' : 'Pisahkan bagian'}</button>
      <div class="hr"></div>
      <div class="gt">Ganti dengan bentuk kode</div>
      <div class="hint">Panel, kotak, strip & gradasi lebih baik dibuat lewat <b>+ Bentuk</b>: warnanya bisa diganti dan tetap tajam. Setelah bentuknya siap, hapus gambar design ini. Logo tetap dari lapisan Logo.</div>
      <button class="btn sm danger" type="button" data-img-rm style="margin-top:8px">${ic('trash')} Hapus gambar design</button>`;
  } else if (layer === 'shape') {
    const S = it.shapes[shapeI];
    h += `<div class="gt">Bentuk</div>
      <div class="hint" style="margin-bottom:4px">Digambar kode, jadi warna & ukurannya bisa diubah kapan saja. Geser & tarik pojoknya di pratinjau, boleh keluar sebagian dari layar.</div>
      <div class="f"><div class="l">Nama</div><input class="input" data-sh="name" value="${esc(S.name)}" maxlength="30"></div>
      <div class="f"><div class="l">Isi</div>${seg('sg', S.g, [['', 'Warna polos'], ['v', 'Gradasi ↓'], ['h', 'Gradasi →']])}</div>
      ${S.g ? `<div class="two"><div class="f"><div class="l">Warna awal</div>${colr('sh.c', S.c)}</div>
        <div class="f"><div class="l">Warna akhir</div>${colr('sh.c2', S.c2)}</div></div>
        <div class="f"><div class="l">Opacity awal</div>${rng('sa', S.a, 0, 100, 1, v => v + '%')}</div>
        <div class="f"><div class="l">Opacity akhir</div>${rng('sa2', S.a2, 0, 100, 1, v => v + '%')}</div>
        <div class="hint">Opacity 0% di salah satu ujung = memudar ke transparan, cocok untuk bayangan di atas panel.</div>`
      : `<div class="f"><div class="l">Warna</div>${colr('sh.c', S.c)}</div>
        <div class="f"><div class="l">Opacity</div>${rng('sa', S.a, 0, 100, 1, v => v + '%')}</div>`}
      <div class="f"><div class="l">Sudut membulat</div>${rng('sr', S.r, 0, 200, 1, v => v + ' px')}</div>
      <div class="f"><div class="l">Garis tepi</div>${rng('sbw', S.bw, 0, 40, 1, v => v ? v + ' px' : 'tidak ada')}</div>
      ${S.bw ? `<div class="f"><div class="l">Warna garis</div>${colr('sh.bc', S.bc)}</div>` : ''}
      ${it.file ? `<div class="f"><div class="l">Lapisan</div>${seg('stop', S.top ? 1 : 0, [[0, 'Di belakang design'], [1, 'Di depan design']])}</div>` : ''}
      <div class="f"><div class="l">Posisi cepat</div><div class="pos">
        <button type="button" data-shq="fw">Lebar penuh</button><button type="button" data-shq="h">Tengahkan ↔</button><button type="button" data-shq="bot">Tempel ke bawah</button>
        <button type="button" data-shq="up">Naikkan lapisan</button><button type="button" data-shq="down">Turunkan lapisan</button><button type="button" data-shq="dup">Duplikat</button></div></div>
      <button class="btn sm danger" type="button" data-shq="del" style="margin-top:12px">${ic('trash')} Hapus bentuk ini</button>`;
  } else if (layer === 'part') {
    const P = it.parts[partI];
    h += `<div class="gt">Bagian ${partI + 1}</div>
      <div class="hint">Geser bagian ini ke mana saja. Pojok = ubah ukuran (rasio tetap), titik kanan / bawah = ubah panjang / tinggi.</div>
      <div class="f"><div class="l">Panjang (lebar)</div>${rng('qw', Math.round(P.w * 1000) / 10, 0.5, 150, 0.5, v => v + '%')}</div>
      <div class="f"><div class="l">Tinggi</div>${rng('qh', Math.round(P.h * 1000) / 10, 0.5, 100, 0.5, v => v + '%')}</div>
      <label class="chk"><input type="checkbox" data-q-hide ${P.hide ? 'checked' : ''}> Sembunyikan (hapus bagian ini dari design)</label>
      <label class="chk"><input type="checkbox" data-q-fill ${P.fill ? 'checked' : ''}> Isi bekas area dengan warna sekitarnya</label>
      <div class="hint">Matikan kalau bekas area malah terlihat aneh (mis. latar bermotif); bekas area lalu jadi transparan.</div>
      <label class="chk"><input type="checkbox" data-q-key ${P.key ? 'checked' : ''}> Hapus latar bagian ini (sisakan teks / logonya saja)</label>
      ${P.key ? `<div class="f"><div class="l">Toleransi warna latar</div>${rng('qk', P.key, 2, 100, 1, v => v)}</div>
        <div class="hint">Naikkan kalau masih ada sisa latar, turunkan kalau teks / logonya ikut terhapus.</div>` : ''}
      <div class="f"><div class="pos" style="grid-template-columns:1fr 1fr"><button type="button" data-q="h">Tengahkan ↔</button><button type="button" data-q="home">Kembali ke posisi asal</button></div></div>
      <button class="btn sm danger" type="button" data-q="merge" style="margin-top:12px">${ic('merge')} Gabungkan kembali ke design</button>`;
  } else if (layer === 'logo') {
    const lg = it.logo;
    h += `<div class="gt">Logo di design ini</div>`;
    if (!logos.length) h += `<div class="hint">Akun ini belum punya logo. Tutup editor ini, lalu klik <b>Tambah logo</b> di bagian Logo.</div>`;
    else {
      h += `<label class="chk"><input type="checkbox" data-lg-on ${lg.on ? 'checked' : ''}> Tampilkan logo di design ini</label>`;
      if (lg.on) h += `${logos.length > 1 ? `<div class="f"><div class="l">Logo</div><select class="input" data-lg-id>${logos.map(L => `<option value="${L.id}" ${kitLogoItem(it)?.id === L.id ? 'selected' : ''}>${esc(L.name)}</option>`).join('')}</select></div>` : ''}
        <div class="f"><div class="l">Posisi cepat <small>di dalam area aman Reels</small></div>${posGrid('data-lpos')}<div class="hint">Atau geser logo langsung di pratinjau, ke mana saja di layar.</div></div>
        <div class="f"><div class="l">Ukuran</div>${rng('lw', Math.round(lg.w * 100), 3, 80, 1, v => v + '%')}</div>
        <div class="f"><div class="l">Opacity</div>${rng('lop', lg.opacity ?? 100, 10, 100, 1, v => v + '%')}</div>`;
    }
  } else {
    const s = it.slots[slotI];
    h += `<div class="gt">Kotak teks</div>
      <div class="hint" style="margin-bottom:4px">Geser & tarik pojok kotak di pratinjau. Kotak bebas di mana saja di layar, tidak harus di atas gambar design.</div>
      <div class="f"><div class="l">Nama kotak <small>${s.src === 'text' ? 'diisi hook / judul clip' : s.src === 'static' ? 'tulisan tetap dari design' : 'diisi manual di editor, mis. judul film'}</small></div><input class="input" data-s="name" value="${esc(s.name)}" maxlength="30"></div>
      <div class="f"><div class="l">${s.src === 'text' ? 'Contoh teks (pratinjau)' : s.src === 'static' ? 'Teks' : 'Teks bawaan'}</div><textarea class="input" data-s="sample" rows="2" maxlength="200" placeholder="${s.src === 'text' ? esc(DEMO.text) : 'mis. Agak Laen 2'}">${esc(s.sample)}</textarea>
        ${s.src === 'text' ? '<div class="hint">Apit kata dengan *bintang* untuk warna sorotan.</div>' : s.src === 'static' ? '<div class="hint">Selalu tampil sama di setiap clip.</div>' : '<div class="hint">Bisa diganti per clip di editor.</div>'}</div>
      <div class="f"><div class="l">Lapisan teks</div>${seg('under', s.under ? 1 : 0, [[0, 'Di depan design'], [1, 'Di belakang design']])}
        <div class="hint">"Di belakang" untuk design yang punya bagian transparan / berlubang tempat teks terlihat.</div></div>
      <div class="f"><div class="l">Posisi cepat</div><div class="pos"><button type="button" data-spos="h">Tengahkan ↔</button><button type="button" data-spos="fw">Lebar penuh</button><button type="button" data-spos="img">Pas di design</button></div></div>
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
      ${s.src !== 'text' ? `<button class="btn sm danger" type="button" data-rm-label style="margin-top:14px">${ic('trash')} Hapus kotak ini</button>` : ''}`;
  }
  $('ked-b').innerHTML = h;
  $('stage-note').textContent = cutting ? 'Tarik kotak di sekitar bagian design yang mau dipisah' : 'Klik & geser lapisan · tarik titik = ubah ukuran · panah = geser halus';
  $('stage').classList.toggle('cutting', cutting);
}
// Contoh warna bentuk di tombol lapisan
const shapeCss = S => {
  const c = (h, a) => { const n = parseInt(h.slice(1), 16); return `rgba(${n >> 16},${n >> 8 & 255},${n & 255},${Math.max(a, 15) / 100})`; };
  return S.g ? `linear-gradient(${S.g === 'h' ? 'to right' : 'to bottom'},${c(S.c, S.a)},${c(S.c2, S.a2)})` : c(S.c, S.a);
};
function pick(l, i) {
  const changed = l !== layer || (l === 'text' && i !== slotI) || (l === 'part' && i !== partI) || (l === 'shape' && i !== shapeI);
  layer = l;
  if (l === 'text') slotI = i;
  if (l === 'part') partI = i;
  if (l === 'shape') shapeI = i;
  if (changed) side();
}

$('ked-b').addEventListener('input', async e => {
  const t = e.target, s = cur.slots?.[slotI], S = cur.shapes?.[shapeI];
  if (t.dataset.f) cur[t.dataset.f] = t.value;
  else if (t.dataset.sh) { S.name = t.value; const b = document.querySelector(`[data-shape="${shapeI}"]`); if (b) b.lastChild.textContent = t.value || '…'; }
  else if (t.dataset.s && t.tagName !== 'SELECT') { s[t.dataset.s] = t.value; if (t.dataset.s === 'name') document.querySelector(`[data-slot="${slotI}"]`).textContent = t.value || '…'; }
  else if (t.dataset.r) {
    const v = +t.value, r = t.dataset.r;
    t.nextElementSibling.textContent = { pw: v + '%', op: v + '%', iw: v + '%', ih: v + '%', ik: v + '%', qw: v + '%', qh: v + '%', lw: v + '%', lop: v + '%', lh: v.toFixed(2), pad: v + ' px',
      sa: v + '%', sa2: v + '%', sr: v + ' px', sbw: v ? v + ' px' : 'tidak ada' }[r] ?? v;
    const shk = { sa: 'a', sa2: 'a2', sr: 'r', sbw: 'bw' }[r];
    if (shk) { S[shk] = v; if (shk === 'a' || shk === 'a2') delete S.am; const b = document.querySelector(`[data-shape="${shapeI}"] .shp`); if (b) b.style.background = shapeCss(S); }
    else if (r === 'pw') resizeKeep(cur.place, (cur._h || cur.ih) / (cur._w || cur.iw), v / 100);   // ukuran logo (item logo)
    else if (r === 'op') cur.opacity = v;
    else if (r === 'tol') { cur._tol = v; await syncLogoSize(); }
    else if (r === 'ik') { unlockImg(); cur.img.k = v / 100; }
    else if (r === 'iw' || r === 'ih') {
      // Panjang & tinggi gambar design diatur terpisah (rasio dilepas), dari titik tengah
      unlockImg();
      cur.img[r === 'iw' ? 'w' : 'h'] = v / 100;
    } else if (r === 'qw') cur.parts[partI].w = v / 100;
    else if (r === 'qh') cur.parts[partI].h = v / 100;
    else if (r === 'qk') cur.parts[partI].key = v;
    else if (r === 'lw') resizeKeep(cur.logo, logoAspect(tplLogo()), v / 100);
    else if (r === 'lop') cur.logo.opacity = v;
    else s[r] = v;
  } else if (t.dataset.c || t.dataset.ch) {
    const k = t.dataset.c || t.dataset.ch, v = t.dataset.c ? t.value.toUpperCase() : ('#' + t.value.replace(/[^0-9a-f]/gi, '')).toUpperCase();
    if (!/^#[0-9A-F]{6}$/.test(v)) return;
    if (k.startsWith('sh.')) { S[k.slice(3)] = v; const b = document.querySelector(`[data-shape="${shapeI}"] .shp`); if (b) b.style.background = shapeCss(S); }
    else s[k] = v;
    const box = t.closest('.colr'); box.querySelector('[data-c]').value = v.toLowerCase(); if (t.dataset.c) box.querySelector('[data-ch]').value = v;
  }
  draw();
});
$('ked-b').addEventListener('change', async e => {
  const t = e.target, s = cur.slots?.[slotI];
  if (t.dataset.r === 'sbw') return side();   // pilihan warna garis muncul / hilang setelah slider dilepas
  if (t.matches('select[data-s]')) {
    s[t.dataset.s] = t.value;
    if (t.dataset.s === 'font') { const F = FONTS.find(f => f.k === t.value); if (!F || !F.w.includes(+s.weight)) s.weight = ''; side(); }
  } else if (t.dataset.sb) s[t.dataset.sb] = t.checked;
  else if (t.matches('[data-key]')) { cur._key = t.checked; await syncLogoSize(); if (!cur.id) logoPos(cur, 'tl'); side(); }
  else if (t.matches('[data-lg-on]')) { cur.logo.on = t.checked; side(); }
  else if (t.matches('[data-q-hide]')) { cur.parts[partI].hide = t.checked; side(); }
  else if (t.matches('[data-q-fill]')) cur.parts[partI].fill = t.checked;
  else if (t.matches('[data-q-key]')) { cur.parts[partI].key = t.checked ? 24 : 0; side(); }
  else if (t.matches('[data-lg-id]')) {
    // Logo lain: ukuran & posisi bawaan ikut pengaturan logo itu
    const L = live('logo', cur.kit).find(x => x.id === t.value);
    if (L) Object.assign(cur.logo, { id: L.id, x: L.place.x, y: L.place.y, w: L.place.w, opacity: L.opacity ?? 100 });
    side();
  }
  draw();
});
$('ked-b').addEventListener('click', e => {
  const b = e.target.closest('button');
  if (!b) return;
  if (b.closest('[data-seg]')) {
    const k = b.closest('[data-seg]').dataset.seg;
    if (k === 'show') cur.show = b.dataset.v;
    else if (k === 'sg') { cur.shapes[shapeI].g = b.dataset.v; side(); }
    else if (k === 'stop') cur.shapes[shapeI].top = b.dataset.v === '1';
    else if (k === 'under') cur.slots[slotI].under = b.dataset.v === '1';
    else cur.slots[slotI][k] = b.dataset.v;
    b.parentElement.querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b));
  } else if (b.dataset.slot != null) pick('text', +b.dataset.slot);
  else if (b.dataset.shape != null) pick('shape', +b.dataset.shape);
  else if (b.matches('[data-add-shape]')) {
    if (cur.shapes.length >= 16) return toast('Maksimal 16 bentuk per design.');
    cur.shapes.push(newShape(cur.shapes.length + 1));
    layer = 'shape'; shapeI = cur.shapes.length - 1; side();
  } else if (b.dataset.shq) {
    const A = cur.shapes, S = A[shapeI], v = b.dataset.shq;
    if (v === 'fw') { S.x = 0; S.w = 1; }
    else if (v === 'h') S.x = r4((1 - S.w) / 2);
    else if (v === 'bot') S.y = r4(1 - S.h);
    else if (v === 'dup') { A.splice(shapeI + 1, 0, { ...S, name: S.name + ' 2', y: r4(S.y + 0.02) }); shapeI++; }
    // Urutan lapisan: bentuk berikutnya digambar di atas yang sebelumnya
    else if (v === 'up' && shapeI < A.length - 1) { [A[shapeI], A[shapeI + 1]] = [A[shapeI + 1], A[shapeI]]; shapeI++; }
    else if (v === 'down' && shapeI > 0) { [A[shapeI], A[shapeI - 1]] = [A[shapeI - 1], A[shapeI]]; shapeI--; }
    else if (v === 'del') { A.splice(shapeI, 1); shapeI = 0; layer = A.length ? 'shape' : 'text'; slotI = 0; }
    side();
  } else if (b.matches('[data-img-rm]')) {
    (async () => {
      if (!await bcConfirm({ title: 'Hapus gambar design?', text: 'Template ini lalu hanya memakai bentuk kode, kotak teks & logo. Bagian yang sudah dipisah ikut hilang. Belum tersimpan sampai kamu klik Simpan.' })) return;
      cur.file = ''; cur.iw = 1080; cur.ih = 1920; cur.img = { x: 0.5, y: 0.5, w: 1 }; cur.parts = []; cutting = false;
      layer = cur.shapes.length ? 'shape' : 'text'; shapeI = slotI = 0;
      side(); draw();
    })();
    return;
  }
  else if (b.dataset.part != null) pick('part', +b.dataset.part);
  else if (b.matches('[data-cut]')) { cutting = !cutting; side(); }
  else if (b.dataset.q) {
    const P = cur.parts[partI], v = b.dataset.q;
    if (v === 'h') P.x = 0.5;
    else if (v === 'home') Object.assign(P, partHome(P));
    else { cur.parts.splice(partI, 1); layer = 'img'; }
    side();
  }
  else if (b.dataset.layer) pick(b.dataset.layer);
  else if (b.matches('[data-add-label]')) {
    const m = cur.slots[0], y = Math.min(0.92, m.y + m.h + 0.01);
    cur.slots.push(newSlot('label', { x: m.x, y, w: r4(m.w * 0.6), h: Math.min(0.05, 0.99 - y) }));
    cur.slots.at(-1).size = 44;
    layer = 'text'; slotI = cur.slots.length - 1; side();
  } else if (b.matches('[data-rm-label]')) { cur.slots.splice(slotI, 1); slotI = 0; side(); }
  else if (b.matches('[data-vec]')) { autoVector(); return; }
  else if (b.dataset.pos) logoPos(cur, b.dataset.pos);
  else if (b.dataset.lpos) placeAt(cur.logo, logoAspect(tplLogo()), b.dataset.lpos);
  else if (b.dataset.ipos) {
    const I = cur.img, hh = imgH(), v = b.dataset.ipos;
    // Latar penuh layar: hanya latar yang diregangkan, logo & isi design tetap ukurannya
    if (v === 'full') { unlockImg(); Object.assign(I, { x: 0.5, y: 0.5, w: 1, h: 1 }); }
    // Bentuk asli: rasio gambar kembali, ukuran logo & isi design dipertahankan
    else if (v === 'ratio') { I.w = r4(imgK() * cur.iw / 1080); delete I.h; delete I.k; }
    else if (v === 'h') I.x = 0.5;
    else I.y = r4(v === 't' ? hh / 2 : v === 'b' ? 1 - hh / 2 : 0.5);
    side();
  } else if (b.dataset.spos) {
    const s = cur.slots[slotI], v = b.dataset.spos;
    if (v === 'h') s.x = r4((1 - s.w) / 2);
    else if (v === 'fw') { s.x = 0.06; s.w = 0.88; }
    else {
      // Kotak teks = area gambar design (dipotong ke layar)
      const I = cur.img, w = I.w, hh = imgH();
      s.x = r4(Math.max(0, I.x - w / 2)); s.y = r4(Math.max(0, I.y - hh / 2));
      s.w = r4(Math.min(1, I.x + w / 2) - s.x); s.h = r4(Math.min(1, I.y + hh / 2) - s.y);
    }
  } else return;
  draw();
});

// Posisi asal bagian design di layar (tempat area itu di gambar design sekarang)
// Peta sumber ↔ layar gambar design (ikut regangan pintar kalau panjang / tinggi diubah)
function imgMap() {
  const R = imgRect(), m = kitImgMaps(cur, cur.iw, cur.ih, R.w, R.h);
  return {
    R,
    toScr: (sx, sy) => m ? [R.x + kitMapPt(m.cx, sx * cur.iw), R.y + kitMapPt(m.cy, sy * cur.ih)] : [R.x + sx * R.w, R.y + sy * R.h],
    toSrc: (x, y) => m ? [kitMapPt(m.cx, x - R.x, true) / cur.iw, kitMapPt(m.cy, y - R.y, true) / cur.ih] : [(x - R.x) / R.w, (y - R.y) / R.h],
  };
}
function partHome(P) {
  const M = imgMap(), [x0, y0] = M.toScr(P.sx, P.sy), [x1, y1] = M.toScr(P.sx + P.sw, P.sy + P.sh);
  return { x: r4((x0 + x1) / 2 / 1080), y: r4((y0 + y1) / 2 / 1920), w: r4((x1 - x0) / 1080), h: r4((y1 - y0) / 1920) };
}

// Pratinjau 1080x1920: latar contoh video + template persis seperti di clip; kotak interaksi tiap lapisan di atasnya.
// Penanda (garis, label, titik ubah ukuran) hanya terlihat di lapisan yang dipilih; lainnya samar saat disorot kursor.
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
  // handles: 'c' = pojok saja (rasio tetap), 'ces' = pojok + titik kanan (panjang) + titik bawah (tinggi), 'free' = pojok bebas
  const s = W / 1080, box = (cls, attrs, x, y, w, h, tag, handles = 'c') =>
    `<div class="${cls}" ${attrs} style="left:${x * s}px;top:${y * s}px;width:${w * s}px;height:${h * s}px">${tag ? `<span class="tg">${tag}</span>` : ''}`
    + `<span class="rs" data-rs="${handles === 'free' ? 'f' : 'c'}"></span>${handles === 'ces' ? '<span class="re" data-rs="e"></span><span class="rb" data-rs="s"></span>' : ''}</div>`;
  let html = '';
  if (isLogo()) {
    const w = cur.place.w * 1080, h = itemH(), x = cur.place.x * 1080 - w / 2, y = cur.place.y * 1920 - h / 2;
    g.globalAlpha = (cur.opacity ?? 100) / 100;
    g.drawImage(art, x * k, y * k, w * k, h * k);
    g.globalAlpha = 1;
    html = box('itembox on', 'data-drag="item"', x, y, w, h, '');
  } else {
    g.drawImage(art, 0, 0, cv.width, cv.height);
    if (cur.file && !cur.img.off) {
      const R = imgRect();
      html += box(`itembox${layer === 'img' ? ' on' : ''}`, 'data-drag="item"', R.x, R.y, R.w, R.h, 'Design', 'ces');
    }
    html += cur.shapes.map((S, i) => box(`itembox${layer === 'shape' && i === shapeI ? ' on' : ''}`, `data-drag="shape" data-i="${i}"`,
      S.x * 1080, S.y * 1920, S.w * 1080, S.h * 1920, esc(S.name), 'free')).join('');
    html += cur.parts.map((P, i) => box(`itembox part${P.hide ? ' hid' : ''}${layer === 'part' && i === partI ? ' on' : ''}`, `data-drag="part" data-i="${i}"`,
      (P.x - P.w / 2) * 1080, (P.y - P.h / 2) * 1920, P.w * 1080, P.h * 1920, 'Bagian ' + (i + 1), 'ces')).join('');
    const L = tplLogo();
    if (L) {
      const lw = cur.logo.w * 1080, lh = lw * logoAspect(L);
      html += box(`itembox${layer === 'logo' ? ' on' : ''}`, 'data-drag="logo"', cur.logo.x * 1080 - lw / 2, cur.logo.y * 1920 - lh / 2, lw, lh, 'Logo');
    }
    html += cur.slots.map((sl, i) => {
      const pad = Math.min(sl.pad || 0, sl.w * 1080 * 0.45) * s;
      return box(`slot${layer === 'text' && i === slotI ? ' on' : ''}`, `data-drag="slot" data-i="${i}"`, sl.x * 1080, sl.y * 1920, sl.w * 1080, sl.h * 1920,
        esc(sl.name) + '</span>' + (pad ? `<span class="pd" style="left:${pad}px;right:${pad}px">` : '<span hidden>'), 'free');
    }).join('');
  }
  $('boxes').innerHTML = html + '<div class="cutbox" id="cutbox" hidden></div>';
}
addEventListener('resize', () => draw());

// Geser / ubah ukuran lapisan. Ukuran diubah dari titik kanan / bawah / pojok kanan bawah; pojok kiri atas tetap.
let drag = null;
const snapC = c => Math.abs(c - 0.5) < 8 / 1080 ? 0.5 : c;   // menempel ke tengah layar
// Kotak {x, y, w} + tinggi oh (pecahan layar). mode 'c' = skala dengan rasio tetap, 'e' = panjang, 's' = tinggi. Hasil: tinggi baru.
function resizeBox(p, o, oh, mode, dx, dy) {
  const left = o.x * 1080 - o.w * 540, top = o.y * 1920 - oh * 960;
  let w = o.w, h = oh;
  if (mode === 'c') { const f = Math.max(0.03, (o.w * 1080 + dx) / (o.w * 1080)); w = o.w * f; h = oh * f; }
  else if (mode === 'e') w = Math.max(0.005, o.w + dx / 1080);
  else if (mode === 'f') { w = Math.max(0.005, o.w + dx / 1080); h = Math.max(0.003, oh + dy / 1920); }
  else h = Math.max(0.003, oh + dy / 1920);
  p.w = r4(w); p.x = r4((left + w * 540) / 1080); p.y = r4((top + h * 960) / 1920);
  return r4(h);
}
$('stage').addEventListener('pointerdown', e => {
  if (!cur) return;
  const s = $('stage').clientWidth / 1080, sr = $('stage').getBoundingClientRect();
  if (cutting) {
    e.preventDefault();
    drag = { kind: 'cut', s, x0: (e.clientX - sr.left) / s, y0: (e.clientY - sr.top) / s };
    $('stage').setPointerCapture(e.pointerId);
    return;
  }
  const el = e.target.closest('[data-drag]');
  if (!el) { if (!isLogo() && layer) { layer = null; side(); draw(); } return; }   // klik area kosong: lepas pilihan
  e.preventDefault();
  const mode = e.target.dataset.rs || '', kind = el.dataset.drag;
  if (kind === 'slot') {
    pick('text', +el.dataset.i);
    drag = { kind, mode, sx: e.clientX, sy: e.clientY, o: { ...cur.slots[slotI] }, s };
  } else if (kind === 'part') {
    pick('part', +el.dataset.i);
    drag = { kind, mode, sx: e.clientX, sy: e.clientY, o: { ...cur.parts[partI] }, s };
  } else if (kind === 'shape') {
    pick('shape', +el.dataset.i);
    drag = { kind, mode, sx: e.clientX, sy: e.clientY, o: { ...cur.shapes[shapeI] }, s };
  } else {
    if (!isLogo()) pick(kind === 'logo' ? 'logo' : 'img');
    const p = kind === 'logo' ? cur.logo : isLogo() ? cur.place : cur.img;
    drag = { kind, mode, sx: e.clientX, sy: e.clientY, o: { ...p }, oh: kind === 'item' && !isLogo() ? imgH() : null, s };
  }
  draw();
  $('stage').setPointerCapture(e.pointerId);
});
$('stage').addEventListener('pointermove', e => {
  if (!drag) return;
  const dx = (e.clientX - drag.sx) / drag.s, dy = (e.clientY - drag.sy) / drag.s, m = drag.mode;
  let o = drag.o;
  if (drag.kind === 'cut') {
    const sr = $('stage').getBoundingClientRect(), x1 = (e.clientX - sr.left) / drag.s, y1 = (e.clientY - sr.top) / drag.s;
    drag.r = { x: Math.min(drag.x0, x1), y: Math.min(drag.y0, y1), w: Math.abs(x1 - drag.x0), h: Math.abs(y1 - drag.y0) };
    const c = $('cutbox');
    c.hidden = false;
    Object.assign(c.style, { left: drag.r.x * drag.s + 'px', top: drag.r.y * drag.s + 'px', width: drag.r.w * drag.s + 'px', height: drag.r.h * drag.s + 'px' });
    return;
  }
  if (drag.kind === 'slot') {
    const sl = cur.slots[slotI];
    if (!m) {
      sl.x = r4(Math.max(0, Math.min(1 - o.w, o.x + dx / 1080)));
      sl.x = r4(snapC(sl.x + sl.w / 2) - sl.w / 2);
      sl.y = r4(Math.max(0, Math.min(1 - o.h, o.y + dy / 1920)));
    } else {
      sl.w = r4(Math.max(0.03, Math.min(1 - o.x, o.w + dx / 1080)));
      sl.h = r4(Math.max(0.01, Math.min(1 - o.y, o.h + dy / 1920)));
    }
  } else if (drag.kind === 'shape') {
    // Bentuk: bebas, boleh keluar sebagian dari layar; menempel ke tepi layar & tengah
    const S = cur.shapes[shapeI], snap = (v, lim) => [0, lim].find(t => Math.abs(v - t) < 10) ?? v;
    if (!m) {
      S.x = r4(snap(snapC((o.x + o.w / 2) + dx / 1080) * 1080 - o.w * 540, 1080 - o.w * 1080) / 1080);
      S.y = r4(snap(o.y * 1920 + dy, 1920 - o.h * 1920) / 1920);
    } else {
      S.w = r4(Math.max(0.002, snap(o.x * 1080 + o.w * 1080 + dx, 1080) / 1080 - o.x));
      S.h = r4(Math.max(0.001, snap(o.y * 1920 + o.h * 1920 + dy, 1920) / 1920 - o.y));
    }
  } else {
    const p = drag.kind === 'part' ? cur.parts[partI] : drag.kind === 'logo' ? cur.logo : isLogo() ? cur.place : cur.img;
    if (!m) {
      p.x = r4(snapC(Math.max(-0.5, Math.min(1.5, o.x + dx / 1080))));
      p.y = r4(Math.max(-0.5, Math.min(1.5, o.y + dy / 1920)));
    } else if (drag.kind === 'part') p.h = resizeBox(p, o, o.h, m, dx, dy);
    else if (drag.kind === 'item' && !isLogo()) {
      // Gambar design: titik mana pun hanya mengubah panjang / tinggi latar; skala isi (logo di design) tetap
      if (o.h == null) { unlockImg(); drag.o = o = { ...o, h: p.h, k: p.k }; }
      p.h = resizeBox(p, o, o.h, m === 'c' ? 'f' : m, dx, dy);
    } else {
      // Logo: selalu rasio asli
      const a = drag.kind === 'logo' ? logoAspect(tplLogo()) : (cur._h || cur.ih) / (cur._w || cur.iw);
      resizeBox(p, o, o.w * 1080 * a / 1920, 'c', dx, dy);
    }
  }
  draw();
});
['pointerup', 'pointercancel'].forEach(ev => $('stage').addEventListener(ev, () => {
  const d = drag;
  drag = null;
  if (!d) return;
  if (d.kind === 'cut') {
    cutting = false;
    // Area yang ditarik (dipotong ke kotak gambar design) jadi bagian baru, tetap di tempatnya sampai digeser
    const R = imgRect(), r = d.r || { x: 0, y: 0, w: 0, h: 0 };
    const x0 = Math.max(r.x, R.x), y0 = Math.max(r.y, R.y), x1 = Math.min(r.x + r.w, R.x + R.w), y1 = Math.min(r.y + r.h, R.y + R.h);
    if (x1 - x0 < 6 || y1 - y0 < 6) { toast('Tarik kotak di atas gambar design.'); side(); draw(); return; }
    const M = imgMap(), [ax, ay] = M.toSrc(x0, y0), [bx, by] = M.toSrc(x1, y1);
    const P = { sx: r4(ax), sy: r4(ay), sw: r4(bx - ax), sh: r4(by - ay), hide: false, fill: true };
    Object.assign(P, partHome(P));
    cur.parts.push(P);
    layer = 'part'; partI = cur.parts.length - 1;
    side(); draw();
    toast('Bagian dipisah. Geser ke mana saja, atau sembunyikan.');
    return;
  }
  if (d.mode) side();   // perbarui slider ukuran
}));
// Tombol panah: geser lapisan terpilih 1 px (Shift = 10 px)
document.addEventListener('keydown', e => {
  if (!cur || !/^Arrow/.test(e.key) || e.target.closest('input, textarea, select') || (!isLogo() && !layer)) return;
  e.preventDefault();
  const d = e.shiftKey ? 10 : 1, mx = e.key === 'ArrowLeft' ? -d : e.key === 'ArrowRight' ? d : 0, my = e.key === 'ArrowUp' ? -d : e.key === 'ArrowDown' ? d : 0;
  const p = isLogo() ? cur.place : layer === 'text' ? cur.slots[slotI] : layer === 'logo' ? cur.logo : layer === 'part' ? cur.parts[partI]
    : layer === 'shape' ? cur.shapes[shapeI] : cur.file ? cur.img : null;
  if (!p) return;
  p.x = r4(p.x + mx / 1080); p.y = r4(p.y + my / 1920);
  draw();
});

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
    else {
      const it = structuredClone(cur), old = it._legacy;
      Object.keys(it).filter(k => k.startsWith('_')).forEach(k => delete it[k]);
      if (old) delete it.id;   // template lama → design baru, versi lama tetap dipakai clip yang sudah ada
      await bk('save', { item: it });
      if (old) await bk('delete', { id: old });
    }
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
    try { await bk('kit_logo', { id: KIT_ID, logo_on: on, logo_pos: 'tl' }); paint(); toast(on ? 'Logo dipasang di semua design. Atur posisinya per design.' : 'Logo di semua design dimatikan.'); }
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
const editQ = new URLSearchParams(location.search).get('edit'), vec = new URLSearchParams(location.search).get('vec');
if (KIT_ID && editQ && CAN_EDIT) {
  history.replaceState(null, '', '?kit=' + KIT_ID);
  const it = KIT.items.find(x => x.id === editQ);
  if (it) openEditor(structuredClone(it)).then(() => vec && it.file ? autoVector() : toast('Geser kotak "Headline" ke area teks di design, lalu Simpan.'));
}
</script>
</body>
</html>
