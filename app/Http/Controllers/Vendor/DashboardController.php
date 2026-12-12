<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $idVendor = (int) auth('vendor')->id();
        abort_if(! $idVendor, 403, 'Halaman ini hanya untuk vendor.');

        $perStatus = DB::table('sub_pesanan')
            ->where('id_vendor', $idVendor)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $paketAktif = DB::table('paket_layanan')
            ->where('id_vendor', $idVendor)->where('status_aktif', true)->count();

        $foto = DB::table('portofolio_vendor')->where('id_vendor', $idVendor)->count();

        // Pengajuan yang menunggu jawaban, yang paling mendesak dulu
        $menunggu = DB::table('sub_pesanan as s')
            ->join('acara as a', 'a.id_acara', '=', 's.id_acara')
            ->where('s.id_vendor', $idVendor)
            ->where('s.status', 'menunggu')
            ->orderBy('s.batas_respon_vendor')
            ->limit(3)
            ->select('s.id_sub_pesanan', 's.subtotal', 's.batas_respon_vendor', 'a.nama_acara', 'a.tanggal_acara')
            ->get();

        // Acara yang sudah diterima dan belum lewat
        $mendatang = DB::table('sub_pesanan as s')
            ->join('acara as a', 'a.id_acara', '=', 's.id_acara')
            ->where('s.id_vendor', $idVendor)
            ->where('s.status', 'diterima')
            ->whereDate('a.tanggal_acara', '>=', now()->toDateString())
            ->orderBy('a.tanggal_acara')
            ->limit(5)
            ->select('a.nama_acara', 'a.tanggal_acara', 'a.lokasi')
            ->get();

        return view('vendor.dashboard', [
            'jumlahMenunggu' => (int) ($perStatus['menunggu'] ?? 0),
            'jumlahDiterima' => (int) ($perStatus['diterima'] ?? 0),
            'paketAktif' => $paketAktif,
            'foto' => $foto,
            'menunggu' => $menunggu,
            'mendatang' => $mendatang,
        ]);
    }
}