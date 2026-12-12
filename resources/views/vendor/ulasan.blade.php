<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ulasan Pelanggan · EventKu</title>
    <style>
        :root{--bg:#eef2f8;--card:#fff;--tx:#14213d;--mut:#66758c;--pri:#2f6699;--pri2:#1f4a75;--acc:#e6eff8;--ln:#e3e8ef;--star:#f5a623}
        *{box-sizing:border-box}
        body{margin:0;background:var(--bg);color:var(--tx);font-family:Inter,"Segoe UI",system-ui,sans-serif;font-size:14px}
        .wrap{max-width:900px;margin:24px auto;padding:0 20px}
        h1{font-size:20px;margin:0 0 14px}
        .card{background:var(--card);border:1px solid var(--ln);border-radius:16px;padding:18px;margin-bottom:14px}
        .sum{display:grid;grid-template-columns:160px 1fr;gap:24px;align-items:center}
        @media(max-width:600px){.sum{grid-template-columns:1fr}}
        .big{font-size:40px;font-weight:800;color:var(--pri);line-height:1}
        .star{color:var(--star);letter-spacing:2px}
        .mut{color:var(--mut)}
        .bar{display:flex;align-items:center;gap:8px;margin:4px 0}
        .bar .t{flex:1;height:8px;background:var(--acc);border-radius:99px;overflow:hidden}
        .bar .t i{display:block;height:100%;background:var(--star)}
        .bar span{width:34px;font-size:12px;color:var(--mut)}
        .tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
        .tabs a{padding:6px 14px;border-radius:99px;background:var(--acc);color:var(--pri);text-decoration:none;font-weight:700;font-size:13px}
        .tabs a.on{background:var(--pri2);color:#fff}
        .l{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
        .rp{margin-top:10px;padding:10px 12px;background:var(--acc);border-radius:10px}
        .pg{display:flex;justify-content:space-between;margin-top:10px}
        .pg a{color:var(--pri);font-weight:700;text-decoration:none}
    </style>
</head>
<body>
<div class="wrap">
    <h1>Ulasan Pelanggan</h1>

    <div class="card sum">
        <div>
            <div class="big">{{ $ringkasan->jumlah ? number_format($ringkasan->rata, 1) : '-' }}</div>
            <div class="star">{{ str_repeat('★', (int) round($ringkasan->rata ?? 0)) }}{{ str_repeat('☆', 5 - (int) round($ringkasan->rata ?? 0)) }}</div>
            <div class="mut">{{ $ringkasan->jumlah }} ulasan</div>
        </div>
        <div>
            @foreach ([5, 4, 3, 2, 1] as $n)
                @php $jml = $sebaran[$n] ?? 0; $persen = $ringkasan->jumlah ? ($jml / $ringkasan->jumlah) * 100 : 0; @endphp
                <div class="bar">
                    <span>{{ $n }} ★</span>
                    <div class="t"><i style="width: {{ $persen }}%"></i></div>
                    <span>{{ $jml }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="tabs">
        <a href="{{ route('ulasan.index') }}" class="{{ $filter === 0 ? 'on' : '' }}">Semua</a>
        @foreach ([5, 4, 3, 2, 1] as $n)
            <a href="{{ route('ulasan.index', ['rating' => $n]) }}" class="{{ $filter === $n ? 'on' : '' }}">{{ $n }} ★</a>
        @endforeach
    </div>

    @forelse ($ulasan as $u)
        <div class="card">
            <div class="l">
                <b>{{ $u->nama_pelanggan ?? 'Pelanggan' }}</b>
                <span class="mut">{{ \Illuminate\Support\Carbon::parse($u->tanggal_ulasan)->translatedFormat('d F Y') }}</span>
            </div>
            <div class="star">{{ str_repeat('★', $u->rating) }}{{ str_repeat('☆', 5 - $u->rating) }}</div>
            <div class="mut">Acara: {{ $u->nama_acara }}</div>
            <p>{{ $u->komentar ?: 'Pelanggan tidak menulis komentar.' }}</p>

            @if ($u->balasan_vendor)
                <div class="rp"><b>Balasanmu:</b> {{ $u->balasan_vendor }}</div>
            @endif
        </div>
    @empty
        <div class="card mut">Belum ada ulasan{{ $filter ? ' dengan rating ' . $filter : '' }}.</div>
    @endforelse

    <div class="pg">
        <span>@if ($ulasan->previousPageUrl()) <a href="{{ $ulasan->previousPageUrl() }}">← Sebelumnya</a> @endif</span>
        <span>@if ($ulasan->nextPageUrl()) <a href="{{ $ulasan->nextPageUrl() }}">Berikutnya →</a> @endif</span>
    </div>
</div>
</body>
</html>