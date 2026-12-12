<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class KomisiService
{
    public const PERSEN_DEFAULT = 10;

    /** Catat komisi tiap vendor untuk pesanan yang sudah lunas. Aman dipanggil berulang. */
    public function catat(int $idPesananInduk): int
    {
        return DB::transaction(function () use ($idPesananInduk) {
            $pesanan = DB::table('pesanan_induk')->where('id_pesanan_induk', $idPesananInduk)->lockForUpdate()->first();

            if (! $pesanan || ! in_array($pesanan->status, ['lunas', 'selesai'], true)) {
                return 0;
            }

            $subs = DB::table('sub_pesanan')
                ->where('id_pesanan_induk', $idPesananInduk)
                ->whereIn('status', ['diterima', 'selesai'])
                ->get();

            $komisi = $this->komisiBerlaku();
            $jumlah = 0;

            foreach ($subs as $sub) {
                if (DB::table('transaksi_escrow')->where('id_sub_pesanan', $sub->id_sub_pesanan)->exists()) {
                    continue;
                }

                $potongan = round($sub->subtotal * $komisi->persentase / 100, 2);

                DB::table('transaksi_escrow')->insert([
                    'id_sub_pesanan'        => $sub->id_sub_pesanan,
                    'id_komisi'             => $komisi->id_komisi,
                    'nominal_masuk'         => $sub->subtotal,
                    'persentase_komisi'     => $komisi->persentase,
                    'nominal_komisi'        => $potongan,
                    'nominal_bersih_vendor' => $sub->subtotal - $potongan,
                    'status'                => 'dapat_dicairkan',
                    'tanggal_masuk'         => now(),
                ]);
                $jumlah++;
            }

            return $jumlah;
        });
    }

    /** Catat semua pesanan lunas yang belum tercatat. */
    public function sinkron(): int
    {
        return DB::table('pesanan_induk')
            ->whereIn('status', ['lunas', 'selesai'])
            ->pluck('id_pesanan_induk')
            ->sum(fn ($id) => $this->catat($id));
    }

    /** Saldo yang bisa diajukan vendor. Dipakai fitur pencairan dana (no. 15). */
    public function saldo(int $idVendor): float
    {
        $masuk = DB::table('transaksi_escrow')
            ->join('sub_pesanan', 'sub_pesanan.id_sub_pesanan', '=', 'transaksi_escrow.id_sub_pesanan')
            ->where('sub_pesanan.id_vendor', $idVendor)
            ->whereIn('transaksi_escrow.status', ['dapat_dicairkan', 'dicairkan'])
            ->sum('transaksi_escrow.nominal_bersih_vendor');

        $keluar = DB::table('pengajuan_pencairan_dana')
            ->where('id_vendor', $idVendor)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->sum('nominal_diajukan');

        return (float) $masuk - (float) $keluar;
    }

    private function komisiBerlaku(): object
    {
        $query = fn () => DB::table('komisi_platform')
            ->where('tanggal_berlaku', '<=', now())
            ->orderByDesc('tanggal_berlaku')
            ->orderByDesc('id_komisi')
            ->first();

        if ($komisi = $query()) {
            return $komisi;
        }

        $idAdmin = DB::table('pengelola_platform')->value('id_admin');

        if (! $idAdmin) {
            throw new RuntimeException('Belum ada akun admin di pengelola_platform.');
        }

        DB::table('komisi_platform')->insert([
            'id_admin'        => $idAdmin,
            'persentase'      => self::PERSEN_DEFAULT,
            'tanggal_berlaku' => now(),
            'keterangan'      => 'Komisi awal 10%',
        ]);

        return $query();
    }
}