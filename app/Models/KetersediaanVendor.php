<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class KetersediaanVendor extends Model
{
    protected $table = 'ketersediaan_vendor';
    protected $primaryKey = 'id_ketersediaan';
    protected $fillable = ['id_vendor', 'tanggal', 'status'];
    protected $casts = ['tanggal' => 'date'];

    /** Susunan kalender sebulan: array minggu, tiap minggu 7 sel (null = kosong). Senin pertama. */
    public static function grid(int $idVendor, Carbon $bulan): array
    {
        $awal  = $bulan->copy()->startOfMonth();
        $akhir = $bulan->copy()->endOfMonth();

        $tersedia = static::where('id_vendor', $idVendor)
            ->where('status', 'tersedia')
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->get()
            ->map(fn ($r) => $r->tanggal->toDateString())
            ->all();

        $sel = [];
        for ($i = 1; $i < $awal->dayOfWeekIso; $i++) {
            $sel[] = null;
        }
        for ($d = $awal->copy(); $d->lte($akhir); $d->addDay()) {
            $sel[] = [
                'tanggal'  => $d->toDateString(),
                'hari'     => $d->day,
                'tersedia' => in_array($d->toDateString(), $tersedia, true),
                'lewat'    => $d->lt(today()),
            ];
        }
        while (count($sel) % 7 !== 0) {
            $sel[] = null;
        }

        return array_chunk($sel, 7);
    }
}