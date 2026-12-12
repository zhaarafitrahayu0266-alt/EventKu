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
            // Jangan tampilkan vendor yang tanggalnya sudah dipesan / diblokir
            $q->whereNotExists(function ($sub) use ($tgl) {
                $sub->selectRaw('1')
                    ->from('kalender_ketersediaan')
                    ->whereColumn('kalender_ketersediaan.id_vendor', 'vendor.id_vendor')
                    ->whereDate('kalender_ketersediaan.tanggal', $tgl)
                    ->whereIn('kalender_ketersediaan.status', ['dipesan', 'libur']);
            });
        }

        if ($request->filled('harga_min') || $request->filled('harga_max')) {
            $min = max(0, (int) $request->query('harga_min', 0));
            $max = (int) $request->query('harga_max', 0);
            if ($max <= 0) {
                $max = PHP_INT_MAX;
            }
            $q->whereHas('paketLayanan', fn ($p) => $p->where('status_aktif', true)->whereBetween('harga', [$min, $max]));
        }        

        $q  ->withMin(['paketLayanan' => fn ($p) => $p->where('status_aktif', true)], 'harga')
            ->withAvg('ulasan', 'rating')
            ->withCount('ulasan');

        if ($request->filled('rating_min')) {
            $q->having('ulasan_avg_rating', '>=', (float) $request->query('rating_min'));
        }

        $vendors = $q->get();

        return view('vendor.index', ['kategoriJasas' => $kategori, 'vendors' => $vendors]);    }

    public function show($id)
    {
        $vendor = Vendor::with([
                'kategori',
                'portofolio',
                'paketLayanan' => fn ($p) => $p->where('status_aktif', true),
            ])
            ->withAvg('ulasan', 'rating')
            ->withCount('ulasan')
            ->where('status_aktif', true)
            ->findOrFail($id);

        $ulasan = $vendor->ulasan()
            ->with('subPesanan.acara.pelanggan')
            ->orderByDesc('tanggal_ulasan')
            ->take(10)
            ->get();

        return view('vendor.show', compact('vendor', 'ulasan'));
    }
}