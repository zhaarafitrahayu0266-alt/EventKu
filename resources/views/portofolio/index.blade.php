<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portofolio · EventKu</title>
    <style>
        :root{--bg:#eef2f8;--card:#fff;--tx:#14213d;--mut:#66758c;--pri:#2f6699;--pri2:#1f4a75;--acc:#e6eff8;--ln:#e3e8ef;--ok:#dff3e6;--okt:#1d6b3a;--er:#fbdcdc;--ert:#9b2c2c}
        *{box-sizing:border-box}
        body{margin:0;background:var(--bg);color:var(--tx);font-family:Inter,"Segoe UI",system-ui,sans-serif;font-size:14px}
        .wrap{max-width:1000px;margin:24px auto;padding:0 20px}
        .card{background:var(--card);border:1px solid var(--ln);border-radius:16px;padding:22px;margin-bottom:18px}
        .head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
        h1,h2{margin:0}h1{font-size:20px}h2{font-size:16px}
        .btn{display:inline-block;border:0;background:var(--pri2);color:#fff;padding:9px 16px;border-radius:10px;font:inherit;font-weight:700;cursor:pointer}
        .btn.d{background:none;color:var(--ert);border:1.5px solid var(--ert);padding:6px 12px;font-size:12px}
        .tg{font-size:11px;padding:3px 10px;border-radius:99px;font-weight:700;background:var(--acc);color:var(--pri)}
        label{display:block;font-weight:700;margin:14px 0 6px;font-size:12px}
        input[type=text]{width:100%;border:1.5px solid var(--ln);border-radius:10px;padding:11px;font:inherit}
        input[type=file]{width:100%;border:1.5px dashed var(--pri);border-radius:10px;padding:14px;background:var(--acc);font:inherit}
        .er{color:var(--ert);font-size:12px;margin-top:4px}
        .al{padding:11px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}
        .al.ok{background:var(--ok);color:var(--okt)}.al.err{background:var(--er);color:var(--ert)}
        .mut{color:var(--mut)}
        .gal{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px}
        .ph{border:1px solid var(--ln);border-radius:14px;overflow:hidden}
        .ph img{width:100%;height:150px;object-fit:cover;display:block;background:var(--acc)}
        .ph .b{padding:10px}.ph .b p{margin:0 0 8px;min-height:18px}
    </style>
</head>
<body>
<div class="wrap">
    @if (session('status')) <div class="al ok">{{ session('status') }}</div> @endif
    @if (session('error')) <div class="al err">{{ session('error') }}</div> @endif

    <div class="card">
        <div class="head">
            <h1>Foto Portofolio</h1>
            <span class="tg">{{ $foto->count() }} dari {{ $batas }} foto</span>
        </div>
        <form method="POST" action="{{ route('portofolio.store') }}" enctype="multipart/form-data">
            @csrf
            <label>Pilih foto (JPG, PNG, WEBP, maks. 2 MB per foto, boleh beberapa)</label>
            <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple>
            @error('foto') <div class="er">{{ $message }}</div> @enderror
            @foreach ($errors->get('foto.*') as $pesan) <div class="er">{{ $pesan[0] }}</div> @endforeach

            <label>Keterangan (opsional)</label>
            <input type="text" name="keterangan" value="{{ old('keterangan') }}" placeholder="Contoh: Dekorasi pernikahan, Jember 2026">
            @error('keterangan') <div class="er">{{ $message }}</div> @enderror

            <button class="btn" type="submit" style="margin-top:16px">Unggah foto</button>
        </form>
    </div>

    <div class="card">
        <div class="head"><h2>Galeri</h2></div>
        @if ($foto->isEmpty())
            <p class="mut">Belum ada foto portofolio.</p>
        @else
            <div class="gal">
                @foreach ($foto as $f)
                    <div class="ph">
                        <img src="{{ asset('storage/' . $f->url_foto) }}" alt="{{ $f->keterangan ?? 'Portofolio' }}">
                        <div class="b">
                            <p class="mut">{{ $f->keterangan }}</p>
                            <form method="POST" action="{{ route('portofolio.destroy', $f) }}" onsubmit="return confirm('Hapus foto ini?')">
                                @csrf @method('DELETE')
                                <button class="btn d" type="submit">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
</body>
</html>