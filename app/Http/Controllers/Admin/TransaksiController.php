<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\TransaksiEscrow;
use Illuminate\Http\Request;

class TransaksiController extends Controller
{
    private const PER_HALAMAN = 15;

    private const JENIS  = ['dp', 'pelunasan', 'refund'];
    private const BAYAR  = ['pending', 'berhasil', 'gagal', 'kedaluwarsa'];
    private const ESCROW = ['ditahan', 'dapat_dicairkan', 'dicairkan', 'dikembalikan'];

    /** Semua pembayaran dari gateway: DP, pelunasan, dan refund */
    public function pembayaran(Request $request)
    {
        $jenis = $this->pilihan($request->query('jenis'), self::JENIS);
        $status = $this->pilihan($request->query('status'), self::BAYAR);

        $daftar = Pembayaran::with('pesananInduk.acara.pelanggan')
            ->when($jenis, fn ($q) => $q->where('jenis_pembayaran', $jenis))
            ->when($status, fn ($q) => $q->where('status_pembayaran', $status))
            ->orderByDesc('id_pembayaran')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('Admin.Transaksi.pembayaran', compact('daftar', 'jenis', 'status'));
    }

    /** Dana yang ditahan platform per sub-pesanan (per vendor) */
    public function escrow(Request $request)
    {
        $status = $this->pilihan($request->query('status'), self::ESCROW);

        $ringkasan = TransaksiEscrow::selectRaw(
                'status, COUNT(*) as jumlah, SUM(nominal_masuk) as masuk, SUM(nominal_komisi) as komisi, SUM(nominal_bersih_vendor) as bersih'
            )
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $daftar = TransaksiEscrow::with('subPesanan.vendor', 'subPesanan.acara')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id_transaksi_escrow')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('Admin.Transaksi.escrow', compact('daftar', 'ringkasan', 'status'));
    }

    /** Nilai filter dari URL hanya diterima kalau ada di daftar yang diizinkan */
    private function pilihan(mixed $nilai, array $boleh): ?string
    {
        return is_string($nilai) && in_array($nilai, $boleh, true) ? $nilai : null;
    }
}