<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaketLayanan extends Model
{
    protected $table = 'paket_layanan';
    protected $primaryKey = 'id_paket';
    public $timestamps = false;
    protected $fillable = ['id_vendor', 'nama_paket', 'deskripsi', 'harga', 'status_aktif'];

    protected $casts = ['status_aktif' => 'boolean'];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'id_vendor', 'id_vendor');
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemSubPesanan::class, 'id_paket', 'id_paket');
    }
}