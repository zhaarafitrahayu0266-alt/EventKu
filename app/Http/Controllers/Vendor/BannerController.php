<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BannerController extends Controller
{
    public function simpan(Request $request)
    {
        $request->validate([
            'banner' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'banner.required' => 'Pilih gambar dulu.',
            'banner.image'    => 'File harus berupa gambar.',
            'banner.mimes'    => 'Format harus jpg atau png.',
            'banner.max'      => 'Ukuran maksimal 2 MB.',
        ]);

        $id = auth('vendor')->id();
        $lama = DB::table('vendor')->where('id_vendor', $id)->value('banner_url');
        $baru = $request->file('banner')->store('banner', 'public');

        DB::table('vendor')->where('id_vendor', $id)->update(['banner_url' => $baru]);

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }

        return back()->with('banner_ok', 'Banner berhasil disimpan.');
    }
}