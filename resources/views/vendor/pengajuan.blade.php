<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengajuan Masuk · EventKu</title>
    <style>
        :root{--bg:#eef2f8;--card:#fff;--tx:#14213d;--mut:#66758c;--pri:#2f6699;--pri2:#1f4a75;--acc:#e6eff8;--ln:#e3e8ef;--ok:#dff3e6;--okt:#1d6b3a;--wa:#fff1d6;--wat:#8a5a00;--er:#fbdcdc;--ert:#9b2c2c}
        *{box-sizing:border-box}
        body{margin:0;background:var(--bg);color:var(--tx);font-family:Inter,"Segoe UI",system-ui,sans-serif;font-size:14px}
        .wrap{max-width:900px;margin:24px auto;padding:0 20px}
        h1{font-size:20px;margin:0 0 14px}
        .tabs{display:flex;gap:18px;border-bottom:1px solid var(--ln);margin-bottom:16px;font-weight:700}
        .tabs a{color:var(--mut);text-decoration:none;padding-bottom:8px}
        .tabs a.on{color:var(--pri);border-bottom:3px solid var(--pri)}
        .card{background:var(--card);border:1px solid var(--ln);border-radius:16px;padding:18px;margin-bottom:14px}
        .l{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
        .mut{color:var(--mut)}.pr{color:var(--pri);font-weight:800}
        .tg{font-size:11px;padding:3px 10px;border-radius:99px;font-weight:700;background:var(--wa);color:var(--wat)}
        .btn{border:0;background:var(--pri2);color:#fff;padding:9px 18px;border-radius:10px;font:inherit;font-weight:700;cursor:pointer}
        .btn.o{background:none;color:var(--ert);border:1.5px solid var(--ert)}
        .al{padding:11px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}
        .al.ok{background:var(--ok);color:var(--okt)}.al.err{background:var(--er);color:var(--ert)}
        form{display:inline}
    </style>
</head>
<body>
<div class="wrap">
    <h1>Pengajuan Masuk</h1>

    @if (session('status')) <div class="al ok">{{ session('status') }}</div> @endif
    @if (session('error')) <div class="al err">{{ session('error') }}</div> @endif

    <div class="tabs">
        <a href="{{ route('pengajuan.index', ['tab' => 'menunggu']) }}" class="{{ $tab === 'menunggu' ? 'on' : '' }}">Menunggu ({{ $jumlah }})</a>
        <a href="{{ route('pengajuan.index', ['tab' => 'diterima']) }}" class="{{ $tab === 'diterima' ? 'on' : '' }}">Diterima</a>
        <a href="{{ route('pengajuan.index', ['tab' => 'ditolak']) }}" class="{{ $tab === 'ditolak' ? 'on' : '' }}">Ditolak</a>
    </div>

    @forelse ($pengajuan as $p)
        <div class="card">
            <div class="l">
                <b>{{ $p->nama_acara }}</b>
                @if ($tab === 'menunggu' && $p->batas_respon_vendor)
                    <span class="tg">Sisa {{ now()->diffForHumans(\Illuminate\Support\Carbon::parse($p->batas_respon_vendor), ['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</span>
                @endif
            </div>
            <div class="mut">
                {{ \Illuminate\Support\Carbon::parse($p->tanggal_acara)->translatedFormat('d F Y') }} · {{ $p->lokasi }}
            </div>

            <div style="margin:10px 0">
                @foreach ($item[$p->id_sub_pesanan] ?? [] as $i)
                    <div class="l">
                        <span>{{ $i->nama_paket }} × {{ $i->jumlah }}</span>
                        <span>Rp {{ number_format($i->harga_satuan * $i->jumlah, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <div class="l">
                <span class="pr">Subtotal Rp {{ number_format($p->subtotal, 0, ',', '.') }}</span>
                @if ($tab === 'menunggu')
                    <span>
                        <form method="POST" action="{{ route('pengajuan.tolak', $p->id_sub_pesanan) }}" onsubmit="return confirm('Tolak pengajuan ini?')">
                            @csrf <button class="btn o" type="submit">Tolak</button>
                        </form>
                        <form method="POST" action="{{ route('pengajuan.terima', $p->id_sub_pesanan) }}" onsubmit="return confirm('Terima pengajuan ini? Tanggal acara akan dikunci di kalendermu.')">
                            @csrf <button class="btn" type="submit">Terima</button>
                        </form>
                    </span>
                @endif
            </div>
        </div>
    @empty
        <div class="card mut">Tidak ada pengajuan di tab ini.</div>
    @endforelse
</div>
</body>
</html>