<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use App\Services\PembatalanService;
use DomainException;
use Illuminate\Http\Request;

class PembatalanController extends Controller
{
    public function batal(Request $request, Acara $acara, PembatalanService $layanan)
    {
        abort_unless($acara->id_pelanggan === auth('pelanggan')->id(), 404);

        $data = $request->validate([
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $pembatalan = $layanan->batalkanOlehPelanggan($acara->id_acara, $data['alasan'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $pesan = $pembatalan->nominal_refund > 0
            ? 'Acara dibatalkan. Refund Rp ' . number_format($pembatalan->nominal_refund, 0, ',', '.') . ' sedang diproses admin.'
            : 'Acara dibatalkan.';

        return redirect()->route('acara.show', $acara)->with('status', $pesan);
    }
}