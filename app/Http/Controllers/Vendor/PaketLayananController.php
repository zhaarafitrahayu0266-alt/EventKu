<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaketLayananRequest;
use App\Models\PaketLayanan;

class PaketLayananController extends Controller
{
    public function index()
    {
        $paket = PaketLayanan::where('id_vendor', $this->idVendor())
            ->withCount('item')
            ->orderByDesc('id_paket')
            ->get();

        return view('vendor.paket.index', compact('paket'));
    }

    public function create()
    {
        return view('vendor.paket.form', [
            'paket' => new PaketLayanan(['status_aktif' => true]),
        ]);
    }

    public function store(PaketLayananRequest $request)
    {
        PaketLayanan::create($request->dataPaket() + ['id_vendor' => $this->idVendor()]);

        return redirect()->route('paket.index')->with('sukses', 'Paket layanan berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        return view('vendor.paket.form', ['paket' => $this->milikSaya($id)]);
    }

    public function update(PaketLayananRequest $request, int $id)
    {
        $this->milikSaya($id)->update($request->dataPaket());

        return redirect()->route('paket.index')->with('sukses', 'Paket layanan berhasil diubah.');
    }

    public function destroy(int $id)
    {
        $paket = $this->milikSaya($id);

        // Paket yang pernah masuk pesanan tidak boleh dihapus (riwayat pesanan memakainya).
        if ($paket->item()->exists()) {
            $paket->update(['status_aktif' => false]);

            return redirect()->route('paket.index')
                ->with('sukses', 'Paket ini sudah pernah dipesan, jadi tidak dihapus tetapi dinonaktifkan. Pelanggan tidak bisa memesannya lagi.');
        }

        $paket->delete();

        return redirect()->route('paket.index')->with('sukses', 'Paket layanan dihapus.');
    }

    /** Paket vendor lain dianggap tidak ada (404). */
    private function milikSaya(int $id): PaketLayanan
    {
        return PaketLayanan::where('id_vendor', $this->idVendor())->findOrFail($id);
    }

    private function idVendor(): int
    {
        $id = auth('vendor')->id();
        abort_if(! $id, 403, 'Halaman ini hanya untuk vendor.');

        return (int) $id;
    }
}