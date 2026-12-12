@extends('pelanggan.layout')
@section('title', $acara->nama_acara)

@push('styles')
<style>
    .kepala{margin-bottom:20px}
    .kepala .meta{font-size:13px;color:var(--muted);margin-top:6px}
    .grid{display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start}
    .vendor{margin-bottom:14px}
    .vendor .atas{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px}
    .vendor h3{font-size:15px;font-weight:700}
    .catatan{font-size:12.5px;color:var(--muted);margin:0 0 10px;line-height:1.6}
    table{width:100%;border-collapse:collapse;font-size:13px}
    th{text-align:left;font-size:11.5px;color:var(--muted);font-weight:600;padding:6px 0;border-bottom:1px solid var(--line)}
    td{padding:9px 0;border-bottom:1px solid var(--line)}
    td.kanan,th.kanan{text-align:right}
    .sub-total{display:flex;justify-content:space-between;margin-top:10px;font-size:13px;font-weight:700}
    .ringkasan .baris{display:flex;justify-content:space-between;font-size:13px;padding:7px 0}
    .ringkasan .baris.besar{font-weight:800;font-size:15px;border-top:1px solid var(--line);margin-top:6px;padding-top:12px}
    .ringkasan .tombol{display:flex;flex-direction:column;gap:10px;margin-top:16px}
    .ringkasan .tombol form{display:block}
    .ringkasan .tombol .btn{width:100%}
    .sementara{margin-top:18px;border:1px dashed var(--warn);background:#fffaf0}
    .sementara h4{font-size:13px;color:var(--warn);margin-bottom:8px}
    .sementara select,.sementara input{height:38px;border:1px solid var(--line);border-radius:8px;padding:0 10px;font:inherit;font-size:13px}
    .sementara select{width:100%;margin-bottom:8px}
    @media(max-width:860px){.grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@php
    $pesanan = $acara->pesananInduk;
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $kelas = ['draft' => '', 'menunggu' => 'warn', 'diterima' => 'ok', 'ditolak' => 'bad', 'kedaluwarsa' => 'bad', 'dibatalkan' => 'bad', 'selesai' => 'ok'];
    $teks = ['draft' => 'Belum diajukan', 'menunggu' => 'Menunggu vendor', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak', 'kedaluwarsa' => 'Tidak dijawab', 'dibatalkan' => 'Dibatalkan', 'selesai' => 'Selesai'];
    $bolehUbah = $pesanan && in_array($pesanan->status, \App\Services\PesananService::BISA_DIUBAH, true);    $adaDraft = $acara->subPesanan->where('status', 'draft')->isNotEmpty();
@endphp

<div class="kepala">
    <a href="{{ route('acara.index') }}" class="sub">← Acara Saya</a>
    <h1 class="judul" style="margin-top:6px">{{ $acara->nama_acara }}</h1>
    <div class="meta">{{ $acara->tanggal_acara->format('d M Y') }} · {{ $acara->lokasi }}</div>
</div>

<div class="grid">
    <div>
        @forelse ($acara->subPesanan as $sub)
            <div class="card vendor">
                <div class="atas">
                    <div>
                        <h3>{{ $sub->vendor->nama_vendor }}</h3>
                        <span class="badge {{ $kelas[$sub->status] ?? '' }}">{{ $teks[$sub->status] ?? $sub->status }}</span>
                    </div>
                    @if ($bolehUbah && in_array($sub->status, \App\Services\PesananService::STATUS_BOLEH_HAPUS, true))
                        <form method="POST" action="{{ route('acara.sub.destroy', $sub) }}" onsubmit="return confirm('Hapus vendor ini dari acara?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-kecil btn-bahaya" type="submit">Hapus vendor</button>
                        </form>
                    @endif
                </div>

                @if ($sub->status === 'ditolak')
                    <p class="catatan">Vendor menolak pengajuan ini. Hapus vendor ini, lalu pilih vendor pengganti dari katalog.</p>
                @elseif ($sub->status === 'kedaluwarsa')
                    <p class="catatan">Vendor tidak menjawab dalam 24 jam. Hapus vendor ini, lalu pilih vendor pengganti.</p>
                @elseif ($sub->status === 'menunggu' && $sub->batas_respon_vendor)
                    <p class="catatan">Vendor menjawab paling lambat {{ \Illuminate\Support\Carbon::parse($sub->batas_respon_vendor)->format('d M Y H:i') }}.</p>
                @endif

                <table>
                    <thead><tr><th>Paket</th><th class="kanan">Jumlah</th><th class="kanan">Harga</th><th class="kanan">Subtotal</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($sub->item as $item)
                        <tr>
                            <td>{{ $item->paket->nama_paket }}</td>
                            <td class="kanan">{{ $item->jumlah }}</td>
                            <td class="kanan">{{ $rp($item->harga_satuan) }}</td>
                            <td class="kanan">{{ $rp($item->jumlah * $item->harga_satuan) }}</td>
                            <td class="kanan">
                                @if ($bolehUbah && $sub->status === 'draft')
                                    <form method="POST" action="{{ route('acara.item.destroy', $item) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-kecil btn-bahaya" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="sub-total"><span>Subtotal vendor</span><span>{{ $rp($sub->subtotal) }}</span></div>
            </div>
        @empty
            <div class="card" style="text-align:center;padding:40px 20px;color:var(--muted);font-size:13px">
                <b style="display:block;color:var(--ink);font-size:15px;margin-bottom:4px">Belum ada vendor</b>
                Tambahkan vendor dari katalog untuk mulai menyusun acaramu.
            </div>
        @endforelse

        {{-- SEMENTARA: hapus blok ini kalau tombol "Tambahkan ke acara" di katalog sudah jalan --}}
        @if ($bolehUbah && $paketSementara->isNotEmpty())
            <div class="card sementara">
                <h4>Tambah paket (khusus tes lokal, hapus nanti)</h4>
                <form method="POST" action="{{ route('acara.item.store') }}">
                    @csrf
                    <input type="hidden" name="id_acara" value="{{ $acara->id_acara }}">
                    <select name="id_paket" required>
                        @foreach ($paketSementara as $p)
                            <option value="{{ $p->id_paket }}">{{ $p->vendor->nama_vendor }} — {{ $p->nama_paket }} ({{ $rp($p->harga) }})</option>
                        @endforeach
                    </select>
                    <button class="btn btn-kecil" type="submit">Tambahkan</button>
                </form>
            </div>
        @endif
    </div>

    <aside class="card ringkasan">
        <h3 style="font-size:15px;font-weight:800;margin-bottom:8px">Ringkasan</h3>
        <div class="baris"><span>Total</span><span>{{ $rp($pesanan->total_harga) }}</span></div>
        <div class="baris"><span>DP ({{ \App\Services\PesananService::PERSEN_DP }}%)</span><span>{{ $rp($pesanan->nominal_dp) }}</span></div>
        <div class="baris"><span>Pelunasan</span><span>{{ $rp($pesanan->nominal_pelunasan) }}</span></div>

        @if ($pesanan->status === 'lunas')
            <div class="baris besar"><span>Status</span><span>Lunas</span></div>
        @elseif ($pesanan->status === 'dp_dibayar')
            <div class="baris besar"><span>Sisa pelunasan</span><span>{{ $rp($pesanan->nominal_pelunasan) }}</span></div>
            <div class="baris"><span>Jatuh tempo</span><span>{{ \Illuminate\Support\Carbon::parse($pesanan->jatuh_tempo_pelunasan ?? \App\Http\Controllers\PembayaranController::jatuhTempo($acara))->format('d M Y') }}</span></div>
                    @elseif ($pesanan->status === 'dibatalkan')
            <div class="baris besar"><span>Status</span><span>Dibatalkan</span></div>
        @else
            <div class="baris besar"><span>Bayar DP dulu</span><span>{{ $rp($pesanan->nominal_dp) }}</span></div>
        @endif

        <div class="tombol">
            @php $daftarUlasan = app(\App\Services\UlasanService::class)->daftar($acara->id_acara); @endphp
@if ($daftarUlasan->isNotEmpty())
    <div style="margin-top:18px">
        <b>Ulasan vendor</b>
        @foreach ($daftarUlasan as $u)
            <div style="border:1px solid #e3e8f0;border-radius:10px;padding:12px;margin-top:8px">
                <div><b>{{ $u->nama_vendor }}</b></div>
                @if ($u->rating)
                    <div>{{ str_repeat('★', $u->rating) }}{{ str_repeat('☆', 5 - $u->rating) }}</div>
                    @if ($u->komentar) <div>{{ $u->komentar }}</div> @endif
                @else
                    <form method="POST" action="{{ route('acara.ulasan', [$acara, $u->id_sub_pesanan]) }}">
                        @csrf
                        <select name="rating" required style="padding:8px;border-radius:8px;border:1px solid #e3e8f0">
                            <option value="">Rating</option>
                            @for ($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}">{{ $i }} ★</option>
                            @endfor
                        </select>
                        <input type="text" name="komentar" maxlength="1000" placeholder="Komentar (opsional)"
                               style="padding:8px;border-radius:8px;border:1px solid #e3e8f0;width:60%">
                        <button class="btn" type="submit">Kirim ulasan</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endif
            @if ($bolehUbah)
                <a class="btn" href="{{ route('vendor.index', ['tanggal' => $acara->tanggal_acara->toDateString()]) }}">+ Tambah vendor</a>
                @if ($adaDraft)
                    <form method="POST" action="{{ route('acara.ajukan', $acara) }}" onsubmit="return confirm('Ajukan ke semua vendor yang belum diajukan?')">
                        @csrf
                        <button class="btn btn-fill" type="submit">Ajukan ke vendor</button>
                    </form>
                @endif
            @endif

            @if ($pesanan->status === 'menunggu_dp')
                <form method="POST" action="{{ route('acara.bayar-dp', $acara) }}">
                    @csrf
                    <button class="btn btn-fill" type="submit">Bayar DP {{ $rp($pesanan->nominal_dp) }}</button>
                </form>
            @elseif ($pesanan->status === 'dp_dibayar')
                <form method="POST" action="{{ route('acara.bayar-pelunasan', $acara) }}">
                    @csrf
                    <button class="btn btn-fill" type="submit">Bayar pelunasan</button>
                </form>
            @endif
                        @if (in_array($pesanan->status, \App\Services\PembatalanService::BISA_DIBATALKAN, true))
                <form method="POST" action="{{ route('acara.batal', $acara) }}"
                      onsubmit="return confirm('Batalkan acara ini? Refund hanya 30% dari DP yang sudah dibayar.')">
                    @csrf
                    <input type="text" name="alasan" maxlength="255" placeholder="Alasan pembatalan (opsional)"
                           style="width:100%;padding:10px;border:1px solid #e3e8f0;border-radius:8px;margin-bottom:8px;font:inherit">
                    <button class="btn" type="submit">Batalkan acara</button>
                </form>
            @endif
        </div>

        @if (! in_array($pesanan->status, ['menunggu_dp', 'dp_dibayar', 'lunas']))
            <p class="catatan" style="margin-top:14px;margin-bottom:0">Pembayaran DP dibuka setelah semua vendor menerima pengajuan.</p>
        @endif
    </aside>
</div>
@endsection