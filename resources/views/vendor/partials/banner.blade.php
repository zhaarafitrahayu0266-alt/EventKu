<div style="background:#fff;border:1px solid #e3e8ef;border-radius:16px;padding:20px;margin-bottom:16px">
    <h3 style="font-size:16px;font-weight:800;margin-bottom:10px">Banner toko</h3>

    @php $banner = auth('vendor')->user()->banner_url; @endphp
    @if ($banner)
        <img src="{{ asset('storage/'.$banner) }}" alt="Banner" style="width:100%;height:160px;object-fit:cover;border-radius:10px;margin-bottom:10px">
    @endif

    @if (session('banner_ok'))
        <p style="color:#1d5c34;font-size:13px;margin-bottom:8px">{{ session('banner_ok') }}</p>
    @endif
    @error('banner')
        <p style="color:#b42318;font-size:13px;margin-bottom:8px">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('vendor.banner') }}" enctype="multipart/form-data">
        @csrf
        <input type="file" name="banner" accept="image/png,image/jpeg" required style="font-size:13px">
        <button type="submit" class="btn sm">Simpan banner</button>
    </form>
</div>