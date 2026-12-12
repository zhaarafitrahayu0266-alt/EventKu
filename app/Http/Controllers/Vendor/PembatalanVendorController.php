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
        $idVendor = (int) auth('vendor')->id();
        abort_if(! $idVendor, 403, 'Halaman ini hanya untuk vendor.');

        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min'      => 'Alasan minimal 10 karakter.',
        ]);

        try {
            $p = $layanan->batalkanOlehVendor($id, $idVendor, $data['alasan']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $p->nominal_refund > 0
            ? 'Pesanan dibatalkan. DP Rp ' . number_format($p->nominal_refund, 0, ',', '.') . ' dicatat untuk dikembalikan ke pelanggan.'
            : 'Pesanan dibatalkan.');
    }
}