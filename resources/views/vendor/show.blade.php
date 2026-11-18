@extends('layouts.eventku')
@section('judul', $vendor->nama_vendor . ' - EventKu')

@section('isi')
<div class="sec">
    <a href="{{ route('vendor.index') }}">&laquo; Kembali ke daftar vendor</a>

    <div class="panel" style="margin-top:14px">
        <div class="row">
            <div class="ava" style="width:72px;height:72px;font-size:30px">{{ strtoupper(mb_substr($vendor->nama_vendor, 0, 1)) }}</div>
            <div>
                <h2 style="margin:0">{{ $vendor->nama_vendor }}</h2>
                <div style="margin-top:6px"><span class="chip">{{ $vendor->kategori->nama_kategori ?? '-' }}</span>
                    <span class="meta">&middot; {{ $vendor->kota }}</span></div>
            </div>
        </div>
        <p style="margin:18px 0;color:var(--mut)">{{ $vendor->deskripsi ?? 'Belum ada deskripsi.' }}</p>
        <a class="btn" href="{{ route('kalender.publik', $vendor->id_vendor) }}">Lihat kalender ketersediaan</a>
    </div>

    <h2 style="margin:30px 0 14px">Paket layanan</h2>
    @if($vendor->paketLayanan->count())
    <div class="grid">
        @foreach($vendor->paketLayanan as $p)
        <div class="card">
            <h3>{{ $p->nama_paket }}</h3>
            <p class="desc">{{ $p->deskripsi ?? '' }}</p>
            <div class="price">Rp {{ number_format($p->harga, 0, ',', '.') }}</div>
        </div>
        @endforeach
    </div>
    @else
    <div class="empty"><b>Belum ada paket layanan</b>Vendor ini belum menambahkan paket.</div>
    @endif
</div>
@endsection