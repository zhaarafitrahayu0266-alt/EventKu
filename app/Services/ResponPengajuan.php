<?php

namespace App\Services;

use App\Models\PesananInduk;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Vendor menerima atau menolak pengajuan (sub_pesanan).
 * Status induk (draft / menunggu_dp) dihitung ulang oleh PesananService.
 */
final class ResponPengajuan
{
    public const MENUNGGU = 'menunggu';
    public const DIKONFIRMASI = 'diterima'; // disamakan dengan PesananService
    public const DITOLAK = 'ditolak';

    public function terima(int $idSub, int $idVendor): void
    {
        DB::transaction(function () use ($idSub, $idVendor) {
            $sub = $this->ambilDanKunci($idSub, $idVendor);
            $acara = DB::table('acara')->where('id_acara', $sub->id_acara)->first();

            // Tanggal acara tidak boleh bentrok dengan jadwal vendor
            $bentrok = DB::table('kalender_ketersediaan')
                ->where('id_vendor', $idVendor)
                ->whereDate('tanggal', $acara->tanggal_acara)
                ->whereIn('status', ['dipesan', 'libur'])
                ->exists();

            if ($bentrok) {
                throw new DomainException('Tanggal acara sudah terisi atau diblokir di kalendermu.');
            }

            DB::table('sub_pesanan')->where('id_sub_pesanan', $idSub)->update([
                'status' => self::DIKONFIRMASI,
                'waktu_konfirmasi' => now(),
                'waktu_update_status' => now(),
            ]);

            DB::table('kalender_ketersediaan')->insert([
                'id_vendor' => $idVendor,
                'id_sub_pesanan' => $idSub,
                'tanggal' => $acara->tanggal_acara,
                'status' => 'dipesan',
                'keterangan' => 'Acara: ' . $acara->nama_acara,
            ]);

            $this->hitungUlangPesanan($sub->id_pesanan_induk);
        });
    }

    public function tolak(int $idSub, int $idVendor): void
    {
        DB::transaction(function () use ($idSub, $idVendor) {
            $sub = $this->ambilDanKunci($idSub, $idVendor);

            DB::table('sub_pesanan')->where('id_sub_pesanan', $idSub)->update([
                'status' => self::DITOLAK,
                'waktu_update_status' => now(),
            ]);

            $this->hitungUlangPesanan($sub->id_pesanan_induk);
        });
    }

    /** Total, DP, dan status induk (draft / menunggu_dp) dihitung di PesananService. */
    private function hitungUlangPesanan(int $idPesananInduk): void
    {
        app(PesananService::class)->hitungUlang(PesananInduk::findOrFail($idPesananInduk));
    }

    private function ambilDanKunci(int $idSub, int $idVendor): object
    {
        $sub = DB::table('sub_pesanan')
            ->where('id_sub_pesanan', $idSub)
            ->where('id_vendor', $idVendor) // hanya pengajuan milik vendor ini
            ->lockForUpdate()
            ->first();

        abort_if(! $sub, 404);

        if ($sub->status !== self::MENUNGGU) {
            throw new DomainException('Pengajuan ini sudah direspon.');
        }

        if ($sub->batas_respon_vendor && now()->gt($sub->batas_respon_vendor)) {
            throw new DomainException('Batas waktu respon sudah lewat.');
        }

        return $sub;
    }
}