@extends('Admin.layout')
@section('title', 'Dashboard')

@push('styles')
<style>
    .kepala{margin-bottom:18px}
    .stat{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px}
    .stat .card .label{font-size:12px;font-weight:700;color:var(--muted)}
    .stat .card .nilai{font-size:22px;font-weight:800;margin-top:6px}
    .stat .card .ket{font-size:12px;color:var(--muted);margin-top:4px}
    .dua{display:grid;grid-template-columns:1fr 2fr;gap:14px;align-items:start}
    h2.bagian{font-size:15px;font-weight:800;margin-bottom:12px}
    .baris{display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--line);font-size:13px}
    .baris:last-child{border-bottom:0}
    .tabel{overflow-x:auto;padding:18px}
    table{width:100%;border-collapse:collapse;font-size:13px}
    th{text-align:left;font-size:11.5px;font-weight:700;color:var(--muted);padding:0 12px 10px 0;border-bottom:1px solid var(--line);white-space:nowrap}
    td{padding:10px 12px 10px 0;border-bottom:1px solid var(--line);vertical-align:middle}
    tr:last-child td{border-bottom:0}
    td .kecil{font-size:12px;color:var(--muted)}
    .kanan{text-align:right}
    .kosong{text-align:center;padding:24px 8px;color:var(--muted);font-size:13px}
    @media(max-width:900px){.stat{grid-template-columns:repeat(2,1fr)}.dua{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
        $urutStatus = ['draft' => 'Draft', 'menunggu_dp' => 'Menunggu DP', 'dp_dibayar' => 'DP dibayar', 'lunas' => 'Lunas', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
        $jenis = ['dp' => 'DP', 'pelunasan' => 'Pelunasan', 'refund' => 'Refund'];
        $labelBayar = ['pending' => 'Menunggu', 'berhasil' => 'Berhasil', 'gagal' => 'Gagal', 'kedaluwarsa' => 'Kedaluwarsa'];
        $kelasBayar = ['pending' => 'warn', 'berhasil' => 'ok', 'gagal' => 'bad', 'kedaluwarsa' => 'bad'];
    @endphp

    <div class="kepala">
        <h1 class="judul">Dashboard</h1>
        <p class="sub">Ringkasan pengguna dan transaksi EventKu.</p>
    </div>

    <div class="stat">
        <div class="card">
            <div class="label">Pelanggan</div>
            <div class="nilai">{{ $pengguna['pelanggan'] }}</div>
            <div class="ket">{{ $pengguna['pelanggan_baru'] }} baru dalam 30 hari</div>
        </div>
        <div class="card">
            <div class="label">Vendor aktif</div>
            <div class="nilai">{{ $pengguna['vendor_aktif'] }}</div>
            <div class="ket">{{ $pengguna['vendor_nonaktif'] }} nonaktif</div>
        </div>
        <div class="card">
            <div class="label">Uang masuk (DP + pelunasan)</div>
            <div class="nilai">{{ $rp($totalMasuk) }}</div>
            <div class="ket">
                DP {{ $pemasukan['dp']->jumlah ?? 0 }}x · Pelunasan {{ $pemasukan['pelunasan']->jumlah ?? 0 }}x
            </div>
        </div>
        <div class="card">
            <div class="label">Refund menunggu</div>
            <div class="nilai">{{ $rp($refundPending->total ?? 0) }}</div>
            <div class="ket">{{ $refundPending->jumlah ?? 0 }} refund belum dikembalikan</div>
        </div>
    </div>

    <div class="dua">
        <div class="card">
            <h2 class="bagian">Pesanan per status</h2>
            @foreach ($urutStatus as $kunci => $teks)
                <div class="baris">
                    <span>{{ $teks }}</span>
                    <b>{{ $pesananPerStatus[$kunci] ?? 0 }}</b>
                </div>
            @endforeach
        </div>

        <div class="card tabel">
            <h2 class="bagian">Pembayaran terbaru</h2>
            @if ($terbaru->isEmpty())
                <div class="kosong">Belum ada pembayaran.</div>
            @else
                <table>
                    <thead>
                        <tr><th>Acara</th><th>Jenis</th><th class="kanan">Nominal</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($terbaru as $b)
                        <tr>
                            <td>
                                <b>{{ $b->pesananInduk?->acara?->nama_acara ?? '-' }}</b>
                                <div class="kecil">{{ $b->pesananInduk?->acara?->pelanggan?->nama ?? '-' }}</div>
                            </td>
                            <td>{{ $jenis[$b->jenis_pembayaran] ?? $b->jenis_pembayaran }}</td>
                            <td class="kanan">{{ $rp($b->nominal) }}</td>
                            <td><span class="badge {{ $kelasBayar[$b->status_pembayaran] ?? '' }}">{{ $labelBayar[$b->status_pembayaran] ?? $b->status_pembayaran }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endsection