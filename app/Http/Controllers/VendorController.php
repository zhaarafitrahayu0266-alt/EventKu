<?php

namespace App\Http\Controllers;

use App\Models\KategoriJasa;
use App\Models\Vendor;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $kategori = KategoriJasa::where('status_aktif', true)->get();

        $q = Vendor::with('kategori')->where('status_aktif', true);

        if ($request->filled('kategori')) {
            $k = $request->query('kategori');
            if (is_numeric($k)) {
                $q->where('id_kategori', $k);
            } else {
                $q->whereHas('kategori', fn ($w) => $w->where('nama_kategori', 'like', '%' . $k . '%'));
            }
        }

        if ($request->filled('kota')) {
            $q->where('kota', 'like', '%' . $request->query('kota') . '%');
        }

        if ($request->filled('tanggal')) {
            $tgl = $request->query('tanggal');
            $q->whereExists(function ($sub) use ($tgl) {
                $sub->selectRaw('1')
                    ->from('ketersediaan_vendor')
                    ->whereColumn('ketersediaan_vendor.id_vendor', 'vendor.id_vendor')
                    ->whereDate('ketersediaan_vendor.tanggal', $tgl)
                    ->where('ketersediaan_vendor.status', 'tersedia');
            });
        }

        $vendors = $q->withMin(['paketLayanan' => fn ($p) => $p->where('status_aktif', true)], 'harga')->get();

        return view('vendor.index', ['kategoriJasas' => $kategori, 'vendors' => $vendors]);    }

    public function show($id)
    {
        $vendor = Vendor::with(['kategori', 'paketLayanan' => fn ($p) => $p->where('status_aktif', true)])
            ->where('status_aktif', true)
            ->findOrFail($id);

        return view('vendor.show', compact('vendor'));
    }
}