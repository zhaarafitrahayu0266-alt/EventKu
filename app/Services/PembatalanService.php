<?php

namespace App\Services;

use App\Models\PesananInduk;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

final class PembatalanService
{
    /** Refund untuk pembatalan oleh pelanggan: persen dari DP yang sudah dibayar. */
    public const PERSEN_REFUND_PELANGGAN = 30;

    /** Refund untuk pembatalan oleh vendor: seluruh uang yang dibayar untuk vendor itu. */
    public const PERSEN_REFUND_VENDOR = 100;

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

            $idPembatalan = $this->catat(
                $pesanan->id_pesanan_induk, null, 'pelanggan', $alasan,
                self::PERSEN_REFUND_PELANGGAN, $refund
            );

            $this->kedaluwarsakanTagihan($pesanan->id_pesanan_induk);

            $subsAktif = DB::table('sub_pesanan')
                ->where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->whereIn('status', PesananService::STATUS_AKTIF)
                ->get();

            // Vendor yang sudah dihubungi (menunggu / diterima) diberi tahu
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
                        report($e);
                    }
                }
            }

            DB::table('sub_pesanan')
                ->whereIn('id_sub_pesanan', $subsAktif->pluck('id_sub_pesanan'))
                ->update(['status' => 'dibatalkan', 'waktu_update_status' => now()]);

            $this->lepasTanggalDanDana($idSubs->all());

            DB::table('pesanan_induk')
                ->where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->update(['status' => 'dibatalkan']);

            return DB::table('pembatalan')->where('id_pembatalan', $idPembatalan)->first();
        });
    }

    /** Vendor membatalkan sub-pesanannya sendiri (FR-VEND-06). */
    public function batalkanOlehVendor(int $idSub, int $idVendor, ?string $alasan = null): object
    {
        return DB::transaction(function () use ($idSub, $idVendor, $alasan) {
            $sub = DB::table('sub_pesanan')
                ->where('id_sub_pesanan', $idSub)
                ->where('id_vendor', $idVendor) // hanya pesanan milik vendor ini
                ->lockForUpdate()
                ->first();

            if (! $sub) {
                throw new DomainException('Pesanan tidak ditemukan.');
            }

            if ($sub->status !== 'diterima') {
                throw new DomainException('Hanya pesanan yang sudah diterima yang bisa dibatalkan.');
            }

            $pesanan = DB::table('pesanan_induk')
                ->where('id_pesanan_induk', $sub->id_pesanan_induk)
                ->lockForUpdate()
                ->first();

            if (! in_array($pesanan->status, ['dp_dibayar', 'lunas'], true)) {
                throw new DomainException('Pembatalan hanya untuk pesanan yang DP-nya sudah dibayar.');
            }

            $acara = DB::table('acara')->where('id_acara', $sub->id_acara)->first();

            if (Carbon::parse($acara->tanggal_acara)->endOfDay()->isPast()) {
                throw new DomainException('Tanggal acara sudah lewat, tidak bisa dibatalkan.');
            }

            $sudahCair = DB::table('transaksi_escrow')
                ->where('id_sub_pesanan', $idSub)
                ->where('status', 'dicairkan')
                ->exists();

            if ($sudahCair) {
                throw new DomainException('Dana sudah dicairkan, pembatalan harus diproses admin.');
            }
            $this->pastikanTidakMelebihiPencairan($idSub, $idVendor);
            // Sudah lunas: kembalikan seluruh subtotal. Baru DP: kembalikan DP bagian vendor ini.
            $persenTerbayar = $pesanan->status === 'lunas' ? 100 : PesananService::PERSEN_DP;
            $refund = round($sub->subtotal * $persenTerbayar / 100, 2);

            $idPembatalan = $this->catat(
                $pesanan->id_pesanan_induk, $idSub, 'vendor', $alasan,
                self::PERSEN_REFUND_VENDOR, $refund
            );

            // Tagihan lama nominalnya sudah tidak berlaku
            $this->kedaluwarsakanTagihan($pesanan->id_pesanan_induk);

            DB::table('sub_pesanan')
                ->where('id_sub_pesanan', $idSub)
                ->update(['status' => 'dibatalkan', 'waktu_update_status' => now()]);

            $this->lepasTanggalDanDana([$idSub]);

            app(PesananService::class)->hitungUlang(PesananInduk::findOrFail($pesanan->id_pesanan_induk));

            $masihAda = DB::table('sub_pesanan')
                ->where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->where('status', 'diterima')
                ->exists();

            if (! $masihAda) {
                DB::table('pesanan_induk')
                    ->where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                    ->update(['status' => 'dibatalkan']);
            }

            return DB::table('pembatalan')->where('id_pembatalan', $idPembatalan)->first();
        });
    }

        /** Tolak pembatalan kalau dana pesanan ini sudah diajukan untuk dicairkan. */
    private function pastikanTidakMelebihiPencairan(int $idSub, int $idVendor): void
    {
        // Kunci baris vendor, sama seperti saat vendor mengajukan pencairan
        DB::table('vendor')->where('id_vendor', $idVendor)->lockForUpdate()->first();

        $statusDana = ['dapat_dicairkan', 'dicairkan'];

        $danaPesananIni = (float) DB::table('transaksi_escrow')
            ->where('id_sub_pesanan', $idSub)
            ->whereIn('status', $statusDana)
            ->sum('nominal_bersih_vendor');

        if ($danaPesananIni <= 0) {
            return;
        }

        $totalDana = (float) DB::table('transaksi_escrow as t')
            ->join('sub_pesanan as s', 's.id_sub_pesanan', '=', 't.id_sub_pesanan')
            ->where('s.id_vendor', $idVendor)
            ->whereIn('t.status', $statusDana)
            ->sum('t.nominal_bersih_vendor');

        $diajukan = (float) DB::table('pengajuan_pencairan_dana')
            ->where('id_vendor', $idVendor)
            ->where('status', '!=', 'ditolak')
            ->sum('nominal_diajukan');

        if ($totalDana - $danaPesananIni < $diajukan) {
            throw new DomainException(
                'Dana pesanan ini sudah masuk pengajuan pencairan. Hubungi admin untuk membatalkannya.'
            );
        }
    }

    /** Simpan baris pembatalan, plus catatan refund (pending sampai admin mengembalikan dana). */
    private function catat(int $idPesanan, ?int $idSub, string $oleh, ?string $alasan, int $persen, float $refund): int
    {
        $idPembatalan = DB::table('pembatalan')->insertGetId([
            'id_pesanan_induk'  => $idPesanan,
            'id_sub_pesanan'    => $idSub,
            'dibatalkan_oleh'   => $oleh,
            'alasan'            => $alasan,
            'persentase_refund' => $refund > 0 ? $persen : 0,
            'nominal_refund'    => $refund,
            'waktu_pembatalan'  => now(),
        ], 'id_pembatalan');

        if ($refund > 0) {
            DB::table('pembayaran')->insert([
                'id_pesanan_induk'  => $idPesanan,
                'id_pembatalan'     => $idPembatalan,
                'jenis_pembayaran'  => 'refund',
                'nominal'           => $refund,
                'status_pembayaran' => 'pending',
            ]);
        }

        return (int) $idPembatalan;
    }

    private function kedaluwarsakanTagihan(int $idPesanan): void
    {
        DB::table('pembayaran')
            ->where('id_pesanan_induk', $idPesanan)
            ->whereIn('jenis_pembayaran', ['dp', 'pelunasan'])
            ->where('status_pembayaran', 'pending')
            ->update(['status_pembayaran' => 'kedaluwarsa']);
    }

    /** Lepas tanggal vendor dan tahan dana supaya tidak bisa dicairkan. */
    private function lepasTanggalDanDana(array $idSubs): void
    {
        DB::table('kalender_ketersediaan')
            ->whereIn('id_sub_pesanan', $idSubs)
            ->where('status', 'dipesan')
            ->delete();

        DB::table('transaksi_escrow')
            ->whereIn('id_sub_pesanan', $idSubs)
            ->whereIn('status', ['ditahan', 'dapat_dicairkan'])
            ->update(['status' => 'dikembalikan']);
    }
}