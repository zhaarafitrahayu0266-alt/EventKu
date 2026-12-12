@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $pesanan = $acara->pesananInduk;
    $vendors = $acara->subPesanan->where('status', 'diterima');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran — EventKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:#f6f8fc;color:#14233b}
        a{text-decoration:none;color:#1d4e7a}
        .nav{background:#fff;border-bottom:1px solid #e3e8f0}
        .nav-isi{max-width:1000px;margin:0 auto;padding:14px 20px;display:flex;align-items:center;gap:24px;font-size:13px;font-weight:600;flex-wrap:wrap}
        .logo{font-size:20px;font-weight:800;margin-right:auto}
        .halo{color:#6b778c;font-weight:400}
        .keluar{border:1px solid #1d4e7a;background:#fff;color:#1d4e7a;border-radius:8px;padding:8px 14px;font:700 13px inherit;cursor:pointer}
        main{max-width:520px;margin:32px auto;padding:0 20px}
        .kembali{font-size:13px;color:#6b778c}
        h1{font-size:24px;font-weight:800;margin:10px 0 4px}
        .meta{font-size:13px;color:#6b778c;margin-bottom:18px}
        .kartu{background:#fff;border:1px solid #e3e8f0;border-radius:14px;padding:24px}
        h2{font-size:15px;font-weight:800;margin-bottom:6px}
        .baris{display:flex;justify-content:space-between;gap:12px;font-size:13px;padding:9px 0}
        .vendor{border-bottom:1px solid #e3e8f0}
        .dp{background:#eef4fb;border-radius:10px;padding:14px 16px;margin-top:10px;align-items:center;font-weight:700}
        .dp strong{font-size:20px;font-weight:800;color:#1d4e7a}
        .bayar{width:100%;margin-top:18px;padding:14px;border:0;border-radius:10px;background:#1d4e7a;color:#fff;font:700 14px 'Plus Jakarta Sans',sans-serif;cursor:pointer}
        .bayar:hover{background:#163d61}
        .cek{display:block;text-align:center;margin-top:14px;font-size:13px;font-weight:700}
        .catatan{text-align:center;font-size:12px;color:#6b778c;margin-top:14px}
    </style>
</head>
<body>
    <nav class="nav">
        <div class="nav-isi">
            <a href="{{ route('beranda') }}" class="logo">EventKu</a>
            <a href="{{ route('vendor.index') }}">Cari Vendor</a>
            <a href="{{ route('acara.index') }}">Acara Saya</a>
            <span class="halo">Halo, {{ auth('pelanggan')->user()->nama }}</span>
            <form method="POST" action="{{ route('keluar') }}">
                @csrf
                <button type="submit" class="keluar">Keluar</button>
            </form>
        </div>
    </nav>

    <main>
        <a href="{{ route('acara.show', $acara) }}" class="kembali">← Kembali ke acara</a>
        <h1>{{ $jenis === 'dp' ? 'Bayar DP' : 'Pelunasan' }}</h1>
        <div class="meta">{{ $acara->nama_acara }} · {{ $acara->tanggal_acara->locale('id')->translatedFormat('d F Y') }}</div>

        <div class="kartu">
            <h2>Rincian pesanan</h2>
            @foreach ($vendors as $sub)
                <div class="baris vendor">
                    <span>{{ $sub->vendor?->nama_vendor }}</span>
                    <strong>{{ $rp($sub->subtotal) }}</strong>
                </div>
            @endforeach

            <div class="baris"><span>Total</span><span>{{ $rp($pesanan->total_harga) }}</span></div>
            <div class="baris"><span>{{ $jenis === 'dp' ? 'Pelunasan (nanti)' : 'DP sudah dibayar' }}</span><span>{{ $rp($jenis === 'dp' ? $pesanan->nominal_pelunasan : $pesanan->nominal_dp) }}</span></div>
            <div class="baris dp"><span>Dibayar sekarang</span><strong>{{ $rp($nominal) }}</strong></div>

            <button type="button" id="bayar" class="bayar">Bayar sekarang</button>
            <a href="{{ route('acara.cek-bayar', $acara) }}" class="cek">Saya sudah membayar</a>
            <p class="catatan">Pembayaran diproses lewat Midtrans (mode uji).</p>
        </div>
    </main>

    <script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script>
        const kembali = "{{ route('acara.cek-bayar', $acara) }}";
        document.getElementById('bayar').addEventListener('click', () => {
            window.snap.pay(@json($snapToken), {
                onSuccess: () => location.href = kembali,
                onPending: () => location.href = kembali,
                onError:   () => alert('Pembayaran gagal, coba lagi.'),
            });
        });
    </script>
</body>
</html>