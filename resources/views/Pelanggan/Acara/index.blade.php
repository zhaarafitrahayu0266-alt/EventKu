@extends('pelanggan.layout')
@section('title', 'Acara Saya')

@push('styles')
<style>
    .kepala{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:20px}
    .daftar{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}
    .daftar a.card:hover{box-shadow:0 8px 20px rgba(20,35,59,.08)}
    .daftar h3{font-size:15px;font-weight:700;margin:8px 0 4px}
    .daftar .meta{font-size:12.5px;color:var(--muted);line-height:1.7}
    .daftar .total{margin-top:10px;font-size:13px;font-weight:700}
    .kosong{text-align:center;padding:44px 20px;color:var(--muted);font-size:13px;line-height:1.7}
    @media(max-width:700px){.daftar{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    <div class="kepala">
        <div>
            <h1 class="judul">Acara Saya</h1>
            <p class="sub">Satu acara bisa berisi beberapa vendor sekaligus.</p>
        </div>
        <a href="{{ route('acara.create') }}" class="btn btn-fill">Buat Acara</a>
    </div>

    @php
        $label = ['draft' => 'Draft', 'menunggu_dp' => 'Menunggu DP', 'dp_dibayar' => 'DP dibayar', 'lunas' => 'Lunas', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    @endphp

    @forelse ($daftar as $a)
        @if ($loop->first)<div class="daftar">@endif
        <a href="{{ route('acara.show', $a) }}" class="card">
            <span class="badge">{{ $label[$a->pesananInduk->status ?? 'draft'] ?? 'Draft' }}</span>
            <h3>{{ $a->nama_acara }}</h3>
            <div class="meta">{{ $a->tanggal_acara->format('d M Y') }} · {{ $a->lokasi }}</div>
            <div class="total">Total Rp {{ number_format($a->pesananInduk->total_harga ?? 0, 0, ',', '.') }}</div>
        </a>
        @if ($loop->last)</div>@endif
    @empty
        <div class="card kosong">
            <b style="display:block;color:var(--ink);font-size:15px;margin-bottom:4px">Belum ada acara</b>
            Buat acara dulu, lalu tambahkan vendor dari katalog.
        </div>
    @endforelse
@endsection