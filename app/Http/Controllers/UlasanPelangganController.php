<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use App\Services\UlasanService;
use DomainException;
use Illuminate\Http\Request;

class UlasanPelangganController extends Controller
{
    public function simpan(Request $request, Acara $acara, int $sub, UlasanService $layanan)
    {
        abort_unless($acara->id_pelanggan === auth('pelanggan')->id(), 404);

        $data = $request->validate([
            'rating'   => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Pilih rating 1 sampai 5.',
            'rating.between'  => 'Rating harus 1 sampai 5.',
        ]);

        try {
            $layanan->buat(
                $acara->id_pelanggan,
                $acara->id_acara,
                $sub,
                (int) $data['rating'],
                $data['komentar'] ?? null
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Terima kasih, ulasanmu tersimpan.');
    }
}