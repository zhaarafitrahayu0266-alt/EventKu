@extends('Admin.layout')
@section('title', 'Kelola Kategori')

@push('styles')
<style>
    .kepala{margin-bottom:18px}
    .tambah{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}
    .tambah input,.nama input{height:40px;border:1px solid var(--line);border-radius:9px;background:#fff;padding:0 14px;font:inherit;font-size:13px;color:var(--ink);outline:none}
    .tambah input{flex:1;min-width:220px}
    .tabel{overflow-x:auto;padding:0}
    table{width:100%;border-collapse:collapse;font-size:13px}
    th{text-align:left;font-size:11.5px;font-weight:700;color:var(--muted);padding:12px 16px;border-bottom:1px solid var(--line);white-space:nowrap}
    td{padding:10px 16px;border-bottom:1px solid var(--line);vertical-align:middle}
    tr:last-child td{border-bottom:0}
    .nama{display:flex;gap:8px;align-items:center}
    .nama input{height:34px;min-width:200px}
    .aksi{display:flex;gap:8px;justify-content:flex-end}
    .kosong{text-align:center;padding:44px 20px;color:var(--muted);font-size:13px}
</style>
@endpush

@section('content')
    <div class="kepala">
        <h1 class="judul">Kelola Kategori Jasa</h1>
        <p class="sub">Kategori nonaktif tidak muncul di pilihan pendaftaran vendor dan filter katalog. Kategori tidak bisa dihapus karena masih terhubung ke vendor.</p>
    </div>

    @if ($errors->any())
        <div class="flash galat">{{ $errors->first() }}</div>
    @endif

    <form class="tambah" method="POST" action="{{ route('admin.kategori.store') }}">
        @csrf
        <input type="text" name="nama_kategori" placeholder="Nama kategori baru" maxlength="100" required>
        <button class="btn btn-fill" type="submit">Tambah kategori</button>
    </form>

    <div class="card tabel">
        @if ($daftar->isEmpty())
            <div class="kosong">Belum ada kategori.</div>
        @else
            <table>
                <thead>
                    <tr><th>Nama kategori</th><th>Vendor</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                @foreach ($daftar as $k)
                    <tr>
                        <td>
                            <form class="nama" method="POST" action="{{ route('admin.kategori.update', $k->id_kategori) }}">
                                @csrf @method('PUT')
                                <input type="text" name="nama_kategori" value="{{ $k->nama_kategori }}" maxlength="100" required aria-label="Nama kategori">
                                <button class="btn btn-kecil" type="submit">Simpan</button>
                            </form>
                        </td>
                        <td>{{ $k->vendor_count }}</td>
                        <td><span class="badge {{ $k->status_aktif ? 'ok' : 'bad' }}">{{ $k->status_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <div class="aksi">
                                <form method="POST" action="{{ route('admin.kategori.status', $k->id_kategori) }}"
                                      onsubmit="return confirm('{{ $k->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }} kategori ini?')">
                                    @csrf
                                    <button class="btn btn-kecil {{ $k->status_aktif ? 'btn-bahaya' : '' }}" type="submit">
                                        {{ $k->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection