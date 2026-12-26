# KomporCare Backend

API Laravel untuk aplikasi servis kompor KomporCare (pelanggan dan teknisi).

## Prasyarat
- PHP 8.4 (dibutuhkan oleh `composer.lock`), Composer, dan MySQL 8.
- Database kosong bernama `kompor_care`. Semua tabel, view, stored procedure, trigger,
  dan data master dibuat oleh `php artisan migrate` (khusus MySQL).

## Menjalankan
```bash
composer install
cp .env.example .env
php artisan key:generate
# di .env: DB_CONNECTION=mysql, DB_DATABASE=kompor_care, DB_USERNAME, DB_PASSWORD
php artisan migrate      # skema lengkap + data master
php artisan serve
```

> Jangan jalankan `migrate:rollback`, `migrate:fresh`, atau `migrate:reset` pada database berisi data.

## Konfigurasi opsional
- `FONNTE_TOKEN`: kirim kode reset lewat WhatsApp.
- `MIDTRANS_SERVER_KEY`: QRIS asli. Jika kosong dan `APP_ENV` bukan `production`, berjalan mode demo.

## Perintah demo
- `php artisan demo:advance {kode}`: simulasi langkah teknisi.
- `php artisan demo:reset {kode}`: kembalikan pesanan ke tahap menunggu pembayaran.
