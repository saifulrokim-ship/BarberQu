-- =====================================================================
-- BarberQ - Sistem Pengelolaan Antrean Barbershop Berbasis Web
-- File database untuk diimpor melalui phpMyAdmin
-- Zona waktu aplikasi: Asia/Makassar
-- =====================================================================

CREATE DATABASE IF NOT EXISTS barberq
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE barberq;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS antrean;
DROP TABLE IF EXISTS layanan;
DROP TABLE IF EXISTS pelanggan;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Tabel pelanggan
-- ---------------------------------------------------------------------
CREATE TABLE pelanggan (
    id_pelanggan  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama          VARCHAR(100) NOT NULL,
    no_whatsapp   VARCHAR(20)  NOT NULL,
    dibuat_pada   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pelanggan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel layanan
-- ---------------------------------------------------------------------
CREATE TABLE layanan (
    id_layanan    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_layanan  VARCHAR(100)  NOT NULL,
    harga         DECIMAL(10,2) NOT NULL DEFAULT 0,
    durasi        INT UNSIGNED  NOT NULL DEFAULT 30,
    dibuat_pada   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_layanan),
    UNIQUE KEY uq_layanan_nama (nama_layanan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel antrean
-- Satu daftar gabungan untuk pendaftaran online dan walk-in.
-- ---------------------------------------------------------------------
CREATE TABLE antrean (
    id_antrean        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pelanggan      INT UNSIGNED NOT NULL,
    id_layanan        INT UNSIGNED NOT NULL,
    nomor_antrean     INT UNSIGNED NOT NULL,
    kode_referensi    VARCHAR(20)  NOT NULL,
    metode_pendaftaran ENUM('online', 'walk-in') NOT NULL DEFAULT 'online',
    tanggal_antrean   DATE         NOT NULL,
    waktu_daftar      DATETIME     NOT NULL,
    status            ENUM('Menunggu', 'Dipanggil', 'Sedang Dilayani', 'Selesai', 'Dibatalkan')
                      NOT NULL DEFAULT 'Menunggu',
    PRIMARY KEY (id_antrean),
    UNIQUE KEY uq_antrean_nomor (tanggal_antrean, nomor_antrean),
    UNIQUE KEY uq_antrean_kode (kode_referensi),
    KEY idx_antrean_tanggal_status (tanggal_antrean, status),
    CONSTRAINT fk_antrean_pelanggan
        FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_antrean_layanan
        FOREIGN KEY (id_layanan) REFERENCES layanan (id_layanan)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Data layanan awal
-- ---------------------------------------------------------------------
INSERT INTO layanan (nama_layanan, harga, durasi) VALUES
    ('Haircut',              50000.00, 30),
    ('Haircut + Wash',       75000.00, 45),
    ('Haircut + Styling',    90000.00, 60),
    ('Haircut + Beard Trim', 80000.00, 45);

-- ---------------------------------------------------------------------
-- Data contoh untuk hari ini (langsung dapat didemonstrasikan)
-- Kode referensi contoh: BQ-DEMO01 s.d. BQ-DEMO06
-- ---------------------------------------------------------------------
INSERT INTO pelanggan (nama, no_whatsapp) VALUES
    ('Budi Santoso',   '081234567890'),
    ('Andi Wijaya',    '081298765432'),
    ('Rizky Pratama',  '082211334455'),
    ('Fajar Nugroho',  '085755667788'),
    ('Dimas Saputra',  '081344556677'),
    ('Yoga Prasetya',  '081255667799');

INSERT INTO antrean
    (id_pelanggan, id_layanan, nomor_antrean, kode_referensi, metode_pendaftaran, tanggal_antrean, waktu_daftar, status)
VALUES
    (1, 1, 1, 'BQ-DEMO01', 'online',  CURDATE(), NOW() - INTERVAL 120 MINUTE, 'Selesai'),
    (2, 2, 2, 'BQ-DEMO02', 'walk-in', CURDATE(), NOW() - INTERVAL 95 MINUTE,  'Selesai'),
    (3, 3, 3, 'BQ-DEMO03', 'online',  CURDATE(), NOW() - INTERVAL 55 MINUTE,  'Sedang Dilayani'),
    (4, 1, 4, 'BQ-DEMO04', 'walk-in', CURDATE(), NOW() - INTERVAL 35 MINUTE,  'Menunggu'),
    (5, 4, 5, 'BQ-DEMO05', 'online',  CURDATE(), NOW() - INTERVAL 20 MINUTE,  'Menunggu'),
    (6, 1, 6, 'BQ-DEMO06', 'online',  CURDATE(), NOW() - INTERVAL 10 MINUTE,  'Dibatalkan');
