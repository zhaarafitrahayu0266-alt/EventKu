<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Vendor extends Authenticatable

{
    protected $table = 'vendor';
    protected $primaryKey = 'id_vendor';
    public $timestamps = false;
    protected $fillable = [
        'id_kategori', 'nama_vendor', 'email', 'password', 'no_telp', 'alamat',
        'kota', 'deskripsi', 'nama_bank', 'no_rekening', 'atas_nama_rekening', 'status_aktif'
    ];
        protected $hidden = ['password'];

    public function kategori()
    {
        return $this->belongsTo(KategoriJasa::class, 'id_kategori', 'id_kategori');
    }

    public function paketLayanan()
    {
        return $this->hasMany(PaketLayanan::class, 'id_vendor', 'id_vendor');
    }

    public function subPesanan()          
        { 
            return $this->hasMany(SubPesanan::class, 'id_vendor', 'id_vendor'); 
        }

    public function ulasan()
        {
            return $this->hasManyThrough(
            Ulasan::class, SubPesanan::class, 'id_vendor', 'id_sub_pesanan', 'id_vendor', 'id_sub_pesanan');
        }

    public function portofolio()          
        { 
            return $this->hasMany(PortofolioVendor::class, 'id_vendor', 'id_vendor'); 
        }

    public function kalender()            
    { 
        return $this->hasMany(KalenderKetersediaan::class, 'id_vendor', 'id_vendor'); 
    }

    public function pengajuanPencairan()  
    { 
        return $this->hasMany(PengajuanPencairanDana::class, 'id_vendor', 'id_vendor'); 
    }

    public function notifikasi()          
    { 
        return $this->hasMany(Notifikasi::class, 'id_vendor', 'id_vendor'); 
    }
}
