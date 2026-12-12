<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DaftarController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\ProfilPelangganController;
use App\Http\Controllers\PortofolioController;
use App\Http\Controllers\KalenderPublikController;
use App\Http\Controllers\Pelanggan\AcaraController;
use App\Http\Controllers\Pelanggan\RiwayatPesananController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\TransaksiController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Vendor\RegisterController;
use App\Http\Controllers\Vendor\KalenderController;
use App\Models\KategoriJasa;
use App\Http\Controllers\Vendor\PengajuanMasukController;
use App\Http\Controllers\UlasanVendorController;
use App\Http\Controllers\Vendor\PendapatanController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboardController;
use App\Http\Controllers\Vendor\PaketLayananController;
use App\Http\Controllers\Vendor\PembatalanVendorController;
use App\Http\Controllers\PembatalanController;
use App\Http\Controllers\UlasanPelangganController;

// Beranda
Route::get('/', fn () => view('beranda', [
    'kategoriJasas' => KategoriJasa::where('status_aktif', true)->get(),
]))->name('beranda');

// Publik: katalog vendor
Route::get('/vendors', [VendorController::class, 'index'])->name('vendor.index');
Route::get('/vendors/{id}', [VendorController::class, 'show'])->name('vendor.show');
Route::get('/vendors/{id}/kalender', [KalenderPublikController::class, 'show'])->name('kalender.publik');

// Tamu: masuk & daftar
Route::middleware('guest:pelanggan,vendor,admin')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('masuk');
    Route::post('/masuk', [LoginController::class, 'proses'])
        ->name('masuk.proses')
        ->middleware('throttle:5,1');

    Route::get('/daftar', [DaftarController::class, 'create'])->name('daftar');
    Route::post('/daftar', [DaftarController::class, 'store'])
        ->name('daftar.store')
        ->middleware('throttle:10,1');

    Route::get('/vendor/register', [RegisterController::class, 'create'])->name('vendor.register');
    Route::post('/vendor/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
});

// Keluar (semua peran)
Route::post('/keluar', [LoginController::class, 'keluar'])->name('keluar');
Route::post('/midtrans/notifikasi', [PembayaranController::class, 'notifikasi']);

// Sisi vendor
Route::middleware('auth:vendor')->prefix('vendor')->group(function () {
    Route::redirect('/', '/vendor/dashboard')->name('vendor.pengajuan');
Route::get('/dashboard', [VendorDashboardController::class, 'index'])->name('vendor.dashboard');
    Route::get('/pengajuan-masuk', [PengajuanMasukController::class, 'index'])->name('pengajuan.index');
    Route::post('/pengajuan-masuk/{id}/terima', [PengajuanMasukController::class, 'terima'])->whereNumber('id')->name('pengajuan.terima');
    Route::post('/pengajuan-masuk/{id}/tolak', [PengajuanMasukController::class, 'tolak'])->whereNumber('id')->name('pengajuan.tolak');
    Route::post('/pengajuan-masuk/{id}/batalkan', [PembatalanVendorController::class, 'batalkan'])->whereNumber('id')->name('pengajuan.batalkan');

    Route::get('/portofolio', [PortofolioController::class, 'index'])->name('portofolio.index');
    Route::post('/portofolio', [PortofolioController::class, 'store'])->name('portofolio.store');
    Route::delete('/portofolio/{portofolio}', [PortofolioController::class, 'destroy'])->name('portofolio.destroy');

    Route::get('/kalender', [KalenderController::class, 'index'])->name('kalender.index');
    Route::post('/kalender/toggle', [KalenderController::class, 'toggle'])->name('kalender.toggle');

    Route::get('/pendapatan', [PendapatanController::class, 'index'])->name('pendapatan.index');
    Route::post('/pendapatan/rekening', [PendapatanController::class, 'simpanRekening'])->name('pendapatan.rekening');
    Route::post('/pendapatan/ajukan', [PendapatanController::class, 'ajukan'])->name('pendapatan.ajukan');

        Route::get('/paket', [PaketLayananController::class, 'index'])->name('paket.index');
    Route::get('/paket/tambah', [PaketLayananController::class, 'create'])->name('paket.create');
    Route::post('/paket', [PaketLayananController::class, 'store'])->name('paket.store');
    Route::get('/paket/{id}/ubah', [PaketLayananController::class, 'edit'])->whereNumber('id')->name('paket.edit');
    Route::put('/paket/{id}', [PaketLayananController::class, 'update'])->whereNumber('id')->name('paket.update');
    Route::delete('/paket/{id}', [PaketLayananController::class, 'destroy'])->whereNumber('id')->name('paket.destroy'); 
});

// Sisi admin
Route::middleware('auth:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/pencairan', [\App\Http\Controllers\Admin\PencairanController::class, 'index'])->name('pencairan.index');
    Route::post('/pencairan/{id}/setujui', [\App\Http\Controllers\Admin\PencairanController::class, 'setujui'])->name('pencairan.setujui');
    Route::post('/pencairan/{id}/tolak', [\App\Http\Controllers\Admin\PencairanController::class, 'tolak'])->name('pencairan.tolak');

    // ===== Aura: kelola vendor dan pelanggan =====
    Route::get('/vendor', [PenggunaController::class, 'vendor'])->name('vendor.index');
    Route::post('/vendor/{id}/status', [PenggunaController::class, 'ubahStatusVendor'])->whereNumber('id')->name('vendor.status');
    Route::get('/pelanggan', [PenggunaController::class, 'pelanggan'])->name('pelanggan.index');
    Route::post('/pelanggan/{id}/status', [PenggunaController::class, 'ubahStatusPelanggan'])->whereNumber('id')->name('pelanggan.status');
    // ===== Aura: kelola kategori jasa =====
    Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
    Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
    Route::put('/kategori/{id}', [KategoriController::class, 'update'])->whereNumber('id')->name('kategori.update');
    Route::post('/kategori/{id}/status', [KategoriController::class, 'ubahStatus'])->whereNumber('id')->name('kategori.status');
    // ===== Aura: monitoring transaksi dan escrow =====
    Route::get('/transaksi', [TransaksiController::class, 'pembayaran'])->name('transaksi.index');
    Route::get('/escrow', [TransaksiController::class, 'escrow'])->name('escrow.index');
    // ===== Aura: laporan pendapatan platform =====
    Route::get('/laporan/pendapatan', [LaporanController::class, 'pendapatan'])->name('laporan.pendapatan');
});

// Sisi pelanggan
Route::middleware('auth:pelanggan')->group(function () {
    Route::get('/pembayaran/coba', [PembayaranController::class, 'coba'])->name('pembayaran.coba');

    Route::prefix('profil')->name('pelanggan.')->group(function () {
        Route::get('/', [ProfilPelangganController::class, 'show'])->name('profil');
        Route::put('/akun', [ProfilPelangganController::class, 'updateAkun'])->name('profil.akun');
        Route::post('/data-diri', [ProfilPelangganController::class, 'updateDataDiri'])->name('profil.data-diri');
    });

    Route::prefix('acara')->name('acara.')->group(function () {
        Route::get('/', [AcaraController::class, 'index'])->name('index');
        Route::get('/buat', [AcaraController::class, 'create'])->name('create');
        Route::post('/', [AcaraController::class, 'store'])->name('store');
        Route::post('/item', [AcaraController::class, 'itemStore'])->name('item.store');
        Route::delete('/item/{item}', [AcaraController::class, 'itemDestroy'])->name('item.destroy');
        Route::delete('/vendor/{sub}', [AcaraController::class, 'subDestroy'])->name('sub.destroy');
        Route::get('/{acara}/cek-pembayaran', [PembayaranController::class, 'cekStatus'])->name('cek-bayar');
        // {acara} harus paling bawah
        Route::get('/{acara}', [AcaraController::class, 'show'])->name('show');
        Route::post('/{acara}/ajukan', [AcaraController::class, 'ajukan'])->name('ajukan');
        Route::post('/{acara}/bayar-dp', [PembayaranController::class, 'bayarDp'])->name('bayar-dp');
        Route::post('/{acara}/bayar-pelunasan', [PembayaranController::class, 'bayarPelunasan'])->name('bayar-pelunasan');
        Route::post('/{acara}/batal', [PembatalanController::class, 'batal'])->name('batal');
        Route::post('/{acara}/ulasan/{sub}', [UlasanPelangganController::class, 'simpan'])->whereNumber('sub')->name('ulasan');
    });

    // ===== Aura: riwayat pesanan pelanggan =====
    Route::get('/riwayat', [RiwayatPesananController::class, 'index'])->name('riwayat.index');
});

Route::post('/vendor/banner', [\App\Http\Controllers\Vendor\BannerController::class, 'simpan'])
    ->middleware('auth:vendor')->name('vendor.banner');