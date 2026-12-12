@extends('Admin.layout')
@section('title', 'Transaksi')

@push('styles')
<style>
    .kepala{margin-bottom:18px}
    .cari{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}
    .cari select{height:40px;border:1px solid var(--line);border-radius:9px;background:#fff;padding:0 14px;font:inherit;font-size:13px;color:var(--ink);outline:none}
    .tabel{overflow-x:auto;padding:0}
    table{width:100%;border-collapse:collapse;font-size:13px}
    th{text-align:left;font-size:11.5px;font-weight:700;color:var(--muted);padding:12px 16px;border-bottom:1px solid var(--line);white-space:nowrap}
    td{padding:12px 16px;border-bottom:1px solid var(--line);vertical-align:middle}
    tr:last-child td{border-bottom:0}
    td .kecil{font-size:12px;color:var(--muted)}
    .kanan{text-align:right}
    .kosong{text-align:center;padding:44px 20px;color:var(--muted);font-size:13px}
    .halaman{display:flex;justify-content:space-between;align-items:center;margin-top:14px;font-size:12.5px;color:var(--muted)}
    .halaman .btn{height:32px;padding:0 14px;font-size:12px}
</style>
@endpush

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
        $labelJenis = ['dp' => 'DP', 'pelunasan' => 'Pelunasan', 'refund' => 'Refund'];
        $labelBayar = ['pending' => 'Menunggu', 'berhasil' => 'Berhasil', 'gagal' => 'Gagal', 'kedaluwarsa' => 'Kedaluwarsa'];
        $kelasBayar = ['pending' => 'warn', 'berhasil' => 'ok', 'gagal' => 'bad', 'kedaluwarsa' => 'bad'];
    @endphp

    <div class="kepala">
        <h1 class="judul">Monitoring Transaksi</h1>
        <p class="sub">Semua pembayaran lewat gateway: DP, pelunasan, dan refund.</p>
    </div>

    <form class="cari" method="GET" action="{{ route('admin.transaksi.index') }}">
        <select name="jenis" aria-label="Jenis pembayaran">
            <option value="">Semua jenis</option>
            @foreach ($labelJenis as $k => $t)
                <option value="{{ $k }}" @selected($jenis === $k)>{{ $t }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status pembayaran">
            <option value="">Semua status</option>
            @foreach ($labelBayar as $k => $t)
                <option value="{{ $k }}" @selected($status === $k)>{{ $t }}</option>
            @endforeach
        </select>
        <button class="btn btn-fill" type="submit">Terapkan</button>
    </form>

    <div class="card tabel">
        @if ($daftar->isEmpty())
            <div class="kosong">Belum ada pembayaran yang cocok.</div>
        @else
            <table>
                <thead>
                    <tr><th>Acara</th><th>Jenis</th><th class="kanan">Nominal</th><th>Status</th><th>Waktu</th><th>Referensi gateway</th></tr>
                </thead>
                <tbody>
                @foreach ($daftar as $b)
                    <tr>
                        <td>
                            <b>{{ $b->pesananInduk?->acara?->nama_acara ?? '-' }}</b>
                            <div class="kecil">{{ $b->pesananInduk?->acara?->pelanggan?->nama ?? '-' }}</div>
                        </td>
                        <td>{{ $labelJenis[$b->jenis_pembayaran] ?? $b->jenis_pembayaran }}</td>
                        <td class="kanan">{{ $rp($b->nominal) }}</td>
                        <td><span class="badge {{ $kelasBayar[$b->status_pembayaran] ?? '' }}">{{ $labelBayar[$b->status_pembayaran] ?? $b->status_pembayaran }}</span></td>
                        <td>{{ $b->waktu_pembayaran?->format('d M Y H:i') ?? '-' }}</td>
                        <td><span class="kecil">{{ $b->referensi_gateway ?? '-' }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="halaman">
        <span>Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }} · {{ $daftar->total() }} pembayaran</span>
        <span style="display:flex;gap:8px">
            @if ($daftar->previousPageUrl())<a class="btn" href="{{ $daftar->previousPageUrl() }}">Sebelumnya</a>@endif
            @if ($daftar->nextPageUrl())<a class="btn" href="{{ $daftar->nextPageUrl() }}">Berikutnya</a>@endif
        </span>
    </div>
@endsection