@extends('layouts.eventku')
@section('judul', 'Cari Vendor - EventKu')

@section('hero')
<div class="hero"><div class="wrap">
    <h1>Temukan vendor untuk acaramu</h1>
    <p>Filter berdasarkan kategori, kota, dan tanggal yang masih tersedia.</p>
</div></div>
@endsection

@section('isi')
@php $k = request('kategori'); @endphp
<form class="filter" method="GET" action="{{ route('vendor.index') }}">
    <div>
        <label>Kategori</label>
        <select name="kategori">
            <option value="">Semua kategori</option>
            @foreach($kategori as $c)
                <option value="{{ $c->id_kategori }}" @selected($k && ($k == $c->id_kategori || strcasecmp($k, $c->nama_kategori) === 0))>{{ $c->nama_kategori }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label>Kota</label>
        <input type="text" name="kota" value="{{ request('kota') }}" placeholder="Contoh: Jember">
    </div>
    <div>
        <label>Tanggal acara</label>
        <input type="date" name="tanggal" value="{{ request('tanggal') }}" min="{{ date('Y-m-d') }}">
    </div>
    <button class="btn" type="submit">Cari</button>
</form>

<div class="sec">
    <h2>{{ count($vendors) }} vendor ditemukan</h2>
    <p class="sub">
        @if(request('tanggal'))Tersedia pada {{ \Carbon\Carbon::parse(request('tanggal'))->translatedFormat('d F Y') }}. @endif
        @if(request()->query()) <a href="{{ route('vendor.index') }}">Reset filter</a> @endif
    </p>

    @if(count($vendors))
    <div class="grid">
        @foreach($vendors as $v)
        <div class="card">
            <div class="row">
                <div class="ava">{{ strtoupper(mb_substr($v->nama_vendor, 0, 1)) }}</div>
                <div>
                    <h3>{{ $v->nama_vendor }}</h3>
                    <div class="meta">{{ $v->kota }}</div>
                </div>
            </div>
            <div style="margin-top:12px"><span class="chip">{{ $v->kategori->nama_kategori ?? '-' }}</span></div>
            <p class="desc">{{ \Illuminate\Support\Str::limit($v->deskripsi ?? 'Belum ada deskripsi.', 90) }}</p>
            <div style="display:flex;gap:8px">
                <a class="btn sm" href="{{ route('vendor.show', $v->id_vendor) }}">Lihat detail</a>
                <a class="btn ghost sm" href="{{ route('kalender.publik', $v->id_vendor) }}">Kalender</a>
            </div>
        </div>
        @endforeach
    </div>
    @else
    <div class="empty">
        <b>Belum ada vendor yang cocok</b>
        Coba ganti kategori, kota, atau tanggal.<br><br>
        <a class="btn ghost sm" href="{{ route('vendor.register') }}">Daftar sebagai vendor</a>
    </div>
    @endif
</div>
@endsection