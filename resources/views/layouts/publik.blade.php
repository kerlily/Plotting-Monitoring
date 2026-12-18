<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Formulir Plotting') — Kantah Kab. Batang</title>
    <link rel="icon" href="{{ asset('images/logo-bpn.png') }}">
    <style>
        :root {
            --biru:#2563eb; --biru-tua:#1e3a8a; --biru-muda:#eff6ff; --biru-garis:#bfdbfe;
            --teks:#0f172a; --abu:#64748b; --garis:#e2e8f0; --latar:#f4f7fb;
            --merah:#b91c1c; --merah-muda:#fef2f2; --merah-garis:#fecaca;
            --kuning:#b45309; --kuning-muda:#fffbeb; --kuning-garis:#fcd34d;
        }
        * { box-sizing:border-box }
        body { margin:0; font:15px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; color:var(--teks); background:var(--latar) }
        a { color:var(--biru) }
        .wrap { max-width:720px; margin:0 auto; padding:0 16px }
        header { background:linear-gradient(135deg,var(--biru-tua),var(--biru)); color:#fff }
        header .wrap { padding:20px 16px 8px }
        header small { opacity:.85; text-transform:uppercase; letter-spacing:.06em; font-size:11px }
        header h1 { margin:2px 0 0; font-size:22px; font-weight:700 }
        main { padding:24px 0 48px }
        .kartu { background:#fff; border:1px solid var(--garis); border-radius:14px; padding:20px; margin-bottom:16px; box-shadow:0 1px 2px rgba(15,23,42,.04),0 4px 14px rgba(15,23,42,.04) }
        .kartu h2 { font-size:16px; margin:0 0 12px; color:var(--biru-tua) }
        .grid { display:grid; gap:14px }
        @media (min-width:600px) { .grid.dua { grid-template-columns:1fr 1fr } .penuh { grid-column:1/-1 } }
        label { display:block; font-weight:600; font-size:14px; margin-bottom:4px }
        input, select { width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:10px; font:inherit; background:#fff; color:var(--teks) }
        input:focus, select:focus { outline:2px solid var(--biru); outline-offset:-1px; border-color:var(--biru) }
        .wa { display:flex } .wa span { padding:10px 12px; border:1px solid #cbd5e1; border-right:0; border-radius:10px 0 0 10px; background:#f1f5f9; font-weight:600 }
        .wa input { border-radius:0 10px 10px 0 }
        .bantu { font-size:12px; color:var(--abu); margin:4px 0 0 }
        .err { font-size:13px; color:var(--merah); margin:4px 0 0 }
        .alert { border:1px solid var(--merah-garis); background:var(--merah-muda); color:var(--merah); padding:12px 14px; border-radius:10px; margin-bottom:16px }
        .tombol { display:block; width:100%; padding:12px; border:0; border-radius:10px; background:var(--biru); color:#fff; font:600 16px system-ui; cursor:pointer; text-align:center; text-decoration:none; transition:background .15s }
        .tombol:hover { background:#1d4ed8 }
        .tombol:disabled { opacity:.6 }
        .hp { position:absolute; left:-9999px; height:0; overflow:hidden }
        .nomor { font:700 24px ui-monospace,Consolas,monospace; background:var(--biru-muda); padding:12px; border-radius:10px; text-align:center; color:var(--biru-tua); letter-spacing:.05em }
        .menu { display:flex; gap:4px; padding-bottom:12px; font-size:14px }
        .menu a { color:#fff; opacity:.8; text-decoration:none; padding:6px 14px; border-radius:999px }
        .menu a.on { opacity:1; background:rgba(255,255,255,.18); font-weight:600 }
        .hdr { display:flex; align-items:center; gap:14px }
        .logo { width:52px; height:52px; object-fit:contain; background:#fff; border-radius:12px; padding:4px; flex-shrink:0 }
    </style>
</head>
<body>
<header>
    <div class="wrap hdr">
        <img src="{{ asset('images/logo-bpn.png') }}" alt="Logo Kementerian ATR/BPN" class="logo">
        <div><small>Kantor Pertanahan Kabupaten Batang</small><h1>Formulir Plotting</h1></div>
    </div>
    <nav class="wrap menu">
        <a href="{{ route('formulir') }}" @class(['on' => request()->routeIs('formulir')])>Ajukan Permohonan</a>
        <a href="{{ route('lacak') }}" @class(['on' => request()->routeIs('lacak', 'lacak.cari')])>Lacak Berkas</a>
    </nav>
</header>
<main class="wrap">@yield('konten')</main>
</body>
</html>
