<?php
require_once __DIR__ . '/functions.php';

$halaman  = $halaman ?? 'index.php';
$judul    = $judul ?? 'Beranda';
$fileAktif = basename($_SERVER['PHP_SELF'] ?? 'index.php');

$menu = [
    'index.php'               => 'Beranda',
    'daftar_antrean.php'      => 'Daftar Antrean',
    'status_antrean.php'      => 'Cek Status',
    'pengelolaan_antrean.php' => 'Pengelolaan Antrean',
    'pengelolaan_layanan.php' => 'Pengelolaan Layanan',
];

$pesan = trim((string) ($_GET['pesan'] ?? ''));
$tipePesan = (string) ($_GET['tipe'] ?? 'success');
if (!in_array($tipePesan, ['success', 'danger', 'warning', 'info'], true)) {
    $tipePesan = 'success';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="BarberQ - Sistem pengelolaan antrean barbershop berbasis web. Daftar antrean online dan pantau status tanpa perlu login.">
    <title><?= e($judul) ?> &middot; <?= e(NAMA_APLIKASI) ?></title>
    <link rel="icon" href="assets/images/logo.svg" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-xl navbar-dark bq-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <img src="assets/images/logo.svg" alt="Logo BarberQ" width="38" height="38">
            <span class="brand-text">Barber<span class="text-gold">Q</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama"
                aria-controls="menuUtama" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <?php foreach ($menu as $berkas => $label): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $fileAktif === $berkas ? 'active' : '' ?>"
                           href="<?= e($berkas) ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="nav-item ms-lg-3 my-2 my-lg-0">
                    <a class="btn btn-gold btn-sm w-100" href="daftar_antrean.php">
                        <i class="bi bi-plus-circle me-1"></i>Daftar Sekarang
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main id="konten">
    <?php if ($pesan !== ''): ?>
        <div class="container mt-3">
            <div class="alert alert-<?= e($tipePesan) ?> alert-dismissible fade show bq-alert" role="alert">
                <i class="bi bi-info-circle me-2"></i><?= e($pesan) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        </div>
    <?php endif; ?>
