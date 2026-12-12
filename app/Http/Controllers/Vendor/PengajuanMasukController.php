<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\ResponPengajuan;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengajuanMasukController extends Controller
{
    public function index(Request $request)
    {
        $idVendor = auth('vendor')->user()->id_vendor;

        $status = [
            'menunggu' => ResponPengajuan::MENUNGGU,
            'diterima' => ResponPengajuan::DIKONFIRMASI,
            'ditolak'  => ResponPengajuan::DITOLAK,
        ];
        $tab = $request->query('tab', 'menunggu');
        if (! isset($status[$tab])) {
            $tab = 'menunggu';
        }

        $pengajuan = DB::table('sub_pesanan as s')
            ->join('acara as a', 'a.id_acara', '=', 's.id_acara')
            ->where('s.id_vendor', $idVendor)
            ->where('s.status', $status[$tab])
            ->select('s.*', 'a.nama_acara', 'a.tanggal_acara', 'a.lokasi')
            ->orderByDesc('s.id_sub_pesanan')
            ->get();

        $item = DB::table('item_sub_pesanan as i')
            ->join('paket_layanan as p', 'p.id_paket', '=', 'i.id_paket')
            ->whereIn('i.id_sub_pesanan', $pengajuan->pluck('id_sub_pesanan'))
            ->select('i.*', 'p.nama_paket')
            ->get()
            ->groupBy('id_sub_pesanan');

        $jumlah = DB::table('sub_pesanan')
            ->where('id_vendor', $idVendor)
            ->where('status', ResponPengajuan::MENUNGGU)
            ->count();

        return view('vendor.pengajuan', compact('tab', 'pengajuan', 'item', 'jumlah'));
    }

    public function terima(int $id, ResponPengajuan $respon)
    {
        try {
            $respon->terima($id, auth('vendor')->user()->id_vendor);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Pengajuan diterima.');
    }

    public function tolak(int $id, ResponPengajuan $respon)
    {
        try {
            $respon->tolak($id, auth('vendor')->user()->id_vendor);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Pengajuan ditolak.');
    }
}