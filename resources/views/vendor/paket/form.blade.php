@extends('vendor.layout')
@section('judul', $paket->exists ? 'Ubah Paket' : 'Tambah Paket')

@section('isi')
    <h2>{{ $paket->exists ? 'Ubah paket layanan' : 'Tambah paket layanan' }}</h2>
    <p class="sub">Isi nama, harga, dan deskripsi singkat paketmu.</p>

    <div class="card">
        <form method="POST" action="{{ $paket->exists ? route('paket.update', $paket->id_paket) : route('paket.store') }}">
            @csrf
            @if($paket->exists) @method('PUT') @endif

            <label for="nama_paket">Nama paket</label>
            <input type="text" id="nama_paket" name="nama_paket" maxlength="100"
                   value="{{ old('nama_paket', $paket->nama_paket) }}" placeholder="Contoh: Paket Pernikahan 100 Tamu" required>
            @error('nama_paket')<div class="er">{{ $message }}</div>@enderror

            <label for="harga">Harga (Rp)</label>
            <input type="text" id="harga" name="harga" inputmode="numeric"
                   value="{{ old('harga', $paket->harga) }}" placeholder="1500000" required>
            <div class="hint">Cukup ketik angkanya, misalnya 1500000.</div>
            @error('harga')<div class="er">{{ $message }}</div>@enderror

            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" maxlength="1000"
                      placeholder="Apa saja yang termasuk dalam paket ini?">{{ old('deskripsi', $paket->deskripsi) }}</textarea>
            @error('deskripsi')<div class="er">{{ $message }}</div>@enderror

            <input type="hidden" name="status_aktif" value="0">
            <label class="cek">
                <input type="checkbox" name="status_aktif" value="1" {{ old('status_aktif', $paket->status_aktif) ? 'checked' : '' }}>
                Paket aktif (tampil di halaman vendor dan bisa dipesan)
            </label>

            <div class="aksi" style="margin-top:24px">
                <button class="btn" type="submit">{{ $paket->exists ? 'Simpan perubahan' : 'Simpan paket' }}</button>
                <a class="btn ghost" href="{{ route('paket.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection