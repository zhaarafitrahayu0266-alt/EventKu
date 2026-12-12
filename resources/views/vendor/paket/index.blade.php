@extends('vendor.layout')
@section('judul', 'Paket Layanan')

@section('isi')
    <div class="baris" style="margin-bottom:6px">
        <h2>Paket layanan</h2>
        <a class="btn" href="{{ route('paket.create') }}">+ Tambah paket</a>
    </div>
    <p class="sub">Paket yang aktif tampil di halaman vendormu dan bisa dipesan pelanggan.</p>

    @forelse($paket as $p)
        <div class="card">
            <div class="baris">
                <div>
                    <h3>{{ $p->nama_paket }}</h3>
                    @if($p->deskripsi)<div class="meta">{{ \Illuminate\Support\Str::limit($p->deskripsi, 140) }}</div>@endif
                    @if($p->item_count > 0)<div class="meta">Sudah masuk {{ $p->item_count }} pesanan</div>@endif
                </div>
                <span class="chip {{ $p->status_aktif ? '' : 'mati' }}">{{ $p->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
            </div>

            <div class="baris" style="margin-top:12px">
                <span class="harga">Rp {{ number_format($p->harga, 0, ',', '.') }}</span>
                <div class="aksi">
                    <a class="btn ghost sm" href="{{ route('paket.edit', $p->id_paket) }}">Ubah</a>
                    <form method="POST" action="{{ route('paket.destroy', $p->id_paket) }}"
                          onsubmit="return confirm('{{ $p->item_count > 0 ? 'Paket ini sudah pernah dipesan, jadi akan dinonaktifkan (tidak dihapus). Lanjutkan?' : 'Hapus paket ini? Tindakan ini tidak bisa dibatalkan.' }}')">
                        @csrf @method('DELETE')
                        <button class="btn bahaya sm" type="submit">{{ $p->item_count > 0 ? 'Nonaktifkan' : 'Hapus' }}</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="empty">
            <b>Belum ada paket layanan</b>
            Tambahkan paket pertamamu supaya pelanggan bisa memesan.
        </div>
    @endforelse
@endsection