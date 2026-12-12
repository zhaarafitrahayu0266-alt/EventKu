@extends('vendor.layout')
@section('judul', 'Portofolio')

@section('isi')
<style>
    .po-label{display:block;font-weight:700;font-size:12px;margin:14px 0 6px}
    .po-input{width:100%;border:1.5px solid #e3e8ef;border-radius:10px;padding:11px;font:inherit}
    .po-file{width:100%;border:1.5px dashed #2f6699;border-radius:10px;padding:14px;background:#e6eff8;font:inherit}
    .po-er{color:#9b2c2c;font-size:12px;margin-top:4px}
    .po-al{padding:11px 14px;border-radius:10px;margin-bottom:14px;font-weight:600;font-size:13px}
    .po-gal{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px}
    .po-foto{border:1px solid #e3e8ef;border-radius:14px;overflow:hidden}
    .po-foto img{width:100%;height:150px;object-fit:cover;display:block}
    .po-hapus{background:none;border:1.5px solid #9b2c2c;color:#9b2c2c;border-radius:10px;padding:6px 12px;font-weight:700;font-size:12px;cursor:pointer}
</style>

    <h2>Foto portofolio</h2>
    <p class="sub">{{ $foto->count() }} dari {{ $batas }} foto</p>

    @if (session('status')) <div class="po-al" style="background:#dff3e6;color:#1d6b3a">{{ session('status') }}</div> @endif
    @if (session('error')) <div class="po-al" style="background:#fbdcdc;color:#9b2c2c">{{ session('error') }}</div> @endif

    <div class="card">
        <form method="POST" action="{{ route('portofolio.store') }}" enctype="multipart/form-data">
            @csrf
            <label class="po-label">Pilih foto (JPG, PNG, WEBP, maks. 2 MB per foto, boleh beberapa)</label>
            <input class="po-file" type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple>
            @error('foto') <div class="po-er">{{ $message }}</div> @enderror
            @foreach ($errors->get('foto.*') as $pesan) <div class="po-er">{{ $pesan[0] }}</div> @endforeach

            <label class="po-label">Keterangan (opsional)</label>
            <input class="po-input" type="text" name="keterangan" value="{{ old('keterangan') }}" placeholder="Contoh: Dekorasi pernikahan, Jember 2026">
            @error('keterangan') <div class="po-er">{{ $message }}</div> @enderror

            <button class="btn sm" type="submit" style="margin-top:16px">Unggah foto</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-bottom:12px">Galeri</h3>
        @if ($foto->isEmpty())
            <p class="sub">Belum ada foto portofolio.</p>
        @else
            <div class="po-gal">
                @foreach ($foto as $f)
                    <div class="po-foto">
                        <img src="{{ asset('storage/' . $f->url_foto) }}" alt="{{ $f->keterangan ?? 'Portofolio' }}">
                        <div style="padding:10px">
                            <p class="sub" style="margin:0 0 8px">{{ $f->keterangan }}</p>
                            <form method="POST" action="{{ route('portofolio.destroy', $f) }}" onsubmit="return confirm('Hapus foto ini?')">
                                @csrf @method('DELETE')
                                <button class="po-hapus" type="submit">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div style="display:flex;justify-content:flex-end;margin-top:16px">
        <a class="btn" href="{{ url('/vendor/dashboard') }}">Selesai, ke Dashboard →</a>
    </div>
@endsection