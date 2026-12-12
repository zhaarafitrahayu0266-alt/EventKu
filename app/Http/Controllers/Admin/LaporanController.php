<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KomisiPlatform;
use App\Models\TransaksiEscrow;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    /** Laporan pendapatan platform (komisi) per periode */
    public function pendapatan(Request $request)
    {
        // Default: awal bulan ini sampai hari ini. Input yang bukan tanggal valid diabaikan.
        $dari = $this->tanggal($request->query('dari')) ?? now()->startOfMonth();
        $sampai = $this->tanggal($request->query('sampai')) ?? now();
        if ($sampai->lt($dari)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        // Escrow yang dikembalikan ke pelanggan bukan pendapatan platform
        $dasar = fn () => TransaksiEscrow::where('transaksi_escrow.status', '!=', 'dikembalikan')
            ->whereBetween('transaksi_escrow.tanggal_masuk', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()]);

        $total = $dasar()
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(nominal_masuk),0) as masuk, COALESCE(SUM(nominal_komisi),0) as komisi, COALESCE(SUM(nominal_bersih_vendor),0) as bersih')
            ->first();

        $perVendor = $dasar()
            ->join('sub_pesanan', 'sub_pesanan.id_sub_pesanan', '=', 'transaksi_escrow.id_sub_pesanan')
            ->join('vendor', 'vendor.id_vendor', '=', 'sub_pesanan.id_vendor')
            ->groupBy('vendor.id_vendor', 'vendor.nama_vendor')
            ->orderByDesc(DB::raw('SUM(transaksi_escrow.nominal_komisi)'))
            ->get([
                'vendor.nama_vendor',
                DB::raw('COUNT(*) as jumlah'),
                DB::raw('SUM(transaksi_escrow.nominal_masuk) as masuk'),
                DB::raw('SUM(transaksi_escrow.nominal_komisi) as komisi'),
            ]);

        $komisiBerlaku = KomisiPlatform::orderByDesc('tanggal_berlaku')->orderByDesc('id_komisi')->first();

        return view('Admin.Laporan.pendapatan', compact('dari', 'sampai', 'total', 'perVendor', 'komisiBerlaku'));
    }

    private function tanggal(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}