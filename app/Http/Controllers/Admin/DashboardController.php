<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PesananInduk;
use App\Models\Vendor;

class DashboardController extends Controller
{
    public function index()
    {
        $pengguna = [
            'vendor_aktif'    => Vendor::where('status_aktif', true)->count(),
            'vendor_nonaktif' => Vendor::where('status_aktif', false)->count(),
            'pelanggan'       => Pelanggan::count(),
            'pelanggan_baru'  => Pelanggan::where('tanggal_registrasi', '>=', now()->subDays(30))->count(),
        ];

        // Uang masuk yang sudah terverifikasi gateway (DP dan pelunasan)
        $pemasukan = Pembayaran::where('status_pembayaran', 'berhasil')
            ->whereIn('jenis_pembayaran', ['dp', 'pelunasan'])
            ->selectRaw('jenis_pembayaran, COUNT(*) as jumlah, SUM(nominal) as total')
            ->groupBy('jenis_pembayaran')
            ->get()
            ->keyBy('jenis_pembayaran');

        $totalMasuk = (float) $pemasukan->sum('total');

        // Refund yang masih menunggu dikembalikan admin
        $refundPending = Pembayaran::where('jenis_pembayaran', 'refund')
            ->where('status_pembayaran', 'pending')
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(nominal), 0) as total')
            ->first();

        $pesananPerStatus = PesananInduk::selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $terbaru = Pembayaran::with('pesananInduk.acara.pelanggan')
            ->orderByDesc('id_pembayaran')
            ->take(8)
            ->get();

        return view('Admin.Dashboard.index', compact(
            'pengguna', 'pemasukan', 'totalMasuk', 'refundPending', 'pesananPerStatus', 'terbaru'
        ));
    }
}