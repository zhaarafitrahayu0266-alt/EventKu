<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\KetersediaanVendor;
use App\Support\VendorLogin;
use Carbon\Carbon;
use Illuminate\Http\Request;

class KalenderController extends Controller
{
    public function index(Request $request)
    {
        $idVendor = VendorLogin::id();
        if (!$idVendor) {
            return redirect('/masuk')->with('error', 'Silakan masuk sebagai vendor.');
        }

        $bulan = $this->bulan($request->query('bulan'));

        return view('vendor.kalender', [
            'minggu' => KetersediaanVendor::grid($idVendor, $bulan),
            'bulan'  => $bulan,
            'prev'   => $bulan->copy()->subMonth()->format('Y-m'),
            'next'   => $bulan->copy()->addMonth()->format('Y-m'),
        ]);
    }

    public function toggle(Request $request)
    {
        $idVendor = VendorLogin::id();
        if (!$idVendor) {
            return redirect('/masuk');
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $baris = KetersediaanVendor::where('id_vendor', $idVendor)
            ->whereDate('tanggal', $data['tanggal'])
            ->first();

        if ($baris) {
            $baris->delete();
        } else {
            KetersediaanVendor::create([
                'id_vendor' => $idVendor,
                'tanggal'   => $data['tanggal'],
                'status'    => 'tersedia',
            ]);
        }

        return redirect()->route('kalender.index', [
            'bulan' => Carbon::parse($data['tanggal'])->format('Y-m'),
        ]);
    }

    private function bulan(?string $nilai): Carbon
    {
        try {
            return $nilai ? Carbon::createFromFormat('Y-m', $nilai)->startOfMonth() : now()->startOfMonth();
        } catch (\Throwable $e) {
            return now()->startOfMonth();
        }
    }
}