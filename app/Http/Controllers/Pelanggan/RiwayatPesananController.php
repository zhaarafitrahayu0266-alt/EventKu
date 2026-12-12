<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use Illuminate\Http\Request;

class RiwayatPesananController extends Controller
{
    /** Status pesanan induk yang masuk ke tiap tab */
    private const TAB = [
        'berlangsung' => ['draft', 'menunggu_dp', 'dp_dibayar', 'lunas'],
        'selesai'     => ['selesai'],
        'dibatalkan'  => ['dibatalkan'],
    ];

    public function index(Request $request)
    {
        $idPelanggan = (int) $request->user('pelanggan')->id_pelanggan;

        $tab = $request->query('tab');
        if (! is_string($tab) || ! array_key_exists($tab, self::TAB)) {
            $tab = 'berlangsung';
        }

        $semua = Acara::with(['pesananInduk.pembayaran', 'subPesanan'])
            ->where('id_pelanggan', $idPelanggan)
            ->orderByDesc('tanggal_acara')
            ->get();

        $statusDari = fn (Acara $a) => $a->pesananInduk->status ?? 'draft';

        $jumlah = [];
        foreach (self::TAB as $nama => $daftarStatus) {
            $jumlah[$nama] = $semua->filter(fn ($a) => in_array($statusDari($a), $daftarStatus, true))->count();
        }

        $daftar = $semua
            ->filter(fn ($a) => in_array($statusDari($a), self::TAB[$tab], true))
            ->values();

        return view('Pelanggan.Riwayat.index', compact('daftar', 'tab', 'jumlah'));
    }
}