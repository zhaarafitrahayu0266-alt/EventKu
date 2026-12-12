<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('judul', 'Vendor') - EventKu</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--p:#2a5f8f;--p2:#3b82c4;--ink:#1f1b2e;--mut:#6b6880;--bg:#f5f8fc;--card:#fff;--line:#e1e8f0;--ok:#d1fae5;--okt:#047857;--wa:#fef3c7;--wat:#92400e;--er:#fee2e2;--ert:#b91c1c}
*{box-sizing:border-box}
body{margin:0;font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.55}
a{color:var(--p);text-decoration:none}
.wrap{max-width:1080px;margin:0 auto;padding:0 20px}
nav.top{background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:10}
nav.top .wrap{display:flex;align-items:center;justify-content:space-between;height:64px;gap:16px}
.brand{font-weight:800;font-size:22px;background:linear-gradient(90deg,var(--p),var(--p2));-webkit-background-clip:text;background-clip:text;color:transparent}
.menu{display:flex;align-items:center;gap:18px;font-weight:600;font-size:14px;flex-wrap:wrap}
.menu a{color:var(--ink)}.menu a:hover,.menu a.on{color:var(--p)}
.menu form{margin:0}
.btn{display:inline-block;border:0;cursor:pointer;font:inherit;font-weight:700;font-size:14px;padding:10px 20px;border-radius:12px;background:linear-gradient(90deg,var(--p),var(--p2));color:#fff;transition:.15s}
.btn:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(42,95,143,.3);color:#fff}
.btn.ghost{background:#fff;color:var(--p);border:1.5px solid var(--p)}
.btn.ghost:hover{background:#eef4fa;box-shadow:none;color:var(--p)}
.btn.bahaya{background:#fff;color:var(--ert);border:1.5px solid var(--ert)}
.btn.bahaya:hover{background:var(--er);box-shadow:none;color:var(--ert)}
.btn.sm{padding:8px 14px;font-size:13px}
.sec{padding:32px 0 56px;max-width:820px;margin:0 auto}
.sec h2{font-size:22px;margin:0 0 4px}
.sub{color:var(--mut);font-size:14px;margin:0 0 20px}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:20px;margin-bottom:16px}
.baris{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.card h3{margin:0;font-size:17px}
.meta{color:var(--mut);font-size:13px;margin-top:2px}
.harga{font-size:18px;font-weight:800;color:var(--p2)}
.chip{display:inline-block;font-size:12px;font-weight:700;padding:3px 10px;border-radius:999px;background:var(--ok);color:var(--okt)}
.chip.mati{background:var(--er);color:var(--ert)}
.aksi{display:flex;gap:10px;align-items:center}.aksi form{margin:0}
.empty{background:#fff;border:2px dashed var(--line);border-radius:18px;padding:48px 20px;text-align:center;color:var(--mut)}
.empty b{display:block;color:var(--ink);font-size:18px;margin-bottom:6px}
.flash{padding:12px 16px;border-radius:12px;margin:0 0 16px;font-size:14px;font-weight:600}
.flash.ok{background:var(--ok);color:var(--okt)}.flash.err{background:var(--er);color:var(--ert)}
label{display:block;font-weight:700;font-size:13px;margin:16px 0 6px}
input[type=text],textarea{width:100%;border:1.5px solid var(--line);border-radius:12px;padding:12px 14px;font:inherit;background:#fff}
input[type=text]:focus,textarea:focus{outline:none;border-color:var(--p2)}
textarea{min-height:110px;resize:vertical}
.er{color:var(--ert);font-size:12px;margin-top:4px}
.cek{display:flex;align-items:center;gap:10px;font-weight:600;margin-top:18px}
.cek input{width:18px;height:18px}
.hint{color:var(--mut);font-size:12px;margin-top:4px}
.chip.wa{background:var(--wa);color:var(--wat)}
.tabs{display:flex;gap:22px;border-bottom:1px solid var(--line);margin-bottom:18px;font-weight:700;font-size:14px}
.tabs a{color:var(--mut);padding-bottom:10px;border-bottom:3px solid transparent}
.tabs a.on{color:var(--p);border-bottom-color:var(--p)}
.items{margin:14px 0 4px}
.item{display:flex;justify-content:space-between;align-items:center;gap:12px;font-size:14px;padding:10px 0;border-top:1px dashed var(--line)}
.item:first-child{border-top:0}
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:18px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:18px;color:var(--ink);display:block}
a.stat:hover{border-color:var(--p2);box-shadow:0 8px 20px rgba(42,95,143,.12)}
.stat .angka{font-size:30px;font-weight:800;color:var(--p)}
.stat .label{color:var(--mut);font-size:13px;font-weight:600}
.stat.penting{border-color:#f59e0b;background:#fffbeb}
.stat.penting .angka{color:var(--wat)}
footer{text-align:center;color:var(--mut);font-size:13px;padding:28px 0;border-top:1px solid var(--line);background:#fff}
</style>
</head>
<body>
<nav class="top"><div class="wrap">
    <a class="brand" href="{{ route('vendor.dashboard') }}">EventKu</a>
    <div class="menu">
        <a href="{{ route('vendor.dashboard') }}" class="{{ request()->routeIs('vendor.dashboard') ? 'on' : '' }}">Dashboard</a>
        <a href="{{ route('pengajuan.index') }}" class="{{ request()->routeIs('pengajuan.*') ? 'on' : '' }}">Pengajuan Masuk</a>
        <a href="{{ route('paket.index') }}" class="{{ request()->routeIs('paket.*') ? 'on' : '' }}">Paket Layanan</a>
        @if(Route::has('pendapatan.index'))<a href="{{ route('pendapatan.index') }}" class="{{ request()->routeIs('pendapatan.*') ? 'on' : '' }}">Pendapatan</a>@endif
        @if(Route::has('portofolio.index'))<a href="{{ route('portofolio.index') }}">Portofolio</a>@endif
        @if(Route::has('kalender.index'))<a href="{{ route('kalender.index') }}">Kalender</a>@endif
        @if(Route::has('ulasan.index'))<a href="{{ route('ulasan.index') }}">Ulasan</a>@endif
        <span>Halo, {{ auth('vendor')->user()->nama_vendor }}</span>
        <form method="POST" action="{{ route('keluar') }}">@csrf<button class="btn ghost sm" type="submit">Keluar</button></form>
    </div>
</div></nav>

<main class="wrap">
    <div class="sec">
        @if(session('sukses') || session('status'))<div class="flash ok">{{ session('sukses') ?? session('status') }}</div>@endif
        @if(session('error'))<div class="flash err">{{ session('error') }}</div>@endif
        @yield('isi')
    </div>
</main>

<footer>&copy; {{ date('Y') }} EventKu &middot; Temukan vendor terbaik untuk acaramu</footer>
</body>
</html>