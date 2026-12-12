<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengajuanPencairanDana;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PencairanController extends Controller
{
    public function index()
    {
        $daftar = PengajuanPencairanDana::with('vendor')
            ->orderByRaw("status = 'menunggu' desc")
            ->orderByDesc('id_pengajuan')
            ->paginate(15);

        return view('Admin.Pencairan.index', compact('daftar'));
    }

    public function setujui(Request $request, int $id)
    {
        $request->validate([
            'bukti' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'bukti.required' => 'Unggah bukti transfer dulu.',
            'bukti.image'    => 'Bukti harus berupa gambar.',
            'bukti.mimes'    => 'Format bukti harus jpg atau png.',
            'bukti.max'      => 'Ukuran bukti maksimal 2 MB.',
        ]);

        $galat = DB::transaction(function () use ($request, $id) {
            $p = PengajuanPencairanDana::where('id_pengajuan', $id)->lockForUpdate()->first();

            if (! $p || $p->status !== 'menunggu') {
                return 'Pengajuan ini sudah diproses.';
            }

            $p->update([
                'status'             => 'disetujui',
                'id_admin'           => auth('admin')->id(),
                'bukti_transfer_url' => $request->file('bukti')->store('bukti-transfer', 'public'),
                'tanggal_diproses'   => now(),
            ]);

            return null;
        });

        return $galat
            ? back()->with('error', $galat)
            : back()->with('sukses', 'Pencairan disetujui.');
    }

    public function tolak(Request $request, int $id)
    {
        $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'alasan.required' => 'Isi alasan penolakan.',
            'alasan.min'      => 'Alasan minimal 5 karakter.',
        ]);

        $galat = DB::transaction(function () use ($request, $id) {
            $p = PengajuanPencairanDana::where('id_pengajuan', $id)->lockForUpdate()->first();

            if (! $p || $p->status !== 'menunggu') {
                return 'Pengajuan ini sudah diproses.';
            }

            $p->update([
                'status'           => 'ditolak',
                'id_admin'         => auth('admin')->id(),
                'alasan_penolakan' => $request->input('alasan'),
                'tanggal_diproses' => now(),
            ]);

            return null;
        });

        return $galat
            ? back()->with('error', $galat)
            : back()->with('sukses', 'Pengajuan ditolak. Saldo vendor kembali.');
    }
}