<?php

namespace App\Http\Controllers;

use App\Models\KetersediaanVendor;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Http\Request;

class KalenderPublikController extends Controller
{
    public function show(Request $request, $id)
    {
        $vendor = Vendor::findOrFail($id);

        try {
            $bulan = $request->query('bulan')
                ? Carbon::createFromFormat('Y-m', $request->query('bulan'))->startOfMonth()
                : now()->startOfMonth();
        } catch (\Throwable $e) {
            $bulan = now()->startOfMonth();
        }

        return view('kalender_publik', [
            'vendor' => $vendor,
            'minggu' => KetersediaanVendor::grid((int) $vendor->getKey(), $bulan),
            'bulan'  => $bulan,
            'prev'   => $bulan->copy()->subMonth()->format('Y-m'),
            'next'   => $bulan->copy()->addMonth()->format('Y-m'),
        ]);
    }
}