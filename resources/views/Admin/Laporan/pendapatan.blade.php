@extends('Admin.layout')
@section('title', 'Laporan Pendapatan')

@push('styles')
<style>
    .kepala{margin-bottom:18px}
    .stat{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px}
    .stat .card .label{font-size:12px;font-weight:700;color:var(--muted)}
    .stat .card .nilai{font-size:20px;font-weight:800;margin-top:6px}
    .stat .card .ket{font-size:12px;color:var(--muted);margin-top:4px}
    .cari{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:16px;font-size:13px;color:var(--muted)}
    .cari input{height:40px;border:1px solid var(--line);border-radius:9px;background:#fff;padding:0 14px;font:inherit;font-size:13px;color:var(--ink);outline:none}
    .tabel{overflow-x:auto;padding:0}
    table{width:100%;border-collapse:collapse;font-size:13px}
    th{text-align:left;font-size:11.5px;font-weight:700;color:var(--muted);padding:12px 16px;border-bottom:1px solid var(--line);white-space:nowrap}
    td{padding:12px 16px;border-bottom:1px solid var(--line)}
    tr:last-child td{border-bottom:0}
    .kanan{text-align:right}
    .kosong{text-align:center;padding:44px 20px;color:var(--muted);font-size:13px}
    h2.bagian{font-size:15px;font-weight:800;margin:6px 0 10px}
    @media(max-width:900px){.stat{grid-template-columns:repeat(2,1fr)}}
</style>
@endpush

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    @endphp

    <div class="kepala">
        <h1 class="judul">Laporan Pendapatan Platform</h1>
        <p class="sub">Komisi dari dana pesanan yang sudah lunas. Escrow yang dikembalikan ke pelanggan tidak dihitung.</p>
    </div>

    <form class="cari" method="GET" action="{{ route('admin.laporan.pendapatan') }}">
        <span>Dari</span>
        <input type="date" name="dari" value="{{ $dari->format('Y-m-d') }}">
        <span>sampai</span>
        <input type="date" name="sampai" value="{{ $sampai->format('Y-m-d') }}">
        <button class="btn btn-fill" type="submit">Tampilkan</button>
    </form>

    <div class="stat">
        <div class="card">
            <div class="label">Total komisi platform</div>
            <div class="nilai">{{ $rp($total->komisi) }}</div>
            <div class="ket">{{ $total->jumlah }} transaksi escrow</div>
        </div>
        <div class="card">
            <div class="label">Dana masuk ke platform</div>
            <div class="nilai">{{ $rp($total->masuk) }}</div>
            <div class="ket">sebelum dipotong komisi</div>
        </div>
        <div class="card">
            <div class="label">Bagian vendor</div>
            <div class="nilai">{{ $rp($total->bersih) }}</div>
            <div class="ket">setelah dipotong komisi</div>
        </div>
        <div class="card">
            <div class="label">Persentase komisi saat ini</div>
            <div class="nilai">{{ $komisiBerlaku ? rtrim(rtrim($komisiBerlaku->persentase, '0'), '.').'%' : '-' }}</div>
            <div class="ket">
                @if ($komisiBerlaku && $komisiBerlaku->tanggal_berlaku)
                    berlaku sejak {{ $komisiBerlaku->tanggal_berlaku->format('d M Y') }}
                @else
                    belum ada pengaturan
                @endif
            </div>
        </div>
    </div>

    <h2 class="bagian">Komisi per vendor</h2>
    <div class="card tabel">
        @if ($perVendor->isEmpty())
            <div class="kosong">Belum ada komisi pada periode ini.</div>
        @else
            <table>
                <thead>
                    <tr><th>Vendor</th><th class="kanan">Transaksi</th><th class="kanan">Dana masuk</th><th class="kanan">Komisi</th></tr>
                </thead>
                <tbody>
                @foreach ($perVendor as $v)
                    <tr>
                        <td><b>{{ $v->nama_vendor }}</b></td>
                        <td class="kanan">{{ $v->jumlah }}</td>
                        <td class="kanan">{{ $rp($v->masuk) }}</td>
                        <td class="kanan">{{ $rp($v->komisi) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection