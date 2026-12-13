<?php
/**
 * Konfigurasi database BarberQ.
 *
 * Ubah nilai konstanta di bawah ini jika kredensial MySQL Anda berbeda.
 * Default: XAMPP / Laragon (user root tanpa password).
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Makassar');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'barberq');
define('DB_USER', 'root');
define('DB_PASS', '');

define('NAMA_APLIKASI', 'BarberQ');
define('NAMA_BARBERSHOP', 'BarberQ Barbershop');
define('KAPASITAS_HARIAN', 20);

/**
 * Membuat (sekali saja) koneksi PDO ke database barberq.
 */
function koneksi(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            . '<title>Koneksi Database Gagal</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#111;color:#eee;padding:48px;line-height:1.6}'
            . 'code{background:#222;padding:2px 6px;border-radius:4px;color:#d4af37}</style></head><body>'
            . '<h1>Koneksi database gagal</h1>'
            . '<p>Pastikan MySQL sudah berjalan dan database <code>' . DB_NAME . '</code> sudah diimpor dari '
            . '<code>database/barberq.sql</code>.</p>'
            . '<p>Periksa juga pengaturan koneksi di <code>config/database.php</code>.</p>'
            . '<p><small>Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</small></p>'
            . '</body></html>';
        exit;
    }

    return $pdo;
}
