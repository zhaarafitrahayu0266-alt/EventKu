# EventKu

Sistem Informasi Pemesanan Jasa Event Multi-Vendor berbasis web.

EventKu mempertemukan pelanggan dengan penyedia jasa acara, seperti fotografer, MC, dan dekorasi. Pelanggan bisa mencari vendor, melihat paket dan portofolionya, lalu memesan beberapa vendor sekaligus untuk satu acara.

## Fitur
- Pendaftaran dan login pelanggan serta vendor
- Katalog vendor dengan filter kategori, kota, dan tanggal
- Detail vendor: paket layanan, portofolio, dan kalender ketersediaan
- Pengelolaan acara dan pemesanan multi-vendor
- Profil dan data diri pelanggan
- Pengelolaan portofolio dan kalender oleh vendor

## Dalam Pengembangan
- Dashboard dan profil vendor
- Dashboard admin
- Pembayaran DP dan pelunasan melalui Midtrans
- Pencairan dana, ulasan, dan komplain

## Teknologi
- PHP 8.3+ dan Laravel 13
- Blade
- Laravel Sanctum
- Midtrans (sandbox)

## Instalasi
```bash
git clone https://github.com/zhaarafitrahayu0266-alt/EventKu.git
cd EventKu
composer install
cp .env.example .env
php artisan key:generate
# atur koneksi database dan key Midtrans di .env
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```