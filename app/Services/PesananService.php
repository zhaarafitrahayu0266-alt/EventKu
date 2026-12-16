<?php

namespace App\Services;

use App\Models\Acara;
use App\Models\ItemSubPesanan;
use App\Models\Notifikasi;
use App\Models\PaketLayanan;
use App\Models\PesananInduk;
use App\Models\SubPesanan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Semua aturan Acara dan keranjang ada di sini supaya controller tetap tipis.
 * Status yang dipakai (sepakati bertiga):
 *   pesanan_induk : draft | menunggu_dp | dp_dibayar | lunas | selesai | dibatalkan
 *   sub_pesanan   : draft | menunggu | diterima | ditolak | kedaluwarsa | dibatalkan | selesai
 */
class PesananService
{
    public const PERSEN_DP = 30;

    /** Status pesanan induk yang masih boleh diubah pelanggan */
    public const BISA_DIUBAH = ['draft', 'menunggu_dp'];

    /** Status sub-pesanan yang ikut dihitung ke total */
    public const STATUS_AKTIF = ['draft', 'menunggu', 'diterima'];

    /** Status sub-pesanan yang boleh dihapus pelanggan (ganti vendor) */
    public const STATUS_BOLEH_HAPUS = ['draft', 'ditolak', 'kedaluwarsa'];

    public function buatAcara(int $idPelanggan, array $data): Acara
    {
        return DB::transaction(function () use ($idPelanggan, $data) {
            $acara = Acara::create([
                'id_pelanggan'  => $idPelanggan,
                'nama_acara'    => $data['nama_acara'],
                'tanggal_acara' => $data['tanggal_acara'],
                'lokasi'        => $data['lokasi'],
            ]);

            PesananInduk::create([
                'id_acara' => $acara->id_acara,
                'status'   => 'draft',
            ]);

            return $acara;
        });
    }

    public function tambahPaket(Acara $acara, PaketLayanan $paket, int $jumlah = 1): ItemSubPesanan
    {
        $pesanan = $acara->pesananInduk;

        if (! $pesanan || ! in_array($pesanan->status, self::BISA_DIUBAH, true)) {
            throw new RuntimeException('Acara ini tidak bisa diubah lagi.');
        }
        if (! $paket->status_aktif) {
            throw new RuntimeException('Paket ini sedang tidak tersedia.');
        } 

        $vendor = $paket->vendor;
        if (! $vendor || ! $vendor->status_aktif) {
            throw new RuntimeException('Vendor paket ini sedang tidak aktif.');
        }

        $terisi = DB::table('kalender_ketersediaan')
            ->where('id_vendor', $paket->id_vendor)
            ->whereDate('tanggal', $acara->tanggal_acara)
            ->whereIn('status', ['dipesan', 'libur'])
            ->exists();

        if ($terisi) {
            throw new RuntimeException('Vendor ini tidak tersedia pada tanggal acaramu.');
        }

        return DB::transaction(function () use ($acara, $paket, $pesanan, $jumlah) {
            $sub = SubPesanan::where('id_acara', $acara->id_acara)
                ->where('id_vendor', $paket->id_vendor)
                ->whereIn('status', self::STATUS_AKTIF)
                ->first();

            if ($sub && $sub->status !== 'draft') {
                throw new RuntimeException('Vendor ini sudah diajukan untuk acara ini.');
            }

            if (! $sub) {
                $sub = SubPesanan::create([
                    'id_acara'         => $acara->id_acara,
                    'id_pesanan_induk' => $pesanan->id_pesanan_induk,
                    'id_vendor'        => $paket->id_vendor,
                    'status'           => 'draft',
                ]);
            }

            $item = $sub->item()->where('id_paket', $paket->id_paket)->first();
            if ($item) {
                $item->increment('jumlah', $jumlah);
            } else {
                $item = $sub->item()->create([
                    'id_paket'     => $paket->id_paket,
                    'jumlah'       => $jumlah,
                    'harga_satuan' => $paket->harga, // salinan harga saat dipesan
                ]);
            }

            $this->hitungUlang($pesanan);

            return $item;
        });
    }

    public function hapusItem(ItemSubPesanan $item): void
    {
        $sub = $item->subPesanan;
        $pesanan = $sub->pesananInduk;

        if (! in_array($pesanan->status, self::BISA_DIUBAH, true) || $sub->status !== 'draft') {
            throw new RuntimeException('Item ini tidak bisa dihapus lagi.');
        }

        DB::transaction(function () use ($item, $sub, $pesanan) {
            $item->delete();

            if (! $sub->item()->exists()) {
                $sub->delete(); // vendor tanpa item ikut dihapus
            }

            $this->hitungUlang($pesanan);
        });
    }

    public function hapusVendor(SubPesanan $sub): void
    {
        $pesanan = $sub->pesananInduk;

        if (! in_array($pesanan->status, self::BISA_DIUBAH, true)
            || ! in_array($sub->status, self::STATUS_BOLEH_HAPUS, true)) {
            throw new RuntimeException('Vendor ini tidak bisa dihapus dari acara.');
        }

        DB::transaction(function () use ($sub, $pesanan) {
            $sub->delete(); // item ikut terhapus (cascade)
            $this->hitungUlang($pesanan);
        });
    }

    public function ajukan(Acara $acara): int
    {
        $pesanan = $acara->pesananInduk;

        if (! $pesanan || $pesanan->status !== 'draft') {
            throw new RuntimeException('Acara ini sudah diajukan.');
        }
        if ($acara->tanggal_acara->isPast() && ! $acara->tanggal_acara->isToday()) {
            throw new RuntimeException('Tanggal acara sudah lewat.');
        }

        $draft = $pesanan->subPesanan()->where('status', 'draft')->get();
        if ($draft->isEmpty()) {
            throw new RuntimeException('Tambahkan minimal satu vendor sebelum mengajukan.');
        }

        DB::transaction(function () use ($draft, $acara, $pesanan) {
            $sekarang = now();

            foreach ($draft as $sub) {
                $sub->update([
                    'status'              => 'menunggu',
                    'waktu_diajukan'      => $sekarang,
                    'batas_respon_vendor' => $sekarang->copy()->addHours(24),
                    'waktu_update_status' => $sekarang,
                ]);

                Notifikasi::create([
                    'id_vendor'        => $sub->id_vendor,
                    'id_pesanan_induk' => $pesanan->id_pesanan_induk,
                    'id_sub_pesanan'   => $sub->id_sub_pesanan,
                    'jenis'            => 'pengajuan_baru',
                    'saluran'          => 'web',
                    'isi'              => 'Pengajuan baru untuk acara "'.$acara->nama_acara.'" pada '
                                          .$acara->tanggal_acara->format('d-m-Y').'. Jawab dalam 24 jam.',
                    'status_kirim'     => 'menunggu',
                ]);
            }
        });

        return $draft->count();
    }

    /** Ada vendor di pesanan ini yang tanggalnya sudah terkunci/diblokir oleh pesanan lain? */
    public function adaBentrokTanggal(int $idPesananInduk): bool
    {
        $subs = DB::table('sub_pesanan')
            ->join('acara', 'acara.id_acara', '=', 'sub_pesanan.id_acara')
            ->where('sub_pesanan.id_pesanan_induk', $idPesananInduk)
            ->where('sub_pesanan.status', 'diterima')
            ->select('sub_pesanan.id_sub_pesanan', 'sub_pesanan.id_vendor', 'acara.tanggal_acara')
            ->get();

        foreach ($subs as $s) {
            $bentrok = DB::table('kalender_ketersediaan')
                ->where('id_vendor', $s->id_vendor)
                ->whereDate('tanggal', $s->tanggal_acara)
                ->whereIn('status', ['dipesan', 'libur'])
                ->where(fn ($q) => $q->whereNull('id_sub_pesanan')->orWhere('id_sub_pesanan', '!=', $s->id_sub_pesanan))
                ->exists();

            if ($bentrok) {
                return true;
            }
        }

        return false;
    }

    /** Kunci tanggal semua vendor yang menerima. Dipanggil saat DP berhasil dibayar. */
    public function kunciTanggal(int $idPesananInduk): int
    {
        $subs = DB::table('sub_pesanan')
            ->join('acara', 'acara.id_acara', '=', 'sub_pesanan.id_acara')
            ->where('sub_pesanan.id_pesanan_induk', $idPesananInduk)
            ->where('sub_pesanan.status', 'diterima')
            ->select('sub_pesanan.id_sub_pesanan', 'sub_pesanan.id_vendor', 'acara.tanggal_acara', 'acara.nama_acara')
            ->get();

        $jumlah = 0;

        foreach ($subs as $s) {
            if (DB::table('kalender_ketersediaan')->where('id_sub_pesanan', $s->id_sub_pesanan)->exists()) {
                continue;
            }

            DB::table('kalender_ketersediaan')->insert([
                'id_vendor'      => $s->id_vendor,
                'id_sub_pesanan' => $s->id_sub_pesanan,
                'tanggal'        => $s->tanggal_acara,
                'status'         => 'dipesan',
                'keterangan'     => 'Acara: ' . $s->nama_acara,
            ]);
            $jumlah++;
        }

        return $jumlah;
    }

    /** Hitung ulang subtotal, total, DP, pelunasan, dan status pesanan. */
    public function hitungUlang(PesananInduk $pesanan): void
    {
        $total = 0;
        $subs = $pesanan->subPesanan()->with('item')->get();

        foreach ($subs as $sub) {
            $subtotal = $sub->item->sum(fn ($i) => $i->jumlah * $i->harga_satuan);
            $sub->update(['subtotal' => $subtotal]);

            if (in_array($sub->status, self::STATUS_AKTIF, true)) {
                $total += $subtotal;
            }
        }

        $dp = round($total * self::PERSEN_DP / 100, 2);

        $data = [
            'total_harga'       => $total,
            'nominal_dp'        => $dp,
            'nominal_pelunasan' => $total - $dp,
        ];

        // DP dibuka hanya kalau semua vendor di acara ini sudah menerima
        if (in_array($pesanan->status, self::BISA_DIUBAH, true)) {
            $siap = $subs->isNotEmpty() && $subs->every(fn ($s) => $s->status === 'diterima');
            $data['status'] = $siap ? 'menunggu_dp' : 'draft';
            if ($siap && ! $pesanan->batas_bayar_dp) {
                $data['batas_bayar_dp'] = now()->addHours(48);
            }       
        }

        $pesanan->update($data);
    }
}