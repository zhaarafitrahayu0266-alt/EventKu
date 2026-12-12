<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TandaiAcaraSelesai extends Command
{
    protected $signature = 'acara:selesai {--semua : Abaikan tanggal acara (untuk demo)}';
    protected $description = 'Ubah pesanan lunas menjadi selesai setelah tanggal acara lewat';

    public function handle(): int
    {
        $ids = DB::table('pesanan_induk')
            ->join('acara', 'acara.id_acara', '=', 'pesanan_induk.id_acara')
            ->where('pesanan_induk.status', 'lunas')
            ->when(! $this->option('semua'), fn ($q) => $q->whereDate('acara.tanggal_acara', '<', now()->toDateString()))
            ->pluck('pesanan_induk.id_pesanan_induk');

        DB::transaction(function () use ($ids) {
            DB::table('sub_pesanan')
                ->whereIn('id_pesanan_induk', $ids)
                ->where('status', 'diterima')
                ->update(['status' => 'selesai', 'waktu_update_status' => now()]);

            DB::table('pesanan_induk')
                ->whereIn('id_pesanan_induk', $ids)
                ->update(['status' => 'selesai']);
        });

        $this->info($ids->count() . ' pesanan ditandai selesai.');

        return self::SUCCESS;
    }
}