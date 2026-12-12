<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PembatalanVendorController extends Controller
{
    // Status sub_pesanan yang boleh dibatalkan vendor. Ubah kalau namanya lain.
    private const STATUS_BISA_BATAL = ['diterima'];

    public function batalkan(Request $request, int $id)
    {
        $idVendor = (int) auth('vendor')->id();
        abort_if(! $idVendor, 403, 'Halaman ini hanya untuk vendor.');

        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min' => 'Alasan minimal 10 karakter.',
        ]);

        $info = null;

        $galat = DB::transaction(function () use ($id, $idVendor, $data, &$info) {
            // Kunci baris supaya klik ganda tidak membatalkan dua kali
            $sub = DB::table('sub_pesanan')
                ->where('id_sub_pesanan', $id)
                ->where('id_vendor', $idVendor)
                ->lockForUpdate()
                ->first();

            if (! $sub) {
                return 'Pesanan tidak ditemukan.';
            }
            if (! in_array($sub->status, self::STATUS_BISA_BATAL, true)) {
                return 'Pesanan dengan status "' . $sub->status . '" tidak bisa dibatalkan.';
            }

            $acara = DB::table('acara')->where('id_acara', $sub->id_acara)->first();
            if ($acara && ! empty($acara->tanggal_acara) && now()->gte($acara->tanggal_acara)) {
                return 'Acara sudah berjalan atau lewat, pesanan tidak bisa dibatalkan.';
            }

            DB::table('sub_pesanan')->where('id_sub_pesanan', $id)->update([
                'status' => 'dibatalkan_vendor',
                'waktu_update_status' => now(),
            ]);

            DB::table('refund_pembatalan')->insert([
                'id_sub_pesanan' => $id,
                'id_pesanan_induk' => $sub->id_pesanan_induk,
                'id_vendor' => $idVendor,
                'nominal_refund' => $this->hitungDp($sub),
                'status' => 'menunggu_refund',
                'alasan' => $data['alasan'],
                'dibuat_pada' => now(),
            ]);

            $info = ['sub' => $sub, 'acara' => $acara];

            return null;
        });

        if ($galat) {
            return back()->with('error', $galat);
        }

        // Notifikasi di luar transaksi: kalau gagal, pembatalan tetap sah
        $this->beriTahuPelanggan($info['sub'], $info['acara'], $data['alasan']);

        return back()->with('sukses', 'Pesanan dibatalkan. DP dicatat untuk dikembalikan penuh ke pelanggan.');
    }

    /**
     * Mencari total DP yang sudah dibayar. Struktur tabel pembayaran belum
     * dipastikan, jadi kalau tidak terbaca hasilnya null (nominal diisi manual).
     */
    private function hitungDp(object $sub): ?float
    {
        try {
            if (! Schema::hasTable('pembayaran') || ! Schema::hasColumn('pembayaran', 'id_pesanan_induk')) {
                return null;
            }
            foreach (['nominal', 'jumlah', 'jumlah_bayar', 'nominal_dp', 'nominal_dibayar'] as $kolom) {
                if (Schema::hasColumn('pembayaran', $kolom)) {
                    return (float) DB::table('pembayaran')
                        ->where('id_pesanan_induk', $sub->id_pesanan_induk)
                        ->sum($kolom);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Hitung DP refund gagal: ' . $e->getMessage());
        }

        return null;
    }

    private function beriTahuPelanggan(object $sub, ?object $acara, string $alasan): void
    {
        try {
            $idPelanggan = $acara->id_pelanggan ?? null;
            if (! $idPelanggan || ! Schema::hasTable('notifikasi')) {
                Log::warning("Notifikasi pembatalan dilewati untuk sub pesanan #{$sub->id_sub_pesanan}.");
                return;
            }

            $kolom = Schema::getColumnListing('notifikasi');
            $namaAcara = $acara->nama_acara ?? 'acaramu';
            $pesan = "Pesanan untuk acara \"{$namaAcara}\" dibatalkan oleh vendor. Alasan: {$alasan}. DP kamu akan dikembalikan penuh.";

            $row = ['id_pelanggan' => $idPelanggan];
            foreach (['pesan', 'isi', 'isi_notifikasi', 'keterangan', 'deskripsi'] as $n) {
                if (in_array($n, $kolom, true)) { $row[$n] = $pesan; break; }
            }
            foreach (['judul', 'title'] as $n) {
                if (in_array($n, $kolom, true)) { $row[$n] = 'Pesanan dibatalkan vendor'; break; }
            }
            foreach (['sudah_dibaca', 'dibaca', 'is_read'] as $n) {
                if (in_array($n, $kolom, true)) { $row[$n] = 0; break; }
            }
            foreach (['created_at', 'updated_at', 'waktu', 'tanggal', 'tanggal_kirim', 'dikirim_pada'] as $n) {
                if (in_array($n, $kolom, true)) { $row[$n] = now(); }
            }

            DB::table('notifikasi')->insert(array_intersect_key($row, array_flip($kolom)));
        } catch (\Throwable $e) {
            Log::error("Notifikasi pembatalan gagal #{$sub->id_sub_pesanan}: " . $e->getMessage());
        }
    }
}