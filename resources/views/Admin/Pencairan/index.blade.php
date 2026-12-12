@extends('Admin.layout')
@section('title', 'Pencairan Dana')

@push('styles')
<style>
    .kepala{margin-bottom:18px}
    .tabel{overflow-x:auto;padding:0}
    table{width:100%;border-collapse:collapse;font-size:13px}
    th{text-align:left;font-size:11.5px;font-weight:700;color:var(--muted);padding:12px 16px;border-bottom:1px solid var(--line);white-space:nowrap}
    td{padding:12px 16px;border-bottom:1px solid var(--line);vertical-align:top}
    tr:last-child td{border-bottom:0}
    .kecil{font-size:12px;color:var(--muted)}
    .kanan{text-align:right}
    .kosong{text-align:center;padding:44px 20px;color:var(--muted);font-size:13px}
    .aksi form{display:flex;gap:6px;margin-bottom:8px;align-items:center}
    .aksi input[type=text]{height:34px;border:1px solid var(--line);border-radius:8px;padding:0 10px;font:inherit;font-size:12px}
    .aksi input[type=file]{font-size:12px;max-width:190px}
    .aksi .btn{height:34px;padding:0 14px;font-size:12px}
    .pesan{padding:11px 14px;border-radius:10px;margin-bottom:14px;font-weight:600;font-size:13px}
    .halaman{display:flex;justify-content:space-between;align-items:center;margin-top:14px;font-size:12.5px;color:var(--muted)}
</style>
@endpush

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
        $label = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];
        $kelas = ['menunggu' => 'warn', 'disetujui' => 'ok', 'ditolak' => 'bad'];
    @endphp

    <div class="kepala">
        <h1 class="judul">Pencairan Dana</h1>
        <p class="sub">Pengajuan pencairan dari vendor. Setujui setelah transfer, atau tolak dengan alasan.</p>
    </div>

    @if (session('sukses')) <div class="pesan" style="background:#dff3e6;color:#1d6b3a">{{ session('sukses') }}</div> @endif
    @if (session('error')) <div class="pesan" style="background:#fbdcdc;color:#9b2c2c">{{ session('error') }}</div> @endif
    @if ($errors->any()) <div class="pesan" style="background:#fbdcdc;color:#9b2c2c">{{ $errors->first() }}</div> @endif

    <div class="card tabel">
        @if ($daftar->isEmpty())
            <div class="kosong">Belum ada pengajuan pencairan.</div>
        @else
            <table>
                <thead>
                    <tr><th>Vendor</th><th>Rekening tujuan</th><th class="kanan">Nominal</th><th>Status</th><th>Diajukan</th><th>Proses</th></tr>
                </thead>
                <tbody>
                @foreach ($daftar as $p)
                    <tr>
                        <td><b>{{ $p->vendor?->nama_vendor ?? '-' }}</b></td>
                        <td>
                            {{ $p->vendor?->nama_bank }} {{ $p->vendor?->no_rekening }}
                            <div class="kecil">a.n. {{ $p->vendor?->atas_nama_rekening }}</div>
                        </td>
                        <td class="kanan">{{ $rp($p->nominal_diajukan) }}</td>
                        <td><span class="badge {{ $kelas[$p->status] ?? '' }}">{{ $label[$p->status] ?? $p->status }}</span></td>
                        <td>{{ $p->tanggal_pengajuan?->format('d M Y H:i') }}</td>
                        <td class="aksi">
                            @if ($p->status === 'menunggu')
                                <form method="POST" action="{{ route('admin.pencairan.setujui', $p->id_pengajuan) }}" enctype="multipart/form-data">
                                    @csrf
                                    <input type="file" name="bukti" accept="image/png,image/jpeg" required>
                                    <button class="btn btn-fill" type="submit">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('admin.pencairan.tolak', $p->id_pengajuan) }}">
                                    @csrf
                                    <input type="text" name="alasan" placeholder="Alasan penolakan" required minlength="5">
                                    <button class="btn" type="submit">Tolak</button>
                                </form>
                            @elseif ($p->status === 'disetujui')
                                <div class="kecil">Diproses {{ $p->tanggal_diproses?->format('d M Y') }}</div>
                                @if ($p->bukti_transfer_url)
                                    <a href="{{ asset('storage/'.$p->bukti_transfer_url) }}" target="_blank">Lihat bukti transfer</a>
                                @endif
                            @else
                                <div class="kecil">Alasan: {{ $p->alasan_penolakan }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="halaman">
        <span>Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }} · {{ $daftar->total() }} pengajuan</span>
        <span style="display:flex;gap:8px">
            @if ($daftar->previousPageUrl())<a class="btn" href="{{ $daftar->previousPageUrl() }}">Sebelumnya</a>@endif
            @if ($daftar->nextPageUrl())<a class="btn" href="{{ $daftar->nextPageUrl() }}">Berikutnya</a>@endif
        </span>
    </div>
@endsection