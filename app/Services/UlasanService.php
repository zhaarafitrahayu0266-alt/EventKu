<?php

namespace App\Services;

use App\Models\Ulasan;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

final class UlasanService
{
    /** Status sub-pesanan yang boleh diulas. */
    public const SUB_BISA_DIULAS = ['diterima', 'selesai'];

    /** Acara dianggap selesai: pesanan selesai, atau sudah lunas dan tanggal acara lewat. */
    private function acaraSelesai(object $pesanan, object $acara): bool
    {
        if ($pesanan->status === 'selesai') {
            return true;
        }

        return $pesanan->status === 'lunas'
            && Carbon::parse($acara->tanggal_acara)->endOfDay()->isPast();
    }

    /** Vendor di acara ini beserta ulasan yang sudah ada (kosong kalau acara belum selesai). */
    public function daftar(int $idAcara): \Illuminate\Support\Collection
    {
        $acara = DB::table('acara')->where('id_acara', $idAcara)->first();
        $pesanan = DB::table('pesanan_induk')->where('id_acara', $idAcara)->first();

        if (! $acara || ! $pesanan || ! $this->acaraSelesai($pesanan, $acara)) {
            return collect();
        }

        return DB::table('sub_pesanan as s')
            ->join('vendor as v', 'v.id_vendor', '=', 's.id_vendor')
            ->leftJoin('ulasan as u', 'u.id_sub_pesanan', '=', 's.id_sub_pesanan')
            ->where('s.id_acara', $idAcara)
            ->whereIn('s.status', self::SUB_BISA_DIULAS)
            ->select('s.id_sub_pesanan', 'v.nama_vendor', 'u.rating', 'u.komentar')
            ->get();
    }

    public function buat(int $idPelanggan, int $idAcara, int $idSub, int $rating, ?string $komentar): Ulasan
    {
        return DB::transaction(function () use ($idPelanggan, $idAcara, $idSub, $rating, $komentar) {
            $acara = DB::table('acara')
                ->where('id_acara', $idAcara)
                ->where('id_pelanggan', $idPelanggan) // hanya pemilik acara
                ->first();

            if (! $acara) {
                throw new DomainException('Acara tidak ditemukan.');
            }

            $pesanan = DB::table('pesanan_induk')->where('id_acara', $idAcara)->first();

            if (! $pesanan || ! $this->acaraSelesai($pesanan, $acara)) {
                throw new DomainException('Ulasan baru bisa ditulis setelah acara selesai.');
            }

            $sub = DB::table('sub_pesanan')
                ->where('id_sub_pesanan', $idSub)
                ->where('id_acara', $idAcara)
                ->lockForUpdate()
                ->first();

            if (! $sub || ! in_array($sub->status, self::SUB_BISA_DIULAS, true)) {
                throw new DomainException('Vendor ini tidak bisa diulas.');
            }

            if (Ulasan::where('id_sub_pesanan', $idSub)->exists()) {
                throw new DomainException('Kamu sudah mengulas vendor ini.');
            }

            return Ulasan::create([
                'id_sub_pesanan' => $idSub,
                'rating'         => $rating,
                'komentar'       => $komentar,
                'tanggal_ulasan' => now(),
            ]);
        });
    }
}