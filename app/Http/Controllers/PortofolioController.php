<?php

namespace App\Http\Controllers;

use App\Http\Requests\PortofolioRequest;
use App\Models\PortofolioVendor;
use App\Models\Vendor;
use Illuminate\Support\Facades\Storage;

class PortofolioController extends Controller
{
    private const BATAS = 12;

    /**
     * Mencari id_vendor milik akun yang sedang login.
     * Vendor dicocokkan dengan akun lewat email yang sama.
     */
    private function idVendor(): int
    {
        $user = auth()->user();
        abort_unless($user && strtolower($user->role ?? '') === 'vendor', 403, 'Halaman ini hanya untuk vendor.');

        $id = Vendor::where('email', $user->email)->value('id_vendor');
        abort_if(! $id, 403, 'Data vendor untuk akun ini belum ditemukan.');

        return (int) $id;
    }

    public function index()
    {
        $foto = PortofolioVendor::where('id_vendor', $this->idVendor())
            ->orderByDesc('id_portofolio')
            ->get();

        return view('portofolio.index', ['foto' => $foto, 'batas' => self::BATAS]);
    }

    public function store(PortofolioRequest $request)
    {
        $id = $this->idVendor();
        $files = $request->file('foto');
        $ada = PortofolioVendor::where('id_vendor', $id)->count();

        if ($ada + count($files) > self::BATAS) {
            return back()->with('error', 'Maksimal ' . self::BATAS . ' foto. Saat ini sudah ada ' . $ada . ' foto.');
        }

        foreach ($files as $file) {
            PortofolioVendor::create([
                'id_vendor' => $id,
                'url_foto' => $file->store("portofolio/vendor-{$id}", 'public'),
                'keterangan' => $request->validated('keterangan'),
            ]);
        }

        return back()->with('status', count($files) . ' foto portofolio berhasil diunggah.');
    }

    public function destroy(PortofolioVendor $portofolio)
    {
        // Foto milik vendor lain dianggap tidak ada
        abort_unless((int) $portofolio->id_vendor === $this->idVendor(), 404);

        Storage::disk('public')->delete($portofolio->url_foto);
        $portofolio->delete();

        return back()->with('status', 'Foto dihapus.');
    }
}