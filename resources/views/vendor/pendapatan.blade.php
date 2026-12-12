@extends('vendor.layout')
@section('judul', 'Pendapatan')

@section('isi')
    <h2>Pendapatan &amp; pencairan</h2>
    <p class="sub">Pendapatan dari pesanan yang sudah selesai. Pencairan diproses admin lewat transfer ke rekeningmu.</p>

    @if($errors->any())
        <div class="flash err">{{ $errors->first() }}</div>
    @endif

    <div class="stat-grid">
        <div class="stat">
            <div class="angka" style="font-size:22px">Rp {{ number_format($total, 0, ',', '.') }}</div>
            <div class="label">Total pendapatan</div>
        </div>
        <div class="stat">
            <div class="angka" style="font-size:22px">Rp {{ number_format($diajukan, 0, ',', '.') }}</div>
            <div class="label">Sudah diajukan</div>
        </div>
        <div class="stat penting">
            <div class="angka" style="font-size:22px">Rp {{ number_format($saldo, 0, ',', '.') }}</div>
            <div class="label">Saldo bisa dicairkan</div>
        </div>
    </div>

    <div class="card">
        <h3>Data rekening</h3>
        <form method="POST" action="{{ route('pendapatan.rekening') }}">
            @csrf
            <label for="nama_bank">Nama bank</label>
            <input type="text" id="nama_bank" name="nama_bank" value="{{ old('nama_bank', $vendor->nama_bank) }}" placeholder="Contoh: BCA">
            <label for="no_rekening">Nomor rekening</label>
            <input type="text" id="no_rekening" name="no_rekening" inputmode="numeric" value="{{ old('no_rekening', $vendor->no_rekening) }}">
            <label for="atas_nama_rekening">Atas nama</label>
            <input type="text" id="atas_nama_rekening" name="atas_nama_rekening" value="{{ old('atas_nama_rekening', $vendor->atas_nama_rekening) }}">
            <div style="margin-top:16px"><button class="btn sm" type="submit">Simpan rekening</button></div>
        </form>
    </div>

    <div class="card">
        <h3>Ajukan pencairan</h3>
        @if(! $rekeningLengkap)
            <p class="meta">Lengkapi data rekening di atas dulu untuk bisa mengajukan pencairan.</p>
        @elseif($adaMenunggu)
            <p class="meta">Masih ada pengajuan yang menunggu diproses. Tunggu sampai selesai sebelum mengajukan lagi.</p>
        @elseif($saldo < $minimal)
            <p class="meta">Saldo belum mencapai minimal pencairan Rp {{ number_format($minimal, 0, ',', '.') }}.</p>
        @else
            <form method="POST" action="{{ route('pendapatan.ajukan') }}" onsubmit="return confirm('Ajukan pencairan dana?')">
                @csrf
                <label for="nominal">Nominal (Rp)</label>
                <input type="text" id="nominal" name="nominal" inputmode="numeric" value="{{ old('nominal') }}" placeholder="Maksimal {{ number_format($saldo, 0, ',', '.') }}">
                <div class="hint">Minimal Rp {{ number_format($minimal, 0, ',', '.') }}. Transfer ke {{ $vendor->nama_bank }} {{ $vendor->no_rekening }} a.n. {{ $vendor->atas_nama_rekening }}.</div>
                <div style="margin-top:16px"><button class="btn sm" type="submit">Ajukan pencairan</button></div>
            </form>
        @endif
    </div>

    <div class="card">
        <h3 style="margin-bottom:10px">Riwayat pencairan</h3>
        @forelse($riwayat as $r)
            <div class="item">
                <div>
                    <b>Rp {{ number_format($r->nominal_diajukan, 0, ',', '.') }}</b>
                    <div class="meta">{{ \Illuminate\Support\Carbon::parse($r->tanggal_pengajuan)->locale('id')->translatedFormat('d F Y, H:i') }}</div>
                    @if($r->status === 'ditolak' && $r->alasan_penolakan)
                        <div class="meta">Alasan: {{ $r->alasan_penolakan }}</div>
                    @endif
                    @if($r->bukti_transfer_url)
                        <div class="meta"><a href="{{ asset('storage/' . ltrim($r->bukti_transfer_url, '/')) }}" target="_blank">Lihat bukti transfer</a></div>
                    @endif
                </div>
                <span class="chip {{ $r->status === 'menunggu' ? 'wa' : ($r->status === 'ditolak' ? 'mati' : '') }}">{{ ucfirst($r->status) }}</span>
            </div>
        @empty
            <div class="meta">Belum ada pengajuan pencairan.</div>
        @endforelse
    </div>

    <div class="card">
        <h3 style="margin-bottom:10px">Sumber pendapatan terbaru</h3>
        @forelse($sumber as $s)
            <div class="item">
                <div>
                    <b>{{ $s->nama_acara ?? 'Acara' }}</b>
                    @if($s->tanggal_acara)
                        <div class="meta">{{ \Illuminate\Support\Carbon::parse($s->tanggal_acara)->locale('id')->translatedFormat('d F Y') }}</div>
                    @endif
                </div>
                <span class="harga" style="font-size:15px">Rp {{ number_format($s->subtotal, 0, ',', '.') }}</span>
            </div>
        @empty
            <div class="meta">Belum ada pesanan selesai.</div>
        @endforelse
    </div>
@endsection