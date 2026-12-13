<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo     = koneksi();
$tanggal = tanggalHariIni();
$layanan = daftarLayanan($pdo);

$errors = [];
$hasil  = null;
$input  = ['nama' => '', 'no_whatsapp' => '', 'id_layanan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [
        'nama'        => trim((string) ($_POST['nama'] ?? '')),
        'no_whatsapp' => trim((string) ($_POST['no_whatsapp'] ?? '')),
        'id_layanan'  => trim((string) ($_POST['id_layanan'] ?? '')),
    ];

    $validasi = validasiPendaftaran($pdo, $input);

    if ($validasi['valid']) {
        try {
            $hasil = simpanPendaftaran($pdo, $validasi['data'], METODE_ONLINE);
            $input = ['nama' => '', 'no_whatsapp' => '', 'id_layanan' => ''];
        } catch (Throwable $eksepsi) {
            $errors['umum'] = 'Pendaftaran gagal disimpan. Silakan coba lagi.';
        }
    } else {
        $errors = $validasi['errors'];
    }
}

$antreanAktif = hitungAntreanAktif($pdo, $tanggal);
$sisaKapasitas = max(0, KAPASITAS_HARIAN - $antreanAktif);
$persenKapasitas = min(100, (int) round(($antreanAktif / KAPASITAS_HARIAN) * 100));

$judul   = 'Daftar Antrean';
$halaman = 'daftar_antrean.php';
require __DIR__ . '/includes/header.php';
?>

<section class="container py-4 py-lg-5">
    <div class="text-center mb-4">
        <div class="section-kicker">Pendaftaran Online</div>
        <h1 class="section-title h2 mb-2">Ambil Nomor Antrean Anda</h1>
        <p class="text-muted mb-0">Tanpa login. Isi data di bawah, simpan kode referensi, lalu pantau antrean dari rumah.</p>
    </div>

    <?php if ($hasil !== null): ?>
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="bq-card p-3 p-lg-4">
                    <div class="text-center mb-3">
                        <span class="badge text-bg-success mb-2"><i class="bi bi-check2-circle me-1"></i>Pendaftaran Berhasil</span>
                        <h2 class="section-title h4 mb-1">Simpan Bukti Antrean Ini</h2>
                        <p class="small text-muted mb-0">Tunjukkan kode referensi saat datang ke barbershop.</p>
                    </div>

                    <div class="bukti-tiket">
                        <div class="text-center mb-3">
                            <div class="text-muted small text-uppercase" style="letter-spacing:.14em;">Nomor Antrean</div>
                            <div class="nomor-besar"><?= (int) $hasil['nomor_antrean'] ?></div>
                            <div class="small text-muted"><?= e(tanggalIndonesia($hasil['tanggal_antrean'])) ?></div>
                        </div>

                        <div class="bukti-row">
                            <span class="label">Nama Pelanggan</span>
                            <span class="value"><?= e($hasil['nama']) ?></span>
                        </div>
                        <div class="bukti-row">
                            <span class="label">Jenis Layanan</span>
                            <span class="value"><?= e($hasil['nama_layanan']) ?></span>
                        </div>
                        <div class="bukti-row">
                            <span class="label">Waktu Pendaftaran</span>
                            <span class="value"><?= e(formatWaktu($hasil['waktu_daftar'])) ?> WITA</span>
                        </div>
                        <div class="bukti-row">
                            <span class="label">Metode</span>
                            <span class="value"><?= e(labelMetode($hasil['metode_pendaftaran'])) ?></span>
                        </div>
                        <div class="bukti-row">
                            <span class="label">Kode Referensi</span>
                            <span class="value kode-referensi"><?= e($hasil['kode_referensi']) ?></span>
                        </div>
                    </div>

                    <div class="alert alert-warning small mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Kode referensi wajib disimpan. Kode ini digunakan untuk mengecek status antrean.
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-3 no-print">
                        <button type="button" class="btn btn-gold" data-copy="<?= e($hasil['kode_referensi']) ?>">
                            <i class="bi bi-clipboard me-1"></i>Salin Kode
                        </button>
                        <a href="status_antrean.php?kode=<?= urlencode($hasil['kode_referensi']) ?>" class="btn btn-dark-soft">
                            <i class="bi bi-search me-1"></i>Cek Status
                        </a>
                        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
                            <i class="bi bi-printer me-1"></i>Cetak
                        </button>
                        <a href="daftar_antrean.php" class="btn btn-link text-decoration-none">
                            Daftar antrean lain
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="bq-card p-3 p-lg-4">
                    <h2 class="h5 fw-bold mb-1">Formulir Pendaftaran</h2>
                    <p class="small text-muted mb-4">Semua kolom wajib diisi. Nomor antrean dibuat otomatis oleh sistem.</p>

                    <?php if (isset($errors['umum'])): ?>
                        <div class="alert alert-danger"><?= e($errors['umum']) ?></div>
                    <?php endif; ?>

                    <?php if (isset($errors['kapasitas'])): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-x-octagon me-1"></i><?= e($errors['kapasitas']) ?>
                        </div>
                    <?php endif; ?>

                    <form action="daftar_antrean.php" method="post" data-kirim-sekali novalidate>
                        <div class="mb-3">
                            <label for="nama" class="form-label">Nama Pelanggan <span class="text-danger">*</span></label>
                            <div class="input-group has-validation">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>"
                                       id="nama" name="nama" maxlength="100" placeholder="Contoh: Budi Santoso"
                                       value="<?= e($input['nama']) ?>" required>
                                <?php if (isset($errors['nama'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['nama']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="no_whatsapp" class="form-label">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <div class="input-group has-validation">
                                <span class="input-group-text"><i class="bi bi-whatsapp"></i></span>
                                <input type="tel" class="form-control <?= isset($errors['no_whatsapp']) ? 'is-invalid' : '' ?>"
                                       id="no_whatsapp" name="no_whatsapp" inputmode="numeric" maxlength="20"
                                       placeholder="081234567890" value="<?= e($input['no_whatsapp']) ?>" required>
                                <?php if (isset($errors['no_whatsapp'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['no_whatsapp']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="form-text">Gunakan 10-13 digit dan diawali 08. Contoh: 081234567890.</div>
                        </div>

                        <div class="mb-3">
                            <label for="id_layanan" class="form-label">Jenis Layanan <span class="text-danger">*</span></label>
                            <select class="form-select <?= isset($errors['id_layanan']) ? 'is-invalid' : '' ?>"
                                    id="id_layanan" name="id_layanan" required>
                                <option value="">-- Pilih layanan --</option>
                                <?php foreach ($layanan as $item): ?>
                                    <option value="<?= (int) $item['id_layanan'] ?>"
                                            data-harga="<?= e(formatRupiah($item['harga'])) ?>"
                                            data-durasi="<?= (int) $item['durasi'] ?>"
                                            <?= (string) $input['id_layanan'] === (string) $item['id_layanan'] ? 'selected' : '' ?>>
                                        <?= e($item['nama_layanan']) ?> &mdash; <?= e(formatRupiah($item['harga'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['id_layanan'])): ?>
                                <div class="invalid-feedback d-block"><?= e($errors['id_layanan']) ?></div>
                            <?php endif; ?>
                            <div class="layanan-terpilih mt-2 small" id="info-layanan">
                                Harga dan estimasi durasi tampil setelah layanan dipilih.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-gold w-100 py-2" <?= $sisaKapasitas <= 0 ? 'disabled' : '' ?>>
                            <i class="bi bi-ticket-perforated me-1"></i>
                            <?= $sisaKapasitas > 0 ? 'Daftar Antrean Sekarang' : 'Kapasitas Hari Ini Penuh' ?>
                        </button>
                        <p class="small text-muted text-center mt-3 mb-0">
                            Dengan mendaftar, Anda setuju mengikuti urutan antrean (FIFO) barbershop.
                        </p>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="bq-card p-3 p-lg-4 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-speedometer2 me-1 text-gold"></i>Kapasitas Hari Ini</h2>
                        <span class="small text-muted"><?= $antreanAktif ?>/<?= KAPASITAS_HARIAN ?></span>
                    </div>
                    <div class="capacity-bar mb-2"><span style="width: <?= $persenKapasitas ?>%"></span></div>
                    <p class="small text-muted mb-0">
                        <?= $sisaKapasitas > 0
                            ? 'Tersedia ' . $sisaKapasitas . ' slot antrean aktif lagi. Status Selesai dan Dibatalkan tidak dihitung.'
                            : 'Antrean aktif hari ini sudah mencapai batas maksimal. Silakan daftar kembali besok.' ?>
                    </p>
                </div>

                <div class="bq-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">Yang perlu diketahui</h2>
                    <ul class="list-unstyled small mb-0 d-grid gap-3">
                        <li class="d-flex gap-2">
                            <i class="bi bi-clock-history text-gold"></i>
                            <span>Nomor antrean dimulai dari 1 setiap hari dan berlaku untuk online maupun walk-in.</span>
                        </li>
                        <li class="d-flex gap-2">
                            <i class="bi bi-people text-gold"></i>
                            <span>Maksimal <?= KAPASITAS_HARIAN ?> antrean aktif per hari. Antrean selesai atau batal tidak dihitung.</span>
                        </li>
                        <li class="d-flex gap-2">
                            <i class="bi bi-shield-check text-gold"></i>
                            <span>Tidak perlu membuat akun. Data hanya dipakai untuk keperluan antrean.</span>
                        </li>
                        <li class="d-flex gap-2">
                            <i class="bi bi-hourglass-split text-gold"></i>
                            <span>Perkiraan waktu tunggu dihitung dari total durasi layanan antrean di depan Anda.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
