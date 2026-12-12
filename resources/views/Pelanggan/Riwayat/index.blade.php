@extends('Pelanggan.layout')
@section('title', 'Riwayat Pesanan')

@push('styles')
<style>
    .kepala{margin-bottom:18px}
    .tab{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
    .tab a{padding:8px 16px;border-radius:20px;border:1px solid var(--line);background:#fff;font-size:13px;font-weight:600;color:var(--muted)}
    .tab a.aktif{background:var(--brand-dark);border-color:var(--brand-dark);color:#fff}
    .tab .n{margin-left:6px;opacity:.8}
    .riwayat{display:grid;gap:14px}
    .riwayat a.card:hover{box-shadow:0 8px 20px rgba(20,35,59,.08)}
    .riwayat .atas{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
    .riwayat h3{font-size:15px;font-weight:700;margin:8px 0 4px}
    .riwayat .meta{font-size:12.5px;color:var(--muted);line-height:1.7}
    .riwayat .total{font-size:14px;font-weight:800;text-align:right;white-space:nowrap}
    .riwayat .info{margin-top:10px;font-size:12.5px;color:var(--muted);line-height:1.7}
    .riwayat .info b{color:var(--ink)}
    .bayar{margin-top:12px;border-top:1px solid var(--line);padding-top:10px;display:grid;gap:6px}
    .bayar .baris{display:flex;justify-content:space-between;align-items:center;gap:12px;font-size:12.5px}
    .kosong{text-align:center;padding:44px 20px;color:var(--muted);font-size:13px;line-height:1.7}
</style>
@endpush

@section('content')
    @php
        $judulTab = ['berlangsung' => 'Berlangsung', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
        $label = ['draft' => 'Draft', 'menunggu_vendor' => 'Menunggu vendor', 'menunggu_dp' => 'Menunggu DP', 'dp_dibayar' => 'DP dibayar', 'lunas' => 'Lunas', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
        $kelas = ['draft' => '', 'menunggu_vendor' => 'warn', 'menunggu_dp' => 'warn', 'dp_dibayar' => 'ok', 'lunas' => 'ok', 'selesai' => 'ok', 'dibatalkan' => 'bad'];
        $jenis = ['dp' => 'DP', 'pelunasan' => 'Pelunasan', 'refund' => 'Refund'];
        $labelBayar = ['pending' => 'Menunggu', 'berhasil' => 'Berhasil', 'gagal' => 'Gagal', 'kedaluwarsa' => 'Kedaluwarsa'];
        $kelasBayar = ['pending' => 'warn', 'berhasil' => 'ok', 'gagal' => 'bad', 'kedaluwarsa' => 'bad'];
        $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    @endphp

    <div class="kepala">
        <h1 class="judul">Riwayat Pesanan</h1>
        <p class="sub">Pantau status acara, vendor, dan pembayaranmu di sini.</p>
    </div>

    <div class="tab">
        @foreach ($judulTab as $kunci => $teks)
            <a href="{{ route('riwayat.index', ['tab' => $kunci]) }}" class="{{ $tab === $kunci ? 'aktif' : '' }}">
                {{ $teks }}<span class="n">{{ $jumlah[$kunci] }}</span>
            </a>
        @endforeach
    </div>

    <div class="riwayat">
        @forelse ($daftar as $a)
            @php
                $p = $a->pesananInduk;
                $status = $p->status ?? 'draft';
                $tampil = ($status === 'draft' && $a->subPesanan->where('status', 'menunggu')->isNotEmpty()) ? 'menunggu_vendor' : $status;
                $diterima = $a->subPesanan->where('status', 'diterima')->count();
            @endphp
            <a href="{{ route('acara.show', $a) }}" class="card">
                <div class="atas">
                    <div>
                        <span class="badge {{ $kelas[$tampil] ?? '' }}">{{ $label[$tampil] ?? $tampil }}</span>
                        <h3>{{ $a->nama_acara }}</h3>
                        <div class="meta">{{ $a->tanggal_acara->format('d M Y') }} · {{ $a->lokasi }}</div>
                    </div>
                    <div class="total">{{ $rp($p->total_harga ?? 0) }}</div>
                </div>

                <div class="info">
                    @if ($a->subPesanan->isEmpty())
                        Belum ada vendor di acara ini.
                    @elseif ($a->subPesanan->where('status', 'draft')->count() === $a->subPesanan->count())
                        {{ $a->subPesanan->count() }} vendor belum diajukan.
                    @else
                        <b>{{ $diterima }} dari {{ $a->subPesanan->count() }}</b> vendor sudah menerima.
                    @endif
                    @if ($status === 'menunggu_dp' && $p->batas_bayar_dp)
                        <br>Bayar DP sebelum <b>{{ $p->batas_bayar_dp->format('d M Y H:i') }}</b>.
                    @endif
                </div>

                @if ($p && $p->pembayaran->isNotEmpty())
                    <div class="bayar">
                        @foreach ($p->pembayaran->sortByDesc('id_pembayaran') as $b)
                            <div class="baris">
                                <span>{{ $jenis[$b->jenis_pembayaran] ?? $b->jenis_pembayaran }} · {{ $rp($b->nominal) }}</span>
                                <span class="badge {{ $kelasBayar[$b->status_pembayaran] ?? '' }}">{{ $labelBayar[$b->status_pembayaran] ?? $b->status_pembayaran }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </a>
        @empty
            <div class="card kosong">
                <b style="display:block;color:var(--ink);font-size:15px;margin-bottom:4px">Belum ada pesanan di sini</b>
                @if ($tab === 'berlangsung')
                    Buat acara dulu, lalu tambahkan vendor dari katalog.
                @else
                    Pesanan {{ strtolower($judulTab[$tab]) }} akan muncul di sini.
                @endif
            </div>
        @endforelse
    </div>
@endsection