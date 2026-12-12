@extends('Admin.layout')
@section('title', 'Escrow')

@push('styles')
<style>
    .kepala{margin-bottom:18px}
    .stat{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px}
    .stat .card .label{font-size:12px;font-weight:700;color:var(--muted)}
    .stat .card .nilai{font-size:20px;font-weight:800;margin-top:6px}
    .stat .card .ket{font-size:12px;color:var(--muted);margin-top:4px}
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
    @media(max-width:900px){.stat{grid-template-columns:repeat(2,1fr)}}
</style>
@endpush

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
        $label = ['ditahan' => 'Ditahan', 'dapat_dicairkan' => 'Dapat dicairkan', 'dicairkan' => 'Sudah dicairkan', 'dikembalikan' => 'Dikembalikan'];
        $kelas = ['ditahan' => 'warn', 'dapat_dicairkan' => '', 'dicairkan' => 'ok', 'dikembalikan' => 'bad'];
        $kartu = ['dapat_dicairkan' => 'Dapat dicairkan vendor', 'dicairkan' => 'Sudah dicairkan', 'ditahan' => 'Ditahan', 'dikembalikan' => 'Dikembalikan ke pelanggan'];
    @endphp

    <div class="kepala">
        <h1 class="judul">Monitoring Escrow</h1>
        <p class="sub">Dana pelanggan yang dipegang platform, dipecah per vendor setelah dipotong komisi.</p>
    </div>

    <div class="stat">
        @foreach ($kartu as $kunci => $teks)
            <div class="card">
                <div class="label">{{ $teks }}</div>
                <div class="nilai">{{ $rp($ringkasan[$kunci]->bersih ?? 0) }}</div>
                <div class="ket">{{ $ringkasan[$kunci]->jumlah ?? 0 }} transaksi · dana bersih vendor</div>
            </div>
        @endforeach
    </div>

    <form class="cari" method="GET" action="{{ route('admin.escrow.index') }}">
        <select name="status" aria-label="Status escrow">
            <option value="">Semua status</option>
            @foreach ($label as $k => $t)
                <option value="{{ $k }}" @selected($status === $k)>{{ $t }}</option>
            @endforeach
        </select>
        <button class="btn btn-fill" type="submit">Terapkan</button>
    </form>

    <div class="card tabel">
        @if ($daftar->isEmpty())
            <div class="kosong">Belum ada transaksi escrow. Data muncul setelah pesanan lunas.</div>
        @else
            <table>
                <thead>
                    <tr><th>Vendor</th><th>Acara</th><th class="kanan">Dana masuk</th><th class="kanan">Komisi</th><th class="kanan">Bersih vendor</th><th>Status</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                @foreach ($daftar as $e)
                    <tr>
                        <td><b>{{ $e->subPesanan?->vendor?->nama_vendor ?? '-' }}</b></td>
                        <td>{{ $e->subPesanan?->acara?->nama_acara ?? '-' }}</td>
                        <td class="kanan">{{ $rp($e->nominal_masuk) }}</td>
                        <td class="kanan">{{ $rp($e->nominal_komisi) }}<div class="kecil">{{ rtrim(rtrim($e->persentase_komisi, '0'), '.') }}%</div></td>
                        <td class="kanan">{{ $rp($e->nominal_bersih_vendor) }}</td>
                        <td><span class="badge {{ $kelas[$e->status] ?? '' }}">{{ $label[$e->status] ?? $e->status }}</span></td>
                        <td>{{ $e->tanggal_masuk?->format('d M Y') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="halaman">
        <span>Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }} · {{ $daftar->total() }} transaksi</span>
        <span style="display:flex;gap:8px">
            @if ($daftar->previousPageUrl())<a class="btn" href="{{ $daftar->previousPageUrl() }}">Sebelumnya</a>@endif
            @if ($daftar->nextPageUrl())<a class="btn" href="{{ $daftar->nextPageUrl() }}">Berikutnya</a>@endif
        </span>
    </div>
@endsection