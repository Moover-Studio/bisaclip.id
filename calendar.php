<?php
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
<title>Kalender Upload · BisaClip</title>
<link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
<style>
  .eyebrow { font-size: 12px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; margin-bottom: 4px; }
  .head { display: flex; gap: 16px; align-items: center; flex-wrap: wrap; padding: 18px 20px;
    background: linear-gradient(120deg, rgba(0, 88, 211, .14), transparent 55%), var(--surface); }
  .head h1 { font-size: 20px; margin: 0 0 8px; text-transform: capitalize; }
  .head .grow { flex: 1; min-width: 220px; }
  .stats { display: flex; gap: 6px; flex-wrap: wrap; }
  .nav { display: flex; gap: 6px; align-items: center; }
  .nav .btn.icon { width: 34px; padding: 0; height: 34px; }

  /* Filter per akun */
  .acc-filter { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 14px; }
  .acc-filter button { font: inherit; font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px; padding: 4px 11px; border-radius: 999px;
    border: 1px solid var(--border); background: var(--surface-2); color: var(--text-2); cursor: pointer; }
  .acc-filter button.on { border-color: rgba(30, 112, 240, .75); background: rgba(30, 112, 240, .15); color: var(--text); }
  .av { flex: none; width: 18px; height: 18px; border-radius: 50%; display: inline-grid; place-items: center; color: #fff; font-weight: 700; font-size: 9.5px; }
  .acc-filter button:has(.av) { padding-left: 5px; }
  .layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 18px; align-items: stretch; margin-top: 18px; }
  /* Grid bulan: Senin sampai Minggu */
  .cal { padding: 10px; }
  .dow, .days { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; }
  .dow div { font-size: 11.5px; font-weight: 600; color: var(--muted); text-align: center; padding: 4px 0 8px; }
  .day { position: relative; min-height: 104px; padding: 7px 7px 8px; border-radius: 10px; border: 1px solid var(--border);
    background: var(--surface-2); font: inherit; color: var(--text); text-align: left; cursor: pointer; display: flex; flex-direction: column; gap: 6px;
    transition: border-color .15s, background .15s; }
  .day:hover { border-color: var(--border-strong); }
  .day.out { opacity: .35; }
  .day.today .num { background: var(--accent); color: #fff; }
  .day.sel { border-color: rgba(30, 112, 240, .8); background: rgba(30, 112, 240, .12); box-shadow: 0 0 0 1px rgba(30, 112, 240, .5); }
  .day.has { background: rgba(31, 157, 92, .08); border-color: rgba(31, 157, 92, .3); }
  .day.has.sel { background: rgba(30, 112, 240, .14); border-color: rgba(30, 112, 240, .8); }
  .day .top { display: flex; align-items: center; justify-content: space-between; gap: 4px; }
  .day .num { font-size: 12.5px; font-weight: 600; min-width: 22px; height: 22px; display: grid; place-items: center; border-radius: 11px; padding: 0 5px;
    font-variant-numeric: tabular-nums; }
  .day .cnt { font-size: 10.5px; font-weight: 700; color: var(--ok); background: var(--ok-soft); padding: 1px 6px; border-radius: 6px; font-variant-numeric: tabular-nums; }
  .thumbs { display: flex; gap: 3px; align-items: flex-end; flex-wrap: wrap; }
  .thumbs img { width: 22px; aspect-ratio: 9/16; object-fit: cover; border-radius: 3px; background: var(--surface-3); }
  .thumbs .more { font-size: 10.5px; color: var(--muted); font-weight: 600; padding-left: 2px; }

  /* Detail tanggal terpilih */
  /* Tinggi panel rekomendasi = tinggi kalender (height 0 + min-height 100%); isi yang lebih panjang di-scroll di dalam panel */
  .detail { height: 0; min-height: 100%; overflow-y: auto; padding: 16px; scrollbar-width: thin; }
  .detail h2 { font-size: 15px; margin: 0 0 2px; }
  .detail .sub { font-size: 12.5px; color: var(--muted); margin-bottom: 12px; }

  /* Hari libur & jenis hari di grid */
  .day.wknd .num { color: #ff8b8b; }
  .day.hol { background: rgba(229, 72, 77, .09); border-color: rgba(229, 72, 77, .32); }
  .day.hol .num, .day.cuti .num { color: #ff8b8b; }
  .day.cuti { background: rgba(245, 166, 35, .07); border-color: rgba(245, 166, 35, .28); }
  .day.cuti .num { color: #f5c06b; }
  .day.custom-libur { background: rgba(229, 72, 77, .06); border-style: dashed; border-color: rgba(229, 72, 77, .4); }
  .day.custom-kerja { border-style: dashed; }
  .day.today .num { color: #fff; }
  .day .hname { margin-top: auto; font-size: 10.5px; font-weight: 600; line-height: 1.25; color: #ff9d9d; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .day.cuti .hname { color: #f5c06b; }
  .day.custom-libur .hname, .day.custom-kerja .hname { color: var(--muted); }
  .legend { display: flex; gap: 14px; flex-wrap: wrap; align-items: center; padding: 12px 4px 2px; font-size: 11.5px; color: var(--muted); }
  .legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
  .legend .src { margin-left: auto; }

  /* Panel "Hari ini": jenis hari, garis waktu jam rekomendasi, slot berikutnya */
  .todayc { margin-top: 18px; padding: 18px 20px; display: grid; grid-template-columns: 220px minmax(0, 1fr) 250px; gap: 22px; align-items: center; }
  .todayc .lbl { font-size: 11.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); }
  .todayc h2 { margin: 4px 0 8px; font-size: 18px; }
  .chip { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
  .chip.kerja { background: var(--surface-3); color: var(--text-2); }
  .chip.weekend, .chip.holiday { background: rgba(229, 72, 77, .16); color: #ff9d9d; }
  .chip.cuti { background: rgba(245, 166, 35, .15); color: #f5c06b; }
  .chip.custom { background: rgba(30, 112, 240, .16); color: var(--accent-fg); }
  .todayc .hn { margin-top: 6px; font-size: 12.5px; color: var(--text-2); }
  .tl { position: relative; height: 92px; margin-top: 18px; }
  .tl .slot.hi b { margin-top: -26px; }
  .tl .slot.hi .stem { height: 38px; }
  .tl .slot.hi .dots { order: 3; }
  .tl .bar { position: absolute; left: 0; right: 0; top: 46px; height: 8px; border-radius: 4px; background: var(--surface-3); }
  .tl .past { position: absolute; left: 0; top: 46px; height: 8px; border-radius: 4px; background: rgba(255, 255, 255, .12); }
  .tl .now { position: absolute; top: 36px; width: 2px; height: 28px; margin-left: -1px; background: #fff; border-radius: 1px; box-shadow: 0 0 0 3px rgba(255, 255, 255, .12); }
  .tl .now span { position: absolute; top: 30px; left: 50%; transform: translateX(-50%); font-size: 10.5px; font-weight: 700; white-space: nowrap; }
  .tl .tick { position: absolute; top: 72px; transform: translateX(-50%); font-size: 10.5px; color: var(--muted); font-variant-numeric: tabular-nums; }
  .tl .slot { position: absolute; top: 0; transform: translateX(-50%); display: flex; flex-direction: column; align-items: center; gap: 3px; }
  .tl .slot b { font-size: 12px; font-variant-numeric: tabular-nums; padding: 2px 7px; border-radius: 7px; background: var(--surface-3); white-space: nowrap; }
  .tl .slot.s3 b { background: var(--accent); color: #fff; }
  .tl .slot.done b { opacity: .45; }
  .tl .slot.live b { background: #1f9d5c; color: #fff; box-shadow: 0 0 0 4px rgba(31, 157, 92, .25); }
  .tl .slot .dots { display: flex; gap: 2px; }
  .tl .slot .dots i { width: 8px; height: 8px; border-radius: 50%; }
  .tl .slot .stem { width: 2px; height: 12px; background: var(--border-strong); }
  .nextc { padding: 12px 14px; border-radius: 14px; background: var(--surface-2); border: 1px solid var(--border); }
  .nextc .k { font-size: 11.5px; color: var(--muted); font-weight: 600; }
  .nextc .v { margin-top: 2px; font-size: 20px; font-weight: 800; font-variant-numeric: tabular-nums; }
  .nextc .w { font-size: 12px; color: var(--text-2); margin-top: 2px; }
  .nextc .rd { margin-top: 8px; font-size: 12px; color: var(--ok); font-weight: 600; }
  .nextc .btn { margin-top: 10px; width: 100%; }

  /* Detail: jam rekomendasi untuk tanggal terpilih */
  .dtype { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
  .ovr { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 8px; }
  .sec-t span { font-weight: 600; letter-spacing: 0; text-transform: none; }
  .sec-t { display: flex; align-items: center; justify-content: space-between; margin: 4px 0 8px; font-size: 11.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); }
  .rec { margin-bottom: 10px; }
  .rec-acc { display: flex; align-items: center; gap: 8px; margin: 8px 0 6px; font-size: 12.5px; font-weight: 700; }
  .rec-acc small { margin-left: auto; font-weight: 600; color: var(--muted); font-size: 11.5px; }
  .rec-acc .av { width: 20px; height: 20px; font-size: 10px; }
  .slotr { display: grid; grid-template-columns: 58px minmax(0, 1fr) auto; gap: 10px; align-items: center; padding: 7px 10px; border-radius: 12px; background: var(--surface-2); margin-bottom: 5px; }
  .slotr .tm { font-size: 16px; font-weight: 800; font-variant-numeric: tabular-nums; }
  .slotr .nm { font-size: 12.5px; font-weight: 700; display: flex; align-items: center; gap: 6px; }
  .slotr .why { font-size: 11.5px; color: var(--muted); line-height: 1.35; margin-top: 1px; }
  .slotr .st { font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; white-space: nowrap; }
  .slotr .st.live { background: rgba(31, 157, 92, .18); color: #4fd28a; }
  .slotr .st.next { background: rgba(30, 112, 240, .18); color: var(--accent-fg); }
  .slotr .st.done { color: var(--muted); }
  .slotr.past { opacity: .55; }
  .stars { color: #f5c06b; font-size: 10px; letter-spacing: 1px; }

  /* Video yang sudah diupload: bagian penuh di bawah kalender & rekomendasi */
  .ups { margin-top: 18px; padding: 18px 20px 20px; }
  .ups-head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
  .ups-head h2 { margin: 0; font-size: 16px; }
  .ups-head .sub { font-size: 12.5px; color: var(--muted); }
  .ups-head .grow { flex: 1; min-width: 200px; }
  .seg { display: flex; gap: 3px; padding: 3px; border: 1px solid var(--border); border-radius: 12px; background: var(--surface-2); }
  .seg button { height: 32px; padding: 0 14px; border: 0; border-radius: 9px; background: none; color: var(--muted); font: inherit; font-size: 12.5px; font-weight: 600; cursor: pointer; }
  .seg button:hover { color: var(--text); }
  .seg button.on { background: var(--surface-3); color: #fff; box-shadow: inset 0 0 0 1px var(--border-strong); }
  /* Jadwal posting Repliz */
  .day .sch { display: inline-flex; align-items: center; gap: 3px; font-size: 10.5px; font-weight: 700; color: var(--accent-fg); background: rgba(30, 112, 240, .16);
    padding: 1px 6px; border-radius: 6px; font-variant-numeric: tabular-nums; }
  .day .sch .i { width: 10px; height: 10px; }
  .day .badges { display: flex; gap: 4px; flex-wrap: wrap; justify-content: flex-end; }
  .day.has-sch { border-color: rgba(30, 112, 240, .35); }
  .slotr .st.sch { background: rgba(30, 112, 240, .16); color: var(--accent-fg); }
  .posts { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
  .post { display: grid; grid-template-columns: 44px minmax(0, 1fr) auto; gap: 10px; align-items: center; padding: 8px 10px; border-radius: 12px;
    background: var(--surface-2); color: inherit; text-decoration: none; }
  a.post:hover { background: var(--surface-3); }
  .post .tm { font-size: 13px; font-weight: 800; font-variant-numeric: tabular-nums; }
  .post .tt { font-size: 12.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .post .ac { display: flex; align-items: center; gap: 5px; margin-top: 2px; font-size: 11.5px; color: var(--muted); white-space: nowrap; overflow: hidden; }
  .post .ac .pfi { width: 12px; height: 12px; }
  .post .ps { font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px; white-space: nowrap; background: rgba(30, 112, 240, .16); color: var(--accent-fg); }
  .post .ps.posted { background: var(--ok-soft); color: var(--ok); }
  .post .ps.process { background: rgba(245, 166, 35, .15); color: #f5c06b; }
  .post .ps.error { background: rgba(229, 72, 77, .14); color: #ff9d9d; }
  .post.error { opacity: .6; }
  .posts .fail { font: inherit; font-size: 11.5px; color: var(--muted); background: none; border: 0; padding: 2px 0; cursor: pointer; text-align: left; }
  .nextc .sq { display: flex; align-items: center; gap: 5px; margin-top: 6px; font-size: 12px; color: var(--accent-fg); font-weight: 600; }
  .nextc .sq .i, .pill .i { width: 12px; height: 12px; }
  /* Modal posting per hari */
  .pm-card { max-width: 880px; padding: 0; display: flex; flex-direction: column; overflow: hidden; }
  .pm-head { display: flex; align-items: flex-start; gap: 12px; padding: 18px 22px 14px; border-bottom: 1px solid var(--border); }
  .pm-head h3 { margin: 0; font-size: 17px; }
  .pm-head p { margin: 3px 0 0; font-size: 12.5px; color: var(--muted); }
  .pm-head .grow { flex: 1; min-width: 0; }
  .pm-body { overflow-y: auto; padding: 18px 22px 22px; }
  .pm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; }
  .pm-it { display: flex; flex-direction: column; border: 1px solid var(--border); border-radius: 14px; background: var(--surface-2); overflow: hidden; }
  .pm-it.error { opacity: .55; }
  .pm-scr { position: relative; aspect-ratio: 9 / 16; background: #000; cursor: pointer; }
  .pm-scr img, .pm-scr video { width: 100%; height: 100%; object-fit: cover; display: block; }
  .pm-scr video:fullscreen { object-fit: contain; }
  .pm-scr .play { position: absolute; left: 50%; top: 50%; width: 44px; height: 44px; margin: -22px 0 0 -22px; display: grid; place-items: center;
    border-radius: 50%; background: rgba(255, 255, 255, .2); backdrop-filter: blur(6px); color: #fff; }
  .pm-scr .play .i { width: 19px; height: 19px; margin-left: 2px; }
  .pm-scr.playing .play, .pm-scr.playing .tm { display: none; }
  .pm-scr .tm { position: absolute; left: 8px; top: 8px; padding: 3px 8px; border-radius: 8px; background: rgba(0, 0, 0, .62); color: #fff; font-size: 13px; font-weight: 800; font-variant-numeric: tabular-nums; }
  .pm-scr .none { position: absolute; inset: 0; display: grid; place-items: center; padding: 16px; text-align: center; font-size: 12px; color: var(--muted); background: var(--surface-3); }
  .pm-bd { padding: 10px 12px 12px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
  .pm-t { font-size: 13px; font-weight: 600; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .pm-c { font-size: 11.5px; line-height: 1.4; color: var(--muted); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .pm-acc { display: flex; align-items: center; gap: 6px; font-size: 11.5px; min-width: 0; }
  .pm-acc span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--text-2); }
  .pm-acc .pfi { width: 13px; height: 13px; color: var(--text-2); }
  .pm-acc .ps { flex: none; font-style: normal; font-size: 10px; font-weight: 700; padding: 1px 7px; border-radius: 999px; background: rgba(30, 112, 240, .16); color: var(--accent-fg); }
  .pm-acc .ps.posted { background: var(--ok-soft); color: var(--ok); }
  .pm-acc .ps.process { background: rgba(245, 166, 35, .15); color: #f5c06b; }
  .pm-acc .ps.error { background: rgba(229, 72, 77, .14); color: #ff9d9d; }
  .pm-bd .btn { margin-top: auto; }
  .pm-empty { padding: 36px 12px; text-align: center; font-size: 13px; color: var(--muted); }
  .ups-day { display: flex; align-items: center; gap: 8px; margin: 18px 0 10px; font-size: 13px; font-weight: 700; }
  .ups-day:first-of-type { margin-top: 0; }
  .ups-day small { color: var(--muted); font-weight: 500; }
  .ups-day .chip { font-size: 11px; padding: 2px 8px; }
  .vgrid { display: grid; grid-template-columns: repeat(auto-fill, minmax(178px, 1fr)); gap: 14px; }
  .vcard { display: flex; flex-direction: column; border: 1px solid var(--border); border-radius: 16px; background: var(--surface-2); overflow: hidden;
    transition: border-color .15s, transform .15s; }
  .vcard:hover { border-color: var(--border-strong); box-shadow: 0 8px 24px rgba(0, 0, 0, .35); }
  .vcard .scr { position: relative; aspect-ratio: 9 / 16; background: #000; cursor: pointer; }
  .vcard .scr img, .vcard .scr video { width: 100%; height: 100%; object-fit: cover; display: block; }
  .vcard .scr::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0, 0, 0, .45), transparent 28%, transparent 62%, rgba(0, 0, 0, .7));
    pointer-events: none; }
  .vcard .scr.playing::after { display: none; }
  .vcard .play { position: absolute; left: 50%; top: 50%; z-index: 1; width: 46px; height: 46px; margin: -23px 0 0 -23px; display: grid; place-items: center;
    border-radius: 50%; background: rgba(255, 255, 255, .18); backdrop-filter: blur(6px); color: #fff; opacity: 0; transition: opacity .15s; }
  .vcard .play .i { width: 20px; height: 20px; margin-left: 2px; }
  .vcard .scr:hover .play { opacity: 1; }
  .vcard .acc { position: absolute; left: 8px; top: 8px; z-index: 1; display: inline-flex; align-items: center; gap: 5px; max-width: calc(100% - 16px);
    padding: 3px 8px 3px 3px; border-radius: 999px; background: rgba(0, 0, 0, .55); backdrop-filter: blur(6px); color: #fff; font-size: 11px; font-weight: 600; }
  .vcard .acc span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .vcard .acc .av { width: 18px; height: 18px; font-size: 9px; }
  .vcard .meta { position: absolute; left: 8px; right: 8px; bottom: 8px; z-index: 1; display: flex; justify-content: space-between; gap: 6px;
    font-size: 11px; font-weight: 600; color: #fff; font-variant-numeric: tabular-nums; }
  .vcard .meta span { padding: 2px 7px; border-radius: 7px; background: rgba(0, 0, 0, .55); }
  .vcard .scr.playing .acc, .vcard .scr.playing .meta, .vcard .scr.playing .play { display: none; }
  .vcard .bd { flex: 1; display: flex; flex-direction: column; gap: 4px; padding: 10px 11px 11px; }
  .vcard .t { font-size: 13px; font-weight: 700; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .vcard .r { font-size: 11.5px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .vcard .acts { display: flex; gap: 6px; margin-top: auto; padding-top: 8px; }
  .vcard .acts .btn { flex: 1; padding-left: 6px; padding-right: 6px; }
  .ups .none { padding: 34px 10px; text-align: center; font-size: 13px; color: var(--muted); border: 1px dashed var(--border-strong); border-radius: 14px; line-height: 1.55; }
  .up-sum { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; border-radius: 12px; background: var(--surface-2); font-size: 12.5px; }
  .up-sum b { color: var(--ok); }
  .up-sum a { color: var(--accent-fg); font-weight: 600; text-decoration: none; }

  @media (max-width: 1100px) {
    .todayc { grid-template-columns: 1fr; gap: 14px; }
  }
  @media (max-width: 960px) {
    .layout { grid-template-columns: minmax(0, 1fr); }
    .detail { height: auto; min-height: 0; overflow: visible; }
  }
  @media (max-width: 640px) {
    .vgrid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .ups { padding: 14px; }
    .cal { padding: 6px; }
    .dow, .days { gap: 3px; }
    .day { min-height: 58px; padding: 5px 4px; border-radius: 8px; }
    .thumbs img { display: none; }
    .day .cnt { font-size: 10px; padding: 0 4px; }
    .day .top { flex-direction: column; align-items: flex-start; }
    .day .hname { display: none; }
    .tl .tick:nth-of-type(even) { display: none; }
  }
  /* Tab tampilan: Kalender / Arsip video */
  .vtabs { display: inline-flex; gap: 3px; padding: 3px; margin: 0 0 14px; border: 1px solid var(--border); border-radius: 12px; background: var(--surface-2); }
  .vtabs button { display: inline-flex; align-items: center; gap: 7px; height: 34px; padding: 0 16px; border: 0; border-radius: 9px; background: none; color: var(--muted); font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
  .vtabs button .i { width: 15px; height: 15px; }
  .vtabs button.on { background: var(--accent); color: #fff; }
  /* Arsip video */
  .ar-head { padding: 18px 20px; background: linear-gradient(120deg, rgba(0, 88, 211, .14), transparent 55%), var(--surface); }
  .ar-head h1 { margin: 2px 0 4px; font-size: 20px; }
  .ar-head p { margin: 0; font-size: 12.5px; color: var(--muted); }
  .ar-filters { display: grid; gap: 10px; margin-top: 14px; }
  .ar-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
  .ar-row .input, .ar-row select { height: 36px; font-size: 13px; width: auto; }
  .ar-q { flex: 1 1 200px; min-width: 160px; }
  .ar-acc { flex: 0 1 320px; min-width: 200px; }
  .vc .th > .pfi, .vd .vth > .pfi { width: 30px; height: 30px; opacity: .35; }
  .chips { display: flex; gap: 5px; flex-wrap: wrap; }
  .chip2 { display: inline-flex; align-items: center; gap: 6px; height: 30px; padding: 0 11px; border: 1px solid var(--border); border-radius: 999px; background: var(--surface-2); color: var(--text-2); font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; }
  .chip2 .pfi { width: 13px; height: 13px; }
  .chip2 i { font-style: normal; color: var(--muted); font-weight: 500; }
  .chip2.on { border-color: #5B9BFF; background: var(--accent-soft); color: var(--accent-fg); }
  .ar-sum { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; margin: 14px 0; }
  .kpi { padding: 12px 14px; border: 1px solid var(--border); border-radius: 14px; background: var(--surface); }
  .kpi small { display: block; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); }
  .kpi b { display: block; margin-top: 4px; font-size: 22px; font-weight: 800; font-variant-numeric: tabular-nums; letter-spacing: -.01em; }
  .kpi span { font-size: 11.5px; color: var(--muted); }
  .ar-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(196px, 1fr)); gap: 12px; }
  .vc { display: grid; grid-template-rows: auto 1fr; overflow: hidden; padding: 0; border: 1px solid var(--border); border-radius: 14px; background: var(--surface); color: inherit; font: inherit; text-align: left; cursor: pointer; transition: border-color .15s, transform .15s; }
  .vc:hover { border-color: rgba(61, 139, 255, .5); transform: translateY(-2px); }
  .vc .th { position: relative; aspect-ratio: 4 / 5; background: var(--surface-2) center / cover; display: grid; place-items: center; color: var(--muted); }
  .vc .th > .pfi { width: 30px; height: 30px; opacity: .5; }
  .vc .pf { position: absolute; left: 8px; top: 8px; display: inline-flex; align-items: center; gap: 5px; max-width: calc(100% - 16px); padding: 3px 8px 3px 6px; border-radius: 999px;
    background: rgba(0, 0, 0, .62); color: #fff; font-size: 11px; font-weight: 600; backdrop-filter: blur(4px); }
  .vc .pf .pfi { width: 12px; height: 12px; flex: none; }
  .vc .pf span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .vc .err { position: absolute; right: 8px; top: 8px; padding: 2px 8px; border-radius: 999px; background: rgba(229, 72, 77, .95); color: #fff; font-size: 10.5px; font-weight: 700; }
  .vc .vw { position: absolute; left: 8px; bottom: 8px; display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; background: rgba(0, 0, 0, .62); color: #fff; font-size: 12px; font-weight: 800; font-variant-numeric: tabular-nums; }
  .vc .vw .i { width: 13px; height: 13px; }
  .vc .bd { padding: 10px 12px 12px; display: grid; gap: 6px; align-content: start; }
  .vc .bd b { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; font-size: 13px; line-height: 1.35; }
  .vc .bd small { font-size: 11.5px; color: var(--muted); }
  .mets { display: flex; gap: 10px; flex-wrap: wrap; font-size: 11.5px; color: var(--text-2); font-variant-numeric: tabular-nums; }
  .mets span { display: inline-flex; align-items: center; gap: 3px; }
  .mets .sk { width: 100%; height: 12px; border-radius: 6px; background: linear-gradient(90deg, var(--surface-2), var(--surface-3), var(--surface-2)) 0 0 / 200% 100%; animation: arsk 1.2s linear infinite; }
  @keyframes arsk { to { background-position: -200% 0; } }
  .ar-more { display: flex; justify-content: center; margin: 18px 0 8px; }
  .ar-empty { padding: 40px 16px; text-align: center; color: var(--muted); font-size: 13px; }
  /* Detail video */
  .vd .np-card { max-width: 860px; display: grid; grid-template-columns: 260px minmax(0, 1fr); gap: 20px; padding: 20px; }
  .vd .vth { width: 100%; aspect-ratio: 9 / 16; border-radius: 14px; background: var(--surface-2) center / cover; display: grid; place-items: center; color: var(--muted); }
  .vd h3 { margin: 0 0 6px; font-size: 17px; line-height: 1.35; }
  .vd .who { display: flex; align-items: center; gap: 7px; font-size: 12.5px; color: var(--text-2); flex-wrap: wrap; }
  .vd .who .pfi { width: 14px; height: 14px; }
  .vd .cap { margin: 10px 0 0; font-size: 12.5px; color: var(--muted); line-height: 1.5; white-space: pre-wrap; max-height: 90px; overflow-y: auto; }
  .vd .grid2 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-top: 14px; }
  .vd .m { padding: 10px 12px; border-radius: 12px; background: var(--surface-2); }
  .vd .m small { display: block; font-size: 10.5px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--muted); }
  .vd .m b { display: block; margin-top: 3px; font-size: 17px; font-variant-numeric: tabular-nums; }
  .vd .chart { margin-top: 14px; padding: 12px; border-radius: 12px; background: var(--surface-2); }
  .vd .chart h4 { margin: 0 0 8px; font-size: 12px; color: var(--text-2); }
  .vd .chart svg { display: block; width: 100%; height: 120px; }
  .vd .acts { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 14px; }
  .vd .upd { margin-top: 10px; font-size: 11px; color: var(--muted); }
  @media (max-width: 700px) { .vd .np-card { grid-template-columns: 1fr; } .vd .vth { max-width: 220px; margin: 0 auto; } .vd .grid2 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
</head>
<body>
<div class="wrap" style="max-width:1280px">
  <header class="topbar">
    <a class="back" href="index.php" title="Kembali ke Beranda" aria-label="Kembali ke Beranda"><?= icon('arrow-left') ?></a>
    <a class="brand" href="index.php"><img src="assets/logo-96.png" alt=""><span><b>Bisa</b>Clip</span></a>
  </header>

  <div class="vtabs" id="vtabs"><button type="button" data-view="cal"><?= icon('calendar') ?> Kalender</button><button type="button" data-view="arch"><?= icon('layers') ?> Arsip video</button></div>

  <div id="v-arch" hidden>
    <div class="card ar-head">
      <div class="eyebrow"><span class="grad-text">Arsip video</span></div>
      <h1>Semua video yang sudah diunggah</h1>
      <p>Dari semua akun Repliz: diunggah lewat BisaClip di laptop ini, anggota tim lain, maupun langsung dari dasbor Repliz. Statistik diperbarui tiap 15 menit.</p>
      <div class="ar-filters">
        <div class="ar-row">
          <select class="input ar-acc" id="ar-acc" aria-label="Filter akun"></select>
          <input class="input ar-q" id="ar-q" type="search" placeholder="Cari judul / caption…" autocomplete="off">
          <select class="input" id="ar-range" aria-label="Rentang waktu"><option value="all">Semua waktu</option><option value="7">7 hari terakhir</option><option value="30">30 hari terakhir</option><option value="90">90 hari terakhir</option><option value="month">Bulan ini</option></select>
          <select class="input" id="ar-sort" aria-label="Urutkan"><option value="new">Terbaru</option><option value="old">Terlama</option><option value="views">Views terbanyak</option><option value="likes">Like terbanyak</option><option value="comments">Komentar terbanyak</option><option value="watch">Ditonton paling lama</option></select>
        </div>
        <div class="ar-row"><div class="chips" id="ar-pf"></div><span style="flex:1"></span><div class="chips" id="ar-st"></div></div>
      </div>
    </div>
    <div class="ar-sum" id="ar-sum"></div>
    <div class="ar-grid" id="ar-grid"><div class="ar-empty"><span class="spin"></span></div></div>
    <div class="ar-more" id="ar-more"></div>
  </div>

  <div id="v-cal">
  <div class="card head">
    <div class="grow">
      <div class="eyebrow"><span class="grad-text">Kalender upload</span></div>
      <h1 id="title">…</h1>
      <div class="stats" id="stats"></div>
      <div class="acc-filter" id="acc-filter" hidden></div>
    </div>
    <div class="nav">
      <button class="btn icon" id="prev" aria-label="Bulan sebelumnya"><?= icon('chevron-left') ?></button>
      <button class="btn" id="this">Bulan ini</button>
      <button class="btn icon" id="next" aria-label="Bulan berikutnya"><?= icon('chevron-right') ?></button>
    </div>
  </div>

  <div class="card todayc" id="todayc"></div>

  <div class="layout">
    <div class="card cal">
      <div class="dow"><div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div><div>Min</div></div>
      <div class="days" id="days"></div>
      <div class="legend" id="legend"></div>
    </div>
    <aside class="card detail" id="detail"></aside>
  </div>

  <section class="card ups" id="ups"></section>
  </div>
</div>

<script src="assets/common.js?v=<?= filemtime(__DIR__ . '/assets/common.js') ?>"></script>
<script>
// Semua tanggal memakai tanggal lokal (YYYY-MM-DD), sama seperti saat clip ditandai "Done upload" di Clip Studio
const pad = n => String(n).padStart(2, '0');
const ymd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d || 1); };
const today = ymd(new Date());
const thumb = c => `api.php?action=frame&id=${c.analysis_id}&t=${Math.round((c.start + c.end) / 2 * 10) / 10}`;

let month = /^\d{4}-\d{2}$/.test(new URLSearchParams(location.search).get('month') || '') ? new URLSearchParams(location.search).get('month') : today.slice(0, 7);
// Jadwal posting Repliz per tanggal (yang gagal tidak dihitung sebagai terjadwal)
const RPZ_ST = { queued: 'Antri kirim', scheduled: 'Terjadwal', process: 'Sedang tayang', posted: 'Tayang', error: 'Gagal' };
const RPZ_PF = { tiktok: 'TikTok', instagram: 'Instagram', youtube: 'YouTube', facebook: 'Facebook' };
const postsOn = d => (data.posts || []).filter(p => p.date === d);
const liveOn = d => postsOn(d).filter(p => p.status !== 'error');
let showFail = false;
let data = null, sel = null, accFilter = store.get('cal-account') ?? 'all';
const accOf = c => (data.accounts || []).find(a => a.id === c.account_id);
const avatar = a => accAvatar(a);

async function load() {
  history.replaceState(null, '', month === today.slice(0, 7) ? 'calendar' : `calendar?month=${month}`);
  $('title').textContent = parse(month).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
  $('days').innerHTML = '<div class="empty" style="grid-column:1/-1"><span class="spin"></span></div>';
  try { data = await api('upload_calendar', null, `&month=${month}`); data.accounts = []; accFilter = 'all'; } // fitur akun dihapus: semua clip, jam rekomendasi umum
  catch (err) { $('days').innerHTML = `<div class="empty" style="grid-column:1/-1">${esc(err.message)}</div>`; return; }
  // Tanggal terpilih: hari ini (kalau di bulan ini), atau tanggal terakhir yang ada upload-nya
  const dates = [...new Set(data.clips.map(c => c.date))];
  if (!sel || !sel.startsWith(month)) sel = today.startsWith(month) ? today : dates[dates.length - 1] || `${month}-01`;
  render();
}

function render() {
  // Filter per akun (Semua / akun tertentu / tanpa akun)
  const accs = data.accounts || [];
  if (accFilter !== 'all' && accFilter !== '' && !accs.some(a => a.id === accFilter)) accFilter = 'all';
  const known = c => accs.some(a => a.id === c.account_id) ? c.account_id : '';
  const clips = accFilter === 'all' ? data.clips : data.clips.filter(c => known(c) === accFilter);
  $('acc-filter').hidden = !accs.length;
  $('acc-filter').innerHTML = `<button class="${accFilter === 'all' ? 'on' : ''}" data-f="all">Semua akun</button>
    ${accs.map(a => `<button class="${accFilter === a.id ? 'on' : ''}" data-f="${a.id}">${avatar(a)}${esc(a.name)}</button>`).join('')}
    ${data.clips.some(c => !known(c)) ? `<button class="${accFilter === '' ? 'on' : ''}" data-f="">Tanpa akun</button>` : ''}`;
  const by = {};
  clips.forEach(c => (by[c.date] = by[c.date] || []).push(c));
  monthClips = clips;
  const days = Object.keys(by).length;
  $('stats').innerHTML = `<span class="pill ok">${clips.length} clip diupload</span><span class="pill">${days} hari aktif</span>
    ${clips.length ? `<span class="pill">rata-rata ${(clips.length / days).toFixed(1).replace('.', ',')} clip/hari aktif</span>` : ''}
    <span class="pill">${data.total} clip sepanjang waktu</span>
    ${data.repliz ? `<span class="pill" title="Semua posting di akun Repliz bulan ini — dari laptop ini, anggota tim lain, dan dasbor Repliz">${ic('calendar')} ${(data.posts || []).filter(p => p.date.startsWith(month) && p.status !== 'error').length} posting Repliz</span>` : ''}`;

  // 6 baris x 7 hari, dimulai Senin sebelum/tanggal 1
  const first = parse(month), start = new Date(first);
  start.setDate(1 - ((first.getDay() + 6) % 7));
  const cells = [];
  for (let k = 0; k < 42; k++) {
    const d = new Date(start); d.setDate(start.getDate() + k);
    const key = ymd(d), list = by[key] || [], out = key.slice(0, 7) !== month;
    if (k >= 35 && out && d.getDate() <= 7) break; // baris terakhir kosong tidak perlu
    const di = dayInfo(key, data.holidays, data.overrides);
    const dcls = di.kind === 'custom' ? (di.libur ? 'custom-libur' : 'custom-kerja') : { holiday: 'hol', cuti: 'cuti', weekend: 'wknd' }[di.kind] || '';
    const hname = di.kind === 'custom' ? di.label : di.holiday ? di.holiday.name : '';
    const sch = liveOn(key).filter(p => p.status !== 'posted').length;
    cells.push(`<button class="day ${dcls} ${out ? 'out' : ''} ${key === today ? 'today' : ''} ${key === sel ? 'sel' : ''} ${list.length ? 'has' : ''} ${sch ? 'has-sch' : ''}" data-d="${key}"
        ${out ? 'tabindex="-1"' : ''} aria-label="${d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' })}, ${list.length} clip${sch ? `, ${sch} posting terjadwal` : ''}">
      <span class="top"><span class="num">${d.getDate()}</span><span class="badges">${sch ? `<span class="sch" title="${sch} posting terjadwal di Repliz">${ic('calendar')}${sch}</span>` : ''}${list.length ? `<span class="cnt">${list.length} clip</span>` : ''}</span></span>
      ${list.length ? `<span class="thumbs">${list.slice(0, 4).map(c => `<img src="${thumb(c)}" alt="" loading="lazy"${accOf(c) ? ` style="box-shadow:0 0 0 1.5px ${esc(accOf(c).color)}"` : ''}>`).join('')}
        ${list.length > 4 ? `<span class="more">+${list.length - 4}</span>` : ''}</span>` : ''}
      ${hname ? `<span class="hname" title="${esc(hname)}">${esc(hname)}</span>` : ''}
    </button>`);
  }
  $('days').innerHTML = cells.join('');
  const src = data.holiday_source || {};
  $('legend').innerHTML = `<span><i style="background:rgba(229,72,77,.55)"></i>Libur nasional</span><span><i style="background:rgba(245,166,35,.55)"></i>Cuti bersama</span>
    <span><i style="background:#ff8b8b"></i>Akhir pekan</span><span><i style="border:1px dashed var(--muted)"></i>Ditandai manual</span>${data.repliz ? '<span><i style="background:rgba(30,112,240,.6)"></i>Terjadwal di Repliz</span>' : ''}
    <span class="src" title="Libur nasional & cuti bersama mengikuti SKB pemerintah">${src.online ? `Data libur diperbarui ${new Date(src.fetched_at * 1000).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })}` : 'Data libur bawaan (offline)'}</span>`;
  renderDetail(by[sel] || []);
  renderToday();
}

/* ---------- Jam upload rekomendasi ---------- */
const nowMin = () => { const n = new Date(); return n.getHours() * 60 + n.getMinutes(); };
const inMin = m => m >= 60 ? `${Math.floor(m / 60)} jam ${m % 60 ? (m % 60) + ' mnt' : ''}`.trim() : `${m} mnt`;
// Akun yang ditampilkan mengikuti filter akun di atas
const recAccounts = () => {
  const accs = data.accounts || [];
  if (accFilter === 'all') return accs.length ? accs : [null];
  return accs.filter(a => a.id === accFilter).concat(accFilter === '' ? [null] : []);
};
const stars = n => `<span class="stars" title="Kekuatan slot">${'★'.repeat(n)}${'☆'.repeat(3 - n)}</span>`;
function slotState(date, s) {
  if (date !== today) return date < today ? 'done' : '';
  const m = nowMin();
  if (m >= s.min - 30 && m <= s.min + 20) return 'live';
  return m > s.min + 20 ? 'done' : 'next';
}

function renderToday() {
  const info = dayInfo(today, data.holidays, data.overrides), m = nowMin(), accs = recAccounts();
  const label = parse(today).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' });
  // Semua slot hari ini (gabungan akun), satu penanda per jam
  const byTime = {};
  accs.forEach(a => uploadSlots(info, a).forEach(s => { (byTime[s.time] = byTime[s.time] || { ...s, accs: [] }).accs.push(a); byTime[s.time].strength = Math.max(byTime[s.time].strength, s.strength); }));
  const slots = Object.values(byTime).sort((a, b) => a.min - b.min);
  const T0 = 6 * 60, T1 = 24 * 60, pos = v => Math.max(0, Math.min(100, (v - T0) / (T1 - T0) * 100));
  // Label jam yang terlalu berdekatan dinaikkan selang-seling supaya tidak bertumpuk
  slots.forEach((s, k) => { s.hi = k > 0 && !slots[k - 1].hi && s.min - slots[k - 1].min < 100; });
  const next = slots.find(s => m <= s.min + 20);
  const live = next && m >= next.min - 30;
  const ready = accs.reduce((a, x) => a + ((data.ready || {})[x?.id ?? ''] || 0), 0);
  setHTML($('todayc'), `<div>
      <div class="lbl">Hari ini</div><h2>${label}</h2>
      <span class="chip ${info.kind}">${esc(info.label)}</span>
      ${info.holiday ? `<div class="hn">${esc(info.holiday.name)}</div>` : ''}
    </div>
    <div class="tl" aria-label="Jam upload rekomendasi hari ini">
      <div class="bar"></div><div class="past" style="width:${pos(m)}%"></div>
      ${[6, 9, 12, 15, 18, 21, 24].map(h => `<span class="tick" style="left:${pos(h * 60)}%">${String(h % 24).padStart(2, '0')}.00</span>`).join('')}
      ${slots.map(s => `<div class="slot s${s.strength} ${slotState(today, s)} ${s.hi ? 'hi' : ''}" style="left:${pos(s.min)}%" title="${esc(s.label)} · ${esc(s.why)}">
        <b>${fmtSlot(s.time)}</b><span class="dots">${s.accs.filter(Boolean).map(a => `<i style="background:${esc(a.color)}" title="${esc(a.name)}"></i>`).join('')}</span><span class="stem"></span></div>`).join('')}
      ${m >= T0 ? `<div class="now" style="left:${pos(m)}%"><span>${String(Math.floor(m / 60)).padStart(2, '0')}.${String(m % 60).padStart(2, '0')}</span></div>` : ''}
    </div>
    <div class="nextc">${next
      ? `<div class="k">${live ? 'Sekarang waktunya upload' : 'Jam upload berikutnya'}</div><div class="v">${fmtSlot(next.time)}</div>
         <div class="w">${esc(next.label)}${live ? '' : ` · dalam ${inMin(next.min - m)}`}</div>`
      : `<div class="k">Slot hari ini sudah lewat</div><div class="w">Lanjut besok. Cek jadwalnya di tanggal besok.</div>`}
      ${next && liveOn(today).some(p => Math.abs(toMin(p.time) - next.min) <= 10) ? `<div class="sq">${ic('calendar')} ${liveOn(today).filter(p => Math.abs(toMin(p.time) - next.min) <= 10).length} posting Repliz di jam ini</div>` : ''}
      <div class="rd">${ready ? `${ready} clip siap upload` : 'Belum ada clip yang siap upload'}</div>
      ${'Notification' in window && Notification.permission !== 'granted'
        ? `<button class="btn sm" id="notif-on" ${Notification.permission === 'denied' ? 'disabled title="Notifikasi diblokir di pengaturan browser"' : ''}>${ic('calendar')} Aktifkan notifikasi</button>` : ''}
    </div>`);
}
setInterval(() => { if (data && !document.hidden) renderToday(); }, 30e3);
document.addEventListener('click', async e => {
  if (!e.target.closest('#notif-on')) return;
  const p = await Notification.requestPermission();
  toast(p === 'granted' ? 'Notifikasi aktif · kamu diingatkan saat jam upload' : 'Notifikasi tidak diizinkan');
  renderToday();
});

function renderDetail(list) {
  const label = parse(sel).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  const info = dayInfo(sel, data.holidays, data.overrides), ov = data.overrides[sel];
  const dayPosts = liveOn(sel);
  const atSlot = s => dayPosts.filter(p => Math.abs(toMin(p.time) - s.min) <= 10).length;
  const rec = recAccounts().map(a => {
    const sl = uploadSlots(info, a);
    return `<div class="rec-acc">${a ? accAvatar(a) + esc(a.name) : 'Rekomendasi umum'}<small>${SLOT_KIND_NAME[nicheKind(a)]}</small></div>`
      + sl.map(s => { const st = slotState(sel, s);
        return `<div class="slotr ${st === 'done' ? 'past' : ''}"><span class="tm">${fmtSlot(s.time)}</span>
          <div style="min-width:0"><div class="nm">${esc(s.label)} ${stars(s.strength)}</div><div class="why">${esc(s.why)}</div></div>
          ${atSlot(s) ? `<span class="st sch" title="Sudah ada posting Repliz di jam ini">${atSlot(s)} terjadwal</span>` : st === 'live' ? '<span class="st live">Sekarang</span>' : st === 'next' ? '<span class="st next">Nanti</span>' : st === 'done' && sel === today ? '<span class="st done">Lewat</span>' : '<span></span>'}</div>`; }).join('');
  }).join('');
  $('detail').innerHTML = `<h2>${label}</h2>
    <div class="dtype"><span class="chip ${info.kind}">${esc(info.label)}</span>${info.holiday ? `<span class="muted small">${esc(info.holiday.name)}</span>` : ''}</div>
    <div class="ovr">${ov ? `<button class="btn sm ghost" data-ov="">${ic('reset')} Ikuti kalender</button>` : ''}
      ${!info.libur ? `<button class="btn sm ghost" data-ov="libur" title="Mis. cuti pribadi atau libur daerah">Tandai libur</button>` : ''}
      ${info.libur ? `<button class="btn sm ghost" data-ov="kerja" title="Mis. tetap masuk kerja di hari ini">Tandai hari kerja</button>` : ''}</div>
    <div class="rec"><div class="sec-t">Jam upload rekomendasi</div>${rec}</div>
    ${data.repliz ? `<div class="sec-t">Jadwal Repliz<span>${dayPosts.length} posting</span></div>${postsHtml()}${postsOn(sel).length ? '<button class="btn sm ghost" data-pm style="width:100%;margin:-6px 0 14px">Lihat preview postingan</button>' : ''}` : ''}
    <div class="sec-t">Diupload</div>
    <div class="up-sum">${list.length ? `<span><b>${list.length} clip</b> diupload di tanggal ini</span>` : '<span>Belum ada upload di tanggal ini</span>'}<a href="#ups">Lihat ↓</a></div>`;
  renderUploads();
}

// Modal: preview postingan Repliz di satu tanggal. Posting clip yang sama di jam yang sama (beda platform) digabung jadi satu kartu.
function openDayPosts(date) {
  const all = postsOn(date), dayLabel = parse(date).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  const groups = [];
  for (const p of all) {
    const k = (p.job || p.title) + '|' + p.at;
    const g = groups.find(x => x.k === k);
    g ? g.list.push(p) : groups.push({ k, p, list: [p] });
  }
  const ok = groups.filter(g => g.list.some(p => p.status !== 'error')), fail = groups.length - ok.length;
  const card = ({ p, list }) => {
    const img = p.aid ? `<img src="${thumb({ analysis_id: p.aid, start: p.start, end: p.end })}" alt="" loading="lazy">`
      : p.thumb ? `<img src="${esc(p.thumb)}" alt="" loading="lazy" referrerpolicy="no-referrer">` : '<div class="none">Posting tim / Repliz<br>(tanpa pratinjau)</div>';
    // Sumber video pratinjau: file clip lokal, atau media yang tersimpan di Repliz
    const src = p.file ? `downloads/${encodeURIComponent(p.file)}?v=${p.job}` : p.media || '';
    const errOnly = list.every(x => x.status === 'error');
    // Caption tanpa judul yang diulang di baris pertama
    const cap = (p.caption || '').startsWith(p.title) ? p.caption.slice(p.title.length).trim() : (p.caption || '');
    return `<div class="pm-it${errOnly ? ' error' : ''}">
      <div class="pm-scr" ${src ? `data-pv="${esc(src)}"` : ''}>${img}${src ? `<span class="play">${ic('play')}</span>` : ''}<span class="tm">${p.time.replace(':', '.')}</span></div>
      <div class="pm-bd"><div class="pm-t" title="${esc(p.title)}">${esc(p.title)}</div>
        ${cap ? `<div class="pm-c" title="${esc(cap)}">${esc(cap)}</div>` : ''}
        ${list.map(x => `<div class="pm-acc" ${x.error ? `title="${esc(x.error)}"` : ''}>${pfIcon(x.platform)}<span>${esc(x.account)}</span><em class="ps ${x.status}">${RPZ_ST[x.status] || x.status}</em></div>`).join('')}
        ${p.pid ? `<a class="btn sm ghost" href="studio.php?id=${esc(p.pid)}">Buka di Clip Studio</a>` : p.url ? `<a class="btn sm ghost" href="${esc(p.url)}" target="_blank" rel="noopener">Lihat posting</a>` : ''}</div></div>`;
  };
  const m = document.createElement('div');
  m.className = 'np-modal';
  m.innerHTML = `<div class="np-card pm-card" role="dialog" aria-modal="true" aria-label="Posting ${esc(dayLabel)}">
    <div class="pm-head"><div class="grow"><h3>${dayLabel}</h3>
      <p>${ok.length ? `${ok.length} clip · ${all.filter(p => p.status !== 'error').length} posting terjadwal di Repliz` : 'Belum ada posting terjadwal'}${fail ? ` · ${fail} gagal / dihapus` : ''}</p></div>
      <button type="button" class="np-x" data-close aria-label="Tutup">${ic('x')}</button></div>
    <div class="pm-body">${groups.length ? `<div class="pm-grid">${ok.concat(groups.filter(g => !ok.includes(g))).map(card).join('')}</div>`
      : `<div class="pm-empty">Belum ada posting di tanggal ini.<br>Jadwalkan dari Clip Studio → <b>Jadwalkan post</b>.</div>`}</div></div>`;
  document.body.appendChild(m);
  requestAnimationFrame(() => m.classList.add('show'));
  const close = () => { m.querySelectorAll('video').forEach(v => v.pause()); m.classList.remove('show'); setTimeout(() => m.remove(), 200); document.removeEventListener('keydown', esc_); };
  const esc_ = e => { if (e.key === 'Escape') close(); };
  document.addEventListener('keydown', esc_);
  m.addEventListener('click', e => {
    if (e.target === m || e.target.closest('[data-close]')) return close();
    const s = e.target.closest('[data-pv]');
    if (s && !s.classList.contains('playing')) {
      m.querySelectorAll('.pm-scr.playing video').forEach(v => v.pause());
      s.classList.add('playing');
      s.querySelector('img')?.remove();
      s.insertAdjacentHTML('afterbegin', `<video src="${esc(s.dataset.pv)}" controls autoplay playsinline></video>`);
    }
  });
}
const toMin = t => { const [h, m] = t.split(':').map(Number); return h * 60 + m; };
function postsHtml() {
  const all = postsOn(sel), ok = all.filter(p => p.status !== 'error'), fail = all.length - ok.length;
  const row = p => {
    const tag = p.pid ? `a class="post ${p.status}" href="studio.php?id=${esc(p.pid)}" title="Buka di Clip Studio"` : p.url ? `a class="post ${p.status}" href="${esc(p.url)}" target="_blank" rel="noopener" title="Lihat posting"` : `div class="post ${p.status}" title="Dijadwalkan anggota tim lain atau dari dasbor Repliz"`;
    return `<${tag}><span class="tm">${p.time.replace(':', '.')}</span>
      <div style="min-width:0"><div class="tt">${esc(p.title)}</div>
        <div class="ac">${pfIcon(p.platform)}${esc(RPZ_PF[p.platform] || 'Repliz')} · ${esc(p.account)}${p.source === 'repliz' ? ' · tim' : ''}</div></div>
      <span class="ps ${p.status}" ${p.error ? `title="${esc(p.error)}"` : ''}>${RPZ_ST[p.status] || p.status}</span></${p.pid || p.url ? 'a' : 'div'}>`;
  };
  if (!all.length) return `<div class="posts"><div class="muted small">Belum ada posting terjadwal. Jadwalkan dari Clip Studio → Jadwalkan.</div></div>`;
  return `<div class="posts">${ok.map(row).join('') || '<div class="muted small">Tidak ada posting aktif.</div>'}
    ${fail ? (showFail ? all.filter(p => p.status === 'error').map(row).join('') + '<button class="fail" data-fail>Sembunyikan yang gagal</button>'
      : `<button class="fail" data-fail>+ ${fail} jadwal gagal / dihapus</button>`) : ''}</div>`;
}

/* ---------- Video yang sudah diupload (bagian di bawah kalender) ---------- */
let upView = store.get('cal-up-view') || 'day';
let monthClips = [];
function renderUploads() {
  const dayLabel = d => parse(d).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' });
  const list = upView === 'day' ? monthClips.filter(c => c.date === sel) : monthClips;
  const card = c => {
    const a = accOf(c);
    return `<div class="vcard">
      <div class="scr" ${c.file ? `data-play="${esc(c.file)}" data-job="${esc(c.job)}"` : ''}><img src="${thumb(c)}" alt="" loading="lazy">
        ${a ? `<span class="acc">${avatar(a)}<span>${esc(a.name)}</span></span>` : ''}
        ${c.file ? `<span class="play">${ic('play')}</span>` : ''}
        <span class="meta"><span>${fmtDur(c.duration)}</span>${c.uploaded_at ? `<span>${new Date(c.uploaded_at * 1000).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}</span>` : ''}</span></div>
      <div class="bd"><div class="t" title="${esc(c.title)}">${esc(c.title)}</div><div class="r" title="${esc(c.room)}">${esc(c.room)}</div>
        <div class="acts"><a class="btn sm ghost" href="studio.php?id=${c.pid}">Studio</a>
          ${c.file ? `<a class="btn sm" href="downloads/${encodeURIComponent(c.file)}?v=${c.job}" download="${esc(c.file)}">${ic('download')} Unduh</a>` : ''}</div></div>
    </div>`;
  };
  let body;
  if (!list.length) {
    body = `<div class="none">${upView === 'day' ? `Belum ada clip yang diupload pada ${dayLabel(sel)}.` : 'Belum ada clip yang diupload bulan ini.'}<br>
      Tandai clip dengan tombol <b>Sudah upload</b> di Clip Studio, nanti muncul di sini.</div>`;
  } else if (upView === 'day') {
    body = `<div class="vgrid">${list.map(card).join('')}</div>`;
  } else {
    // Seluruh bulan: dikelompokkan per tanggal, terbaru dulu
    const dates = [...new Set(list.map(c => c.date))].sort().reverse();
    body = dates.map(d => {
      const info = dayInfo(d, data.holidays, data.overrides), items = list.filter(c => c.date === d);
      return `<div class="ups-day">${dayLabel(d)} <span class="chip ${info.kind}">${esc(info.label)}</span><small>${items.length} clip</small></div>
        <div class="vgrid">${items.map(card).join('')}</div>`;
    }).join('');
  }
  $('ups').innerHTML = `<div class="ups-head"><div class="grow"><h2>Video yang sudah diupload</h2>
      <div class="sub">${upView === 'day' ? dayLabel(sel) : parse(month).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' })} · ${list.length} clip</div></div>
    <div class="seg"><button type="button" class="${upView === 'day' ? 'on' : ''}" data-uv="day">Tanggal terpilih</button>
      <button type="button" class="${upView === 'month' ? 'on' : ''}" data-uv="month">Sebulan</button></div></div>${body}`;
}
$('ups').addEventListener('click', e => {
  const v = e.target.closest('[data-uv]');
  if (v) { upView = v.dataset.uv; store.set('cal-up-view', upView); return renderUploads(); }
  // Klik thumbnail: putar videonya langsung di kartu
  const scr = e.target.closest('[data-play]');
  if (scr && !scr.classList.contains('playing')) {
    $('ups').querySelectorAll('.scr.playing').forEach(x => { x.classList.remove('playing'); x.querySelector('video')?.remove(); x.querySelector('img').hidden = false; });
    scr.classList.add('playing');
    scr.querySelector('img').hidden = true;
    scr.insertAdjacentHTML('beforeend', `<video src="downloads/${encodeURIComponent(scr.dataset.play)}?v=${scr.dataset.job}" controls autoplay playsinline></video>`);
  }
});

$('days').onclick = e => {
  const b = e.target.closest('[data-d]');
  if (!b) return;
  sel = b.dataset.d;
  if (sel.slice(0, 7) !== month) { month = sel.slice(0, 7); return load(); } // klik tanggal bulan sebelah: pindah bulan
  render();
  if (data.repliz && postsOn(sel).length) openDayPosts(sel);
};
$('detail').addEventListener('click', async e => {
  if (e.target.closest('[data-fail]')) { showFail = !showFail; return render(); }
  if (e.target.closest('[data-pm]')) return openDayPosts(sel);
  const b = e.target.closest('[data-ov]');
  if (!b) return;
  b.disabled = true;
  try { data.overrides = (await api('day_override', { date: sel, mode: b.dataset.ov })).overrides; render(); toast('Jenis hari diperbarui'); }
  catch (err) { toast(err.message); b.disabled = false; }
});
$('acc-filter').onclick = e => {
  const b = e.target.closest('[data-f]');
  if (!b) return;
  accFilter = b.dataset.f;
  store.set('cal-account', accFilter);
  render();
};
const shift = n => { const d = parse(month); d.setMonth(d.getMonth() + n); month = ymd(d).slice(0, 7); load(); };
$('prev').onclick = () => shift(-1);
$('next').onclick = () => shift(1);
$('this').onclick = () => { month = today.slice(0, 7); sel = today; load(); };
document.addEventListener('keydown', e => {
  if (e.target.closest('input, textarea')) return;
  if (e.key === 'ArrowLeft' && e.altKey) shift(-1);
  if (e.key === 'ArrowRight' && e.altKey) shift(1);
});
document.addEventListener('visibilitychange', () => { if (!document.hidden) (view === 'arch' ? loadArch(true) : load()); });

/* ---------- Arsip video: semua postingan yang sudah diunggah + statistik (Repliz) ---------- */
const AR = { items: null, accounts: [], stats: {}, media: {}, mediaAcc: {}, shown: 24, f: { acc: 'all', pf: 'all', st: 'posted', range: 'all', q: '', sort: 'new' }, busy: false, loading: false };
try { Object.assign(AR.f, JSON.parse(localStorage.getItem('ar-filter') || '{}')); } catch {}
const QS = new URLSearchParams(location.search);
if (QS.get('acc')) AR.f.acc = QS.get('acc');
let view = QS.get('view') === 'arsip' ? 'arch' : 'cal';
const nf = new Intl.NumberFormat('id-ID'), cf = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const num = v => v == null ? '–' : v >= 10000 ? cf.format(v) : nf.format(v);
const secs = v => v == null ? '–' : v >= 60 ? `${Math.floor(v / 60)}m ${Math.round(v % 60)}d` : `${(Math.round(v * 10) / 10).toString().replace('.', ',')} dtk`;
const pct = v => v == null ? '–' : `${(Math.round(v * 1000) / 10).toString().replace('.', ',')}%`;
const accById = id => AR.accounts.find(a => a.id === id);
// Statistik tiap platform diseragamkan
function norm(s, type) {
  if (!s) return null;
  const y = s.insight || {};
  return {
    views: s.views ?? null, likes: s.like ?? null, comments: s.comment ?? null, shares: s.share ?? y.shares ?? null, saves: s.favourite ?? s.saved ?? null,
    reach: s.reach || null, watch: s.averageWatched ?? s.averageWatchTime ?? y.averageViewDuration ?? null,
    full: s.fullWatchedRate ?? (y.averageViewPercentage != null ? y.averageViewPercentage / 100 : null), fullLabel: s.fullWatchedRate != null ? 'Ditonton sampai habis' : 'Rata-rata % ditonton',
    follows: s.newFollower ?? y.subscribersGained ?? null, retention: s.retention || null, daily: y.metrics || null, at: s._at, stale: !!s._stale,
  };
}
const postUrl = it => {
  if (it.url) return it.url;
  if (AR.media[it.post]?.u) return AR.media[it.post].u;   // link asli dari platform
  const a = accById(it.acc), u = (a?.username || '').replace(/^@/, '');
  if (!it.post) return '';
  if (it.type === 'tiktok' && u) return `https://www.tiktok.com/@${u}/video/${it.post}`;
  if (it.type === 'youtube') return `https://youtube.com/shorts/${it.post}`;
  if (it.type === 'facebook') return `https://www.facebook.com/${it.post}`;
  if (it.type === 'instagram' && u) return `https://www.instagram.com/${u}/`;
  return '';
};
// Thumbnail: dari platform (paling awet) → thumbnail clip BisaClip → thumbnail Repliz; ditumpuk sebagai beberapa background (yang gagal dimuat terlewati)
const thumbOf = it => [AR.media[it.post]?.t, it.clip ? `api.php?action=clip_thumb&id=${it.clip.pid}&iid=${it.clip.iid}` : '', it.thumb].filter(Boolean);
const bgOf = it => { const t = thumbOf(it); return t.length ? `style="background-image:${t.map(u => `url('${esc(u)}')`).join(',')}"` : ''; };
function filtered() {
  const f = AR.f, now = Date.now() / 1000, q = f.q.trim().toLowerCase();
  const m0 = new Date(); m0.setDate(1); m0.setHours(0, 0, 0, 0);
  let list = (AR.items || []).filter(it => (f.acc === 'all' || (f.acc === 'mine' ? it.mine : it.acc === f.acc))
    && (f.pf === 'all' || it.type === f.pf) && (f.st === 'all' || it.status === f.st)
    && (f.range === 'all' || (f.range === 'month' ? it.ts >= m0 / 1000 : it.ts >= now - +f.range * 86400))
    && (!q || (it.title + ' ' + it.text + ' ' + it.acc_name).toLowerCase().includes(q)));
  const st = it => norm(AR.stats[it.post], it.type) || {};
  const by = { views: x => st(x).views ?? -1, likes: x => st(x).likes ?? -1, comments: x => st(x).comments ?? -1, watch: x => st(x).watch ?? -1 }[f.sort];
  list.sort(by ? (a, b) => by(b) - by(a) || b.ts - a.ts : f.sort === 'old' ? (a, b) => a.ts - b.ts : (a, b) => b.ts - a.ts);
  return list;
}
function paintFilters() {
  const all = AR.items || [], f = AR.f;
  const cnt = {};
  all.forEach(it => { cnt[it.acc] = (cnt[it.acc] || 0) + 1; });
  const PFN = { tiktok: 'TikTok', instagram: 'Instagram', youtube: 'YouTube', facebook: 'Facebook' };
  const accs = AR.accounts.filter(a => cnt[a.id]).sort((a, b) => (a.type + a.name).localeCompare(b.type + b.name));
  $('ar-acc').innerHTML = `<option value="all">Semua akun (${all.length})</option><option value="mine">Hanya yang diunggah lewat BisaClip (${all.filter(x => x.mine).length})</option>`
    + Object.keys(PFN).map(t => { const g = accs.filter(a => a.type === t); return g.length ? `<optgroup label="${PFN[t]}">${g.map(a => `<option value="${a.id}">${esc(a.name)}${a.username ? ' · @' + esc(a.username.replace(/^@/, '')) : ''} (${cnt[a.id]})</option>`).join('')}</optgroup>` : ''; }).join('');
  if (![...$('ar-acc').options].some(o => o.value === f.acc)) f.acc = 'all';
  $('ar-acc').value = f.acc;
  const pfc = t => all.filter(x => t === 'all' || x.type === t).length;
  $('ar-pf').innerHTML = ['all', 'tiktok', 'instagram', 'youtube', 'facebook'].filter(t => t === 'all' || pfc(t))
    .map(t => `<button type="button" class="chip2${f.pf === t ? ' on' : ''}" data-pf="${t}">${t === 'all' ? 'Semua platform' : pfIcon(t) + PFN[t]}<i>${pfc(t)}</i></button>`).join('');
  $('ar-st').innerHTML = [['posted', 'Tayang'], ['error', 'Gagal'], ['all', 'Semua status']]
    .map(([k, n]) => `<button type="button" class="chip2${f.st === k ? ' on' : ''}" data-st="${k}">${n}</button>`).join('');
  $('ar-q').value = f.q; $('ar-range').value = f.range; $('ar-sort').value = f.sort;
}
function paintArch() {
  if (!AR.items) return;
  const list = filtered(), shown = list.slice(0, AR.shown);
  const S = list.map(it => norm(AR.stats[it.post], it.type)).filter(Boolean);
  const sum = k => S.reduce((a, x) => a + (x[k] || 0), 0);
  const watched = S.filter(x => x.watch != null);
  const loaded = list.filter(it => it.post && it.post in AR.stats).length, need = list.filter(it => it.post && it.status === 'posted').length;
  $('ar-sum').innerHTML = `<div class="kpi"><small>Video</small><b>${nf.format(list.length)}</b><span>${list.filter(x => x.status === 'posted').length} tayang</span></div>
    <div class="kpi"><small>Total views</small><b>${num(sum('views'))}</b><span>${loaded < need ? `memuat statistik ${loaded}/${need}…` : 'dari video terfilter'}</span></div>
    <div class="kpi"><small>Like</small><b>${num(sum('likes'))}</b><span>${num(sum('comments'))} komentar</span></div>
    <div class="kpi"><small>Share & simpan</small><b>${num(sum('shares') + sum('saves'))}</b><span>${num(sum('shares'))} share · ${num(sum('saves'))} simpan</span></div>
    <div class="kpi"><small>Rata-rata ditonton</small><b>${watched.length ? secs(watched.reduce((a, x) => a + x.watch, 0) / watched.length) : '–'}</b><span>per video</span></div>`;
  $('ar-grid').innerHTML = shown.length ? shown.map(it => {
    const s = norm(AR.stats[it.post], it.type), a = accById(it.acc), d = new Date(it.ts * 1000);
    const has = it.post in AR.stats;
    return `<button type="button" class="vc" data-sid="${esc(it.sid)}"><div class="th" ${bgOf(it)}>${thumbOf(it).length ? '' : pfIcon(it.type)}
        <span class="pf">${pfIcon(it.type)}<span>${esc(a?.name || it.acc_name || 'Akun')}</span></span>${it.status === 'error' ? '<span class="err">Gagal</span>' : ''}
        ${s ? `<span class="vw">${ic('eye')}${num(s.views)}</span>` : ''}</div>
      <div class="bd"><b title="${esc(it.title)}">${esc(it.title)}</b><small>${d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })} · ${d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}${it.mine ? ' · BisaClip' : ''}</small>
        <div class="mets">${it.status !== 'posted' ? '' : !has ? '<span class="sk"></span>' : s ? `<span title="Like">♥ ${num(s.likes)}</span><span title="Komentar">💬 ${num(s.comments)}</span><span title="Share">↗ ${num(s.shares)}</span>${s.watch != null ? `<span title="Rata-rata ditonton">⏱ ${secs(s.watch)}</span>` : ''}` : '<span>Statistik belum tersedia</span>'}</div></div></button>`;
  }).join('') : '<div class="ar-empty" style="grid-column:1/-1">Tidak ada video untuk filter ini.</div>';
  $('ar-more').innerHTML = list.length > AR.shown ? `<button class="btn" id="ar-more-btn">Tampilkan lebih banyak (${list.length - AR.shown} lagi)</button>` : '';
  fetchStats(list);
  fetchMedia(shown);
}
// Thumbnail & link asli untuk akun-akun yang tampil (sekali per akun per kunjungan halaman)
async function fetchMedia(shown) {
  const accs = [...new Set(shown.filter(it => it.post && !AR.media[it.post]).map(it => it.acc))].filter(a => !AR.mediaAcc[a]);
  if (!accs.length) return;
  accs.forEach(a => { AR.mediaAcc[a] = true; });
  try {
    const r = await api('archive_media', { accs });
    let got = false;
    for (const m of Object.values(r.media || {})) for (const [k, v] of Object.entries(m || {})) { AR.media[k] = v; got = true; }
    if (got) paintArch();
  } catch {}
}
// Statistik diambil bertahap (12 per permintaan), mulai dari yang tampil; urut views / like memakai semua video terfilter
async function fetchStats(list) {
  if (AR.busy) return;
  const want = (['views', 'likes', 'comments', 'watch'].includes(AR.f.sort) ? list : list.slice(0, AR.shown)).filter(it => it.post && it.status === 'posted' && !(it.post in AR.stats));
  if (!want.length) return;
  AR.busy = true;
  try {
    for (let i = 0; i < want.length && view === 'arch'; i += 12) {
      const batch = want.slice(i, i + 12);
      try {
        const r = await api('archive_stats', { items: batch.map(it => ({ post: it.post, acc: it.acc })) });
        batch.forEach(it => { AR.stats[it.post] = r.stats[it.post] ?? null; });
      } catch { batch.forEach(it => { AR.stats[it.post] = null; }); }
      AR.busy = false; paintArch(); AR.busy = true;
    }
  } finally { AR.busy = false; }
}
async function loadArch(refresh) {
  if (AR.loading) return;
  AR.loading = true;
  if (!AR.items) $('ar-grid').innerHTML = '<div class="ar-empty" style="grid-column:1/-1"><span class="spin"></span> Memuat arsip dari Repliz…</div>';
  try {
    const r = await api('archive', null, refresh ? '&fresh=1' : '');
    AR.items = r.items; AR.accounts = r.accounts;
    if (refresh) AR.stats = Object.fromEntries(Object.entries(AR.stats).filter(([, v]) => v && Date.now() / 1000 - v._at < 900));
    paintFilters(); paintArch();
  } catch (e) { $('ar-grid').innerHTML = `<div class="ar-empty" style="grid-column:1/-1">${esc(e.message)}</div>`; }
  AR.loading = false;
}
const saveF = () => { try { localStorage.setItem('ar-filter', JSON.stringify({ ...AR.f, q: '' })); } catch {} AR.shown = 24;
  history.replaceState(null, '', `calendar?view=arsip${AR.f.acc !== 'all' ? '&acc=' + encodeURIComponent(AR.f.acc) : ''}`); paintFilters(); paintArch(); };
$('ar-acc').onchange = e => { AR.f.acc = e.target.value; saveF(); };
$('ar-range').onchange = e => { AR.f.range = e.target.value; saveF(); };
$('ar-sort').onchange = e => { AR.f.sort = e.target.value; saveF(); };
let qT = 0;
$('ar-q').oninput = e => { clearTimeout(qT); qT = setTimeout(() => { AR.f.q = e.target.value; AR.shown = 24; paintArch(); }, 200); };
$('ar-pf').onclick = e => { const b = e.target.closest('[data-pf]'); if (b) { AR.f.pf = b.dataset.pf; saveF(); } };
$('ar-st').onclick = e => { const b = e.target.closest('[data-st]'); if (b) { AR.f.st = b.dataset.st; saveF(); } };
$('ar-more').onclick = e => { if (e.target.closest('#ar-more-btn')) { AR.shown += 24; paintArch(); } };
$('ar-grid').onclick = e => { const c = e.target.closest('[data-sid]'); if (c) openVideo(AR.items.find(x => x.sid === c.dataset.sid)); };

// Grafik garis sederhana (SVG): retensi (TikTok) atau views harian (YouTube)
function lineChart(pts, fmtY) {
  if (!pts.length) return '';
  const W = 600, H = 120, P = 6, xs = pts.map(p => p[0]), ys = pts.map(p => p[1]);
  const x0 = Math.min(...xs), x1 = Math.max(...xs) || 1, y1 = Math.max(...ys, 0.0001);
  const X = x => P + (x - x0) / Math.max(1e-9, x1 - x0) * (W - 2 * P), Y = y => H - P - y / y1 * (H - 2 * P);
  const d = pts.map((p, i) => `${i ? 'L' : 'M'}${X(p[0]).toFixed(1)},${Y(p[1]).toFixed(1)}`).join('');
  return `<svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="none"><path d="${d} L${X(pts.at(-1)[0])},${H - P} L${X(pts[0][0])},${H - P} Z" fill="rgba(61,139,255,.18)"/>
    <path d="${d}" fill="none" stroke="#5B9BFF" stroke-width="2" vector-effect="non-scaling-stroke"/></svg>
    <div style="display:flex;justify-content:space-between;font-size:10.5px;color:var(--muted);margin-top:4px"><span>${fmtY(pts[0])}</span><span>puncak ${fmtY([0, y1])}</span><span>${fmtY(pts.at(-1))}</span></div>`;
}
function openVideo(it) {
  if (!it) return;
  const s = norm(AR.stats[it.post], it.type), a = accById(it.acc), url = postUrl(it), d = new Date(it.ts * 1000);
  const m = document.createElement('div');
  m.className = 'np-modal vd';
  const box = (k, v) => `<div class="m"><small>${k}</small><b>${v}</b></div>`;
  const ret = s?.retention?.length ? [...s.retention].sort((p, q) => p.second - q.second).map(r => [r.second, r.percentage]) : [];
  const daily = s?.daily?.length ? s.daily.map((r, i) => [i, r.views || 0]) : [];
  m.innerHTML = `<div class="np-card" role="dialog" aria-modal="true">
    <div class="vth" ${bgOf(it)}>${thumbOf(it).length ? '' : pfIcon(it.type)}</div>
    <div style="min-width:0"><div style="display:flex;justify-content:space-between;gap:10px"><h3>${esc(it.title)}</h3><button type="button" class="np-x" data-x aria-label="Tutup">${ic('x')}</button></div>
      <div class="who">${pfIcon(it.type)}<b>${esc(a?.name || it.acc_name)}</b>${a?.username ? `<span>@${esc(a.username.replace(/^@/, ''))}</span>` : ''}<span>· ${d.toLocaleString('id-ID', { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' })}</span>
        ${it.status === 'error' ? '<span class="pill" style="color:#ff8a80">Gagal diposting</span>' : ''}${it.mine ? '<span class="pill">BisaClip</span>' : ''}</div>
      ${it.text && it.text !== it.title ? `<p class="cap">${esc(it.text)}</p>` : ''}
      ${it.status !== 'posted' ? '' : !s ? '<p class="cap">Statistik belum tersedia untuk video ini.</p>' : `<div class="grid2">
        ${box('Views', num(s.views))}${box('Like', num(s.likes))}${box('Komentar', num(s.comments))}${box('Share', num(s.shares))}${box('Simpan', num(s.saves))}
        ${s.reach ? box('Reach', num(s.reach)) : ''}${box('Rata-rata ditonton', secs(s.watch))}${s.full != null ? box(s.fullLabel, pct(s.full)) : ''}${s.follows != null ? box(it.type === 'youtube' ? 'Subscriber baru' : 'Follower baru', num(s.follows)) : ''}</div>
        ${ret.length ? `<div class="chart"><h4>Retensi penonton (detik ke-)</h4>${lineChart(ret, p => `${pct(p[1])}${p[0] ? ' · ' + p[0] + ' dtk' : ''}`)}</div>` : ''}
        ${!ret.length && daily.some(p => p[1]) ? `<div class="chart"><h4>Views harian</h4>${lineChart(daily, p => num(p[1]))}</div>` : ''}
        <div class="upd">Diperbarui ${s.at ? new Date(s.at * 1000).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '–'}${s.stale ? ' (angka terakhir, Repliz sedang tidak bisa dihubungi)' : ''} · Repliz memperbarui statistik tiap 15 menit</div>`}
      <div class="acts">${url ? `<a class="btn primary sm" href="${esc(url)}" target="_blank" rel="noopener">${ic('external')} Buka postingan</a>` : ''}
        ${it.clip ? `<a class="btn sm" href="studio?id=${encodeURIComponent(it.clip.pid)}">${ic('scissors')} Room clip</a><a class="btn sm" href="editor?project=${encodeURIComponent(it.clip.pid)}&item=${encodeURIComponent(it.clip.iid)}">${ic('pencil')} Editor</a>` : ''}
        <button type="button" class="btn sm ghost" data-acc="${esc(it.acc)}">Semua video akun ini</button></div></div></div>`;
  document.body.appendChild(m);
  requestAnimationFrame(() => m.classList.add('show'));
  const close = () => { m.classList.remove('show'); setTimeout(() => m.remove(), 200); };
  m.onclick = e => {
    if (e.target === m || e.target.closest('[data-x]')) return close();
    const b = e.target.closest('[data-acc]');
    if (b) { AR.f.acc = b.dataset.acc; close(); saveF(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
  };
}

function setView(v) {
  view = v;
  $('vtabs').querySelectorAll('[data-view]').forEach(b => b.classList.toggle('on', b.dataset.view === v));
  $('v-cal').hidden = v !== 'cal';
  $('v-arch').hidden = v !== 'arch';
  if (v === 'arch') { history.replaceState(null, '', `calendar?view=arsip${AR.f.acc !== 'all' ? '&acc=' + encodeURIComponent(AR.f.acc) : ''}`); AR.items ? paintArch() : loadArch(); }
  else load();
}
$('vtabs').onclick = e => { const b = e.target.closest('[data-view]'); if (b && b.dataset.view !== view) setView(b.dataset.view); };
setView(view);
</script>
</body>
</html>
