<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UlasanVendorController extends Controller
{
    public function index(Request $request)
    {
        // Vendor yang sedang login (guard 'vendor'), sama seperti fitur vendor lainnya
        $idVendor = auth('vendor')->user()->getKey();
        $filter = (int) $request->query('rating');   // 0 = semua, 1 sampai 5

        // Hanya ulasan dari pesanan milik vendor ini
        $dasar = DB::table('ulasan as u')
            ->join('sub_pesanan as s', 's.id_sub_pesanan', '=', 'u.id_sub_pesanan')
            ->join('acara as a', 'a.id_acara', '=', 's.id_acara')
            ->leftJoin('pelanggan as p', 'p.id_pelanggan', '=', 'a.id_pelanggan')
            ->where('s.id_vendor', $idVendor);

        $ringkasan = (clone $dasar)
            ->selectRaw('COUNT(*) as jumlah, AVG(u.rating) as rata')
            ->first();

        $sebaran = (clone $dasar)
            ->selectRaw('u.rating, COUNT(*) as n')
            ->groupBy('u.rating')
            ->pluck('n', 'rating');

        $ulasan = (clone $dasar)
            ->when($filter >= 1 && $filter <= 5, fn ($q) => $q->where('u.rating', $filter))
            ->orderByDesc('u.tanggal_ulasan')
            ->select('u.*', 'a.nama_acara', 'a.tanggal_acara', 'p.nama as nama_pelanggan')
            ->paginate(10)
            ->withQueryString();

        return view('vendor.ulasan', compact('ulasan', 'ringkasan', 'sebaran', 'filter'));
    }
}