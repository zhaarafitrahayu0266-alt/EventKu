@extends('Admin.layout')
@section('title', 'Kelola Pelanggan')

@push('styles')
<style>
    .kepala{margin-bottom:18px}
    .cari{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}
    .cari input{flex:1;min-width:200px;height:40px;border:1px solid var(--line);border-radius:9px;background:#fff;padding:0 14px;font:inherit;font-size:13px;color:var(--ink);outline:none}
    .tabel{overflow-x:auto;padding:0}
    table{width:100%;border-collapse:collapse;font-size:13px}
    th{text-align:left;font-size:11.5px;font-weight:700;color:var(--muted);padding:12px 16px;border-bottom:1px solid var(--line);white-space:nowrap}
    td{padding:12px 16px;border-bottom:1px solid var(--line);vertical-align:middle}
    tr:last-child td{border-bottom:0}
    td .kecil{font-size:12px;color:var(--muted)}
    .kosong{text-align:center;padding:44px 20px;color:var(--muted);font-size:13px}
    .halaman{display:flex;justify-content:space-between;align-items:center;margin-top:14px;font-size:12.5px;color:var(--muted)}
    .halaman .btn{height:32px;padding:0 14px;font-size:12px}
</style>
@endpush

@section('content')
    <div class="kepala">
        <h1 class="judul">Kelola Pelanggan</h1>
        <p class="sub">Daftar pelanggan terdaftar beserta kelengkapan data dirinya.</p>
    </div>

    <form class="cari" method="GET" action="{{ route('admin.pelanggan.index') }}">
        <input type="text" name="q" value="{{ $cari }}" placeholder="Cari nama atau email">
        <button class="btn btn-fill" type="submit">Cari</button>
    </form>

    <div class="card tabel">
        @if ($daftar->isEmpty())
            <div class="kosong">Tidak ada pelanggan yang cocok.</div>
        @else
            <table>
                <thead>
                    <tr><th>Pelanggan</th><th>Kontak</th><th>Data diri</th><th>Acara</th><th>Terdaftar</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                @foreach ($daftar as $p)
                    <tr>
                        <td><b>{{ $p->nama }}</b></td>
                        <td>{{ $p->email }}<div class="kecil">{{ $p->no_telp }}</div></td>
                        <td><span class="badge {{ $p->foto_ktp_url ? 'ok' : 'warn' }}">{{ $p->foto_ktp_url ? 'Lengkap' : 'Belum lengkap' }}</span></td>
                        <td>{{ $p->acara_count }}</td>
                        <td>{{ $p->tanggal_registrasi?->format('d M Y') }}</td>
                        <td><span class="badge {{ $p->status_aktif ? 'ok' : 'bad' }}">{{ $p->status_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td style="text-align:right">
                            <form method="POST" action="{{ route('admin.pelanggan.status', $p->id_pelanggan) }}"
                                onsubmit="return confirm('{{ $p->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }} pelanggan ini?')">
                                @csrf
                                <button class="btn btn-kecil {{ $p->status_aktif ? 'btn-bahaya' : '' }}" type="submit">
                                    {{ $p->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="halaman">
        <span>Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }} · {{ $daftar->total() }} pelanggan</span>
        <span style="display:flex;gap:8px">
            @if ($daftar->previousPageUrl())<a class="btn" href="{{ $daftar->previousPageUrl() }}">Sebelumnya</a>@endif
            @if ($daftar->nextPageUrl())<a class="btn" href="{{ $daftar->nextPageUrl() }}">Berikutnya</a>@endif
        </span>
    </div>
@endsection