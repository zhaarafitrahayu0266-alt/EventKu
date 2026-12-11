<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DaftarController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Vendor\RegisterController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\ProfilPelangganController;
use App\Models\KategoriJasa;
use App\Http\Controllers\Pelanggan\AcaraController;

/*
|--------------------------------------------------------------------------
| Beranda
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => view('beranda', [
    'kategoriJasas' => KategoriJasa::where('status_aktif', true)->get(),
]))->name('beranda');

/*
|--------------------------------------------------------------------------
| Publik: daftar vendor (katalog)
|--------------------------------------------------------------------------
*/
Route::get('/vendors', [VendorController::class, 'index'])->name('vendor.index');
Route::get('/vendors/{id}', [VendorController::class, 'show'])->name('vendor.show');

/*
|--------------------------------------------------------------------------
| Tamu (belum login): masuk & daftar
|--------------------------------------------------------------------------
*/
Route::middleware('guest:pelanggan,vendor,admin')->group(function () {
    // Login (pelanggan, vendor, admin)
    Route::get('/masuk', [LoginController::class, 'create'])->name('masuk');
    Route::post('/masuk', [LoginController::class, 'proses'])
        ->name('masuk.proses')
        ->middleware('throttle:5,1');

    // Daftar pelanggan
    Route::get('/daftar', [DaftarController::class, 'create'])->name('daftar');
    Route::post('/daftar', [DaftarController::class, 'store'])
        ->name('daftar.store')
        ->middleware('throttle:10,1');

    // Daftar vendor (halaman yang sudah ada)
    Route::get('/vendor/register', [RegisterController::class, 'create'])->name('vendor.register');
    Route::post('/vendor/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
});

/*
|--------------------------------------------------------------------------
| Sisi vendor (login lewat guard 'vendor')
|--------------------------------------------------------------------------
*/
Route::middleware('auth:vendor')
    ->prefix('vendor')
    ->name('vendor.')
    ->group(function () {
        Route::redirect('/', '/vendor/pengajuan-masuk');
        // SEMENTARA: diganti controller dashboard buatan Intan
        Route::get('/pengajuan-masuk', fn () => 'Dashboard vendor: segera dibuat')->name('pengajuan');
    });
/*
|--------------------------------------------------------------------------
| Sisi admin (login lewat guard 'admin') - placeholder, ganti dengan halaman admin
|--------------------------------------------------------------------------
*/
Route::middleware('auth:admin')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', fn () => 'Dashboard admin: segera dibuat')->name('dashboard');
    });

/*
|--------------------------------------------------------------------------
| Keluar (semua peran: pelanggan, vendor, admin)
|--------------------------------------------------------------------------
*/
Route::post('/keluar', [LoginController::class, 'keluar'])->name('keluar');

/*
|--------------------------------------------------------------------------
| Sisi pelanggan (login lewat guard 'pelanggan')
| Halaman khusus pelanggan (acara, pesanan, dst.) ditambahkan di sini.
|--------------------------------------------------------------------------
*/
Route::middleware('auth:pelanggan')->group(function () {
    // Task 2: halaman tes payment gateway (hapus setelah task 4 selesai)
    Route::get('/pembayaran/coba', [PembayaranController::class, 'coba'])->name('pembayaran.coba');
});

/*
|--------------------------------------------------------------------------
| Pelanggan: Acara dan keranjang (Task 3)
| Kontrak dengan katalog (Aura): tombol "Tambahkan ke acara" = POST route('acara.item.store')
| dengan input id_paket.
|--------------------------------------------------------------------------
*/
Route::middleware('auth:pelanggan')
    ->prefix('acara')
    ->name('acara.')
    ->group(function () {
        Route::get('/', [AcaraController::class, 'index'])->name('index');
        Route::get('/buat', [AcaraController::class, 'create'])->name('create');
        Route::post('/', [AcaraController::class, 'store'])->name('store');

        Route::post('/item', [AcaraController::class, 'itemStore'])->name('item.store');
        Route::delete('/item/{item}', [AcaraController::class, 'itemDestroy'])->name('item.destroy');
        Route::delete('/vendor/{sub}', [AcaraController::class, 'subDestroy'])->name('sub.destroy');

        // {acara} harus paling bawah supaya tidak menelan "buat" dan "item"
        Route::get('/{acara}', [AcaraController::class, 'show'])->name('show');
        Route::post('/{acara}/ajukan', [AcaraController::class, 'ajukan'])->name('ajukan');
    });
| Profil pelanggan (Aura: #21 data diri, #22 profil)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:pelanggan')->prefix('profil')->name('pelanggan.')->group(function () {
    Route::get('/', [ProfilPelangganController::class, 'show'])->name('profil');
    Route::put('/akun', [ProfilPelangganController::class, 'updateAkun'])->name('profil.akun');
    Route::post('/data-diri', [ProfilPelangganController::class, 'updateDataDiri'])->name('profil.data-diri');
});
