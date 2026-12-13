<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = koneksi();

$kode       = '';
$antrean    = null;
$tidakAda   = false;
$diDepan    = 0;
$estimasi   = 0;
$dilayani   = null;
$tanggalCek = tanggalHariIni();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim((string) ($_POST['kode_referensi'] ?? ''));
} elseif (isset($_GET['kode'])) {
    $kode = trim((string) ($_GET['kode']));
}

if ($kode !== '') {
    $antrean = cariAntreanByKode($pdo, $kode);

    if ($antrean === null) {
        $tidakAda = true;
    } else {
        $tanggalCek = $antrean['tanggal_antrean'];
        $dilayani   = antreanSedangDilayani($pdo, $tanggalCek);
        $diDepan    = hitungDiDepan($pdo, $antrean);
        $estimasi   = estimasiTunggu($pdo, $antrean);
    }
}

if ($antrean !== null && $dilayani === null) {
    $dilayani = antreanSedangDilayani($pdo, $tanggalCek);
}

$urutanStatus = [STATUS_MENUNGGU, STATUS_DIPANGGIL, STATUS_DILAYANI, STATUS_SELESAI];
$indeksStatus = $antrean !== null ? array_search($antrean['status'], $urutanStatus, true) : false;

$judul   = 'Cek Status Antrean';
$halaman = 'status_antrean.php';
require __DIR__ . '/includes/header.php';
?>

<section class="container py-4 py-lg-5">
    <div class="text-center mb-4">
        <div class="section-kicker">Lacak Antrean</div>
        <h1 class="section-title h2 mb-2">Cek Status Antrean</h1>
        <p class="text-muted mb-0">Masukkan kode referensi yang Anda terima saat mendaftar.</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="bq-card p-3 p-lg-4 mb-4">
                <form action="status_antrean.php" method="post" class="row g-2 align-items-end">
                    <div class="col-md-8">
                        <label for="kode_referensi" class="form-label">Kode Referensi</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                            <input type="text" class="form-control kode-referensi text-uppercase" id="kode_referensi"
                                   name="kode_referensi" placeholder="BQ-XXXXXX" maxlength="20"
                                   value="<?= e($kode) ?>" autocomplete="off" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-gold w-100 py-2">
                            <i class="bi bi-search me-1"></i>Cari Antrean
                        </button>
                    </div>
                </form>
                <p class="small text-muted mb-0 mt-2">
                    Contoh kode demo: <span class="kode-referensi">BQ-DEMO04</span>
                </p>
            </div>

            <?php if ($tidakAda): ?>
                <div class="bq-card p-4 text-center border-danger-subtle">
                    <i class="bi bi-exclamation-octagon display-5 text-danger d-block mb-2"></i>
                    <h2 class="h5 fw-bold">Data antrean tidak ditemukan</h2>
                    <p class="text-muted mb-0">
                        Kode referensi <span class="kode-referensi"><?= e($kode) ?></span> tidak terdaftar.
                        Periksa kembali kode Anda atau hubungi petugas barbershop.
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($antrean !== null): ?>
                <div class="bq-card overflow-hidden">
                    <div class="bq-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="section-kicker">Kode <?= e($antrean['kode_referensi']) ?></div>
                            <h2 class="h5 fw-bold mb-0">Detail Antrean</h2>
                        </div>
                        <span class="badge <?= e(kelasBadgeStatus($antrean['status'])) ?> fs-6">
                            <?= e($antrean['status']) ?>
                        </span>
                    </div>

                    <div class="p-3 p-lg-4">
                        <?php if ($antrean['status'] === STATUS_DIBATALKAN): ?>
                            <div class="alert alert-secondary mb-4">
                                <i class="bi bi-x-circle me-1"></i>Antrean ini telah dibatalkan dan tidak dihitung sebagai antrean aktif.
                            </div>
                        <?php elseif ($antrean['status'] === STATUS_SELESAI): ?>
                            <div class="alert alert-success mb-4">
                                <i class="bi bi-check2-circle me-1"></i>Terima kasih! Antrean ini sudah selesai dilayani.
                            </div>
                        <?php endif; ?>

                        <div class="row g-3 align-items-center">
                            <div class="col-md-4 text-center">
                                <div class="text-muted small text-uppercase" style="letter-spacing:.14em;">Nomor Antrean</div>
                                <div class="nomor-besar"><?= (int) $antrean['nomor_antrean'] ?></div>
                                <div class="small text-muted"><?= e(tanggalIndonesia($tanggalCek)) ?></div>
                            </div>
                            <div class="col-md-8">
                                <div class="bukti-row">
                                    <span class="label">Nama Pelanggan</span>
                                    <span class="value"><?= e(maskNama($antrean['nama'])) ?></span>
                                </div>
                                <div class="bukti-row">
                                    <span class="label">Jenis Layanan</span>
                                    <span class="value"><?= e($antrean['nama_layanan']) ?>
                                        <span class="text-muted fw-normal">(<?= (int) $antrean['durasi'] ?> menit)</span>
                                    </span>
                                </div>
                                <div class="bukti-row">
                                    <span class="label">Waktu Pendaftaran</span>
                                    <span class="value"><?= e(formatWaktu($antrean['waktu_daftar'])) ?> WITA</span>
                                </div>
                                <div class="bukti-row">
                                    <span class="label">Metode</span>
                                    <span class="value"><?= e(labelMetode($antrean['metode_pendaftaran'])) ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-sm-4">
                                <div class="stat-card">
                                    <div class="stat-label mb-1">Sedang Dilayani</div>
                                    <div class="stat-value">
                                        <?= $dilayani !== null ? '#' . (int) $dilayani['nomor_antrean'] : '&ndash;' ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="stat-card">
                                    <div class="stat-label mb-1">Antrean di Depan</div>
                                    <div class="stat-value">
                                        <?= in_array($antrean['status'], [STATUS_MENUNGGU, STATUS_DIPANGGIL], true) ? $diDepan : 0 ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="stat-card">
                                    <div class="stat-label mb-1">Estimasi Tunggu</div>
                                    <div class="stat-value">
                                        <?= $antrean['status'] === STATUS_MENUNGGU ? $estimasi . ' <span class="fs-6 fw-normal text-muted">menit</span>' : '&ndash;' ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($antrean['status'] === STATUS_MENUNGGU): ?>
                            <div class="alert alert-warning mt-4 mb-0">
                                <i class="bi bi-hourglass-split me-1"></i>
                                <?php if ($diDepan === 0): ?>
                                    Anda adalah antrean berikutnya. Mohon bersiap di barbershop.
                                <?php else: ?>
                                    Masih ada <strong><?= $diDepan ?> pelanggan</strong> di depan Anda.
                                    Perkiraan waktu tunggu sekitar <strong><?= $estimasi ?> menit</strong>.
                                <?php endif; ?>
                            </div>
                        <?php elseif ($antrean['status'] === STATUS_DIPANGGIL): ?>
                            <div class="alert alert-info mt-4 mb-0">
                                <i class="bi bi-megaphone me-1"></i>
                                Nomor Anda sudah dipanggil. Segera menuju kursi barber.
                            </div>
                        <?php elseif ($antrean['status'] === STATUS_DILAYANI): ?>
                            <div class="alert alert-primary mt-4 mb-0">
                                <i class="bi bi-scissors me-1"></i>
                                Anda sedang dilayani. Nikmati layanan dari barber kami!
                            </div>
                        <?php endif; ?>

                        <?php if ($indeksStatus !== false): ?>
                            <div class="status-timeline">
                                <?php foreach ($urutanStatus as $i => $status): ?>
                                    <div class="status-step <?= $i < $indeksStatus ? 'selesai' : ($i === $indeksStatus ? 'aktif' : '') ?>">
                                        <div class="dot">
                                            <i class="bi <?= $i < $indeksStatus ? 'bi-check-lg' : ($status === STATUS_MENUNGGU ? 'bi-hourglass' : ($status === STATUS_DIPANGGIL ? 'bi-megaphone' : ($status === STATUS_DILAYANI ? 'bi-scissors' : 'bi-check2-circle'))) ?>"></i>
                                        </div>
                                        <div class="teks"><?= e($status) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
