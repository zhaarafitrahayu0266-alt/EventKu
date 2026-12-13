<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Acara') — EventKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--brand:#2b5f8e;--brand-dark:#1f4b78;--ink:#14233b;--muted:#6b7a90;--line:#e3e8ef;--soft:#e6edf6;--bg:#f6f8fb;--danger:#d64545;--ok:#1a7f46;--warn:#a15c07}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--ink);background:var(--bg);min-height:100vh}
        a{color:inherit;text-decoration:none}
        .wrap{max-width:1040px;margin:0 auto;padding:0 24px}
        .nav{background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:10}
        .nav .wrap{display:flex;align-items:center;justify-content:space-between;height:64px;gap:16px}
        .logo{font-weight:800;font-size:19px;color:var(--brand-dark)}
        .menu{display:flex;gap:24px;font-size:13px;font-weight:600;color:var(--brand)}
        .menu a.aktif{color:var(--brand-dark);font-weight:700}
        .aksi{display:flex;align-items:center;gap:10px;font-size:13px;font-weight:600;color:var(--muted)}
        .aksi form{display:inline}
        main{padding:28px 0 56px}
        .flash{border-radius:10px;padding:12px 14px;font-size:13px;margin-bottom:16px}
        .flash.sukses{background:#e3f6ea;color:var(--ok)}
        .flash.info{background:#fdf0dc;color:var(--warn)}
        .flash.galat{background:#fdecec;color:#a12727}
        .card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:18px}
        h1.judul{font-size:22px;font-weight:800}
        .sub{font-size:13px;color:var(--muted);margin-top:4px}
        .btn{display:inline-flex;align-items:center;justify-content:center;height:40px;padding:0 20px;border-radius:9px;border:2px solid var(--brand-dark);font:inherit;font-size:13px;font-weight:700;cursor:pointer;background:#fff;color:var(--brand-dark)}
        .btn-fill{background:var(--brand-dark);color:#fff}
        .btn-fill:hover{background:#183d62}
        .btn-kecil{height:30px;padding:0 12px;font-size:12px;border-width:1px}
        .btn-bahaya{border-color:var(--danger);color:var(--danger)}
        .badge{display:inline-block;font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;background:var(--soft);color:var(--brand-dark)}
        .badge.ok{background:#e3f6ea;color:var(--ok)}
        .badge.warn{background:#fdf0dc;color:var(--warn)}
        .badge.bad{background:#fdecec;color:#a12727}
        @media(max-width:760px){.menu{display:none}}
    </style>
    @stack('styles')
</head>
<body>
<header class="nav">
    <div class="wrap">
        <a href="{{ route('beranda') }}" class="logo">EventKu</a>
        <nav class="menu">
            <a href="{{ route('vendor.index') }}">Cari Vendor</a>
            <a href="{{ route('acara.index') }}" class="{{ request()->routeIs('acara.*') ? 'aktif' : '' }}">Acara Saya</a>
                        <a href="{{ route('riwayat.index') }}" class="{{ request()->routeIs('riwayat.*') ? 'aktif' : '' }}">Riwayat</a>
<a href="{{ route('pelanggan.profil') }}" class="{{ request()->routeIs('pelanggan.profil') ? 'aktif' : '' }}">Profil</a>
        </nav>
        <div class="aksi">
            <span>Halo, {{ \Illuminate\Support\Str::words(auth('pelanggan')->user()->nama, 1, '') }}</span>
            <form method="POST" action="{{ route('keluar') }}">@csrf<button type="submit" class="btn btn-kecil">Keluar</button></form>
        </div>
    </div>
</header>
<main>
    <div class="wrap">
        @foreach (['sukses', 'info', 'galat'] as $k)
            @if (session($k))<div class="flash {{ $k }}">{{ session($k) }}</div>@endif
        @endforeach
        @yield('content')
    </div>
</main>
</body>
</html>