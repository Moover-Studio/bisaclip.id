<?php
// Convert gambar: ubah format (mis. PNG → JPG, JPG → WEBP). Format: JPG, PNG, WEBP, AVIF, GIF, BMP, TIFF.
// API: convert_api.php, proses: tools/media_job.php → tools/convert_image.py.
require __DIR__ . '/config.php';
require_local();
ensure_dirs();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#0a0b0d">
<link rel="icon" type="image/png" href="assets/favicon-32.png">
<title>Convert · BisaClip</title>
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
<style>
  .eyebrow { font-size: 12px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; margin-bottom: 4px; }
  .head { padding: 18px 20px; background: linear-gradient(120deg, rgba(0, 88, 211, .14), transparent 55%), var(--surface); }
  .head h1 { font-size: 20px; margin: 0 0 4px; }
  .head p { margin: 0; font-size: 13px; color: var(--muted); line-height: 1.5; }
  .sec { margin-top: 18px; padding: 20px; }
  .sec h2 { font-size: 16px; margin: 0 0 4px; }
  .sec > p { margin: 0; font-size: 13px; color: var(--muted); }
  .scale { display: flex; gap: 4px; margin-top: 14px; padding: 4px; border: 1px solid var(--border); border-radius: 12px; background: var(--surface-2); width: fit-content; }
  .scale button { display: flex; flex-direction: column; align-items: flex-start; gap: 1px; padding: 8px 16px; border: 0; border-radius: 9px; background: transparent;
    color: var(--muted); font: inherit; cursor: pointer; text-align: left; }
  .scale button b { font-size: 15px; color: inherit; }
  .scale button small { font-size: 11.5px; }
  .scale button:hover { color: var(--text); }
  .scale button.on { background: var(--accent-soft); color: var(--accent-fg); }
  .drop { display: grid; place-items: center; gap: 8px; margin-top: 14px; padding: 34px 16px; border: 1.5px dashed var(--border-strong); border-radius: 14px;
    text-align: center; color: var(--muted); cursor: pointer; transition: border-color .15s, background .15s; }
  .drop:hover, .drop.over { border-color: var(--accent); background: var(--accent-soft); color: var(--text-2); }
  .drop .i { width: 28px; height: 28px; color: var(--accent-fg); }
  .drop b { color: var(--text); font-size: 15px; }
  .drop small { font-size: 12px; }
  .vnote { display: flex; gap: 8px; align-items: flex-start; margin: 12px 0 0 !important; font-size: 12.5px !important; line-height: 1.5; }
  .vnote .i { flex: none; width: 14px; height: 14px; margin-top: 2px; color: var(--accent-fg); }
  .item .vbadge { position: absolute; left: 4px; bottom: 4px; padding: 1px 5px; border-radius: 5px; background: rgba(0, 0, 0, .7); color: #fff; font-size: 10.5px; font-weight: 600; }
  .item .thw { position: relative; width: 64px; height: 64px; }
  .player-wrap { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; padding: 16px; background: rgba(0, 0, 0, .85); }
  .player-wrap[hidden] { display: none; }
  .player-wrap video { display: block; max-width: min(1100px, 100%); max-height: calc(100vh - 110px); border-radius: 12px; background: #000; }
  .warn { margin-top: 12px; padding: 10px 12px; border-radius: 10px; background: rgba(242, 153, 74, .12); color: #f5b97a; font-size: 12.5px; }
  .list { display: grid; gap: 10px; margin-top: 14px; }
  .item { display: grid; grid-template-columns: 64px minmax(0, 1fr) auto; gap: 14px; align-items: center; padding: 10px 12px 10px 10px;
    border: 1px solid var(--border); border-radius: 14px; background: var(--surface-2); }
  .item > * { min-width: 0; }
  .item .th { display: block; width: 64px; height: 64px; border-radius: 10px; object-fit: cover; background: var(--surface-3); }
  .item .th[data-cmp] { cursor: zoom-in; }
  .item .n { font-weight: 600; font-size: 14px; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .item .dim { margin-top: 2px; font-size: 12.5px; color: var(--muted); font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .item .dim b { color: var(--text-2); font-weight: 600; }
  .item .st { display: flex; align-items: center; gap: 6px; margin-top: 6px; font-size: 12px; line-height: 1; color: var(--muted); white-space: nowrap; }
  .item .st .i { width: 13px; height: 13px; flex: none; }
  .item .st.err { color: #ff8a80; white-space: normal; line-height: 1.4; }
  .item .st.ok { color: #4fd28a; }
  .item .st .sep { color: var(--muted); }
  .bar { flex: 1; max-width: 200px; height: 6px; border-radius: 999px; background: var(--surface-3); overflow: hidden; }
  .bar i { display: block; height: 100%; background: var(--accent); transition: width .4s; }
  .item .acts { display: flex; gap: 6px; align-items: center; justify-content: flex-end; }
  .item .acts .btn { white-space: nowrap; }
  .pill-ai, .pill-lz { font-size: 10.5px; font-weight: 700; letter-spacing: .02em; padding: 3px 6px; border-radius: 6px; line-height: 1; }
  .pill-ai { background: rgba(79, 210, 138, .14); color: #4fd28a; }
  .pill-lz { background: var(--surface-3); color: var(--muted); }
  /* Bandingkan sebelum / sesudah */
  .cmp-wrap { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; padding: 16px; background: rgba(0, 0, 0, .82); }
  .cmp-wrap[hidden] { display: none; }
  .cmp { position: relative; max-width: min(1100px, 100%); max-height: calc(100vh - 110px); overflow: hidden; border-radius: 12px; user-select: none; touch-action: none; cursor: ew-resize; }
  .cmp img { display: block; max-width: 100%; max-height: calc(100vh - 110px); }
  .cmp .before { position: absolute; inset: 0; overflow: hidden; }
  .cmp .before img { width: 100%; height: 100%; object-fit: fill; image-rendering: auto; }
  .cmp .line { position: absolute; top: 0; bottom: 0; width: 2px; margin-left: -1px; background: #fff; box-shadow: 0 0 8px rgba(0, 0, 0, .6); }
  .cmp .tag { position: absolute; top: 10px; padding: 3px 8px; border-radius: 6px; background: rgba(0, 0, 0, .6); color: #fff; font-size: 12px; font-weight: 600; }
  .cmp-bar { display: flex; gap: 8px; align-items: center; margin-top: 10px; color: var(--muted); font-size: 12.5px; }
  .cmp-box { display: grid; justify-items: center; }
  @media (max-width: 640px) {
    .item { grid-template-columns: 56px minmax(0, 1fr); gap: 12px; }
    .item .th { width: 56px; height: 56px; }
    .item .acts { grid-column: 1 / -1; justify-content: flex-start; padding-top: 10px; border-top: 1px solid var(--border); }
    .item .acts .grow { flex: 1; }
    .item .acts { gap: 4px; }
    .item .acts .lbl { display: none; }
  }

  .opts { display: grid; gap: 14px; margin-top: 14px; }
  .opt-l { font-size: 12px; font-weight: 600; color: var(--text-2); margin-bottom: 6px; display: flex; gap: 6px; align-items: baseline; }
  .opt-l small { font-weight: 400; color: var(--muted); }
  .scale { margin-top: 0; flex-wrap: wrap; }
  .save { color: #4fd28a; font-weight: 600; }
  .save.none { color: var(--muted); font-weight: 500; }

  .fmt-tag { display: inline-block; padding: 1px 6px; border-radius: 5px; background: var(--surface-3); color: var(--text-2); font-size: 11px; font-weight: 700; letter-spacing: .02em; }
  .fmt-tag.to { background: var(--accent-soft); color: var(--accent-fg); }
  .qrow { display: flex; align-items: center; gap: 12px; max-width: 420px; }
  .qrow input { flex: 1; }
  .qrow output { min-width: 36px; font-size: 13px; font-weight: 600; font-variant-numeric: tabular-nums; }
  .opt-hide { display: none; }
</style>
</head>
<body>
<div class="wrap narrow">
  <header class="topbar">
    <a class="back" href="index.php" title="Kembali ke Beranda" aria-label="Kembali ke Beranda"><?= icon('arrow-left') ?></a>
    <a class="brand" href="index.php"><img src="assets/logo-96.png" alt=""><span><b>Bisa</b>Clip</span></a>
  </header>

  <div class="card head">
    <div class="eyebrow"><span class="grad-text">Tool</span></div>
    <h1>Convert gambar</h1>
    <p>Ubah format gambar, misalnya PNG ke JPG, JPG ke WEBP, atau AVIF ke JPG supaya bisa dibuka di mana saja.</p>
  </div>

  <section class="card sec">
    <h2>Unggah gambar</h2>
    <p>JPG, PNG, WEBP, AVIF, GIF, BMP, atau TIFF, maks. 50 MB per gambar. Bisa pilih banyak sekaligus, semua diubah ke format yang dipilih.</p>
    <div class="opts">
      <div><div class="opt-l">Ubah ke</div>
        <div class="scale" role="radiogroup" aria-label="Format tujuan" data-group="to">
          <button type="button" data-v="jpg" role="radio"><b>JPG</b><small>Paling kompatibel</small></button>
          <button type="button" data-v="png" role="radio"><b>PNG</b><small>Tanpa turun kualitas</small></button>
          <button type="button" data-v="webp" role="radio"><b>WEBP</b><small>Kecil, untuk web</small></button>
          <button type="button" data-v="avif" role="radio"><b>AVIF</b><small>Paling kecil</small></button>
          <button type="button" data-v="gif" role="radio"><b>GIF</b><small>256 warna</small></button>
          <button type="button" data-v="bmp" role="radio"><b>BMP</b><small>Tanpa kompresi</small></button>
          <button type="button" data-v="tiff" role="radio"><b>TIFF</b><small>Cetak / arsip</small></button>
        </div></div>
      <div id="o-q"><div class="opt-l">Kualitas <small>makin tinggi makin bagus, file makin besar</small></div>
        <div class="qrow"><input type="range" id="q" min="40" max="100" step="1" aria-label="Kualitas"><output id="q-v"></output></div></div>
      <div id="o-bg"><div class="opt-l">Latar untuk bagian transparan <small>format ini tidak mendukung transparansi</small></div>
        <div class="scale" role="radiogroup" aria-label="Latar transparan" data-group="bg">
          <button type="button" data-v="white" role="radio"><b>Putih</b><small>Umum dipakai</small></button>
          <button type="button" data-v="black" role="radio"><b>Hitam</b><small>Untuk logo terang</small></button>
        </div></div>
    </div>
    <label class="drop" id="drop">
      <?= icon('upload') ?>
      <b>Klik atau tarik gambar ke sini</b>
      <small id="drop-sub"></small>
      <input type="file" id="file" accept="image/jpeg,image/png,image/webp,image/avif,image/gif,image/bmp,image/tiff,.avif,.tif,.tiff,.bmp" multiple hidden>
    </label>
  </section>

  <section class="card sec">
    <h2>Hasil</h2>
    <div class="list" id="list"><div class="empty"><span class="spin"></span></div></div>
  </section>
</div>

<div class="player-wrap" id="player" hidden>
  <div class="cmp-box"><img id="player-i" alt="" style="display:block;max-width:min(1100px,100%);max-height:calc(100vh - 110px);border-radius:12px;background:repeating-conic-gradient(#2a2d33 0 25%, #1d1f24 0 50%) 0 0 / 20px 20px">
    <div class="cmp-bar"><span id="player-t"></span><button class="btn sm" type="button" id="player-close"><?= icon('x') ?> Tutup</button></div></div>
</div>

<script src="assets/common.js?v=<?= filemtime(__DIR__ . '/assets/common.js') ?>"></script>
<script>
const API = 'convert_api.php';
const LOSSY = ['jpg', 'webp', 'avif'], NO_ALPHA = ['jpg', 'bmp', 'gif'], VIEWABLE = ['jpg', 'png', 'webp', 'avif', 'gif', 'bmp'];
let opt = { to: 'jpg', quality: 90, bg: 'white' }, items = [], timer = 0;
try { opt = { ...opt, ...JSON.parse(store.get('convert-opt') || '{}') }; } catch {}
const kb = b => !b ? '0 KB' : b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : b < 1024 ? b + ' B' : Math.round(b / 1024) + ' KB';
const fileUrl = (id, which, extra = '') => `${API}?action=file&id=${id}&which=${which}${extra}`;
const up = s => String(s || '').toUpperCase();

function paintOpts() {
  document.querySelectorAll('[data-group]').forEach(g => g.querySelectorAll('[data-v]').forEach(b => {
    const on = String(opt[g.dataset.group]) === b.dataset.v; b.classList.toggle('on', on); b.setAttribute('aria-checked', on);
  }));
  $('q').value = opt.quality;
  $('q-v').textContent = opt.quality;
  $('o-q').classList.toggle('opt-hide', !LOSSY.includes(opt.to));
  $('o-bg').classList.toggle('opt-hide', !NO_ALPHA.includes(opt.to));
  $('drop-sub').textContent = `Semua gambar diubah ke ${up(opt.to)}`;
}
const saveOpt = () => { store.set('convert-opt', JSON.stringify(opt)); paintOpts(); };
document.querySelectorAll('[data-group]').forEach(g => g.onclick = e => {
  const b = e.target.closest('[data-v]');
  if (b) { opt[g.dataset.group] = b.dataset.v; saveOpt(); }
});
$('q').oninput = () => { opt.quality = +$('q').value; saveOpt(); };
paintOpts();

async function call(action, body) {
  const r = await fetch(`${API}?action=${action}`, { method: body ? 'POST' : 'GET', body });
  const d = await r.json().catch(() => ({ error: 'Respons server tidak valid.' }));
  if (!r.ok || d.error) throw new Error(d.error || 'Gagal');
  return d;
}

function row(it) {
  const busy = it.state === 'queued' || it.state === 'running';
  const thumbSrc = !it.w ? '' : ['jpg', 'png', 'webp', 'gif', 'avif'].includes(it.ext) ? fileUrl(it.id, 'in') : fileUrl(it.id, 'thumb');
  const st = it.state === 'done'
    ? `<div class="st ok">${ic('check')} Selesai <span class="sep">· ${kb(it.size)}${LOSSY.includes(it.out_ext) ? ' · kualitas ' + it.quality : ''}</span></div>`
    : it.state === 'error' ? `<div class="st err">${esc(it.msg || 'Gagal')}</div>`
    : `<div class="st"><span class="bar"><i style="width:${it.state === 'queued' ? 0 : it.progress}%"></i></span>${esc(it.msg)}</div>`;
  return `<div class="item" data-id="${it.id}">
    ${thumbSrc ? `<img class="th" src="${thumbSrc}" alt="" loading="lazy" ${it.state === 'done' && VIEWABLE.includes(it.out_ext) ? 'data-view' : ''}>` : '<span class="th"></span>'}
    <div><div class="n" title="${esc(it.name)}">${esc(it.name)}</div>
      <div class="dim">${it.w ? `<span class="fmt-tag">${up(it.ext)}</span> → <span class="fmt-tag to">${up(it.out_ext)}</span> · ${kb(it.bytes)} · ${it.w}×${it.h}` : 'Mengunggah…'}</div>${st}</div>
    <div class="acts">
      ${it.state === 'done' ? `<a class="btn sm primary" href="${fileUrl(it.id, 'out', '&dl=1')}">${ic('download')} Unduh</a>
        ${VIEWABLE.includes(it.out_ext) ? `<button class="btn sm" type="button" data-view>${ic('eye')} Lihat</button>` : ''}` : ''}
      ${it.state === 'error' || (it.state === 'done' && it.out_ext !== opt.to) ? `<button class="btn sm ghost" type="button" data-retry title="Ubah ulang ke ${up(opt.to)}">${ic('refresh')} <span class="lbl">Ke </span>${up(opt.to)}</button>` : ''}
      <span class="grow"></span>
      ${!busy ? `<button class="btn sm ghost danger" type="button" data-del aria-label="Hapus" title="Hapus">${ic('trash')}</button>` : ''}
    </div>
  </div>`;
}

function paint() {
  $('list').innerHTML = items.length ? items.map(row).join('')
    : '<div class="empty"><b>Belum ada gambar</b>Gambar yang kamu ubah formatnya akan muncul di sini.</div>';
}

async function load() {
  clearTimeout(timer);
  try { items = (await call('list')).items; paint(); } catch (e) { toast(e.message); }
  if (items.some(x => x.state === 'queued' || x.state === 'running')) timer = setTimeout(load, 1200);
}

const isImageFile = f => /^image\/(jpeg|png|webp|avif|gif|bmp|tiff)$/.test(f.type) || /\.(avif|tiff?|bmp)$/i.test(f.name);
async function upload(files) {
  for (const f of files) {
    if (f.size > 50 * 1048576) { toast(`${f.name}: ukuran gambar maksimal 50 MB.`); continue; }
    const tmp = { id: 'up' + Math.random().toString(16).slice(2, 8), name: f.name.replace(/\.[^.]+$/, ''), w: 0, state: 'running', progress: 0, msg: 'Mengunggah…' };
    items.unshift(tmp); paint();
    try {
      const fd = new FormData();
      fd.append('file', f);
      Object.entries(opt).forEach(([k, v]) => fd.append(k, v));
      items[items.indexOf(tmp)] = (await call('upload', fd)).item;
    } catch (e) {
      items.splice(items.indexOf(tmp), 1);
      toast(`${f.name}: ${e.message}`);
    }
    paint();
  }
  load();
}

$('file').onchange = e => { const f = [...e.target.files]; e.target.value = ''; if (f.length) upload(f); };
const drop = $('drop');
['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('over'); }));
['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('over'); }));
drop.addEventListener('drop', e => { const f = [...e.dataTransfer.files].filter(isImageFile); if (f.length) upload(f); else toast('Format gambar harus JPG, PNG, WEBP, AVIF, GIF, BMP, atau TIFF.'); });

$('list').addEventListener('click', async e => {
  const el = e.target.closest('[data-retry],[data-del],[data-view]'), id = e.target.closest('.item')?.dataset.id;
  if (!el || !id || id.startsWith('up')) return;
  const fd = new FormData(); fd.append('id', id);
  try {
    if (el.hasAttribute('data-retry')) { Object.entries(opt).forEach(([k, v]) => fd.append(k, v)); await call('retry', fd); load(); }
    else if (el.hasAttribute('data-del')) {
      if (!await bcConfirm({ title: 'Hapus gambar ini?', text: 'Gambar asli beserta hasil convert-nya dihapus.' })) return;
      await call('delete', fd); items = items.filter(x => x.id !== id); paint();
    } else {
      const it = items.find(x => x.id === id);
      $('player-i').src = fileUrl(id, 'out');
      $('player-t').textContent = `${it.name}.${it.out_ext} · ${kb(it.size)}`;
      $('player').hidden = false;
    }
  } catch (err) { toast(err.message); }
});
const closePlayer = () => { $('player').hidden = true; $('player-i').removeAttribute('src'); };
$('player-close').onclick = closePlayer;
$('player').addEventListener('click', e => { if (e.target === $('player')) closePlayer(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && !$('player').hidden) closePlayer(); });
// Ganti format tujuan: tombol "Ke …" di hasil ikut berubah
document.querySelector('[data-group="to"]').addEventListener('click', () => paint());

load();
</script>
</body>
</html>
