@extends('layouts.eventku')
@section('judul', 'Ketersediaan ' . $vendor->nama_vendor . ' - EventKu')

@section('isi')
<div class="sec" style="max-width:720px;margin:0 auto">
    <a href="{{ route('vendor.show', $vendor->getKey()) }}">&laquo; Kembali ke profil vendor</a>
    <h2 style="margin-top:14px">Ketersediaan {{ $vendor->nama_vendor }}</h2>
    <p class="sub">Tanggal hijau berarti vendor tersedia.</p>

    <div class="panel">
        <div class="cal-nav">
            <a class="btn ghost sm" href="{{ route('kalender.publik', ['id' => $vendor->getKey(), 'bulan' => $prev]) }}">&laquo;</a>
            <strong>{{ $bulan->translatedFormat('F Y') }}</strong>
            <a class="btn ghost sm" href="{{ route('kalender.publik', ['id' => $vendor->getKey(), 'bulan' => $next]) }}">&raquo;</a>
        </div>
        <table class="cal">
            <tr><th>Sen</th><th>Sel</th><th>Rab</th><th>Kam</th><th>Jum</th><th>Sab</th><th>Min</th></tr>
            @foreach($minggu as $baris)
            <tr>
                @foreach($baris as $sel)
                    @if($sel)
                    <td class="{{ $sel['lewat'] ? 'lewat' : ($sel['tersedia'] ? 'tersedia' : '') }}">{{ $sel['hari'] }}</td>
                    @else
                    <td class="kosong"></td>
                    @endif
                @endforeach
            </tr>
            @endforeach
        </table>
        <div class="legend">
            <span><i style="background:#10b981"></i>Tersedia</span>
            <span><i style="background:#f5f8fc;border:1px solid #ddd"></i>Belum tersedia</span>
            <span><i style="background:#eef2f7"></i>Sudah lewat</span>
        </div>
    </div>
</div>
@endsection