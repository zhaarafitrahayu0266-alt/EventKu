<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KirimPengingat extends Command
{
    protected $signature = 'pengingat:kirim';

    protected $description = 'Kirim pengingat DP belum dibayar dan pelunasan yang mendekati jatuh tempo';

    private const JAM_SEBELUM_DP = 24;

    private const HARI_SEBELUM_PELUNASAN = 3;

    public function handle(): int
    {
        $dp = $this->kirim(
            'menunggu_dp',
            'batas_bayar_dp',
            'pengingat_dp',
            now()->addHours(self::JAM_SEBELUM_DP),
            function ($p) {
                return 'Acara "' . $p->nama_acara . '": segera bayar DP Rp '
                    . number_format($p->nominal_dp, 0, ',', '.') . ' sebelum '
                    . Carbon::parse($p->batas)->translatedFormat('d F Y H:i') . '.';
            }
        );

        $lunas = $this->kirim(
            'dp_dibayar',
            'jatuh_tempo_pelunasan',
            'pengingat_pelunasan',
            now()->addDays(self::HARI_SEBELUM_PELUNASAN),
            function ($p) {
                return 'Acara "' . $p->nama_acara . '": pelunasan Rp '
                    . number_format($p->nominal_pelunasan, 0, ',', '.') . ' jatuh tempo '
                    . Carbon::parse($p->batas)->translatedFormat('d F Y H:i') . '.';
            }
        );

        $this->info("Pengingat DP: $dp, pengingat pelunasan: $lunas.");

        return self::SUCCESS;
    }

    private function kirim(string $status, string $kolom, string $jenis, Carbon $batasAtas, callable $isi): int
    {
        $daftar = DB::table('pesanan_induk as p')
            ->join('acara as a', 'a.id_acara', '=', 'p.id_acara')
            ->where('p.status', $status)
            ->whereNotNull("p.$kolom")
            ->where("p.$kolom", '>', now())
            ->where("p.$kolom", '<=', $batasAtas)
            ->whereNotExists(function ($q) use ($jenis) {
                $q->selectRaw('1')
                    ->from('notifikasi as n')
                    ->whereColumn('n.id_pesanan_induk', 'p.id_pesanan_induk')
                    ->where('n.jenis', $jenis);
            })
            ->select(
                'p.id_pesanan_induk',
                'p.nominal_dp',
                'p.nominal_pelunasan',
                DB::raw("p.$kolom as batas"),
                'a.id_pelanggan',
                'a.nama_acara'
            )
            ->get();

        $terkirim = 0;

        foreach ($daftar as $p) {
            try {
                DB::table('notifikasi')->insert([
                    'id_pelanggan'     => $p->id_pelanggan,
                    'id_pesanan_induk' => $p->id_pesanan_induk,
                    'jenis'            => $jenis,
                    'saluran'          => 'web',
                    'isi'              => $isi($p),
                    'status_kirim'     => 'terkirim',
                    'waktu_kirim'      => now(),
                ]);
                $terkirim++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $terkirim;
    }
}