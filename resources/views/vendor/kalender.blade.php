@extends('vendor.layout')
@section('judul', 'Kalender Ketersediaan')

@section('isi')
<style>
    .cal-nav{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
    .cal{width:100%;border-collapse:separate;border-spacing:5px;table-layout:fixed}
    .cal th{font-size:12px;color:#6b778c;padding-bottom:6px}
    .cal td button{width:100%;height:52px;border:0;border-radius:10px;background:#f5f8fc;color:#14233b;font:700 14px inherit;cursor:pointer}
    .cal td button.tersedia{background:#10b981;color:#fff}
    .cal td button:disabled{background:#eef2f7;color:#b6c0cd;cursor:default}
    .cal-legend{display:flex;gap:16px;margin-top:14px;font-size:12px;color:#6b778c}
    .cal-legend i{display:inline-block;width:11px;height:11px;border-radius:3px;margin-right:5px}
</style>

    <h2>Kalender ketersediaan</h2>
    <p class="sub">Klik tanggal untuk menandai tersedia. Klik lagi untuk menghapus tanda.</p>

    @if($errors->any())<p style="color:#b42318;font-size:13px;margin-bottom:10px">{{ $errors->first() }}</p>@endif

    <div class="card">
        <div class="cal-nav">
            <a class="btn sm" href="{{ route('kalender.index', ['bulan' => $prev]) }}">&laquo;</a>
            <strong>{{ $bulan->copy()->locale('id')->translatedFormat('F Y') }}</strong>
            <a class="btn sm" href="{{ route('kalender.index', ['bulan' => $next]) }}">&raquo;</a>
        </div>
        <table class="cal">
            <tr><th>Sen</th><th>Sel</th><th>Rab</th><th>Kam</th><th>Jum</th><th>Sab</th><th>Min</th></tr>
            @foreach($minggu as $baris)
            <tr>
                @foreach($baris as $sel)
                    <td>
                        @if($sel)
                        <form method="POST" action="{{ route('kalender.toggle') }}">
                            @csrf
                            <input type="hidden" name="tanggal" value="{{ $sel['tanggal'] }}">
                            <button type="submit" class="{{ $sel['tersedia'] ? 'tersedia' : '' }}" @disabled($sel['lewat'])>{{ $sel['hari'] }}</button>
                        </form>
                        @endif
                    </td>
                @endforeach
            </tr>
            @endforeach
        </table>
        <div class="cal-legend">
            <span><i style="background:#10b981"></i>Tersedia</span>
            <span><i style="background:#f5f8fc;border:1px solid #ddd"></i>Belum ditandai</span>
            <span><i style="background:#eef2f7"></i>Sudah lewat</span>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;margin-top:16px">
        <a class="btn" href="{{ url('/vendor/dashboard') }}">Selesai, ke Dashboard →</a>
    </div>
@endsection