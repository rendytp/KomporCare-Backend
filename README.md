# KomporCare Backend

API Laravel untuk aplikasi servis kompor KomporCare (pelanggan dan teknisi).

## Prasyarat
- PHP 8.4 (dibutuhkan oleh `composer.lock`), Composer, dan MySQL 8.
- Database `kompor_care` (tabel `users`, `orders`, `payments`, dll. serta stored procedure
  `sp_register_user`, `sp_create_order`, `sp_confirm_cash_payment`).
  **Skema dasar ini tidak ada di folder `database/migrations`.** Impor dulu file SQL-nya.

## Menjalankan
```bash
composer install
cp .env.example .env
php artisan key:generate
# di .env: DB_CONNECTION=mysql, DB_DATABASE=kompor_care, DB_USERNAME, DB_PASSWORD
php artisan migrate      # tabel tambahan (token, chat, laporan servis, dll.)
php artisan serve
```

## Konfigurasi opsional
- `FONNTE_TOKEN`: kirim kode reset lewat WhatsApp.
- `MIDTRANS_SERVER_KEY`: QRIS asli. Jika kosong dan `APP_ENV` bukan `production`, berjalan mode demo.

## Perintah demo
- `php artisan demo:advance {kode}`: simulasi langkah teknisi.
- `php artisan demo:reset {kode}`: kembalikan pesanan ke tahap menunggu pembayaran.
