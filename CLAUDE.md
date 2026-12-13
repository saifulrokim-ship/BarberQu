# BarberQ — Panduan Proyek

Aplikasi **PHP Native + MySQL** untuk pengelolaan antrean barbershop. Tidak menggunakan
framework, Composer, atau build tool.

## Aturan utama

- **Jangan menambahkan login/autentikasi dalam bentuk apa pun** (halaman login, registrasi,
  username/password, session login, middleware). Semua halaman harus dapat dibuka langsung.
- Gunakan **PDO dengan prepared statements**. Konfigurasi ada di `config/database.php`.
- Nama database: `barberq`. Zona waktu: `Asia/Makassar`.
- Logika bisnis dan validasi berada di `includes/functions.php`, terpisah dari tampilan.
- Pertahankan skema dan file `database/barberq.sql` tetap sinkron dengan kode.
- UI: Bootstrap 5, tema hitam/putih/abu-abu dengan aksen emas, responsif.

## Menjalankan

1. Impor `database/barberq.sql` (membuat database `barberq` + data contoh hari ini).
2. Buka `http://localhost/barberQu/` melalui Apache XAMPP/Laragon.
3. Jika koneksi gagal, aktifkan `extension=pdo_mysql` di `php.ini`.

## Pengujian

```bash
php tests/uji_validasi.php
```

Uji validasi berjalan dalam transaksi yang di-rollback, sehingga data demo tidak berubah.
