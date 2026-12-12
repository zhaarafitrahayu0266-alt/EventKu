@extends('Admin.layout')
@section('title', 'Kelola Vendor')

@push('styles')
<style>
    .kepala{margin-bottom:18px}
    .cari{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}
    .cari input,.cari select{height:40px;border:1px solid var(--line);border-radius:9px;background:#fff;padding:0 14px;font:inherit;font-size:13px;color:var(--ink);outline:none}
    .cari input{flex:1;min-width:200px}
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
    <div class="kepala">
        <h1 class="judul">Kelola Vendor</h1>
        <p class="sub">Vendor nonaktif tidak muncul di katalog dan tidak bisa masuk.</p>
    </div>

    <form class="cari" method="GET" action="{{ route('admin.vendor.index') }}">
        <input type="text" name="q" value="{{ $cari }}" placeholder="Cari nama, email, atau kota">
        <select name="status" aria-label="Status akun">
            <option value="">Semua status</option>
            <option value="aktif" @selected($status === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
        </select>
        <button class="btn btn-fill" type="submit">Cari</button>
    </form>

    <div class="card tabel">
        @if ($daftar->isEmpty())
            <div class="kosong">Tidak ada vendor yang cocok.</div>
        @else
            <table>
                <thead>
                    <tr><th>Vendor</th><th>Kategori</th><th>Kota</th><th>Kontak</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                @foreach ($daftar as $v)
                    <tr>
                        <td><b>{{ $v->nama_vendor }}</b></td>
                        <td>{{ $v->kategori->nama_kategori ?? '-' }}</td>
                        <td>{{ $v->kota }}</td>
                        <td>{{ $v->email }}<div class="kecil">{{ $v->no_telp }}</div></td>
                        <td><span class="badge {{ $v->status_aktif ? 'ok' : 'bad' }}">{{ $v->status_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="kanan">
                            <form method="POST" action="{{ route('admin.vendor.status', $v->id_vendor) }}"
                                  onsubmit="return confirm('{{ $v->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }} vendor ini?')">
                                @csrf
                                <button class="btn btn-kecil {{ $v->status_aktif ? 'btn-bahaya' : '' }}" type="submit">
                                    {{ $v->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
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
        <span>Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }} · {{ $daftar->total() }} vendor</span>
        <span style="display:flex;gap:8px">
            @if ($daftar->previousPageUrl())<a class="btn" href="{{ $daftar->previousPageUrl() }}">Sebelumnya</a>@endif
            @if ($daftar->nextPageUrl())<a class="btn" href="{{ $daftar->nextPageUrl() }}">Berikutnya</a>@endif
        </span>
    </div>
@endsection