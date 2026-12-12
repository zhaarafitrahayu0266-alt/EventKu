<?php

namespace App\Services;

use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

final class PembatalanService
{
    /** Refund untuk pembatalan oleh pelanggan: persen dari DP yang sudah dibayar. */
    public const PERSEN_REFUND_PELANGGAN = 30;

    /** Status pesanan induk yang masih boleh dibatalkan pelanggan. */
    public const BISA_DIBATALKAN = ['draft', 'menunggu_dp', 'dp_dibayar', 'lunas'];

    /** @return object baris pembatalan yang baru dibuat */
    public function batalkanOlehPelanggan(int $idAcara, ?string $alasan = null): object
    {
        return DB::transaction(function () use ($idAcara, $alasan) {
            $acara = DB::table('acara')->where('id_acara', $idAcara)->first();

            if (! $acara) {
                throw new DomainException('Acara tidak ditemukan.');
            }

            $pesanan = DB::table('pesanan_induk')
                ->where('id_acara', $idAcara)
                ->lockForUpdate()
                ->first();

            if (! $pesanan || ! in_array($pesanan->status, self::BISA_DIBATALKAN, true)) {
                throw new DomainException('Acara ini tidak bisa dibatalkan.');
            }

            if (Carbon::parse($acara->tanggal_acara)->endOfDay()->isPast()) {
                throw new DomainException('Tanggal acara sudah lewat, tidak bisa dibatalkan.');
            }

            $idSubs = DB::table('sub_pesanan')
                ->where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->pluck('id_sub_pesanan');

            $sudahCair = DB::table('transaksi_escrow')
                ->whereIn('id_sub_pesanan', $idSubs)
                ->where('status', 'dicairkan')
                ->exists();

            if ($sudahCair) {
                throw new DomainException('Dana vendor sudah dicairkan, pembatalan harus diproses admin.');
            }

            // Refund dihitung dari DP yang benar-benar sudah berhasil dibayar
            $dpDibayar = (float) DB::table('pembayaran')
                ->where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->where('jenis_pembayaran', 'dp')
                ->where('status_pembayaran', 'berhasil')
                ->sum('nominal');

            $refund = round($dpDibayar * self::PERSEN_REFUND_PELANGGAN / 100, 2);

            $idPembatalan = DB::table('pembatalan')->insertGetId([
                'id_pesanan_induk'  => $pesanan->id_pesanan_induk,
                'id_sub_pesanan'    => null,
                'dibatalkan_oleh'   => 'pelanggan',
                'alasan'            => $alasan,
                'persentase_refund' => $refund > 0 ? self::PERSEN_REFUND_PELANGGAN : 0,
                'nominal_refund'    => $refund,
                'waktu_pembatalan'  => now(),
            ], 'id_pembatalan');

            // Catatan refund: pending sampai admin mengembalikan dana secara manual
            if ($refund > 0) {
                DB::table('pembayaran')->insert([
                    'id_pesanan_induk'  => $pesanan->id_pesanan_induk,
                    'id_pembatalan'     => $idPembatalan,
                    'jenis_pembayaran'  => 'refund',
                    'nominal'           => $refund,
                    'status_pembayaran' => 'pending',
                ]);
            }

            // Percobaan bayar yang masih menggantung tidak boleh dibayar lagi
            DB::table('pembayaran')
                ->where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->whereIn('jenis_pembayaran', ['dp', 'pelunasan'])
                ->where('status_pembayaran', 'pending')
                ->update(['status_pembayaran' => 'kedaluwarsa']);

            // Vendor yang sudah dihubungi (menunggu / diterima) diberi tahu
            $subsAktif = DB::table('sub_pesanan')
                ->where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->whereIn('status', PesananService::STATUS_AKTIF)
                ->get();

            foreach ($subsAktif as $sub) {
                if (in_array($sub->status, ['menunggu', 'diterima'], true)) {
                    try {
                        DB::table('notifikasi')->insert([
                            'id_vendor'        => $sub->id_vendor,
                            'id_pesanan_induk' => $pesanan->id_pesanan_induk,
                            'id_sub_pesanan'   => $sub->id_sub_pesanan,
                            'jenis'            => 'pembatalan',
                            'saluran'          => 'web',
                            'isi'              => 'Acara "' . $acara->nama_acara . '" dibatalkan oleh pelanggan.',
                            'status_kirim'     => 'menunggu',
                        ]);
                    } catch (\Throwable $e) {
                        report($e); // notifikasi gagal tidak membatalkan pembatalan
                    }
                }
            }

            DB::table('sub_pesanan')
                ->whereIn('id_sub_pesanan', $subsAktif->pluck('id_sub_pesanan'))
                ->update(['status' => 'dibatalkan', 'waktu_update_status' => now()]);

            // Lepas tanggal vendor yang sudah terkunci
            DB::table('kalender_ketersediaan')
                ->whereIn('id_sub_pesanan', $idSubs)
                ->where('status', 'dipesan')
                ->delete();

            // Dana vendor tidak boleh lagi dicairkan
            DB::table('transaksi_escrow')
                ->whereIn('id_sub_pesanan', $idSubs)
                ->whereIn('status', ['ditahan', 'dapat_dicairkan'])
                ->update(['status' => 'dikembalikan']);
                
            DB::table('pesanan_induk')
                ->where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->update(['status' => 'dibatalkan']);

            return DB::table('pembatalan')->where('id_pembatalan', $idPembatalan)->first();
        });
    }
}