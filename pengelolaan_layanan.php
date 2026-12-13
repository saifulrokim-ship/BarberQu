<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = koneksi();

$errors = [];
$form   = ['id_layanan' => '', 'nama_layanan' => '', 'harga' => '', 'durasi' => ''];
$mode   = 'tambah';

/* ---------------------------------------------------------------------
 * Aksi tambah / ubah / hapus
 * ------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($aksi === 'hapus') {
        $idLayanan = (int) ($_POST['id_layanan'] ?? 0);
        $layanan   = cariLayanan($pdo, $idLayanan);

        if ($layanan === null) {
            $pesan = 'Layanan tidak ditemukan.';
            $tipe  = 'danger';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM antrean WHERE id_layanan = ?');
            $stmt->execute([$idLayanan]);
            $dipakai = (int) $stmt->fetchColumn();

            if ($dipakai > 0) {
                $pesan = 'Layanan "' . $layanan['nama_layanan']
                    . '" tidak dapat dihapus karena sudah digunakan oleh ' . $dipakai . ' data antrean.';
                $tipe  = 'danger';
            } else {
                $stmt = $pdo->prepare('DELETE FROM layanan WHERE id_layanan = ?');
                $stmt->execute([$idLayanan]);
                $pesan = 'Layanan "' . $layanan['nama_layanan'] . '" berhasil dihapus.';
                $tipe  = 'success';
            }
        }

        header('Location: pengelolaan_layanan.php?pesan=' . rawurlencode($pesan) . '&tipe=' . rawurlencode($tipe));
        exit;
    }

    if ($aksi === 'simpan') {
        $form = [
            'id_layanan'   => trim((string) ($_POST['id_layanan'] ?? '')),
            'nama_layanan' => trim((string) ($_POST['nama_layanan'] ?? '')),
            'harga'        => trim((string) ($_POST['harga'] ?? '')),
            'durasi'       => trim((string) ($_POST['durasi'] ?? '')),
        ];

        $idLayanan = $form['id_layanan'] !== '' ? (int) $form['id_layanan'] : 0;
        $mode      = $idLayanan > 0 ? 'ubah' : 'tambah';

        // Validasi nama layanan
        if ($form['nama_layanan'] === '') {
            $errors['nama_layanan'] = 'Nama layanan wajib diisi.';
        } elseif (mb_strlen($form['nama_layanan']) > 100) {
            $errors['nama_layanan'] = 'Nama layanan maksimal 100 karakter.';
        } else {
            $stmt = $pdo->prepare('SELECT id_layanan FROM layanan WHERE nama_layanan = ? AND id_layanan <> ? LIMIT 1');
            $stmt->execute([$form['nama_layanan'], $idLayanan]);
            if ($stmt->fetch()) {
                $errors['nama_layanan'] = 'Nama layanan sudah digunakan.';
            }
        }

        // Validasi harga
        if ($form['harga'] === '') {
            $errors['harga'] = 'Harga wajib diisi.';
        } elseif (!is_numeric($form['harga']) || (float) $form['harga'] <= 0) {
            $errors['harga'] = 'Harga harus berupa angka lebih dari 0.';
        } elseif ((float) $form['harga'] > 10000000) {
            $errors['harga'] = 'Harga maksimal Rp 10.000.000.';
        }

        // Validasi durasi
        if ($form['durasi'] === '') {
            $errors['durasi'] = 'Estimasi durasi wajib diisi.';
        } elseif (!preg_match('/^[0-9]+$/', $form['durasi'])) {
            $errors['durasi'] = 'Durasi harus berupa bilangan bulat (menit).';
        } elseif ((int) $form['durasi'] < 5 || (int) $form['durasi'] > 300) {
            $errors['durasi'] = 'Durasi harus antara 5 sampai 300 menit.';
        }

        if ($errors === []) {
            if ($mode === 'ubah') {
                if (cariLayanan($pdo, $idLayanan) === null) {
                    $pesan = 'Layanan yang ingin diubah tidak ditemukan.';
                    $tipe  = 'danger';
                } else {
                    $stmt = $pdo->prepare('UPDATE layanan SET nama_layanan = ?, harga = ?, durasi = ? WHERE id_layanan = ?');
                    $stmt->execute([
                        $form['nama_layanan'],
                        (float) $form['harga'],
                        (int) $form['durasi'],
                        $idLayanan,
                    ]);
                    $pesan = 'Layanan "' . $form['nama_layanan'] . '" berhasil diperbarui.';
                    $tipe  = 'success';
                }
            } else {
                $stmt = $pdo->prepare('INSERT INTO layanan (nama_layanan, harga, durasi) VALUES (?, ?, ?)');
                $stmt->execute([$form['nama_layanan'], (float) $form['harga'], (int) $form['durasi']]);
                $pesan = 'Layanan "' . $form['nama_layanan'] . '" berhasil ditambahkan.';
                $tipe  = 'success';
            }

            if ($errors === []) {
                header('Location: pengelolaan_layanan.php?pesan=' . rawurlencode($pesan) . '&tipe=' . rawurlencode($tipe));
                exit;
            }
        }
    }
}

/* ---------------------------------------------------------------------
 * Data halaman
 * ------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $layananEdit = cariLayanan($pdo, (int) $_GET['edit']);
    if ($layananEdit !== null) {
        $mode = 'ubah';
        $form = [
            'id_layanan'   => (string) $layananEdit['id_layanan'],
            'nama_layanan' => $layananEdit['nama_layanan'],
            'harga'        => (string) (float) $layananEdit['harga'],
            'durasi'       => (string) $layananEdit['durasi'],
        ];
    }
}

$daftarLayanan = $pdo->query(
    'SELECT l.*, COUNT(a.id_antrean) AS jumlah_dipakai
     FROM layanan l
     LEFT JOIN antrean a ON a.id_layanan = l.id_layanan
     GROUP BY l.id_layanan
     ORDER BY l.nama_layanan ASC'
)->fetchAll();

$judul   = 'Pengelolaan Layanan';
$halaman = 'pengelolaan_layanan.php';
require __DIR__ . '/includes/header.php';
?>

<section class="container py-4 py-lg-5">
    <div class="mb-4">
        <div class="section-kicker">Master Data</div>
        <h1 class="section-title h2 mb-1">Pengelolaan Layanan</h1>
        <p class="text-muted mb-0">Atur daftar layanan, harga, dan estimasi durasi barbershop.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="bq-card p-3 p-lg-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">
                        <i class="bi <?= $mode === 'ubah' ? 'bi-pencil-square' : 'bi-plus-square' ?> me-1 text-gold"></i>
                        <?= $mode === 'ubah' ? 'Ubah Layanan' : 'Tambah Layanan' ?>
                    </h2>
                    <?php if ($mode === 'ubah'): ?>
                        <a href="pengelolaan_layanan.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-lg"></i> Batal
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger small">
                        <i class="bi bi-exclamation-triangle me-1"></i>Periksa kembali data layanan.
                    </div>
                <?php endif; ?>

                <form action="pengelolaan_layanan.php" method="post" novalidate>
                    <input type="hidden" name="aksi" value="simpan">
                    <input type="hidden" name="id_layanan" value="<?= e($form['id_layanan']) ?>">

                    <div class="mb-3">
                        <label for="nama_layanan" class="form-label">Nama Layanan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['nama_layanan']) ? 'is-invalid' : '' ?>"
                               id="nama_layanan" name="nama_layanan" maxlength="100"
                               placeholder="Contoh: Haircut + Wash" value="<?= e($form['nama_layanan']) ?>" required>
                        <?php if (isset($errors['nama_layanan'])): ?>
                            <div class="invalid-feedback"><?= e($errors['nama_layanan']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="harga" class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control <?= isset($errors['harga']) ? 'is-invalid' : '' ?>"
                                   id="harga" name="harga" min="1" max="10000000" step="500"
                                   placeholder="75000" value="<?= e($form['harga']) ?>" required>
                            <?php if (isset($errors['harga'])): ?>
                                <div class="invalid-feedback"><?= e($errors['harga']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="durasi" class="form-label">Estimasi Durasi (menit) <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <input type="number" class="form-control <?= isset($errors['durasi']) ? 'is-invalid' : '' ?>"
                                   id="durasi" name="durasi" min="5" max="300" step="5"
                                   placeholder="30" value="<?= e($form['durasi']) ?>" required>
                            <span class="input-group-text">menit</span>
                            <?php if (isset($errors['durasi'])): ?>
                                <div class="invalid-feedback"><?= e($errors['durasi']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gold w-100">
                        <i class="bi bi-save me-1"></i><?= $mode === 'ubah' ? 'Simpan Perubahan' : 'Tambah Layanan' ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="bq-card overflow-hidden">
                <div class="bq-card-header d-flex justify-content-between align-items-center">
                    <h2 class="h5 fw-bold mb-0">Daftar Layanan</h2>
                    <span class="badge text-bg-light border"><?= count($daftarLayanan) ?> layanan</span>
                </div>

                <?php if ($daftarLayanan === []): ?>
                    <div class="empty-state">
                        <i class="bi bi-scissors"></i>
                        Belum ada layanan. Tambahkan layanan pertama melalui formulir.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bq align-middle">
                            <thead>
                                <tr>
                                    <th>Nama Layanan</th>
                                    <th>Harga</th>
                                    <th>Durasi</th>
                                    <th>Dipakai</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftarLayanan as $layanan): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($layanan['nama_layanan']) ?></td>
                                        <td><?= e(formatRupiah($layanan['harga'])) ?></td>
                                        <td><?= (int) $layanan['durasi'] ?> menit</td>
                                        <td>
                                            <span class="badge text-bg-light border"><?= (int) $layanan['jumlah_dipakai'] ?> antrean</span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex gap-1 justify-content-end">
                                                <a href="pengelolaan_layanan.php?edit=<?= (int) $layanan['id_layanan'] ?>"
                                                   class="btn btn-sm btn-outline-gold">
                                                    <i class="bi bi-pencil"></i> Ubah
                                                </a>
                                                <form action="pengelolaan_layanan.php" method="post">
                                                    <input type="hidden" name="aksi" value="hapus">
                                                    <input type="hidden" name="id_layanan" value="<?= (int) $layanan['id_layanan'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                                            <?= (int) $layanan['jumlah_dipakai'] > 0 ? 'disabled title="Sudah digunakan data antrean"' : '' ?>
                                                            data-confirm="Hapus layanan <?= e($layanan['nama_layanan']) ?>?">
                                                        <i class="bi bi-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="alert alert-light border small mt-3 mb-0">
                <i class="bi bi-info-circle me-1 text-gold"></i>
                Layanan yang sudah dipakai oleh data antrean tidak dapat dihapus agar riwayat tetap utuh.
                Anda masih bisa mengubah nama, harga, dan durasinya.
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
