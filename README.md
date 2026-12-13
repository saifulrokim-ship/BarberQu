# BarberQ — Sistem Pengelolaan Antrean Barbershop Berbasis Web

Aplikasi web **PHP Native + MySQL** untuk mengelola antrean barbershop. Pelanggan dapat
mendaftar antrean secara online, memantau status antrean lewat kode referensi, dan petugas
dapat mengelola antrean online maupun walk-in dalam satu daftar FIFO.

> **Tidak ada login.** Tidak ada halaman login, registrasi akun, username/password, maupun
> pembatasan akses berbasis session. Semua halaman dan fitur dapat langsung dibuka dan diuji.

---

## Masalah & Pengguna

**Masalah.** Barbershop kecil sering mencatat antrean di buku atau kertas. Pelanggan harus
datang dan menunggu tanpa tahu berapa lama lagi. Petugas juga sulit mencampur antrean
online (pesan WhatsApp) dengan pelanggan walk-in dalam satu urutan yang adil.

**Pengguna.**

| Pengguna | Kebutuhan |
|---|---|
| Pelanggan | Daftar antrean dari mana saja, lalu memantau status dan estimasi waktu tunggu lewat kode referensi. |
| Petugas/kasir barbershop | Melihat satu daftar antrean (online + walk-in), memanggil nomor berikutnya, dan mengubah status pelanggan. |
| Pemilik barbershop | Mengatur daftar layanan, harga, dan estimasi durasi. |

**Solusi.** BarberQ mencatat antrean per hari secara FIFO, memberi kode referensi unik, dan
menyediakan halaman cek status tanpa login. Data contoh sudah tersedia di `database/barberq.sql`,
jadi aplikasi dapat langsung dicoba tanpa mengisi data dari nol.

---

## Tangkapan Layar

Gambar tersimpan di folder `docs/screenshots/` dan diambil dari aplikasi yang berjalan di
`http://localhost/barberQu/` dengan data contoh.

**Beranda** — statistik hari ini, nomor yang sedang dilayani, daftar antrean, dan daftar harga.

![Beranda](docs/screenshots/beranda.png)

**Daftar Antrean** — formulir pendaftaran online.

![Daftar Antrean](docs/screenshots/daftar-antrean.png)

**Cek Status** — hasil pelacakan dengan kode referensi `BQ-DEMO05`.

![Cek Status](docs/screenshots/cek-status.png)

**Pengelolaan Antrean** — daftar gabungan online + walk-in, panggil antrean, dan riwayat.

![Pengelolaan Antrean](docs/screenshots/pengelolaan-antrean.png)

**Pengelolaan Layanan** — tabel layanan, harga, dan durasi.

![Pengelolaan Layanan](docs/screenshots/pengelolaan-layanan.png)

---

## 1. Fitur

### Pendaftaran Antrean (online)
- Formulir: nama pelanggan, nomor WhatsApp, dan jenis layanan (semua wajib diisi).
- Validasi server-side: nama kosong/terlalu panjang/karakter tidak wajar, nomor WhatsApp
  kosong atau tidak valid, layanan tidak dipilih/tidak tersedia, dan kapasitas penuh.
- Nomor antrean dibuat otomatis dan direset setiap hari.
- Kode referensi unik dibuat otomatis (contoh `BQ-7K2M9Q`).
- Setelah berhasil, tampil bukti pendaftaran: nomor antrean, nama, layanan, waktu daftar,
  kode referensi, tombol salin kode, dan tombol cetak.

### Cek Status Antrean
- Cukup masukkan kode referensi (tanpa login).
- Menampilkan nomor antrean, nama disamarkan, layanan, status, nomor yang sedang dilayani,
  jumlah antrean di depan, dan estimasi waktu tunggu.
- Kode tidak ditemukan → pesan **“Data antrean tidak ditemukan”**.
- Menampilkan alur status: Menunggu → Dipanggil → Sedang Dilayani → Selesai.

### Pengelolaan Antrean
- Satu daftar gabungan online + walk-in, urut FIFO berdasarkan waktu pendaftaran.
- Menambah pelanggan walk-in (nomor antrean otomatis).
- Memanggil antrean berikutnya, mengubah status menjadi Dipanggil, Sedang Dilayani,
  Selesai, atau Dibatalkan.
- Tombol **Panggil Antrean Berikutnya** mematuhi aturan: tidak bisa memanggil jika masih ada
  pelanggan berstatus Sedang Dilayani atau masih ada antrean yang baru Dipanggil.
- Riwayat antrean (Selesai/Dibatalkan) per tanggal.

### Pengelolaan Layanan
- Tambah, ubah, dan hapus layanan.
- Mengatur harga dan estimasi durasi.
- Layanan yang sudah dipakai data antrean tidak dapat dihapus (riwayat tetap utuh), tetapi
  masih bisa diubah.

### Beranda
- Statistik antrean hari ini, nomor yang sedang dilayani, daftar antrean hari ini (nama
  disamarkan), daftar harga layanan, dan alur penggunaan.

---

## 2. Teknologi

- PHP 8.x (native, tanpa framework)
- MySQL / MariaDB
- PDO dengan **prepared statements**
- HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons
- JavaScript vanilla (konfirmasi, salin kode, info layanan, cegah submit ganda)
- Zona waktu **Asia/Makassar** (`date_default_timezone_set`)

---

## 3. Struktur Folder

```
barberQu/
├── index.php                  # Beranda
├── daftar_antrean.php         # Pendaftaran antrean online + bukti
├── status_antrean.php         # Cek status berdasarkan kode referensi
├── pengelolaan_antrean.php    # Pengelolaan antrean + walk-in + riwayat
├── pengelolaan_layanan.php    # CRUD layanan (harga & durasi)
├── config/
│   └── database.php           # Koneksi PDO, konstanta, zona waktu
├── includes/
│   ├── functions.php          # Logika bisnis & validasi (dipisah dari tampilan)
│   ├── header.php             # Navigator & pembuka HTML
│   └── footer.php             # Footer & script
├── assets/
│   ├── css/style.css          # Tema barbershop (hitam, putih, abu, emas)
│   ├── js/app.js              # Interaksi halaman
│   └── images/logo.svg        # Logo aplikasi
├── database/
│   └── barberq.sql            # Struktur + data contoh (impor via phpMyAdmin)
├── tests/
│   └── uji_validasi.php       # Uji validasi CLI (BVA)
├── docs/
│   └── screenshots/           # Gambar tangkapan layar untuk README
└── README.md
```

---

## 4. Cara Menjalankan di Laragon

### Langkah 1 — Salin proyek
Letakkan folder proyek di dalam folder `www` Laragon, misalnya:

```
C:\laragon\www\barberQu
```

### Langkah 2 — Nyalakan layanan
Buka **Laragon**, klik **Start All** agar **Apache** (atau Nginx) dan **MySQL/MariaDB** berjalan.

### Langkah 3 — Impor database
1. Klik kanan ikon Laragon → **Database** → **HeidiSQL** (atau buka phpMyAdmin dari menu Laragon).
2. Pilih koneksi lokal, lalu buka menu **File → Run SQL file** (HeidiSQL) atau tab **Import**
   (phpMyAdmin).
3. Pilih file `database/barberq.sql`, lalu jalankan.
4. Script akan otomatis membuat database `barberq` beserta ketiga tabel dan data contoh.

Alternatif lewat terminal (Windows + Git Bash, sesuaikan versi MySQL/MariaDB):

```bash
C:/laragon/bin/mysql/mysql-8.0.30-winx64/bin/mysql.exe -u root < database/barberq.sql
```

### Langkah 4 — Periksa konfigurasi
Buka `config/database.php`. Nilai default sudah cocok untuk Laragon (user `root`, password kosong):

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'barberq');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Jika MySQL Anda memakai password, isi `DB_PASS` sesuai password tersebut.

### Langkah 5 — Buka aplikasi
```
http://localhost/barberQu/
```

Jika folder proyek ingin dibuka sebagai domain sendiri, klik kanan ikon Laragon →
**Tunnels/Preferences** → **Auto virtual hosts**, lalu buka `http://barberqu.test/`.

### Jika muncul “Koneksi database gagal”
Pastikan:
1. MySQL/MariaDB sudah berjalan dan database `barberq` sudah diimpor.
2. Ekstensi `pdo_mysql` aktif. Buka **Laragon → Menu → PHP → php.ini**, cari baris
   `;extension=pdo_mysql`, hapus tanda titik koma di depannya menjadi:
   ```ini
   extension=pdo_mysql
   ```
   Simpan, lalu restart Apache/PHP.

---

## 5. Data Contoh

Empat layanan awal:

| Layanan | Harga | Durasi |
|---|---|---|
| Haircut | Rp 50.000 | 30 menit |
| Haircut + Wash | Rp 75.000 | 45 menit |
| Haircut + Styling | Rp 90.000 | 60 menit |
| Haircut + Beard Trim | Rp 80.000 | 45 menit |

Antrean contoh **untuk hari ini** (waktu mengikuti saat file SQL diimpor):

| Kode Referensi | No | Nama | Layanan | Status |
|---|---|---|---|---|
| BQ-DEMO01 | 1 | Budi Santoso | Haircut | Selesai |
| BQ-DEMO02 | 2 | Andi Wijaya | Haircut + Wash | Selesai |
| BQ-DEMO03 | 3 | Rizky Pratama | Haircut + Styling | Sedang Dilayani |
| BQ-DEMO04 | 4 | Fajar Nugroho | Haircut | Menunggu |
| BQ-DEMO05 | 5 | Dimas Saputra | Haircut + Beard Trim | Menunggu |
| BQ-DEMO06 | 6 | Yoga Prasetya | Haircut | Dibatalkan |

Contoh pengujian cepat:
- Cek status: buka **Cek Status** → masukkan `BQ-DEMO04`.
- Kode salah: masukkan `BQ-SALAH` → muncul pesan data tidak ditemukan.
- Pengelolaan: tombol **Panggil Antrean Berikutnya** akan menolak karena masih ada
  pelanggan Sedang Dilayani (#3). Tandai #3 **Selesai**, lalu panggil lagi.
- Kapasitas: sudah terisi 3/20. Tambahkan pendaftaran hingga 20 antrean aktif untuk menguji
  penolakan kapasitas.

> Data contoh hanya dibuat untuk tanggal saat SQL diimpor. Untuk demo di hari lain,
> impor ulang `database/barberq.sql` (data lama akan diganti).

---

## 6. Aturan Bisnis yang Diterapkan

1. Maksimal **20 antrean aktif** per hari. Status aktif: Menunggu, Dipanggil, Sedang Dilayani.
2. Online dan walk-in berada dalam **satu daftar antrean**.
3. Nomor antrean dibuat otomatis, dimulai dari **1 setiap hari**.
4. Nomor antrean unik per tanggal (unique key `tanggal_antrean + nomor_antrean`).
5. Nama, WhatsApp, dan layanan wajib diisi serta divalidasi.
6. Pendaftaran ditolak saat antrean aktif mencapai 20.
7. Selesai dan Dibatalkan tidak dihitung sebagai antrean aktif.
8. Antrean yang sedang dilayani tidak dapat dipanggil kembali.
9. Antrean berikutnya tidak dapat dipanggil jika masih ada yang Sedang Dilayani.
10. Alur status: Menunggu → Dipanggil → Sedang Dilayani → Selesai; Menunggu/Dipanggil → Dibatalkan.

---

## 7. Struktur Database

Database: `barberq` (utf8mb4, InnoDB).

**pelanggan**

| Kolom | Tipe | Keterangan |
|---|---|---|
| id_pelanggan | INT UNSIGNED, PK, AI | |
| nama | VARCHAR(100) | wajib |
| no_whatsapp | VARCHAR(20) | wajib |
| dibuat_pada | DATETIME | default sekarang |

**layanan**

| Kolom | Tipe | Keterangan |
|---|---|---|
| id_layanan | INT UNSIGNED, PK, AI | |
| nama_layanan | VARCHAR(100), UNIQUE | wajib |
| harga | DECIMAL(10,2) | wajib |
| durasi | INT UNSIGNED | menit |
| dibuat_pada | DATETIME | default sekarang |

**antrean**

| Kolom | Tipe | Keterangan |
|---|---|---|
| id_antrean | INT UNSIGNED, PK, AI | |
| id_pelanggan | INT UNSIGNED, FK → pelanggan | RESTRICT |
| id_layanan | INT UNSIGNED, FK → layanan | RESTRICT |
| nomor_antrean | INT UNSIGNED | unik per tanggal |
| kode_referensi | VARCHAR(20), UNIQUE | |
| metode_pendaftaran | ENUM('online','walk-in') | |
| tanggal_antrean | DATE | |
| waktu_daftar | DATETIME | |
| status | ENUM Menunggu/Dipanggil/Sedang Dilayani/Selesai/Dibatalkan | |

Tidak ada tabel admin/akun karena aplikasi tidak menggunakan login.

---

## 8. Persiapan Pengujian (BVA & CFG)

Validasi dan aturan bisnis dipisahkan dari tampilan di `includes/functions.php`:

- `validasiPendaftaran(PDO $pdo, array $input)` — pusat validasi pendaftaran, mengembalikan
  `valid`, `errors` (per field), dan `data` yang sudah dinormalisasi.
- `hitungAntreanAktif()` / `sisaKapasitas()` — batas kapasitas 20.
- `panggilAntreanBerikutnya()` dan `ubahStatusAntrean()` — percabangan alur status.
- `simpanPendaftaran()` — transaksi database + penanganan nomor/kode bentrok.
- `normalisasiWhatsapp()`, `maskNama()` — fungsi murni yang mudah diuji.

Setiap cabang validasi memiliki pesan kesalahan tersendiri sehingga mudah dipetakan ke
node/edge CFG.

### Menjalankan uji validasi

```bash
php tests/uji_validasi.php
```

Menggunakan PHP bawaan Laragon:

```bash
C:/laragon/bin/php/php.exe tests/uji_validasi.php
```

Skrip memeriksa batas nama (100/101 karakter), WhatsApp (9/10/13/14 digit), format `+62`,
layanan kosong/tidak ada, serta batas kapasitas **19 vs 20 antrean aktif**. Semua perubahan
data dilakukan dalam transaksi dan di-rollback, jadi data demo tetap aman.

Hasil pengujian saat pengembangan: **25 kasus lulus, 0 gagal**.

### Skenario BVA singkat

| Field | Nilai batas | Hasil |
|---|---|---|
| Nama | 100 karakter | valid |
| Nama | 101 karakter | ditolak |
| WhatsApp | 9 digit | ditolak |
| WhatsApp | 10 digit | valid |
| WhatsApp | 13 digit | valid |
| WhatsApp | 14 digit | ditolak |
| Antrean aktif | 19 | pendaftaran diterima |
| Antrean aktif | 20 | ditolak (kapasitas penuh) |

---

## 9. Catatan

- Aplikasi memakai CDN Bootstrap 5 dan Bootstrap Icons, sehingga tampilan optimal saat
  terhubung internet. Tanpa internet, fungsionalitas PHP/MySQL tetap berjalan.
- Tidak ada file login/autentikasi dalam bentuk apa pun.
- Scaffold Laravel yang sebelumnya ada di folder ini sudah dihapus agar sesuai ketentuan
  tugas (PHP Native).
