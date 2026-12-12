<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\PembatalanService;
use DomainException;
use Illuminate\Http\Request;

class PembatalanVendorController extends Controller
{
    public function batalkan(Request $request, int $id, PembatalanService $layanan)
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min'      => 'Alasan minimal 10 karakter.',
        ]);

        try {
            $layanan->batalkanOlehVendor($id, (int) auth('vendor')->id(), $data['alasan']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Pesanan dibatalkan. Refund dicatat untuk pelanggan.');
    }
}