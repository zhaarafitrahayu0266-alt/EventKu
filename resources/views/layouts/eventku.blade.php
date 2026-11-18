<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('judul', 'EventKu')</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--p:#2a5f8f;--p2:#3b82c4;--ink:#1f1b2e;--mut:#6b6880;--bg:#f5f8fc;--card:#fff;--line:#e1e8f0;--ok:#d1fae5;--okt:#047857}
*{box-sizing:border-box}
body{margin:0;font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.55}
a{color:var(--p);text-decoration:none}
.wrap{max-width:1080px;margin:0 auto;padding:0 20px}
nav.top{background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:10}
nav.top .wrap{display:flex;align-items:center;justify-content:space-between;height:64px}
.brand{font-weight:800;font-size:22px;background:linear-gradient(90deg,var(--p),var(--p2));-webkit-background-clip:text;background-clip:text;color:transparent}
.menu{display:flex;align-items:center;gap:18px;font-weight:600;font-size:14px}
.menu a{color:var(--ink)}.menu a:hover{color:var(--p)}
.menu form{margin:0}
.btn{display:inline-block;border:0;cursor:pointer;font:inherit;font-weight:700;font-size:14px;padding:11px 20px;border-radius:12px;background:linear-gradient(90deg,var(--p),var(--p2));color:#fff;transition:.15s}
.btn:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(42,95,143,.3);color:#fff}
.btn.ghost{background:#fff;color:var(--p);border:1.5px solid var(--p)}
.btn.ghost:hover{background:#eef4fa;box-shadow:none;color:var(--p)}
.btn.sm{padding:8px 14px;font-size:13px}
.hero{background:linear-gradient(135deg,#1e4a73 0%,#3b82c4 100%);color:#fff;padding:44px 0 90px}
.hero h1{margin:0 0 6px;font-size:32px;font-weight:800}
.hero p{margin:0;opacity:.9}
.filter{background:#fff;border-radius:18px;padding:18px;margin-top:-56px;box-shadow:0 14px 40px rgba(20,50,90,.14);display:grid;grid-template-columns:1.2fr 1fr 1fr auto;gap:12px;align-items:end}
.filter label{display:block;font-size:12px;font-weight:700;color:var(--mut);margin-bottom:5px}
.filter select,.filter input{width:100%;padding:12px 14px;border:1.5px solid var(--line);border-radius:12px;font:inherit;font-size:14px;background:#fff;color:var(--ink)}
.filter select:focus,.filter input:focus{outline:0;border-color:var(--p)}
.sec{padding:32px 0 56px}
.sec h2{font-size:20px;margin:0 0 4px}
.sub{color:var(--mut);font-size:14px;margin:0 0 20px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:18px}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:20px;transition:.15s}
.card:hover{box-shadow:0 12px 30px rgba(20,50,90,.1);transform:translateY(-2px)}
.ava{width:52px;height:52px;border-radius:14px;background:linear-gradient(135deg,var(--p),var(--p2));color:#fff;font-weight:800;font-size:22px;display:flex;align-items:center;justify-content:center;flex:none}
.row{display:flex;gap:14px;align-items:center}
.card h3{margin:0;font-size:17px}
.chip{display:inline-block;background:#e6eff8;color:var(--p);font-size:12px;font-weight:700;padding:3px 10px;border-radius:999px}
.meta{color:var(--mut);font-size:13px;margin-top:2px}
.desc{color:var(--mut);font-size:14px;margin:14px 0;min-height:42px}
.empty{background:#fff;border:2px dashed var(--line);border-radius:18px;padding:48px 20px;text-align:center;color:var(--mut)}
.empty b{display:block;color:var(--ink);font-size:18px;margin-bottom:6px}
.flash{padding:12px 16px;border-radius:12px;margin:16px 0;font-size:14px;font-weight:600}
.flash.ok{background:var(--ok);color:var(--okt)}
.flash.err{background:#fee2e2;color:#b91c1c}
.panel{background:#fff;border:1px solid var(--line);border-radius:18px;padding:24px}
.price{font-size:20px;font-weight:800;color:var(--p2)}
.cal-nav{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.cal-nav strong{font-size:18px}
table.cal{width:100%;border-collapse:separate;border-spacing:6px;table-layout:fixed}
table.cal th{font-size:12px;color:var(--mut);font-weight:700;padding:6px 0}
table.cal td{padding:0;height:54px;text-align:center;border-radius:12px;background:#f5f8fc;font-weight:600}
table.cal td.kosong{background:transparent}
table.cal td.tersedia{background:linear-gradient(135deg,#34d399,#10b981);color:#fff}
table.cal td.lewat{color:#b4bfcc;background:#eef2f7}
table.cal td form{margin:0;height:100%}
table.cal td button{width:100%;height:100%;border:0;border-radius:12px;background:#f5f8fc;font:inherit;font-weight:600;cursor:pointer;color:var(--ink)}
table.cal td button:hover:not(:disabled){background:#dfeaf5}
table.cal td button.tersedia{background:linear-gradient(135deg,#34d399,#10b981);color:#fff}
table.cal td button:disabled{background:#eef2f7;color:#b4bfcc;cursor:not-allowed}
.legend{display:flex;gap:18px;font-size:13px;color:var(--mut);margin-top:14px}
.legend i{display:inline-block;width:12px;height:12px;border-radius:4px;margin-right:6px;vertical-align:-1px}
footer{text-align:center;color:var(--mut);font-size:13px;padding:28px 0;border-top:1px solid var(--line);background:#fff}
@media(max-width:760px){.filter{grid-template-columns:1fr}.menu{gap:10px;font-size:13px}.hero h1{font-size:26px}}
</style>
</head>
<body>
<nav class="top"><div class="wrap">
    <a class="brand" href="{{ route('beranda') }}">EventKu</a>
    <div class="menu">
        <a href="{{ route('vendor.index') }}">Cari Vendor</a>
        @auth
            @if(auth()->user()->role === 'vendor')
                <a href="{{ route('kalender.index') }}">Kalender Saya</a>
                <a href="{{ url('/vendor/portofolio') }}">Portofolio</a>
            @endif
            <span>Halo, {{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('keluar') }}">@csrf<button class="btn ghost sm" type="submit">Keluar</button></form>
        @else
            <a href="{{ route('masuk') }}">Masuk</a>
            <a class="btn sm" href="{{ route('vendor.register') }}">Jadi Vendor</a>
        @endauth
    </div>
</div></nav>

@yield('hero')

<main class="wrap">
    @if(session('sukses'))<div class="flash ok">{{ session('sukses') }}</div>@endif
    @if(session('error'))<div class="flash err">{{ session('error') }}</div>@endif
    @yield('isi')
</main>

<footer>&copy; {{ date('Y') }} EventKu &middot; Temukan vendor terbaik untuk acaramu</footer>
</body>
</html>