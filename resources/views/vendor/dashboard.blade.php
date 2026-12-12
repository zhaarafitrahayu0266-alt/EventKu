@extends('vendor.layout')
@section('judul', 'Dashboard')

@section('isi')
    <h2>Halo, {{ auth('vendor')->user()->nama_vendor }}</h2>
    <p class="sub">Ringkasan usahamu di EventKu.</p>

    <div class="stat-grid">
        <a class="stat {{ $jumlahMenunggu > 0 ? 'penting' : '' }}" href="{{ route('pengajuan.index') }}">
            <div class="angka">{{ $jumlahMenunggu }}</div>
            <div class="label">Pengajuan menunggu</div>
        </a>
        <div class="stat">
            <div class="angka">{{ $jumlahDiterima }}</div>
            <div class="label">Pesanan diterima</div>
        </div>
        <a class="stat" href="{{ route('paket.index') }}">
            <div class="angka">{{ $paketAktif }}</div>
            <div class="label">Paket aktif</div>
        </a>
        @if(Route::has('portofolio.index'))
        <a class="stat" href="{{ route('portofolio.index') }}">
            <div class="angka">{{ $foto }}</div>
            <div class="label">Foto portofolio</div>
        </a>
        @endif
    </div>
    @include('vendor.partials.banner')
    <div class="card">
        <div class="baris" style="margin-bottom:10px">
            <h3>Pengajuan menunggu jawaban</h3>
            <a class="btn sm" href="{{ route('pengajuan.index') }}">Buka pengajuan masuk &rarr;</a>
        </div>
        @forelse($menunggu as $p)
            <div class="item">
                <div>
                    <b>{{ $p->nama_acara }}</b>
                    <div class="meta">{{ \Illuminate\Support\Carbon::parse($p->tanggal_acara)->locale('id')->translatedFormat('d F Y') }}</div>
                </div>
                <div style="text-align:right">
                    <div class="harga" style="font-size:15px">Rp {{ number_format($p->subtotal, 0, ',', '.') }}</div>
                    @if($p->batas_respon_vendor)
                        @if(now()->gt($p->batas_respon_vendor))
                            <span class="chip mati">Batas waktu lewat</span>
                        @else
                            <span class="chip wa">Sisa {{ \Illuminate\Support\Carbon::parse($p->batas_respon_vendor)->locale('id')->diffForHumans(now(), ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2]) }}</span>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="meta">Tidak ada pengajuan yang menunggu.</div>
        @endforelse
    </div>

    <div class="card">
        <h3 style="margin-bottom:10px">Acara mendatang</h3>
        @forelse($mendatang as $a)
            <div class="item">
                <div>
                    <b>{{ $a->nama_acara }}</b>
                    <div class="meta">{{ $a->lokasi }}</div>
                </div>
                <span class="meta">{{ \Illuminate\Support\Carbon::parse($a->tanggal_acara)->locale('id')->translatedFormat('l, d F Y') }}</span>
            </div>
        @empty
            <div class="meta">Belum ada acara yang sudah kamu terima.</div>
        @endforelse
    </div>
@endsection