<?php

namespace App\Http\Controllers;

use App\Http\Requests\DataDiriRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfilPelangganController extends Controller
{
    public function show()
    {
        $pelanggan = auth('pelanggan')->user();

        return view('pelanggan.profil', compact('pelanggan'));
    }

    public function updateAkun(Request $request)
    {
        $pelanggan = auth('pelanggan')->user();

        $data = $request->validate([
            'nama'    => ['required', 'string', 'max:100'],
            'no_telp' => [
                'required', 'max:15',
                'regex:/^(\+62|62|0)8[0-9]{8,12}$/',
                Rule::unique('pelanggan', 'no_telp')->ignore($pelanggan->id_pelanggan, 'id_pelanggan'),
            ],
        ], [
            'nama.required'    => 'Nama wajib diisi.',
            'no_telp.required' => 'No. WhatsApp wajib diisi.',
            'no_telp.regex'    => 'Gunakan format nomor Indonesia, contoh 081234567890.',
            'no_telp.unique'   => 'No. WhatsApp sudah dipakai akun lain.',
        ]);

        $pelanggan->update($data);

        return back()->with('sukses', 'Data akun berhasil disimpan.');
    }

    public function updateDataDiri(DataDiriRequest $request)
    {
        $pelanggan = auth('pelanggan')->user();

        $data = $request->safe()->only(['alamat', 'link_medsos']);

        if ($request->hasFile('foto_ktp')) {
            if ($pelanggan->foto_ktp_url) {
                Storage::disk('local')->delete($pelanggan->foto_ktp_url);
            }
            // Disimpan privat di storage/app/private/ktp, bukan folder public.
            // Kolom foto_ktp_url berisi path ("ktp/xxxx.png"), bukan URL.
            $data['foto_ktp_url'] = $request->file('foto_ktp')->store('ktp', 'local');
        }

        $data['setuju_disclaimer']         = true;
        $data['tanggal_setuju_disclaimer'] = $pelanggan->tanggal_setuju_disclaimer ?? now();

        // Opsi A: semua wajib sudah lolos validasi, jadi langsung terverifikasi.
        // Kalau nanti pindah ke opsi B (dicek admin), ganti jadi 'menunggu'.
        $data['status_verifikasi'] = 'terverifikasi';

        $pelanggan->update($data);

        return back()->with('sukses', 'Data diri berhasil disimpan. Kamu sudah bisa memesan dan membayar DP.');
    }
}