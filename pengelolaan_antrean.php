<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = koneksi();

$errorsWalkin = [];
$inputWalkin  = ['nama' => '', 'no_whatsapp' => '', 'id_layanan' => ''];

/* ---------------------------------------------------------------------
 * Proses aksi pengelolaan (POST)
 * ------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi  = (string) ($_POST['aksi'] ?? '');
    $pesan = '';
    $tipe  = 'success';

    switch ($aksi) {
        case 'walkin':
            $inputWalkin = [
                'nama'        => trim((string) ($_POST['nama'] ?? '')),
                'no_whatsapp' => trim((string) ($_POST['no_whatsapp'] ?? '')),
                'id_layanan'  => trim((string) ($_POST['id_layanan'] ?? '')),
            ];

            $validasi = validasiPendaftaran($pdo, $inputWalkin);

            if ($validasi['valid']) {
                try {
                    $baru  = simpanPendaftaran($pdo, $validasi['data'], METODE_WALK_IN);
                    $pesan = 'Pelanggan walk-in ' . $baru['nama'] . ' terdaftar dengan nomor antrean #'
                        . $baru['nomor_antrean'] . '.';
                } catch (Throwable $eksepsi) {
                    $pesan = 'Pendaftaran walk-in gagal disimpan. Silakan coba lagi.';
                    $tipe  = 'danger';
                }
            } else {
                // Tampilkan kembali formulir walk-in beserta pesan kesalahannya.
                $errorsWalkin = $validasi['errors'];
                $pesan        = 'Pendaftaran walk-in belum valid. Periksa kembali data yang diisi.';
                $tipe         = 'danger';
            }
            break;

        case 'panggil':
            $hasil = panggilAntreanBerikutnya($pdo);
            $pesan = $hasil['pesan'];
            $tipe  = $hasil['ok'] ? 'success' : 'warning';
            break;

        case 'status':
            $idAntrean  = (int) ($_POST['id_antrean'] ?? 0);
            $statusBaru = (string) ($_POST['status'] ?? '');
            $hasil      = ubahStatusAntrean($pdo, $idAntrean, $statusBaru);
            $pesan      = $hasil['pesan'];
            $tipe       = $hasil['ok'] ? 'success' : 'danger';
            break;

        case 'batal':
            $idAntrean = (int) ($_POST['id_antrean'] ?? 0);
            $hasil     = ubahStatusAntrean($pdo, $idAntrean, STATUS_DIBATALKAN);
            $pesan     = $hasil['pesan'];
            $tipe      = $hasil['ok'] ? 'success' : 'danger';
            break;

        default:
            $pesan = 'Aksi tidak dikenali.';
            $tipe  = 'danger';
    }

    if ($errorsWalkin === []) {
        $tujuan = 'pengelolaan_antrean.php?pesan=' . rawurlencode($pesan) . '&tipe=' . rawurlencode($tipe);
        header('Location: ' . $tujuan);
        exit;
    }
}

/* ---------------------------------------------------------------------
 * Data halaman
 * ------------------------------------------------------------------- */
$tanggal = tanggalHariIni();

$dariFilter = (string) ($_GET['tanggal'] ?? '');
if ($dariFilter !== '') {
    $uji = DateTime::createFromFormat('Y-m-d', $dariFilter);
    if ($uji !== false && $uji->format('Y-m-d') === $dariFilter) {
        $tanggal = $dariFilter;
    }
}

$layanan       = daftarLayanan($pdo);
$antreanAktif  = daftarAntreanHariIni($pdo, $tanggal, STATUS_AKTIF);
$riwayat       = daftarAntreanHariIni($pdo, $tanggal, STATUS_RIWAYAT);
$sedangDilayani = antreanSedangDilayani($pdo, $tanggal);
$menunggu      = antreanDenganStatus($pdo, $tanggal, STATUS_MENUNGGU);
$jumlahAktif   = hitungAntreanAktif($pdo, $tanggal);
$sisaKapasitas = max(0, KAPASITAS_HARIAN - $jumlahAktif);
$persen        = min(100, (int) round(($jumlahAktif / KAPASITAS_HARIAN) * 100));
$adaDipanggil  = antreanDenganStatus($pdo, $tanggal, STATUS_DIPANGGIL, 1) !== [];

$jumlahSelesai = 0;
$jumlahBatal   = 0;
foreach ($riwayat as $barisRiwayat) {
    if ($barisRiwayat['status'] === STATUS_SELESAI) {
        $jumlahSelesai++;
    } else {
        $jumlahBatal++;
    }
}

$judul   = 'Pengelolaan Antrean';
$halaman = 'pengelolaan_antrean.php';
require __DIR__ . '/includes/header.php';
?>

<section class="container py-4 py-lg-5">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <div class="section-kicker">Meja Petugas</div>
            <h1 class="section-title h2 mb-1">Pengelolaan Antrean</h1>
            <p class="text-muted mb-0">Satu daftar gabungan untuk pelanggan online dan walk-in (FIFO).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form action="pengelolaan_antrean.php" method="post" data-kirim-sekali>
                <input type="hidden" name="aksi" value="panggil">
                <button type="submit" class="btn btn-gold px-3">
                    <i class="bi bi-megaphone me-1"></i>Panggil Antrean Berikutnya
                </button>
            </form>
            <button class="btn btn-dark-soft" type="button" data-bs-toggle="collapse" data-bs-target="#formWalkin"
                    aria-expanded="<?= $errorsWalkin !== [] ? 'true' : 'false' ?>" aria-controls="formWalkin">
                <i class="bi bi-person-plus me-1"></i>Tambah Walk-in
            </button>
        </div>
    </div>

    <?php if ($errorsWalkin !== []): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-1"></i><?= e($pesan ?? 'Pendaftaran walk-in belum valid.') ?>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label mb-1">Antrean Aktif</div>
                <div class="stat-value"><?= $jumlahAktif ?> <span class="fs-6 fw-normal text-muted">/ <?= KAPASITAS_HARIAN ?></span></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label mb-1">Menunggu</div>
                <div class="stat-value"><?= count($menunggu) ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label mb-1">Sedang Dilayani</div>
                <div class="stat-value">
                    <?= $sedangDilayani !== null ? '#' . (int) $sedangDilayani['nomor_antrean'] : '&ndash;' ?>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label mb-1">Selesai / Batal</div>
                <div class="stat-value"><?= $jumlahSelesai ?> <span class="fs-6 fw-normal text-muted">/ <?= $jumlahBatal ?></span></div>
            </div>
        </div>
    </div>

    <div class="bq-card p-3 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small fw-semibold">Kapasitas antrean aktif</span>
            <span class="small text-muted"><?= $jumlahAktif ?>/<?= KAPASITAS_HARIAN ?> &middot; sisa <?= $sisaKapasitas ?> slot</span>
        </div>
        <div class="capacity-bar"><span style="width: <?= $persen ?>%"></span></div>
        <?php if ($sedangDilayani !== null): ?>
            <div class="alert alert-primary small mt-3 mb-0">
                <i class="bi bi-scissors me-1"></i>
                Sedang melayani <strong>#<?= (int) $sedangDilayani['nomor_antrean'] ?></strong>
                (<?= e($sedangDilayani['nama']) ?> &middot; <?= e($sedangDilayani['nama_layanan']) ?>).
                Antrean berikutnya baru dapat dipanggil setelah pelayanan ini selesai.
            </div>
        <?php elseif ($adaDipanggil): ?>
            <div class="alert alert-info small mt-3 mb-0">
                <i class="bi bi-megaphone me-1"></i>
                Ada pelanggan berstatus Dipanggil. Tandai Sedang Dilayani atau batalkan sebelum memanggil antrean lain.
            </div>
        <?php endif; ?>
    </div>

    <div class="collapse <?= $errorsWalkin !== [] ? 'show' : '' ?> mb-4" id="formWalkin">
        <div class="bq-card p-3 p-lg-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-plus me-1 text-gold"></i>Pendaftaran Walk-in</h2>
            <form action="pengelolaan_antrean.php" method="post" data-kirim-sekali class="row g-3" novalidate>
                <input type="hidden" name="aksi" value="walkin">
                <div class="col-md-4">
                    <label for="walkin_nama" class="form-label">Nama Pelanggan <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errorsWalkin['nama']) ? 'is-invalid' : '' ?>"
                           id="walkin_nama" name="nama" maxlength="100" value="<?= e($inputWalkin['nama']) ?>" required>
                    <?php if (isset($errorsWalkin['nama'])): ?>
                        <div class="invalid-feedback"><?= e($errorsWalkin['nama']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="walkin_wa" class="form-label">Nomor WhatsApp <span class="text-danger">*</span></label>
                    <input type="tel" class="form-control <?= isset($errorsWalkin['no_whatsapp']) ? 'is-invalid' : '' ?>"
                           id="walkin_wa" name="no_whatsapp" maxlength="20" inputmode="numeric"
                           value="<?= e($inputWalkin['no_whatsapp']) ?>" required>
                    <?php if (isset($errorsWalkin['no_whatsapp'])): ?>
                        <div class="invalid-feedback"><?= e($errorsWalkin['no_whatsapp']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="walkin_layanan" class="form-label">Jenis Layanan <span class="text-danger">*</span></label>
                    <select class="form-select <?= isset($errorsWalkin['id_layanan']) ? 'is-invalid' : '' ?>"
                            id="walkin_layanan" name="id_layanan" required>
                        <option value="">-- Pilih layanan --</option>
                        <?php foreach ($layanan as $item): ?>
                            <option value="<?= (int) $item['id_layanan'] ?>"
                                <?= (string) $inputWalkin['id_layanan'] === (string) $item['id_layanan'] ? 'selected' : '' ?>>
                                <?= e($item['nama_layanan']) ?> &mdash; <?= e(formatRupiah($item['harga'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errorsWalkin['id_layanan'])): ?>
                        <div class="invalid-feedback"><?= e($errorsWalkin['id_layanan']) ?></div>
                    <?php endif; ?>
                </div>
                <?php if (isset($errorsWalkin['kapasitas'])): ?>
                    <div class="col-12">
                        <div class="alert alert-danger mb-0 small"><?= e($errorsWalkin['kapasitas']) ?></div>
                    </div>
                <?php endif; ?>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-gold" <?= $sisaKapasitas <= 0 ? 'disabled' : '' ?>>
                        <i class="bi bi-check2 me-1"></i>Simpan Walk-in
                    </button>
                    <span class="small text-muted align-self-center">
                        Nomor antrean dibuat otomatis, sisa <?= $sisaKapasitas ?> slot hari ini.
                    </span>
                </div>
            </form>
        </div>
    </div>

    <div class="bq-card overflow-hidden mb-4">
        <div class="bq-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h5 fw-bold mb-0">Antrean Aktif</h2>
                <span class="small text-muted"><?= e(tanggalIndonesia($tanggal)) ?></span>
            </div>
            <span class="badge text-bg-light border"><?= count($antreanAktif) ?> antrean</span>
        </div>

        <?php if ($antreanAktif === []): ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                Tidak ada antrean aktif. Tambahkan pelanggan walk-in atau tunggu pendaftaran online.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bq align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pelanggan</th>
                            <th>Layanan</th>
                            <th>Metode</th>
                            <th>Daftar</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($antreanAktif as $antrean): ?>
                            <tr>
                                <td><span class="queue-number"><?= (int) $antrean['nomor_antrean'] ?></span></td>
                                <td>
                                    <span class="d-block fw-semibold"><?= e($antrean['nama']) ?></span>
                                    <a href="https://wa.me/<?= e(preg_replace('/^0/', '62', $antrean['no_whatsapp'])) ?>"
                                       target="_blank" rel="noopener" class="small text-decoration-none">
                                        <i class="bi bi-whatsapp me-1"></i><?= e($antrean['no_whatsapp']) ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="d-block"><?= e($antrean['nama_layanan']) ?></span>
                                    <span class="small text-muted"><?= (int) $antrean['durasi'] ?> menit &middot; <?= e(formatRupiah($antrean['harga'])) ?></span>
                                </td>
                                <td>
                                    <span class="badge <?= $antrean['metode_pendaftaran'] === METODE_WALK_IN ? 'text-bg-dark' : 'text-bg-light border' ?>">
                                        <?= e(labelMetode($antrean['metode_pendaftaran'])) ?>
                                    </span>
                                    <span class="d-block small text-muted mt-1 kode-referensi"><?= e($antrean['kode_referensi']) ?></span>
                                </td>
                                <td><?= e(formatWaktu($antrean['waktu_daftar'])) ?></td>
                                <td><span class="badge <?= e(kelasBadgeStatus($antrean['status'])) ?>"><?= e($antrean['status']) ?></span></td>
                                <td class="text-end">
                                    <div class="d-flex flex-wrap gap-1 justify-content-end">
                                        <?php if ($antrean['status'] === STATUS_MENUNGGU): ?>
                                            <form action="pengelolaan_antrean.php" method="post">
                                                <input type="hidden" name="aksi" value="status">
                                                <input type="hidden" name="id_antrean" value="<?= (int) $antrean['id_antrean'] ?>">
                                                <input type="hidden" name="status" value="<?= e(STATUS_DIPANGGIL) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-gold">
                                                    <i class="bi bi-megaphone"></i> Panggil
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (in_array($antrean['status'], [STATUS_MENUNGGU, STATUS_DIPANGGIL], true)): ?>
                                            <form action="pengelolaan_antrean.php" method="post">
                                                <input type="hidden" name="aksi" value="batal">
                                                <input type="hidden" name="id_antrean" value="<?= (int) $antrean['id_antrean'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        data-confirm="Batalkan antrean #<?= (int) $antrean['nomor_antrean'] ?> atas nama <?= e($antrean['nama']) ?>?">
                                                    <i class="bi bi-x-circle"></i> Batal
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($antrean['status'] === STATUS_DIPANGGIL): ?>
                                            <form action="pengelolaan_antrean.php" method="post">
                                                <input type="hidden" name="aksi" value="status">
                                                <input type="hidden" name="id_antrean" value="<?= (int) $antrean['id_antrean'] ?>">
                                                <input type="hidden" name="status" value="<?= e(STATUS_DILAYANI) ?>">
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-scissors"></i> Dilayani
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($antrean['status'] === STATUS_DILAYANI): ?>
                                            <form action="pengelolaan_antrean.php" method="post">
                                                <input type="hidden" name="aksi" value="status">
                                                <input type="hidden" name="id_antrean" value="<?= (int) $antrean['id_antrean'] ?>">
                                                <input type="hidden" name="status" value="<?= e(STATUS_SELESAI) ?>">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="bi bi-check2-circle"></i> Selesai
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="bq-card overflow-hidden">
        <div class="bq-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h5 fw-bold mb-0">Riwayat Antrean</h2>
                <span class="small text-muted">Antrean Selesai dan Dibatalkan</span>
            </div>
            <form action="pengelolaan_antrean.php" method="get" class="d-flex gap-2 align-items-center">
                <label for="tanggal" class="small text-muted mb-0">Tanggal</label>
                <input type="date" class="form-control form-control-sm" id="tanggal" name="tanggal"
                       value="<?= e($tanggal) ?>" style="width: 165px;">
                <button type="submit" class="btn btn-sm btn-dark-soft">Lihat</button>
            </form>
        </div>

        <?php if ($riwayat === []): ?>
            <div class="empty-state">
                <i class="bi bi-clock-history"></i>
                Belum ada riwayat antrean pada tanggal ini.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bq align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pelanggan</th>
                            <th>Layanan</th>
                            <th>Metode</th>
                            <th>Waktu Daftar</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat as $antrean): ?>
                            <tr>
                                <td><span class="queue-number" style="background:#ece8df;color:#4a4a52;"><?= (int) $antrean['nomor_antrean'] ?></span></td>
                                <td>
                                    <span class="d-block fw-semibold"><?= e($antrean['nama']) ?></span>
                                    <span class="small text-muted"><?= e($antrean['no_whatsapp']) ?></span>
                                </td>
                                <td><?= e($antrean['nama_layanan']) ?></td>
                                <td><?= e(labelMetode($antrean['metode_pendaftaran'])) ?></td>
                                <td><?= e(formatWaktu($antrean['waktu_daftar'])) ?></td>
                                <td><span class="badge <?= e(kelasBadgeStatus($antrean['status'])) ?>"><?= e($antrean['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
