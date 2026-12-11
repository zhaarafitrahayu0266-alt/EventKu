@extends('pelanggan.layout')
@section('title', 'Buat Acara')

@push('styles')
<style>
    .form{max-width:560px}
    .f{margin-bottom:16px}
    .f label{display:block;font-size:13px;font-weight:700;margin-bottom:7px}
    .f input{width:100%;height:44px;border:1px solid var(--line);border-radius:10px;padding:0 14px;font:inherit;font-size:13px;color:var(--ink);outline:none}
    .f input:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(43,95,142,.12)}
    .err{font-size:12px;color:var(--danger);margin-top:5px}
</style>
@endpush

@section('content')
    <h1 class="judul">Buat Acara</h1>
    <p class="sub">Isi data dasar acaramu. Vendor ditambahkan setelahnya.</p>

    <form method="POST" action="{{ route('acara.store') }}" class="card form" style="margin-top:18px">
        @csrf
        <div class="f">
            <label for="nama_acara">Nama acara</label>
            <input id="nama_acara" name="nama_acara" value="{{ old('nama_acara') }}" placeholder="Pernikahan Intan & Raka" required>
            @error('nama_acara')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="f">
            <label for="tanggal_acara">Tanggal acara</label>
            <input id="tanggal_acara" type="date" name="tanggal_acara" min="{{ now()->toDateString() }}" value="{{ old('tanggal_acara', request('tanggal')) }}" required>
            @error('tanggal_acara')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="f">
            <label for="lokasi">Lokasi</label>
            <input id="lokasi" name="lokasi" value="{{ old('lokasi') }}" placeholder="Gedung Serbaguna, Gambiran" required>
            @error('lokasi')<div class="err">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-fill">Simpan Acara</button>
    </form>
@endsection