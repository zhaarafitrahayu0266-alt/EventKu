@extends('layouts.eventku')
@section('judul', 'Kalender Ketersediaan - EventKu')

@section('isi')
<div class="sec" style="max-width:720px;margin:0 auto">
    <h2>Kalender ketersediaan</h2>
    <p class="sub">Klik tanggal untuk menandai tersedia. Klik lagi untuk menghapus tanda.</p>

    @if($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif

    <div class="panel">
        <div class="cal-nav">
            <a class="btn ghost sm" href="{{ route('kalender.index', ['bulan' => $prev]) }}">&laquo;</a>
            <strong>{{ $bulan->translatedFormat('F Y') }}</strong>
            <a class="btn ghost sm" href="{{ route('kalender.index', ['bulan' => $next]) }}">&raquo;</a>
        </div>
        <table class="cal">
            <tr><th>Sen</th><th>Sel</th><th>Rab</th><th>Kam</th><th>Jum</th><th>Sab</th><th>Min</th></tr>
            @foreach($minggu as $baris)
            <tr>
                @foreach($baris as $sel)
                    @if($sel)
                    <td>
                        <form method="POST" action="{{ route('kalender.toggle') }}">
                            @csrf
                            <input type="hidden" name="tanggal" value="{{ $sel['tanggal'] }}">
                            <button type="submit" class="{{ $sel['tersedia'] ? 'tersedia' : '' }}" @disabled($sel['lewat'])>{{ $sel['hari'] }}</button>
                        </form>
                    </td>
                    @else
                    <td class="kosong"></td>
                    @endif
                @endforeach
            </tr>
            @endforeach
        </table>
        <div class="legend">
            <span><i style="background:#10b981"></i>Tersedia</span>
            <span><i style="background:#f5f8fc;border:1px solid #ddd"></i>Belum ditandai</span>
            <span><i style="background:#eef2f7"></i>Sudah lewat</span>
        </div>
    </div>
</div>
@endsection