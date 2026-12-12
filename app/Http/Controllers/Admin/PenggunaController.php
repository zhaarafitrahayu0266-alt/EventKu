<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use App\Models\Pelanggan;
use App\Models\SubPesanan;
use App\Models\Vendor;
use Illuminate\Http\Request;

class PenggunaController extends Controller
{
    private const PER_HALAMAN = 15;

    /** Status pesanan induk yang masih berjalan (vendor tidak boleh dinonaktifkan) */
    private const PESANAN_BERJALAN = ['menunggu_dp', 'dp_dibayar', 'lunas'];

    public function vendor(Request $request)
    {
        $cari = $this->teks($request->query('q'));
        $status = $this->teks($request->query('status'));

        $daftar = Vendor::with('kategori')
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('nama_vendor', 'like', "%{$cari}%")
                  ->orWhere('email', 'like', "%{$cari}%")
                  ->orWhere('kota', 'like', "%{$cari}%");
            }))
            ->when($status === 'aktif', fn ($q) => $q->where('status_aktif', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('status_aktif', false))
            ->orderBy('nama_vendor')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('Admin.Pengguna.vendor', compact('daftar', 'cari', 'status'));
    }

    public function ubahStatusVendor(int $id)
    {
        $vendor = Vendor::findOrFail($id);
        $aktifkan = ! $vendor->status_aktif;

        // Jangan matikan vendor yang masih punya pesanan berjalan
        if (! $aktifkan) {
            $berjalan = SubPesanan::where('id_vendor', $vendor->id_vendor)
                ->where('status', 'diterima')
                ->whereHas('pesananInduk', fn ($q) => $q->whereIn('status', self::PESANAN_BERJALAN))
                ->count();

            if ($berjalan > 0) {
                return back()->with('galat', "{$vendor->nama_vendor} masih punya {$berjalan} pesanan berjalan, jadi belum bisa dinonaktifkan.");
            }
        }

        $vendor->update(['status_aktif' => $aktifkan]);

        return back()->with('sukses', $vendor->nama_vendor . ($aktifkan ? ' diaktifkan kembali.' : ' dinonaktifkan.'));
    }

    public function pelanggan(Request $request)
    {
        $cari = $this->teks($request->query('q'));

        $daftar = Pelanggan::withCount('acara')
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('nama', 'like', "%{$cari}%")
                  ->orWhere('email', 'like', "%{$cari}%");
            }))
            ->orderByDesc('tanggal_registrasi')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('Admin.Pengguna.pelanggan', compact('daftar', 'cari'));
    }

    public function ubahStatusPelanggan(int $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);
        $aktifkan = ! $pelanggan->status_aktif;

        // Jangan matikan pelanggan yang masih punya pesanan berjalan
        if (! $aktifkan) {
            $berjalan = Acara::where('id_pelanggan', $pelanggan->id_pelanggan)
                ->whereHas('pesananInduk', fn ($q) => $q->whereIn('status', self::PESANAN_BERJALAN))
                ->count();

            if ($berjalan > 0) {
                return back()->with('galat', "{$pelanggan->nama} masih punya {$berjalan} acara berjalan, jadi belum bisa dinonaktifkan.");
            }
        }

        $pelanggan->update(['status_aktif' => $aktifkan]);

        return back()->with('sukses', $pelanggan->nama . ($aktifkan ? ' diaktifkan kembali.' : ' dinonaktifkan.'));
    }

    /** Query string bisa berupa array kalau URL-nya diutak-atik, jadi dijaga dulu */
    private function teks(mixed $nilai): string
    {
        return is_string($nilai) ? trim($nilai) : '';
    }
}