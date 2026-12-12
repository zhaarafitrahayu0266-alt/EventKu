<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class TolakPengajuanKedaluwarsa extends Command
{
    protected $signature = 'pengajuan:tolak-kedaluwarsa {--dry-run : Hanya tampilkan, tanpa mengubah data}';

    protected $description = 'Tolak otomatis pengajuan vendor yang tidak dijawab sampai batas waktu, lalu beri tahu pelanggan';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $adaPelanggan = Schema::hasColumn('acara', 'id_pelanggan');

        $daftar = DB::table('sub_pesanan as s')
            ->leftJoin('acara as a', 'a.id_acara', '=', 's.id_acara')
            ->leftJoin('vendor as v', 'v.id_vendor', '=', 's.id_vendor')
            ->where('s.status', 'menunggu')
            ->whereNotNull('s.batas_respon_vendor')
            ->where('s.batas_respon_vendor', '<', now())
            ->select('s.id_sub_pesanan', 's.id_vendor', 's.batas_respon_vendor', 'a.nama_acara', 'v.nama_vendor')
            ->when($adaPelanggan, fn ($q) => $q->addSelect('a.id_pelanggan'))
            ->get();

        if ($daftar->isEmpty()) {
            $this->info('Tidak ada pengajuan yang melewati batas waktu.');
            return self::SUCCESS;
        }

        $ditolak = 0;

        foreach ($daftar as $p) {
            if ($dryRun) {
                $this->line("[dry-run] Sub pesanan #{$p->id_sub_pesanan} ({$p->nama_vendor}, acara {$p->nama_acara}) akan ditolak.");
                continue;
            }

            // Hanya baris yang masih "menunggu" yang diubah. Kalau vendor sempat
            // menjawab di saat yang sama, hasilnya 0 dan baris ini dilewati,
            // sehingga tidak ada penolakan atau notifikasi ganda.
            $data = ['status' => 'ditolak'];
            if (Schema::hasColumn('sub_pesanan', 'updated_at')) {
                $data['updated_at'] = now();
            }

            $diubah = DB::table('sub_pesanan')
                ->where('id_sub_pesanan', $p->id_sub_pesanan)
                ->where('status', 'menunggu')
                ->update($data);

            if ($diubah !== 1) {
                continue;
            }

            $ditolak++;
            $this->line("Sub pesanan #{$p->id_sub_pesanan} ditolak otomatis.");
            $this->beriTahuPelanggan($p);
        }

        if (! $dryRun) {
            $this->info("Selesai. {$ditolak} pengajuan ditolak otomatis.");
        }

        return self::SUCCESS;
    }

    private function beriTahuPelanggan(object $p): void
    {
        $idPelanggan = $p->id_pelanggan ?? null;

        if (! $idPelanggan) {
            Log::warning("Notifikasi tolak-otomatis dilewati untuk sub pesanan #{$p->id_sub_pesanan}: id_pelanggan tidak ditemukan.");
            $this->warn('  Notifikasi dilewati: id pelanggan tidak ditemukan.');
            return;
        }

        try {
            $kolom = Schema::getColumnListing('notifikasi');
            $vendor = $p->nama_vendor ?? 'vendor';
            $acara = $p->nama_acara ?? 'acaramu';
            $pesan = "Pengajuanmu ke {$vendor} untuk acara \"{$acara}\" ditolak otomatis karena vendor tidak menjawab dalam 24 jam. Silakan pilih vendor lain.";

            $data = ['id_pelanggan' => $idPelanggan];

            foreach (['pesan', 'isi', 'isi_notifikasi', 'keterangan', 'deskripsi'] as $nama) {
                if (in_array($nama, $kolom, true)) {
                    $data[$nama] = $pesan;
                    break;
                }
            }

            foreach (['judul', 'title'] as $nama) {
                if (in_array($nama, $kolom, true)) {
                    $data[$nama] = 'Pengajuan ditolak otomatis';
                    break;
                }
            }

            foreach (['sudah_dibaca', 'dibaca', 'is_read'] as $nama) {
                if (in_array($nama, $kolom, true)) {
                    $data[$nama] = 0;
                    break;
                }
            }

            foreach (['created_at', 'updated_at', 'waktu', 'tanggal', 'tanggal_kirim', 'dikirim_pada'] as $nama) {
                if (in_array($nama, $kolom, true)) {
                    $data[$nama] = now();
                }
            }

            // Hanya isi kolom yang benar-benar ada di tabel
            $data = array_intersect_key($data, array_flip($kolom));

            DB::table('notifikasi')->insert($data);
        } catch (\Throwable $e) {
            Log::error("Notifikasi tolak-otomatis gagal untuk sub pesanan #{$p->id_sub_pesanan}: " . $e->getMessage());
            $this->warn('  Notifikasi gagal dibuat. Lihat storage/logs/laravel.log.');
        }
    }
}