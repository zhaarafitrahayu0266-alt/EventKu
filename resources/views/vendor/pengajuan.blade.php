@extends('vendor.layout')
@section('judul', 'Pengajuan Masuk')

@section('isi')
    <h2>Pengajuan masuk</h2>
    <p class="sub">Terima atau tolak pengajuan dari pelanggan. Pelanggan baru bisa membayar DP setelah semua vendor di pesanannya menerima.</p>

    @if($errors->any())
        <div class="flash err">{{ $errors->first() }}</div>
    @endif

    <div class="tabs">
        <a href="{{ route('pengajuan.index', ['tab' => 'menunggu']) }}" class="{{ $tab === 'menunggu' ? 'on' : '' }}">Menunggu ({{ $jumlah }})</a>
        <a href="{{ route('pengajuan.index', ['tab' => 'diterima']) }}" class="{{ $tab === 'diterima' ? 'on' : '' }}">Diterima</a>
        <a href="{{ route('pengajuan.index', ['tab' => 'ditolak']) }}" class="{{ $tab === 'ditolak' ? 'on' : '' }}">Ditolak</a>
    </div>

    @forelse($pengajuan as $p)
        @php
            $lewat = $tab === 'menunggu' && $p->batas_respon_vendor && now()->gt($p->batas_respon_vendor);
        @endphp
        <div class="card">
            <div class="baris">
                <div>
                    <h3>{{ $p->nama_acara }}</h3>
                    <div class="meta">
                        {{ \Illuminate\Support\Carbon::parse($p->tanggal_acara)->locale('id')->translatedFormat('l, d F Y') }}
                        &middot; {{ $p->lokasi }}
                    </div>
                </div>
                @if($tab === 'menunggu' && $p->batas_respon_vendor)
                    @if($lewat)
                        <span class="chip mati">Batas waktu lewat</span>
                    @else
                        <span class="chip wa">Sisa {{ \Illuminate\Support\Carbon::parse($p->batas_respon_vendor)->locale('id')->diffForHumans(now(), ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2]) }}</span>
                    @endif
                @endif
            </div>

            <div class="items">
                @forelse($item[$p->id_sub_pesanan] ?? [] as $i)
                    <div class="item">
                        <span>{{ $i->nama_paket }} &times; {{ $i->jumlah }}</span>
                        <span>Rp {{ number_format($i->harga_satuan * $i->jumlah, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <div class="item"><span class="meta">Tidak ada rincian paket.</span></div>
                @endforelse
            </div>

            <div class="baris" style="margin-top:12px">
                <span class="harga">Subtotal Rp {{ number_format($p->subtotal, 0, ',', '.') }}</span>
                @if($tab === 'menunggu' && ! $lewat)
                    <div class="aksi">
                        <form method="POST" action="{{ route('pengajuan.tolak', $p->id_sub_pesanan) }}" onsubmit="return confirm('Tolak pengajuan ini?')">
                            @csrf <button class="btn bahaya sm" type="submit">Tolak</button>
                        </form>
                        <form method="POST" action="{{ route('pengajuan.terima', $p->id_sub_pesanan) }}" onsubmit="return confirm('Terima pengajuan ini? Tanggal acara akan dikunci di kalendermu.')">
                            @csrf <button class="btn sm" type="submit">Terima</button>
                        </form>
                    </div>
                @endif

                @if($tab === 'diterima')
                    <form method="POST" action="{{ route('pengajuan.batalkan', $p->id_sub_pesanan) }}" onsubmit="return confirm('Batalkan pesanan ini? DP pelanggan akan dikembalikan penuh.')" style="width:100%;margin-top:8px">
                        @csrf
                        <input type="text" name="alasan" placeholder="Alasan pembatalan (min. 10 karakter)" required minlength="10" maxlength="255">
                        <button class="btn bahaya sm" type="submit" style="margin-top:8px">Batalkan pesanan</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="empty"><b>Belum ada pengajuan</b>Tidak ada pengajuan di tab ini.</div>
    @endforelse
@endsection