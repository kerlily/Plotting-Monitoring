<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Formulir Plotting') — Kantah Kab. Batang</title>
    <link rel="icon" href="{{ asset('images/logo-bpn.png') }}">
    <style>
        :root { --hijau:#1d6b45; --teks:#1c2a22; --abu:#5b6660; --garis:#d9ddd6; --latar:#f7f6f2; --merah:#b42318 }
        * { box-sizing:border-box }
        body { margin:0; font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; color:var(--teks); background:var(--latar) }
        .wrap { max-width:720px; margin:0 auto; padding:0 16px }
        header { background:var(--hijau); color:#fff }
        header .wrap { padding:20px 16px }
        header small { opacity:.85; text-transform:uppercase; letter-spacing:.05em; font-size:12px }
        header h1 { margin:2px 0 0; font-size:22px }
        main { padding:24px 0 48px }
        .kartu { background:#fff; border:1px solid var(--garis); border-radius:8px; padding:20px; margin-bottom:16px }
        .kartu h2 { font-size:16px; margin:0 0 12px; color:var(--hijau) }
        .grid { display:grid; gap:14px }
        @media (min-width:600px) { .grid.dua { grid-template-columns:1fr 1fr } .penuh { grid-column:1/-1 } }
        label { display:block; font-weight:600; font-size:14px; margin-bottom:4px }
        input, select { width:100%; padding:9px 10px; border:1px solid #c5cac2; border-radius:6px; font:inherit; background:#fff }
        input:focus, select:focus { outline:2px solid var(--hijau); outline-offset:-1px }
        .wa { display:flex } .wa span { padding:9px 10px; border:1px solid #c5cac2; border-right:0; border-radius:6px 0 0 6px; background:#eef0ec; font-weight:600 }
        .wa input { border-radius:0 6px 6px 0 }
        .bantu { font-size:12px; color:var(--abu); margin:4px 0 0 }
        .err { font-size:13px; color:var(--merah); margin:4px 0 0 }
        .alert { border:1px solid var(--merah); background:#fdf2f1; color:var(--merah); padding:12px; border-radius:6px; margin-bottom:16px }
        .tombol { display:block; width:100%; padding:12px; border:0; border-radius:6px; background:var(--hijau); color:#fff; font:600 16px system-ui; cursor:pointer; text-align:center; text-decoration:none }
        .tombol:disabled { opacity:.6 }
        .hp { position:absolute; left:-9999px; height:0; overflow:hidden }
        .nomor { font:700 24px ui-monospace,Consolas,monospace; background:#eef4ef; padding:12px; border-radius:6px; text-align:center; color:var(--hijau); letter-spacing:.05em }
        .menu { display:flex; gap:4px; padding-bottom:10px; font-size:14px }
        .menu a { color:#fff; opacity:.8; text-decoration:none; padding:6px 12px; border-radius:6px }
        .menu a.on { opacity:1; background:rgba(255,255,255,.15); font-weight:600 }
        .hdr { display:flex; align-items:center; gap:14px }
        .logo { width:52px; height:52px; object-fit:contain; background:#fff; border-radius:8px; padding:4px; flex-shrink:0 }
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
