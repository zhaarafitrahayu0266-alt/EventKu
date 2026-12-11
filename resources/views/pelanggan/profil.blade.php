<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Saya — EventKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{
            --brand:#2b5f8e; --brand-dark:#1f4b78; --ink:#14233b; --muted:#6b7a90;
            --line:#e3e8ef; --soft:#e6edf6; --bg:#f6f8fb; --danger:#d64545;
        }
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--ink);background:#fff;min-height:100vh;display:flex;flex-direction:column}
        a{color:inherit;text-decoration:none}
        .wrap{max-width:1120px;margin:0 auto;padding:0 24px}
        .sempit{max-width:720px}

        /* Navbar */
        .nav{position:sticky;top:0;z-index:20;background:#fff;border-bottom:1px solid var(--line)}
        .nav .wrap{display:flex;align-items:center;justify-content:space-between;height:64px;gap:16px}
        .logo{font-weight:800;font-size:19px;color:var(--brand-dark)}
        .menu{display:flex;gap:28px;font-size:13px;font-weight:600;color:var(--brand)}
        .menu a:hover{color:var(--brand-dark)}
        .aksi{display:flex;align-items:center;gap:10px;font-size:13px;font-weight:700}
        .aksi form{display:inline}
        .sapa{color:var(--muted);font-weight:600}
        .btn{display:inline-flex;align-items:center;justify-content:center;height:38px;padding:0 20px;border-radius:9px;border:2px solid var(--brand-dark);font:inherit;font-size:13px;font-weight:700;cursor:pointer}
        .btn-outline{background:#fff;color:var(--brand-dark)}
        .btn-fill{background:var(--brand-dark);color:#fff}
        .btn-fill:hover{background:#183d62}

        /* Konten */
        main{flex:1;padding:32px 0 48px}
        h1{font-size:26px;font-weight:800;letter-spacing:-.3px}
        .ket{font-size:13px;color:var(--muted);margin:6px 0 24px}
        .ok{background:#dcf1e3;color:#1d5c34;font-size:13px;font-weight:600;padding:10px 14px;border-radius:10px;margin-bottom:20px}
        .kartu{background:#fff;border:1px solid var(--line);border-radius:14px;padding:22px;margin-bottom:20px}
        .kartu-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:4px}
        .kartu h2{font-size:16px;font-weight:800}
        .sub{font-size:12.5px;color:var(--muted);margin-bottom:18px;line-height:1.6}
        .badge{display:inline-block;font-size:11px;font-weight:700;padding:4px 10px;border-radius:20px;white-space:nowrap}
        .b-ok{background:#dcf1e3;color:#1d5c34}
        .b-belum{background:#fff1d6;color:#8a5a00}
        .b-menunggu{background:var(--soft);color:var(--brand-dark)}
        .b-tolak{background:#fdecec;color:#a12727}

        .field{margin-bottom:16px}
        .field label.judul{display:block;font-size:13px;font-weight:700;margin-bottom:8px}
        .field input[type=text],.field input[type=email],.field input[type=url],.field input[type=file],.field textarea{
            width:100%;border:1px solid var(--line);border-radius:10px;padding:12px 14px;font:inherit;font-size:13px;color:var(--ink);background:#fff;outline:none}
        .field textarea{resize:vertical;min-height:84px}
        .field input:focus,.field textarea:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(43,95,142,.12)}
        .field input[readonly]{background:var(--bg);color:var(--muted)}
        .hint{font-size:12px;color:var(--muted);margin-top:6px}
        .error{font-size:12px;color:var(--danger);margin-top:6px}
        .cek{display:flex;gap:10px;align-items:flex-start;font-size:12.5px;line-height:1.6;color:#4a566b;margin-bottom:6px}
        .cek input{margin-top:3px;accent-color:var(--brand-dark)}
        .aksi-form{margin-top:18px}

        /* Footer */
        footer{border-top:1px solid var(--line);padding:28px 0;font-size:12.5px;color:var(--muted)}
        footer .wrap{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap}

        @media(max-width:900px){ .menu{display:none} }
    </style>
</head>
<body>

@php
    [$labelStatus, $kelasStatus] = [
        'belum' => ['Belum lengkap', 'b-belum'],
        'menunggu' => ['Menunggu verifikasi', 'b-menunggu'],
        'terverifikasi' => ['Lengkap', 'b-ok'],
        'ditolak' => ['Ditolak, silakan perbaiki', 'b-tolak'],
    ][$pelanggan->status_verifikasi] ?? ['Belum lengkap', 'b-belum'];
@endphp

<header class="nav">
    <div class="wrap">
        <a href="{{ route('beranda') }}" class="logo">EventKu</a>
        <nav class="menu">
            <a href="{{ route('vendor.index') }}">Cari Vendor</a>
            <a href="{{ route('beranda') }}#kategori">Kategori</a>
            <a href="{{ route('beranda') }}#cara-kerja">Cara Kerja</a>
        </nav>
        <div class="aksi">
            <span class="sapa">Halo, {{ \Illuminate\Support\Str::words($pelanggan->nama, 1, '') }}</span>
            <form method="POST" action="{{ route('keluar') }}">
                @csrf
                <button type="submit" class="btn btn-outline">Keluar</button>
            </form>
        </div>
    </div>
</header>

<main>
    <div class="wrap sempit">
        @if(session('sukses')) <p class="ok">{{ session('sukses') }}</p> @endif

        <h1>Profil Saya</h1>
        <p class="ket">Kelola data akun dan lengkapi data diri sebelum membayar DP.</p>

        {{-- Kartu 1: data akun --}}
        <form class="kartu" method="POST" action="{{ route('pelanggan.profil.akun') }}">
            @csrf
            @method('PUT')
            <div class="kartu-head"><h2>Data akun</h2></div>
            <p class="sub">Nama dan nomor WhatsApp yang bisa dihubungi vendor.</p>

            <div class="field">
                <label class="judul" for="nama">Nama lengkap</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $pelanggan->nama) }}">
                @error('nama')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="field">
                <label class="judul" for="email">Email</label>
                <input type="email" id="email" value="{{ $pelanggan->email }}" readonly>
                <div class="hint">Email tidak bisa diubah.</div>
            </div>

            <div class="field">
                <label class="judul" for="no_telp">No. WhatsApp</label>
                <input type="text" id="no_telp" name="no_telp" value="{{ old('no_telp', $pelanggan->no_telp) }}" placeholder="08xxxxxxxxxx">
                @error('no_telp')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="aksi-form"><button type="submit" class="btn btn-fill">Simpan data akun</button></div>
        </form>

        {{-- Kartu 2: data diri --}}
        <form class="kartu" method="POST" action="{{ route('pelanggan.profil.data-diri') }}" enctype="multipart/form-data">
            @csrf
            <div class="kartu-head">
                <h2>Data diri</h2>
                <span class="badge {{ $kelasStatus }}">{{ $labelStatus }}</span>
            </div>
            <p class="sub">Wajib diisi sebelum membayar DP.</p>

            <div class="field">
                <label class="judul" for="alamat">Alamat</label>
                <textarea id="alamat" name="alamat" placeholder="Alamat lengkap">{{ old('alamat', $pelanggan->alamat) }}</textarea>
                @error('alamat')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="field">
                <label class="judul" for="foto_ktp">Foto KTP</label>
                <input type="file" id="foto_ktp" name="foto_ktp" accept="image/png,image/jpeg">
                <div class="hint">
                    @if($pelanggan->foto_ktp_url)
                        KTP sudah diunggah. Pilih file baru hanya kalau mau menggantinya.
                    @else
                        Format JPG atau PNG, maksimal 2 MB.
                    @endif
                </div>
                @error('foto_ktp')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="field">
                <label class="judul" for="link_medsos">Link sosial media</label>
                <input type="url" id="link_medsos" name="link_medsos" value="{{ old('link_medsos', $pelanggan->link_medsos) }}" placeholder="https://instagram.com/namakamu">
                @error('link_medsos')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="field">
                <label class="cek">
                    <input type="checkbox" name="setuju_disclaimer" value="1" @checked(old('setuju_disclaimer', $pelanggan->setuju_disclaimer))>
                    <span>
                        Saya memahami bahwa jika saya membatalkan pesanan, hanya 30% dari nominal DP yang dikembalikan dan sisanya hangus. Jika vendor yang membatalkan, DP dikembalikan penuh.
                    </span>
                </label>
                @if($pelanggan->tanggal_setuju_disclaimer)
                    <div class="hint">Disetujui pada {{ $pelanggan->tanggal_setuju_disclaimer->format('d/m/Y') }}.</div>
                @endif
                @error('setuju_disclaimer')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="aksi-form"><button type="submit" class="btn btn-fill">Simpan data diri</button></div>
        </form>
    </div>
</main>

<footer>
    <div class="wrap">
        <div>
            <strong style="color:var(--brand-dark)">EventKu</strong><br>
            Platform pemesanan jasa acara multi-vendor.
        </div>
        <div>&copy; {{ date('Y') }} EventKu</div>
    </div>
</footer>

</body>
</html>