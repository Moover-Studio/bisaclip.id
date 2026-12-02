<?php
// Room akun Repliz: akun.php = daftar room (akun bernama sama di beberapa platform digabung); akun.php?g=<kunci> = room akun
// berisi clip yang ditautkan ke akun itu di editor lalu dirender, lengkap dengan progres render & status jadwal Repliz.
// API: api.php?action=account_rooms / account_room. Tautan dibuat di editor (galeri clip → ikon tautan).
require __DIR__ . '/config.php';
require_local();
ensure_dirs();
$acc = preg_match('/^[A-Za-z0-9_-]{1,64}$/', (string) ($_GET['g'] ?? '')) ? $_GET['g'] : '';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#0a0b0d">
<link rel="icon" type="image/png" href="assets/favicon-32.png">
<title>Akun · BisaClip</title>
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
<style>
  .wrap.mid { max-width: 1100px; }
  .head { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; padding: 18px 20px;
    background: linear-gradient(120deg, rgba(0, 88, 211, .14), transparent 55%), var(--surface); }
  .head .grow { flex: 1; min-width: 200px; }
  .head h1 { font-size: 20px; margin: 0 0 4px; }
  .head p { margin: 0; font-size: 13px; color: var(--muted); display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
  .eyebrow { font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; margin-bottom: 4px; }
  .av { flex: none; width: 56px; height: 56px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; background: var(--surface-3);
    font-weight: 800; font-size: 18px; color: var(--text-2); position: relative; }
  .av img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
  .pfi { width: 14px; height: 14px; }
  /* Daftar akun */
  .accs { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; margin-top: 18px; }
  .acc { display: flex; align-items: center; gap: 12px; padding: 14px; color: inherit; text-decoration: none; transition: border-color .15s, transform .15s; }
  .acc:hover { border-color: var(--border-strong); transform: translateY(-1px); }
  .acc .av { width: 44px; height: 44px; font-size: 15px; }
  .acc .tx { min-width: 0; flex: 1; }
  .acc b { display: block; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .acc small { display: flex; align-items: center; gap: 5px; font-size: 12px; color: var(--muted); white-space: nowrap; overflow: hidden; }
  .acc .n { flex: none; text-align: right; font-size: 12px; color: var(--muted); }
  .acc .n b { font-size: 16px; color: var(--text); }
  .acc .tx em { display: block; margin-top: 2px; font-style: normal; font-size: 11.5px; color: #f5c06b; font-weight: 600; }
  /* Room akun */
  .bar { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin: 18px 0 12px; }
  .seg { display: inline-flex; gap: 3px; padding: 3px; border: 1px solid var(--border); border-radius: 10px; background: var(--surface-2); max-width: 100%; overflow-x: auto; scrollbar-width: none; }
  .seg::-webkit-scrollbar { display: none; }
  .seg button { flex: none; white-space: nowrap; }
  @media (max-width: 560px) {
    .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .cb { padding: 8px 9px 10px; }
    .cb .acts { flex-wrap: wrap; }
    .cb .acts .btn.primary { flex-basis: 100%; }
    .badge { font-size: 10px; padding: 2px 7px; }
    .head .av { width: 46px; height: 46px; }
  }
  .seg button { padding: 6px 12px; border: 0; border-radius: 7px; background: none; color: var(--muted); font: inherit; font-size: 12.5px; font-weight: 600; cursor: pointer; }
  .seg button.on { background: var(--accent-soft); color: var(--accent-fg); }
  .seg i { font-style: normal; margin-left: 4px; opacity: .75; }
  .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; }
  .clip { display: flex; flex-direction: column; overflow: hidden; }
  .scr { position: relative; aspect-ratio: 9 / 16; background: #000; }
  .scr img, .scr video { width: 100%; height: 100%; object-fit: cover; display: block; }
  .scr video:fullscreen { object-fit: contain; }
  .scr .play { position: absolute; left: 50%; top: 50%; width: 44px; height: 44px; margin: -22px 0 0 -22px; display: grid; place-items: center; border: 0; border-radius: 50%;
    background: rgba(255, 255, 255, .2); backdrop-filter: blur(6px); color: #fff; cursor: pointer; }
  .scr .play .i { width: 19px; height: 19px; margin-left: 2px; }
  .scr.playing .play, .scr.playing .badge { display: none; }
  .badge { position: absolute; left: 8px; top: 8px; display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700;
    background: rgba(0, 0, 0, .65); color: #fff; backdrop-filter: blur(4px); }
  .badge.none { background: rgba(245, 166, 35, .9); color: #1a1205; }
  .badge.sch { background: rgba(30, 112, 240, .9); }
  .badge.ok { background: rgba(31, 157, 92, .9); }
  .badge.err { background: rgba(229, 72, 77, .9); }
  .rbar { position: absolute; left: 0; right: 0; bottom: 0; height: 4px; background: rgba(255, 255, 255, .15); }
  .rbar i { display: block; height: 100%; background: var(--accent); transition: width .4s; }
  .cb { padding: 10px 12px 12px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
  .cb .t { font-size: 13px; font-weight: 600; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .cb .r { font-size: 11.5px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .cb .acts { display: flex; gap: 6px; margin-top: auto; padding-top: 4px; }
  .cb .acts .btn { flex: 1 1 auto; min-width: 0; height: 32px; padding: 0 8px; justify-content: center; font-size: 12.5px; white-space: nowrap; }
  .cb .acts .btn.ico { flex: 0 0 32px; width: 32px; padding: 0; }
  .pfs { display: inline-flex; align-items: center; gap: 4px; }
  .pfs .pfi { width: 13px; height: 13px; color: var(--text-2); }
  /* Ikon sosmed per clip: warna = status jadwal di platform itu */
  .plats { display: flex; gap: 5px; flex-wrap: wrap; }
  .plat { display: inline-flex; align-items: center; gap: 4px; height: 22px; padding: 0 8px 0 6px; border-radius: 999px; font-size: 10.5px; font-weight: 700;
    background: var(--surface-2); color: var(--text-2); box-shadow: inset 0 0 0 1px var(--border); white-space: nowrap; }
  .plat .pfi { width: 12px; height: 12px; }
  .plat.none { background: rgba(245, 166, 35, .14); color: #f5c06b; box-shadow: inset 0 0 0 1px rgba(245, 166, 35, .35); }
  .plat.sch { background: rgba(30, 112, 240, .16); color: var(--accent-fg); box-shadow: none; }
  .plat.ok { background: var(--ok-soft); color: var(--ok); box-shadow: none; }
  .plat.err { background: rgba(229, 72, 77, .14); color: #ff9d9d; box-shadow: none; }
  .empty-box { padding: 40px 20px; text-align: center; color: var(--muted); font-size: 13.5px; line-height: 1.6; }
  .empty-box b { color: var(--text); }
</style>
</head>
<body>
<div class="wrap mid">
  <header class="topbar">
    <a class="back" href="<?= $acc ? 'akun.php' : 'index.php' ?>" title="Kembali" aria-label="Kembali"><?= icon('arrow-left') ?></a>
    <a class="brand" href="index.php"><img src="assets/logo-96.png" alt=""><span><b>Bisa</b>Clip</span></a>
  </header>
  <div id="app"><div class="card empty-box"><span class="spin"></span></div></div>
</div>
<script src="assets/common.js?v=<?= filemtime(__DIR__ . '/assets/common.js') ?>"></script>
<script>
const ACC = <?= json_encode($acc) ?>;
const PF = { tiktok: 'TikTok', youtube: 'YT Shorts', instagram: 'IG Reels', facebook: 'FB Reels' };
const nf = new Intl.NumberFormat('id-ID');
const avatar = a => `<span class="av">${esc((a.name || a.username || '?').replace(/[^\p{L}\p{N} ]/gu, '').trim().slice(0, 1).toUpperCase() || '?')}${a.picture ? `<img src="${esc(a.picture)}" alt="" referrerpolicy="no-referrer" onerror="this.remove()">` : ''}</span>`;
const when = at => new Date(at * 1000).toLocaleString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

/* ---------- Daftar akun ---------- */
async function list() {
  let d;
  try { d = await api('account_rooms', null, '&fresh=1'); }
  catch (e) { if (!$('app').querySelector('.accs')) $('app').innerHTML = `<div class="card empty-box">${esc(e.message)}</div>`; return; }
  const A = d.rooms.slice().sort((a, b) => b.clips - a.clips || a.name.localeCompare(b.name));
  $('app').innerHTML = `<div class="card head"><div class="grow"><div class="eyebrow"><span class="grad-text">Repliz</span></div><h1>Akun</h1>
      <p>${d.key ? `${A.length} akun` : 'Repliz belum terhubung · isi API key di Pengaturan → API key'}</p></div></div>
    ${A.length ? `<div class="accs">${A.map(a => `<a class="card acc" href="akun.php?g=${encodeURIComponent(a.key)}">${avatar(a)}
      <span class="tx"><b>${esc(a.name)}</b><small><span class="pfs">${a.accounts.map(x => pfIcon(x.type)).join('')}</span>${a.accounts.length === 1 ? (PF[a.accounts[0].type] || a.accounts[0].type) + (a.accounts[0].username ? ` · @${esc(a.accounts[0].username.replace(/^@/, ''))}` : '') : a.accounts.length + ' platform'}</small>${a.unscheduled ? `<em>${a.unscheduled} belum dijadwalkan</em>` : ''}</span>
      <span class="n"><b>${nf.format(a.clips)}</b><br>clip</span></a>`).join('')}</div>` : ''}`;
}

/* ---------- Room satu akun ---------- */
let R = null, flt = 'all', timer = null;
// Status gabungan clip: ada platform belum dijadwalkan → none; semua tayang → posted; selain itu terjadwal
const pSt = p => !p.schedule || p.schedule === 'error' ? 'none' : p.schedule === 'posted' ? 'posted' : 'sch';
// Platform = jadwal Repliz yang ada untuk clip ini di akun-akun room (gagal tidak dihitung). Belum ada sama sekali = belum dijadwalkan.
const live = c => c.platforms.filter(p => p.schedule !== 'error');
const schedOf = c => c.status !== 'done' ? 'render' : !live(c).length ? 'none' : live(c).every(p => pSt(p) === 'posted') ? 'posted' : 'sch';
const nextAt = c => Math.min(...c.platforms.filter(p => pSt(p) === 'sch' && p.schedule_at).map(p => p.schedule_at));
function badge(c) {
  if (c.status === 'queued') return '<span class="badge">Antri render</span>';
  if (['downloading', 'converting', 'processing', 'rendering'].includes(c.status) || (c.status !== 'done' && c.status !== 'error' && c.status !== 'gone' && c.status !== 'cancelled'))
    return `<span class="badge">Merender ${Math.round(c.progress)}%</span>`;
  if (c.status === 'error' || c.status === 'cancelled') return '<span class="badge err">Render gagal</span>';
  if (c.status === 'gone') return '<span class="badge">File render dihapus</span>';
  const s = schedOf(c);
  const at = nextAt(c);
  return s === 'none' ? `<span class="badge none">Belum dijadwalkan</span>` : s === 'posted' ? '<span class="badge ok">✓ Tayang</span>'
    : `<span class="badge sch">${isFinite(at) ? '📅 ' + when(at) : 'Terjadwal'}</span>`;
}
function paintRoom() {
  const a = R.room, C = R.clips, cnt = k => C.filter(c => k === 'all' || schedOf(c) === k).length;
  const rows = C.filter(c => flt === 'all' || schedOf(c) === flt);
  const frame = c => `api.php?action=frame&id=${c.aid}&t=${Math.round((c.start + c.end) / 2 * 10) / 10}`;
  $('app').innerHTML = `<div class="card head">${avatar(a)}<div class="grow"><div class="eyebrow"><span class="grad-text">Room akun</span></div>
      <h1>${esc(a.name)}</h1><p>${a.accounts.map(x => `<span class="pfs">${pfIcon(x.type)}${PF[x.type] || x.type}${x.username ? ` @${esc(x.username.replace(/^@/, ''))}` : ''}</span>`).join(' · ')} · ${nf.format(C.length)} clip${cnt('none') ? ` · ${cnt('none')} belum dijadwalkan` : ''}</p></div></div>
    <div class="bar"><div class="seg" id="flt">${[['all', 'Semua'], ['none', 'Belum dijadwalkan'], ['sch', 'Terjadwal'], ['posted', 'Tayang'], ['render', 'Proses render']]
      .map(([k, n]) => `<button type="button" data-f="${k}" class="${flt === k ? 'on' : ''}">${n}<i>${cnt(k)}</i></button>`).join('')}</div></div>
    ${!C.length ? `<div class="card empty-box"><b>Belum ada clip</b><br>Di editor, klik ikon akun di kartu clip (galeri kiri), pilih akun ini, lalu render.</div>`
      : !rows.length ? '<div class="card empty-box">Tidak ada clip untuk filter ini.</div>'
      : `<div class="grid">${rows.map(c => `<div class="card clip" data-k="${esc(c.project + '|' + c.iid)}">
        <div class="scr" ${c.file ? `data-file="${esc(c.file)}" data-job="${esc(c.job)}"` : ''}><img src="${frame(c)}" alt="" loading="lazy">${badge(c)}
          ${c.file ? `<button type="button" class="play" data-play aria-label="Putar">${ic('play')}</button>` : ''}
          ${schedOf(c) === 'render' && c.status !== 'error' && c.status !== 'gone' ? `<span class="rbar"><i style="width:${Math.max(3, c.progress)}%"></i></span>` : ''}</div>
        <div class="cb"><div class="t" title="${esc(c.title)}">${esc(c.title)}</div><div class="r" title="${esc(c.room)}">${esc(c.room || '–')}</div>
          <div class="plats">${live(c).map(p => { const k = c.status !== 'done' ? '' : { none: 'none', sch: 'sch', posted: 'ok' }[pSt(p)]; const tip = `${PF[p.type] || p.type} · ${p.name}: ${c.status !== 'done' ? 'menunggu render' : pSt(p) === 'none' ? 'belum dijadwalkan' : pSt(p) === 'posted' ? 'tayang' : p.schedule_at ? 'terjadwal ' + when(p.schedule_at) : 'terjadwal'}`;
            return `<span class="plat ${k}" title="${esc(tip)}">${pfIcon(p.type)}${PF[p.type] || p.type}</span>`; }).join('')}</div>
          <div class="acts">${c.file && schedOf(c) === 'none' ? `<a class="btn sm primary" href="studio.php?id=${encodeURIComponent(c.project)}&jadwal=${encodeURIComponent(c.iid)}&acc=${encodeURIComponent(R.room.accounts.map(x => x.id).join(','))}">${ic('calendar')} Jadwalkan</a>` : ''}
            <a class="btn sm ghost" href="studio.php?id=${encodeURIComponent(c.project)}" title="Buka room clip">Room</a>
            ${c.file ? `<a class="btn sm ghost ico" href="downloads/${encodeURIComponent(c.file)}?v=${esc(c.job)}" download title="Download">${ic('download')}</a>` : ''}</div></div></div>`).join('')}</div>`}`;
}
async function room() {
  try { R = await api('account_room', null, '&g=' + encodeURIComponent(ACC) + '&fresh=1'); }
  catch (e) { $('app').innerHTML = `<div class="card empty-box">${esc(e.message)}</div>`; return; }
  document.title = (R.room.name || 'Akun') + ' · BisaClip';
  // Tidak menggambar ulang saat video sedang diputar
  if (!document.querySelector('.scr.playing')) paintRoom();
  clearTimeout(timer);
  // Selama ada clip yang dirender: segarkan progres tiap 4 detik
  timer = setTimeout(room, R.clips.some(c => schedOf(c) === 'render' && !['error', 'gone', 'cancelled'].includes(c.status)) ? 4000 : 30000);
}
document.addEventListener('click', e => {
  const f = e.target.closest('[data-f]');
  if (f) { flt = f.dataset.f; return paintRoom(); }
  const p = e.target.closest('[data-play]');
  if (p) {
    const s = p.closest('.scr');
    document.querySelectorAll('.scr.playing video').forEach(v => v.pause());
    s.classList.add('playing');
    s.querySelector('img').remove();
    s.insertAdjacentHTML('afterbegin', `<video src="downloads/${encodeURIComponent(s.dataset.file)}?v=${s.dataset.job}" controls autoplay playsinline></video>`);
  }
});
// Realtime: akun yang baru ditambah / diganti di Repliz otomatis muncul (cek ulang tiap 20 detik & saat tab dibuka lagi)
document.addEventListener('visibilitychange', () => { if (!document.hidden) ACC ? room() : list(); });
if (!ACC) setInterval(() => { if (!document.hidden) list(); }, 20000);
ACC ? room() : list();
</script>
</body>
</html>
