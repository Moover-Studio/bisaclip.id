<?php
// Cari bahan: profil akun clip (gaya + channel referensi) → AI mencari channel / podcast sejenis lewat Google, BisaClip mengambil
// video terbarunya dari YouTube, AI memilih yang cocok. User memilih beberapa video lalu "Lanjut clip" → modal atur clip di beranda.
// API: bahan_* di api.php, mesin: bahan_lib.php.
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
<title>Cari bahan · BisaClip</title>
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
<style>
  .wrap.bh { max-width: 1120px; padding-bottom: 110px; }
  .nhead { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin: 6px 2px 20px; }
  .eyebrow { font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #7cc4ff; }
  .nhead h1 { margin: 6px 0 6px; font-size: 26px; letter-spacing: -.015em; }
  .nhead p { margin: 0; max-width: 580px; font-size: 13px; line-height: 1.5; color: var(--muted); }

  /* Profil */
  .profs { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 14px; }
  .pf { display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px; border-radius: 999px; border: 1px solid var(--border); background: var(--surface);
    color: var(--text-2); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
  .pf:hover { border-color: var(--border-strong); color: var(--text); }
  .pf.on { border-color: #5B9BFF; background: var(--accent-soft); color: #fff; }
  .pf.add { border-style: dashed; color: var(--muted); }
  .pf .i { width: 13px; height: 13px; }

  .pcard { padding: 16px 18px; margin-bottom: 16px; }
  .ptop { display: flex; align-items: flex-start; gap: 14px; }
  .ptop .grow { flex: 1; min-width: 0; }
  .ptop h2 { margin: 0 0 4px; font-size: 17px; }
  .ptop .desc { margin: 0; font-size: 13px; line-height: 1.5; color: var(--text-2); }
  .ptop .meta { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
  .tag { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; background: var(--surface-2); border: 1px solid var(--border); font-size: 11.5px; color: var(--text-2); }
  .tag.ref { color: #9cc3ff; border-color: rgba(91, 155, 255, .35); }
  .pact { display: flex; gap: 6px; flex: none; }

  /* Form profil */
  .pform { display: grid; gap: 14px; }
  .pform h2 { margin: 0; font-size: 17px; }
  .fl { display: grid; gap: 6px; }
  .fl > span { font-size: 12.5px; font-weight: 600; color: var(--text-2); }
  .fl > span em { font-style: normal; font-weight: 400; color: var(--muted); }
  .fl textarea { min-height: 74px; resize: vertical; line-height: 1.45; font: inherit; font-size: 13.5px; }
  .frow { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
  .frow .wide { grid-column: 1 / -1; }
  .seg.full button { white-space: nowrap; }
  .tags-in { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; padding: 7px 8px; border-radius: var(--radius-sm); border: 1px solid var(--border); background: var(--surface-2); }
  .tags-in:focus-within { border-color: var(--accent); box-shadow: var(--ring); }
  .tags-in input { flex: 1; min-width: 160px; border: 0; background: none; color: var(--text); font: inherit; font-size: 13.5px; outline: none; padding: 4px; }
  .tags-in .tag button { border: 0; background: none; color: var(--muted); cursor: pointer; padding: 0; display: grid; }
  .tags-in .tag button:hover { color: var(--text); }
  .tags-in .tag .i { width: 11px; height: 11px; }
  .seg.full { display: flex; }
  .seg.full button { flex: 1; }
  .seg button.on { background: var(--surface-3); color: var(--text); }
  .fact { display: flex; justify-content: flex-end; gap: 8px; }

  /* Toolbar hasil */
  .bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 4px 0 12px; }
  .bar .grow { flex: 1; }
  .bar .cnt { font-size: 13px; color: var(--muted); }
  .bar .cnt b { color: var(--text); }

  /* Channel dipantau */
  .chs { margin-bottom: 16px; }
  .chs summary { cursor: pointer; list-style: none; display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: var(--text-2); }
  .chs summary::-webkit-details-marker { display: none; }
  .chs summary .i { width: 13px; height: 13px; transition: transform .2s; }
  .chs[open] summary .i { transform: rotate(180deg); }
  .chlist { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
  .chlist .tag { padding-right: 4px; }
  .chlist .tag a { color: inherit; text-decoration: none; }
  .chlist .tag a:hover { color: var(--text); }
  .chlist .tag button { border: 0; background: none; color: var(--muted); cursor: pointer; padding: 2px 4px; display: grid; border-radius: 6px; }
  .chlist .tag button:hover { color: var(--err); background: rgba(255, 107, 107, .1); }
  .chlist .tag .i { width: 11px; height: 11px; }
  .chlist .tag.blk { opacity: .6; text-decoration: line-through; }
  .chlist .sub { width: 100%; font-size: 11.5px; color: var(--muted); margin-top: 4px; }

  /* Kartu video */
  .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 14px; }
  .vc { position: relative; display: flex; flex-direction: column; border: 1px solid var(--border); border-radius: 14px; background: var(--surface); overflow: hidden;
    cursor: pointer; transition: border-color .15s, transform .15s; }
  .vc:hover { border-color: var(--border-strong); }
  .vc.on { border-color: #5B9BFF; box-shadow: 0 0 0 1px #5B9BFF inset; }
  .vc .th { position: relative; aspect-ratio: 16 / 9; background: var(--surface-2); }
  .vc .th img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .vc .dur { position: absolute; right: 8px; bottom: 8px; padding: 2px 6px; border-radius: 6px; background: rgba(0, 0, 0, .78); font-size: 11.5px; font-weight: 600; }
  .vc .ck { position: absolute; left: 8px; top: 8px; width: 24px; height: 24px; border-radius: 7px; display: grid; place-items: center;
    background: rgba(0, 0, 0, .55); border: 1.5px solid rgba(255, 255, 255, .7); color: transparent; }
  .vc .ck .i { width: 14px; height: 14px; stroke-width: 3; }
  .vc.on .ck { background: #3d8bff; border-color: #3d8bff; color: #fff; }
  .vc .badges { position: absolute; right: 8px; top: 8px; display: flex; gap: 4px; }
  .bd { padding: 2px 7px; border-radius: 6px; font-size: 10.5px; font-weight: 700; letter-spacing: .02em; background: rgba(0, 0, 0, .72); color: #fff; }
  .bd.new { background: #3d8bff; }
  .bd.used { background: rgba(60, 207, 127, .9); color: #062; }
  .vc .bd-score { position: absolute; left: 8px; bottom: 8px; }
  .vc .bd-score.hi { background: rgba(60, 207, 127, .92); color: #04220f; }
  .vc .bd-score.mid { background: rgba(242, 177, 74, .92); color: #2a1800; }
  .vc .bd-score.lo { background: rgba(255, 255, 255, .85); color: #222; }
  .vc .body { display: grid; gap: 6px; padding: 11px 12px 10px; flex: 1; }
  .vc .t { font-size: 13.5px; font-weight: 600; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .vc .m { font-size: 12px; color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .vc .m b { color: var(--text-2); font-weight: 600; }
  .vc .m.up { display: flex; align-items: center; gap: 5px; margin-top: -2px; }
  .vc .m.up .i { width: 12px; height: 12px; flex: none; }
  .vc .why { font-size: 12.5px; line-height: 1.45; color: var(--text-2); }
  .vc .acts { display: flex; gap: 2px; padding: 0 6px 6px; margin-top: auto; }
  .vc .acts .btn { color: var(--muted); }
  .vc .acts .btn:hover { color: var(--text); }
  .vc .acts .sp { flex: 1; }

  /* Status pencarian */
  .load { display: flex; align-items: center; gap: 14px; padding: 18px; margin-bottom: 14px; }
  .load .spin { width: 18px; height: 18px; color: #5B9BFF; }
  .load b { display: block; font-size: 14px; }
  .load small { color: var(--muted); font-size: 12.5px; }
  .empty .btn { margin-top: 14px; }

  /* Bar pilihan */
  .selbar { position: fixed; left: 50%; bottom: 20px; transform: translateX(-50%); z-index: 50; display: flex; align-items: center; gap: 12px;
    padding: 10px 10px 10px 18px; border-radius: 999px; background: #1a1d21; border: 1px solid var(--border-strong);
    box-shadow: 0 18px 40px -12px rgba(0, 0, 0, .8); }
  .selbar b { font-size: 14px; }
  .selbar .thumbs { display: flex; }
  .selbar .thumbs img { width: 40px; height: 24px; object-fit: cover; border-radius: 5px; border: 2px solid #1a1d21; margin-left: -8px; }
  .selbar .thumbs img:first-child { margin-left: 0; }
  @media (max-width: 720px) { .frow { grid-template-columns: 1fr; } .ptop { flex-direction: column; } }
</style>
</head>
<body>
<div class="wrap bh">
  <header class="topbar">
    <a class="back" href="index.php" title="Kembali" aria-label="Kembali"><?= icon('arrow-left') ?></a>
    <a class="brand" href="index.php"><img src="assets/logo-96.png" alt=""><span><b>Bisa</b>Clip</span></a>
  </header>

  <div class="nhead">
    <div>
      <div class="eyebrow">Cari bahan</div>
      <h1>Bahan video untuk akun clip</h1>
      <p>Tulis gaya akunmu. AI mencari channel sejenis, lalu memilih video YouTube yang cocok dipotong jadi clip.</p>
    </div>
  </div>

  <div class="profs" id="profs"></div>
  <div id="pbox"></div>
  <div id="main"></div>
</div>

<div class="selbar" id="selbar" hidden>
  <div class="thumbs" id="sel-thumbs"></div>
  <b id="sel-n"></b>
  <button class="btn sm ghost" id="sel-clear">Batal</button>
  <button class="btn primary" id="sel-go"><?= icon('scissors') ?> Lanjut clip</button>
</div>

<script src="assets/common.js?v=<?= filemtime(__DIR__ . '/assets/common.js') ?>"></script>
<script>
const LANGS = [['en', 'Inggris'], ['id', 'Indonesia'], ['any', 'Semua']];
const DURS = [[10, '10 mnt+'], [20, '20 mnt+'], [30, '30 mnt+'], [60, '1 jam+']];
const AGES = [[7, '1 minggu'], [14, '2 minggu'], [30, '1 bulan'], [90, '3 bulan'], [180, '6 bulan'], [365, '1 tahun'], [0, 'Semua']];
const S = { profiles: [], id: '', view: null, edit: null, busy: false, sel: new Map(), filter: 'all', lastSeen: 0 };

const fmtViews = n => !n ? '' : n >= 1e6 ? (n / 1e6).toFixed(n >= 1e7 ? 0 : 1).replace('.', ',') + ' jt views' : n >= 1e3 ? Math.round(n / 1e3) + ' rb views' : n + ' views';
// Umur relatif: "hari ini", "1 hari yang lalu", "2 minggu yang lalu", … (tanggal dari YouTube bersifat perkiraan)
const fmtAge = ts => {
  if (!ts) return '';
  const d = Math.floor((Date.now() / 1000 - ts) / 86400);
  const n = d < 1 ? 0 : d < 7 ? [d, 'hari'] : d < 30 ? [Math.floor(d / 7), 'minggu'] : d < 365 ? [Math.floor(d / 30), 'bulan'] : [Math.floor(d / 365), 'tahun'];
  return n ? `${n[0]} ${n[1]} yang lalu` : 'hari ini';
};
const fmtDay = ts => ts ? new Date(ts * 1000).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '';
const prof = () => S.profiles.find(p => p.id === S.id);

async function load(id = S.id) {
  try {
    const d = await api('bahan_list', { id });
    S.profiles = d.profiles || [];
    S.id = d.id || '';
    S.view = S.id ? d : null;
    S.lastSeen = +store.get('bahan-seen-' + S.id) || 0;
    if (!S.profiles.length) S.edit = S.edit || {};
    render();
  } catch (e) { toast(e.message); }
}

function render() {
  renderProfs();
  renderPBox();
  renderMain();
  renderSel();
}

function renderProfs() {
  $('profs').innerHTML = S.profiles.map(p => `<button class="pf ${p.id === S.id && !S.edit ? 'on' : ''}" data-p="${p.id}">${esc(p.name)}</button>`).join('')
    + `<button class="pf add ${S.edit && !S.edit.id ? 'on' : ''}" data-new>${ic('plus')} Profil baru</button>`;
}

function renderPBox() {
  const p = prof();
  if (S.edit) return renderForm();
  if (!p) { $('pbox').innerHTML = ''; return; }
  const L = Object.fromEntries(LANGS), A = Object.fromEntries(AGES);
  $('pbox').innerHTML = `<div class="card pcard"><div class="ptop">
    <div class="grow"><h2>${esc(p.name)}</h2>${p.desc ? `<p class="desc">${esc(p.desc)}</p>` : ''}
      <div class="meta">${p.refs.map(r => `<span class="tag ref">${esc(r)}</span>`).join('')}
        <span class="tag">Bahasa ${esc(L[p.lang])}</span><span class="tag">Durasi ${p.min_dur} mnt+</span><span class="tag">${p.max_age ? 'Upload maks. ' + ({ 7: '1 minggu', 14: '2 minggu', 30: '1 bulan', 90: '3 bulan', 180: '6 bulan', 365: '1 tahun' }[p.max_age]) + ' lalu' : 'Semua umur'}</span></div></div>
    <div class="pact"><button class="btn sm ghost" data-edit>${ic('pencil')} Ubah</button><button class="btn sm ghost danger" data-delp title="Hapus profil">${ic('trash')}</button></div>
  </div></div>`;
}

function segHtml(name, opts, cur) {
  return `<div class="seg full" data-seg="${name}">${opts.map(([v, l]) => `<button type="button" data-v="${v}" class="${String(v) === String(cur) ? 'on' : ''}">${l}</button>`).join('')}</div>`;
}

function renderForm() {
  const e = S.edit;
  e.refs = e.refs || [];
  e.lang = e.lang || 'en'; e.min_dur = e.min_dur || 20; e.max_age = e.max_age ?? 365;
  $('pbox').innerHTML = `<div class="card pcard"><form class="pform" id="pform">
    <h2>${e.id ? 'Ubah profil' : 'Profil baru'}</h2>
    <label class="fl"><span>Nama profil</span><input class="input" name="name" maxlength="60" placeholder="mis. Motivasi quote" value="${esc(e.name || '')}" autocomplete="off"></label>
    <label class="fl"><span>Gaya konten akun</span><textarea class="input" name="desc" maxlength="600" placeholder="mis. Clip motivasi gaya quote: kalimat kuat dari podcast tentang mindset, disiplin, kegagalan, dan makna hidup.">${esc(e.desc || '')}</textarea></label>
    <div class="fl"><span>Channel referensi <em>yang biasa kamu pakai, tekan Enter tiap nama</em></span>
      <div class="tags-in" id="refs">${e.refs.map((r, i) => `<span class="tag ref">${esc(r)}<button type="button" data-rmref="${i}" aria-label="Hapus">${ic('x')}</button></span>`).join('')}
        <input id="ref-in" maxlength="80" placeholder="${e.refs.length ? '' : 'mis. The Diary Of A CEO'}" autocomplete="off"></div></div>
    <div class="frow">
      <div class="fl"><span>Bahasa video</span>${segHtml('lang', LANGS, e.lang)}</div>
      <div class="fl"><span>Durasi minimal</span>${segHtml('min_dur', DURS, e.min_dur)}</div>
      <div class="fl wide"><span>Umur video maksimal <em>diunggah paling lama</em></span>${segHtml('max_age', AGES, e.max_age)}</div>
    </div>
    <div class="fact">${S.profiles.length ? '<button type="button" class="btn ghost" data-cancel>Batal</button>' : ''}
      <button type="submit" class="btn primary">${ic(e.id ? 'save' : 'search')} ${e.id ? 'Simpan' : 'Simpan & cari bahan'}</button></div>
  </form></div>`;
}

function renderMain() {
  const v = S.view;
  if (S.edit || !v) { $('main').innerHTML = ''; return; }
  const all = v.results || [];
  const list = S.filter === 'new' ? all.filter(r => !r.clipped) : S.filter === 'used' ? all.filter(r => r.clipped) : all;
  const nUsed = all.filter(r => r.clipped).length;
  let h = '';
  if (S.busy) h += `<div class="card load"><span class="spin"></span><div><b id="ld-t">Mencari bahan…</b><small id="ld-s"></small></div></div>`;
  if (all.length) {
    h += `<div class="bar"><span class="cnt"><b>${all.length}</b> bahan${v.last ? ' · terakhir dicari ' + fmtAge(v.last) : ''}</span>
      ${nUsed ? `<div class="seg" data-filter>${[['all', 'Semua'], ['new', 'Belum dipakai'], ['used', 'Sudah di-clip']].map(([k, l]) => `<button class="${S.filter === k ? 'on' : ''}" data-f="${k}">${l}</button>`).join('')}</div>` : ''}
      <span class="grow"></span>
      <button class="btn sm ghost" data-clear title="Kosongkan daftar">${ic('trash')}</button>
      <button class="btn sm ghost" data-more ${S.busy ? 'disabled' : ''} title="Minta AI mencari channel lain di luar daftar">${ic('plus')} Channel lain</button>
      <button class="btn primary" data-search ${S.busy ? 'disabled' : ''}>${ic('refresh')} Cari lagi</button></div>`;
  }
  if (v.channels?.length) {
    const blk = Object.entries(v.blocked || {});
    h += `<details class="chs"><summary>Channel dipantau (${v.channels.length})${blk.length ? ` · ${blk.length} diblokir` : ''} ${ic('chevron-down')}</summary><div class="chlist">
      ${v.channels.map(c => `<span class="tag ${c.ref ? 'ref' : ''}" title="${esc(c.why)}"><a href="https://www.youtube.com/channel/${esc(c.cid)}" target="_blank" rel="noopener">${esc(c.name)}</a>
        <button data-block="${esc(c.cid)}" data-name="${esc(c.name)}" title="Blokir channel ini">${ic('ban')}</button></span>`).join('')}
      ${blk.map(([cid, n]) => `<span class="tag blk">${esc(n)}<button data-unblock="${esc(cid)}" title="Buka blokir">${ic('x')}</button></span>`).join('')}
    </div></details>`;
  }
  if (list.length) {
    h += `<div class="grid">${list.map(card).join('')}</div>`;
  } else if (!S.busy) {
    h += all.length ? `<div class="empty"><b>Tidak ada video di filter ini</b></div>`
      : `<div class="card empty"><b>Belum ada bahan</b>Klik cari, AI akan mencari channel sejenis dan memilih video yang cocok.<br>
        <button class="btn primary" data-search>${ic('search')} Cari bahan</button></div>`;
  }
  $('main').innerHTML = h;
}

function card(r) {
  const on = S.sel.has(r.id), sc = r.score >= 9 ? 'hi' : r.score >= 7 ? 'mid' : 'lo';
  const fresh = r.at > S.lastSeen && !r.clipped;
  return `<div class="vc ${on ? 'on' : ''}" data-v="${r.id}" role="checkbox" aria-checked="${on}" tabindex="0">
    <div class="th"><img src="${esc(r.thumb)}" alt="" loading="lazy"><span class="ck">${ic('check')}</span>
      <div class="badges">${r.clipped ? '<span class="bd used">Sudah di-clip</span>' : fresh ? '<span class="bd new">Baru</span>' : ''}</div>
      <span class="bd bd-score ${sc}" title="Kecocokan menurut AI">${r.score}/10</span>
      ${r.duration ? `<span class="dur">${fmtDur(r.duration)}</span>` : ''}</div>
    <div class="body"><div class="t" title="${esc(r.title)}">${esc(r.title)}</div>
      <div class="m"><b>${esc(r.channel)}</b>${fmtViews(r.views) ? ' · ' + fmtViews(r.views) : ''}</div>
      <div class="m up" title="${r.ts ? 'Diunggah sekitar ' + esc(fmtDay(r.ts)) : ''}">${ic('calendar')} ${r.ts ? 'Diunggah ' + esc(fmtAge(r.ts)) : 'Tanggal upload tidak diketahui'}</div>
      ${r.why ? `<div class="why">${esc(r.why)}</div>` : ''}</div>
    <div class="acts">
      <a class="btn sm ghost" href="${esc(r.url)}" target="_blank" rel="noopener" title="Tonton di YouTube" data-stop>${ic('external')}</a>
      <button class="btn sm ghost" data-copy="${esc(r.url)}" title="Salin link">${ic('copy')}</button>
      <span class="sp"></span>
      ${r.channel_id ? `<button class="btn sm ghost" data-block="${esc(r.channel_id)}" data-name="${esc(r.channel)}" title="Jangan tampilkan channel ini lagi">${ic('ban')}</button>` : ''}
      <button class="btn sm ghost" data-hide="${r.id}" title="Sembunyikan video ini">${ic('eye-off')}</button>
    </div></div>`;
}

function renderSel() {
  const n = S.sel.size;
  $('selbar').hidden = !n;
  if (!n) return;
  $('sel-n').textContent = `${n} video dipilih`;
  $('sel-thumbs').innerHTML = [...S.sel.values()].slice(0, 4).map(r => `<img src="${esc(r.thumb)}" alt="">`).join('');
}

const STEPS = [['Mencari channel sejenis…', 'AI mencari di Google'], ['Mengambil video terbaru…', 'Dari channel & kata kunci pencarian'], ['Memilih yang cocok…', 'AI menilai tiap video']];
async function search(more = false) {
  if (S.busy) return;
  S.busy = true;
  store.set('bahan-seen-' + S.id, String(Math.floor(Date.now() / 1000) - 1));
  renderMain();
  window.scrollTo({ top: 0, behavior: 'smooth' });
  let k = S.view?.channels?.length && !more ? 1 : 0;
  const tick = () => { const [t, s] = STEPS[Math.min(k, 2)]; if ($('ld-t')) { $('ld-t').textContent = t; $('ld-s').textContent = s; } };
  tick();
  const tm = setInterval(() => { k++; tick(); }, k ? 4000 : 20000);
  try {
    const d = await api('bahan_search', { id: S.id, more });
    S.view = { ...S.view, ...d };
    toast(d.added ? `${d.added} bahan baru ditemukan` : 'Belum ada bahan baru yang cocok. Coba "Channel lain".');
  } catch (e) { toast(e.message); }
  clearInterval(tm);
  S.busy = false;
  S.lastSeen = +store.get('bahan-seen-' + S.id) || 0;
  renderMain();
}

/* ---------- Event ---------- */
$('profs').onclick = e => {
  const b = e.target.closest('button');
  if (!b || S.busy) return;
  if (b.dataset.new !== undefined) { S.edit = {}; S.sel.clear(); return render(); }
  S.edit = null; S.sel.clear(); S.filter = 'all';
  store.set('bahan-profile', b.dataset.p);
  load(b.dataset.p);
};

$('pbox').addEventListener('click', async e => {
  const t = e.target;
  if (t.closest('[data-edit]')) { S.edit = JSON.parse(JSON.stringify(prof())); return render(); }
  if (t.closest('[data-cancel]')) { S.edit = null; return render(); }
  if (t.closest('[data-delp]')) {
    if (!await bcConfirm({ title: `Hapus profil "${prof().name}"?`, text: 'Daftar bahan & channel yang diblokir di profil ini ikut terhapus.' })) return;
    try { await api('bahan_profile_delete', { id: S.id }); S.id = ''; load(''); } catch (err) { toast(err.message); }
    return;
  }
  const rm = t.closest('[data-rmref]');
  if (rm) { syncForm(); S.edit.refs.splice(+rm.dataset.rmref, 1); renderForm(); return $('ref-in').focus(); }
  const sb = t.closest('[data-seg] button');
  if (sb) {
    const name = sb.parentNode.dataset.seg;
    syncForm();
    S.edit[name] = name === 'lang' ? sb.dataset.v : +sb.dataset.v;
    sb.parentNode.querySelectorAll('button').forEach(x => x.classList.toggle('on', x === sb));
  }
  if (t.closest('#refs') && t.id !== 'ref-in') $('ref-in')?.focus();
});
function syncForm() {
  const f = $('pform');
  if (!f) return;
  S.edit.name = f.name.value;
  S.edit.desc = f.desc.value;
  const v = $('ref-in').value.trim();
  if (v && !S.edit.refs.some(r => r.toLowerCase() === v.toLowerCase())) S.edit.refs.push(v);
  $('ref-in').value = '';
}
$('pbox').addEventListener('keydown', e => {
  if (e.target.id !== 'ref-in') return;
  if (e.key === 'Enter' || e.key === ',') {
    e.preventDefault();
    if (!e.target.value.trim()) return;
    syncForm(); renderForm(); $('ref-in').focus();
  } else if (e.key === 'Backspace' && !e.target.value && S.edit.refs.length) {
    syncForm(); S.edit.refs.pop(); renderForm(); $('ref-in').focus();
  }
});
$('pbox').addEventListener('submit', async e => {
  e.preventDefault();
  syncForm();
  const isNew = !S.edit.id;
  const btn = e.target.querySelector('[type=submit]');
  btn.disabled = true;
  try {
    const d = await api('bahan_profile_save', { profile: S.edit });
    S.edit = null;
    store.set('bahan-profile', d.profile.id);
    await load(d.profile.id);
    if (isNew || !S.view?.results?.length) search();
    else toast('Profil disimpan');
  } catch (err) { toast(err.message); btn.disabled = false; }
});

$('main').addEventListener('click', async e => {
  const t = e.target;
  if (t.closest('[data-search]')) return search(false);
  if (t.closest('[data-more]')) return search(true);
  const f = t.closest('[data-f]');
  if (f) { S.filter = f.dataset.f; return renderMain(); }
  if (t.closest('[data-clear]')) {
    if (!await bcConfirm({ title: 'Kosongkan daftar bahan?', text: 'Video yang sudah pernah tampil tetap tidak akan muncul lagi.', ok: 'Kosongkan' })) return;
    try { S.view = { ...S.view, ...await api('bahan_clear', { id: S.id }) }; S.sel.clear(); render(); } catch (err) { toast(err.message); }
    return;
  }
  const cp = t.closest('[data-copy]');
  if (cp) { try { await navigator.clipboard.writeText(cp.dataset.copy); toast('Link disalin'); } catch { toast('Gagal menyalin link'); } return; }
  if (t.closest('[data-stop]')) return;
  const hd = t.closest('[data-hide]');
  if (hd) {
    const vid = hd.dataset.hide;
    S.view.results = S.view.results.filter(r => r.id !== vid);
    S.sel.delete(vid);
    render();
    try { await api('bahan_hide', { id: S.id, vid, on: true }); } catch (err) { toast(err.message); }
    return;
  }
  const bl = t.closest('[data-block]'), ub = t.closest('[data-unblock]');
  if (bl || ub) {
    try {
      S.view = { ...S.view, ...await api('bahan_block', { id: S.id, cid: (bl || ub).dataset[bl ? 'block' : 'unblock'], name: bl?.dataset.name || '', on: !!bl }) };
      for (const k of S.sel.keys()) if (!S.view.results.some(r => r.id === k)) S.sel.delete(k);
      render();
      if (bl) toast(`${bl.dataset.name} diblokir`);
    } catch (err) { toast(err.message); }
    return;
  }
  const vc = t.closest('.vc');
  if (vc) toggleSel(vc.dataset.v);
});
$('main').addEventListener('keydown', e => {
  if ((e.key === ' ' || e.key === 'Enter') && e.target.classList.contains('vc')) { e.preventDefault(); toggleSel(e.target.dataset.v); }
});
function toggleSel(id) {
  const r = S.view.results.find(x => x.id === id);
  if (!r) return;
  S.sel.has(id) ? S.sel.delete(id) : S.sel.set(id, r);
  const el = document.querySelector(`.vc[data-v="${id}"]`);
  el?.classList.toggle('on', S.sel.has(id));
  el?.setAttribute('aria-checked', S.sel.has(id));
  renderSel();
}
$('sel-clear').onclick = () => { S.sel.clear(); renderMain(); renderSel(); };
$('sel-go').onclick = () => {
  const items = [...S.sel.values()].map(r => ({ id: r.id, url: r.url, title: r.title, thumbnail: r.thumb.replace('mqdefault', 'hqdefault'), channel: r.channel, duration: r.duration }));
  sessionStorage.setItem('bahan-queue', JSON.stringify(items));
  location.href = 'index.php?bahan=1';
};

load(store.get('bahan-profile') || '');
</script>
</body>
</html>
