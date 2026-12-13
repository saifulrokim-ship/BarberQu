<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo     = koneksi();
$tanggal = tanggalHariIni();

$antreanAktif   = hitungAntreanAktif($pdo, $tanggal);
$sisaKapasitas  = max(0, KAPASITAS_HARIAN - $antreanAktif);
$sedangDilayani = antreanSedangDilayani($pdo, $tanggal);
$jumlahMenunggu = count(antreanDenganStatus($pdo, $tanggal, STATUS_MENUNGGU));
$jumlahSelesai  = count(antreanDenganStatus($pdo, $tanggal, STATUS_SELESAI));
$layanan        = daftarLayanan($pdo);
$antreanHariIni = daftarAntreanHariIni($pdo, $tanggal);

$judul   = 'Beranda';
$halaman = 'index.php';
require __DIR__ . '/includes/header.php';
?>

<section class="bq-hero">
    <div class="container bq-hero-content">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="hero-eyebrow"><i class="bi bi-scissors"></i> Barbershop Antrean Digital</span>
                <h1 class="hero-title">
                    Ganteng Maksimal<br>Tanpa <span class="text-gold">Antre Lama</span>
                </h1>
                <p class="hero-subtitle">
                    Daftar antrean barbershop secara online, dapatkan nomor dan kode referensi,
                    lalu pantau sisa antrean dari mana saja. Tidak perlu membuat akun.
                </p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="daftar_antrean.php" class="btn btn-gold btn-lg px-4">
                        <i class="bi bi-plus-circle me-2"></i>Daftar Antrean
                    </a>
                    <a href="status_antrean.php" class="btn btn-outline-gold btn-lg px-4">
                        <i class="bi bi-search me-2"></i>Cek Status
                    </a>
                </div>
                <p class="small text-secondary-light mt-4 mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Kapasitas hari ini: <?= $antreanAktif ?>/<?= KAPASITAS_HARIAN ?> antrean aktif.
                    <?= $sisaKapasitas > 0 ? 'Masih tersedia ' . $sisaKapasitas . ' slot.' : 'Antrean hari ini sudah penuh.' ?>
                </p>
            </div>
            <div class="col-lg-5">
                <div class="hero-ticket">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="label">Sedang Dilayani</span>
                        <span class="badge text-bg-<?= $sedangDilayani ? 'primary' : 'secondary' ?>">
                            <?= $sedangDilayani ? 'Berlangsung' : 'Kosong' ?>
                        </span>
                    </div>
                    <?php if ($sedangDilayani): ?>
                        <div class="nomor">#<?= (int) $sedangDilayani['nomor_antrean'] ?></div>
                        <p class="mb-1 mt-2 text-white"><?= e(maskNama($sedangDilayani['nama'])) ?></p>
                        <p class="small text-secondary-light mb-3">
                            <?= e($sedangDilayani['nama_layanan']) ?> &middot;
                            <?= (int) $sedangDilayani['durasi'] ?> menit
                        </p>
                    <?php else: ?>
                        <div class="nomor">&ndash;</div>
                        <p class="small text-secondary-light mb-3 mt-2">
                            Belum ada pelanggan yang sedang dilayani saat ini.
                        </p>
                    <?php endif; ?>
                    <div class="row g-2 text-center">
                        <div class="col-6">
                            <div class="p-2 rounded" style="background: rgba(255,255,255,.05);">
                                <div class="label">Menunggu</div>
                                <div class="fs-4 text-white"><?= $jumlahMenunggu ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 rounded" style="background: rgba(255,255,255,.05);">
                                <div class="label">Selesai</div>
                                <div class="fs-4 text-white"><?= $jumlahSelesai ?></div>
                            </div>
                        </div>
                    </div>
                    <a href="pengelolaan_antrean.php" class="btn btn-outline-gold btn-sm w-100 mt-3">
                        <i class="bi bi-person-workspace me-1"></i>Buka Pengelolaan
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="row g-3">
        <div class="col-6 col-lg-3">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-value"><?= $antreanAktif ?></div>
                    <div class="stat-label">Antrean Aktif</div>
                </div>
                <span class="stat-icon"><i class="bi bi-people"></i></span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-value"><?= $jumlahMenunggu ?></div>
                    <div class="stat-label">Menunggu</div>
                </div>
                <span class="stat-icon"><i class="bi bi-hourglass-split"></i></span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-value"><?= $jumlahSelesai ?></div>
                    <div class="stat-label">Selesai</div>
                </div>
                <span class="stat-icon"><i class="bi bi-check2-circle"></i></span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-value"><?= $sisaKapasitas ?></div>
                    <div class="stat-label">Sisa Slot</div>
                </div>
                <span class="stat-icon"><i class="bi bi-ticket-perforated"></i></span>
            </div>
        </div>
    </div>
</section>

<section class="container pb-5">
    <div class="row g-4 align-items-start">
        <div class="col-lg-7">
            <div class="d-flex justify-content-between align-items-end mb-3">
                <div>
                    <div class="section-kicker">Live</div>
                    <h2 class="section-title h4 mb-0">Antrean Hari Ini</h2>
                </div>
                <span class="small text-muted"><?= e(tanggalIndonesia($tanggal)) ?></span>
            </div>
            <div class="bq-card overflow-hidden">
                <?php if ($antreanHariIni === []): ?>
                    <div class="empty-state">
                        <i class="bi bi-calendar-x"></i>
                        Belum ada antrean hari ini. Jadilah yang pertama!
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bq align-middle">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Layanan</th>
                                    <th>Metode</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($antreanHariIni as $antrean): ?>
                                    <tr>
                                        <td><span class="queue-number"><?= (int) $antrean['nomor_antrean'] ?></span></td>
                                        <td>
                                            <span class="d-block fw-semibold"><?= e(maskNama($antrean['nama'])) ?></span>
                                            <span class="small text-muted"><?= e(formatWaktu($antrean['waktu_daftar'])) ?> WITA</span>
                                        </td>
                                        <td><?= e($antrean['nama_layanan']) ?></td>
                                        <td>
                                            <span class="badge <?= $antrean['metode_pendaftaran'] === METODE_WALK_IN ? 'text-bg-dark' : 'text-bg-light border' ?>">
                                                <?= e(labelMetode($antrean['metode_pendaftaran'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?= e(kelasBadgeStatus($antrean['status'])) ?>">
                                                <?= e($antrean['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="section-kicker">Daftar Layanan</div>
            <h2 class="section-title h4 mb-3">Harga &amp; Durasi</h2>
            <div class="bq-card p-3">
                <ul class="list-unstyled mb-0">
                    <?php foreach ($layanan as $item): ?>
                        <li class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div class="fw-semibold"><?= e($item['nama_layanan']) ?></div>
                                <div class="small text-muted"><?= (int) $item['durasi'] ?> menit</div>
                            </div>
                            <span class="fw-semibold"><?= e(formatRupiah($item['harga'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($layanan === []): ?>
                    <p class="text-muted small mb-0 py-3 text-center">Belum ada layanan. Tambahkan melalui halaman Pengelolaan Layanan.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="container pb-5">
    <div class="text-center mb-4">
        <div class="section-kicker">Mudah &amp; Cepat</div>
        <h2 class="section-title h3 mb-2">Tiga Langkah Menuju Kursi Barber</h2>
        <p class="text-muted mb-0">Tanpa login, tanpa akun. Cukup isi data dan simpan kode referensi Anda.</p>
    </div>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="service-card h-100">
                <span class="step-number mb-3">1</span>
                <h3 class="h6 fw-bold">Daftar Antrean</h3>
                <p class="small text-muted mb-0">Isi nama, nomor WhatsApp, dan pilih layanan. Sistem membuat nomor antrean serta kode referensi unik.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="service-card h-100">
                <span class="step-number mb-3">2</span>
                <h3 class="h6 fw-bold">Pantau Status</h3>
                <p class="small text-muted mb-0">Gunakan kode referensi untuk melihat posisi antrean, nomor yang sedang dilayani, dan perkiraan waktu tunggu.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="service-card h-100">
                <span class="step-number mb-3">3</span>
                <h3 class="h6 fw-bold">Datang Tepat Waktu</h3>
                <p class="small text-muted mb-0">Anda tidak perlu menunggu lama di barbershop. Datanglah mendekati giliran dan nikmati potongan terbaik.</p>
            </div>
        </div>
    </div>
</section>

<section class="container pb-5">
    <div class="bq-card p-4 p-lg-5" style="background: linear-gradient(140deg, #0b0b0c, #1b1b20); border: 0;">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <h2 class="section-title text-white h3 mb-2">Antrean penuh? Daftar lebih awal besok.</h2>
                <p class="text-secondary-light mb-0">
                    Setiap hari tersedia maksimal <?= KAPASITAS_HARIAN ?> antrean aktif. Nomor antrean dimulai dari 1 setiap hari,
                    dan pendaftaran online maupun walk-in digabung dalam satu daftar FIFO.
                </p>
            </div>
            <div class="col-lg-5 text-lg-end">
                <a href="daftar_antrean.php" class="btn btn-gold btn-lg px-4">
                    <i class="bi bi-ticket-perforated me-2"></i>Ambil Nomor Antrean
                </a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
