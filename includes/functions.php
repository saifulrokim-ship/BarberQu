<?php
/**
 * Logika bisnis BarberQ.
 *
 * Semua aturan bisnis dan validasi dipisahkan dari tampilan agar mudah diuji
 * (misalnya dengan Boundary Value Analysis pada UTS dan CFG pada UAS).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

const STATUS_MENUNGGU   = 'Menunggu';
const STATUS_DIPANGGIL  = 'Dipanggil';
const STATUS_DILAYANI   = 'Sedang Dilayani';
const STATUS_SELESAI    = 'Selesai';
const STATUS_DIBATALKAN = 'Dibatalkan';

const STATUS_AKTIF   = [STATUS_MENUNGGU, STATUS_DIPANGGIL, STATUS_DILAYANI];
const STATUS_RIWAYAT = [STATUS_SELESAI, STATUS_DIBATALKAN];

const METODE_ONLINE  = 'online';
const METODE_WALK_IN = 'walk-in';

/* ---------------------------------------------------------------------
 * Helper umum
 * ------------------------------------------------------------------- */

function e(mixed $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

function tanggalHariIni(): string
{
    return date('Y-m-d');
}

function tanggalIndonesia(string $tanggal): string
{
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $waktu = strtotime($tanggal);
    if ($waktu === false) {
        return $tanggal;
    }

    return $hari[(int) date('w', $waktu)] . ', ' . date('j', $waktu) . ' '
        . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
}

function formatWaktu(?string $waktu): string
{
    if (!$waktu) {
        return '-';
    }

    $timestamp = strtotime($waktu);
    return $timestamp === false ? '-' : date('H:i', $timestamp);
}

function formatRupiah(float|int|string $nominal): string
{
    return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
}

/**
 * Membersihkan nomor WhatsApp menjadi format 08xxxxxxxxxx.
 */
function normalisasiWhatsapp(string $nomor): string
{
    $nomor = trim($nomor);
    $nomor = preg_replace('/[\s\-\.\(\)]/', '', $nomor) ?? '';
    $nomor = ltrim($nomor, '+');

    if (str_starts_with($nomor, '62')) {
        $nomor = '0' . substr($nomor, 2);
    } elseif (str_starts_with($nomor, '8')) {
        $nomor = '0' . $nomor;
    }

    return $nomor;
}

/**
 * Menyamarkan nama pelanggan, contoh: "Budi Santoso" -> "B*** S******".
 */
function maskNama(string $nama): string
{
    $kata = preg_split('/\s+/', trim($nama)) ?: [];
    $hasil = [];

    foreach ($kata as $satuKata) {
        $panjang = mb_strlen($satuKata);
        if ($panjang <= 1) {
            $hasil[] = $satuKata;
            continue;
        }
        $hasil[] = mb_substr($satuKata, 0, 1) . str_repeat('*', $panjang - 1);
    }

    return implode(' ', $hasil);
}

/* ---------------------------------------------------------------------
 * Data layanan
 * ------------------------------------------------------------------- */

function cariLayanan(PDO $pdo, int $idLayanan): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM layanan WHERE id_layanan = ? LIMIT 1');
    $stmt->execute([$idLayanan]);
    $layanan = $stmt->fetch();

    return $layanan ?: null;
}

function daftarLayanan(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM layanan ORDER BY nama_layanan ASC')->fetchAll();
}

/* ---------------------------------------------------------------------
 * Validasi pendaftaran (dipisah dari tampilan untuk pengujian BVA)
 * ------------------------------------------------------------------- */

/**
 * Memvalidasi data pendaftaran antrean.
 *
 * Menangani: nama kosong, WhatsApp kosong/tidak valid, layanan tidak dipilih
 * atau tidak tersedia, serta kapasitas antrean aktif yang sudah penuh.
 *
 * @return array{valid: bool, errors: array<string, string>, data: array<string, mixed>, antrean_aktif: int}
 */
function validasiPendaftaran(PDO $pdo, array $input): array
{
    $nama         = trim((string) ($input['nama'] ?? ''));
    $whatsapp     = normalisasiWhatsapp((string) ($input['no_whatsapp'] ?? ''));
    $idLayananRaw = trim((string) ($input['id_layanan'] ?? ''));
    $errors       = [];

    // 1. Validasi nama
    if ($nama === '') {
        $errors['nama'] = 'Nama pelanggan wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $errors['nama'] = 'Nama pelanggan maksimal 100 karakter.';
    } elseif (!preg_match("/^[\p{L}\p{N}\s.'-]+$/u", $nama)) {
        $errors['nama'] = 'Nama hanya boleh berisi huruf, angka, spasi, titik, apostrof, dan tanda hubung.';
    }

    // 2. Validasi nomor WhatsApp (10-13 digit, diawali 08)
    if ($whatsapp === '') {
        $errors['no_whatsapp'] = 'Nomor WhatsApp wajib diisi.';
    } elseif (!preg_match('/^08[0-9]{8,11}$/', $whatsapp)) {
        $errors['no_whatsapp'] = 'Nomor WhatsApp tidak valid. Gunakan 10-13 digit dan diawali 08 (contoh: 081234567890).';
    }

    // 3. Validasi layanan
    $layanan = null;
    if ($idLayananRaw === '') {
        $errors['id_layanan'] = 'Jenis layanan wajib dipilih.';
    } else {
        $layanan = cariLayanan($pdo, (int) $idLayananRaw);
        if ($layanan === null) {
            $errors['id_layanan'] = 'Jenis layanan tidak tersedia.';
        }
    }

    // 4. Validasi kapasitas antrean aktif hari ini (maksimal 20)
    $antreanAktif = hitungAntreanAktif($pdo, tanggalHariIni());
    if ($antreanAktif >= KAPASITAS_HARIAN) {
        $errors['kapasitas'] = 'Kapasitas antrean aktif hari ini sudah penuh (maksimal '
            . KAPASITAS_HARIAN . ' antrean). Silakan daftar kembali besok.';
    }

    return [
        'valid'          => $errors === [],
        'errors'         => $errors,
        'data'           => [
            'nama'        => $nama,
            'no_whatsapp' => $whatsapp,
            'id_layanan'  => $layanan !== null ? (int) $layanan['id_layanan'] : null,
        ],
        'antrean_aktif'  => $antreanAktif,
    ];
}

/* ---------------------------------------------------------------------
 * Antrean
 * ------------------------------------------------------------------- */

function hitungAntreanAktif(PDO $pdo, string $tanggal): int
{
    $placeholder = implode(',', array_fill(0, count(STATUS_AKTIF), '?'));
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM antrean WHERE tanggal_antrean = ? AND status IN ($placeholder)"
    );
    $stmt->execute(array_merge([$tanggal], STATUS_AKTIF));

    return (int) $stmt->fetchColumn();
}

function sisaKapasitas(PDO $pdo, string $tanggal): int
{
    return max(0, KAPASITAS_HARIAN - hitungAntreanAktif($pdo, $tanggal));
}

function nomorAntreanBerikutnya(PDO $pdo, string $tanggal): int
{
    $stmt = $pdo->prepare(
        'SELECT COALESCE(MAX(nomor_antrean), 0) + 1 FROM antrean WHERE tanggal_antrean = ?'
    );
    $stmt->execute([$tanggal]);

    return (int) $stmt->fetchColumn();
}

/**
 * Membuat kode referensi unik, contoh: BQ-7K2M9Q.
 */
function buatKodeReferensi(PDO $pdo): string
{
    $karakter = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $panjang  = strlen($karakter);

    for ($percobaan = 0; $percobaan < 10; $percobaan++) {
        $kode = 'BQ-';
        for ($i = 0; $i < 6; $i++) {
            $kode .= $karakter[random_int(0, $panjang - 1)];
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM antrean WHERE kode_referensi = ?');
        $stmt->execute([$kode]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $kode;
        }
    }

    throw new RuntimeException('Gagal membuat kode referensi unik.');
}

function cariAntreanById(PDO $pdo, int $idAntrean): ?array
{
    $stmt = $pdo->prepare(
        'SELECT a.*, p.nama, p.no_whatsapp, l.nama_layanan, l.harga, l.durasi
         FROM antrean a
         JOIN pelanggan p ON p.id_pelanggan = a.id_pelanggan
         JOIN layanan l   ON l.id_layanan   = a.id_layanan
         WHERE a.id_antrean = ? LIMIT 1'
    );
    $stmt->execute([$idAntrean]);
    $antrean = $stmt->fetch();

    return $antrean ?: null;
}

function cariAntreanByKode(PDO $pdo, string $kode): ?array
{
    $kode = strtoupper(trim($kode));
    if ($kode === '') {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT a.*, p.nama, p.no_whatsapp, l.nama_layanan, l.harga, l.durasi
         FROM antrean a
         JOIN pelanggan p ON p.id_pelanggan = a.id_pelanggan
         JOIN layanan l   ON l.id_layanan   = a.id_layanan
         WHERE a.kode_referensi = ? LIMIT 1'
    );
    $stmt->execute([$kode]);
    $antrean = $stmt->fetch();

    return $antrean ?: null;
}

function daftarAntreanHariIni(PDO $pdo, string $tanggal, ?array $status = null): array
{
    $sql    = 'SELECT a.*, p.nama, p.no_whatsapp, l.nama_layanan, l.harga, l.durasi
               FROM antrean a
               JOIN pelanggan p ON p.id_pelanggan = a.id_pelanggan
               JOIN layanan l   ON l.id_layanan   = a.id_layanan
               WHERE a.tanggal_antrean = ?';
    $params = [$tanggal];

    if ($status !== null) {
        $placeholder = implode(',', array_fill(0, count($status), '?'));
        $sql .= " AND a.status IN ($placeholder)";
        $params = array_merge($params, $status);
    }

    $sql .= ' ORDER BY a.waktu_daftar ASC, a.nomor_antrean ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function antreanDenganStatus(PDO $pdo, string $tanggal, string $status, ?int $limit = null): array
{
    $sql = 'SELECT a.*, p.nama, p.no_whatsapp, l.nama_layanan, l.harga, l.durasi
            FROM antrean a
            JOIN pelanggan p ON p.id_pelanggan = a.id_pelanggan
            JOIN layanan l   ON l.id_layanan   = a.id_layanan
            WHERE a.tanggal_antrean = ? AND a.status = ?
            ORDER BY a.waktu_daftar ASC, a.nomor_antrean ASC';

    if ($limit !== null) {
        $sql .= ' LIMIT ' . (int) $limit;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$tanggal, $status]);

    return $stmt->fetchAll();
}

function antreanSedangDilayani(PDO $pdo, string $tanggal): ?array
{
    $hasil = antreanDenganStatus($pdo, $tanggal, STATUS_DILAYANI, 1);

    return $hasil[0] ?? null;
}

/**
 * Jumlah antrean aktif yang terdaftar lebih dahulu dan belum selesai/dibatalkan.
 */
function hitungDiDepan(PDO $pdo, array $antrean): int
{
    if (!in_array($antrean['status'], [STATUS_MENUNGGU, STATUS_DIPANGGIL], true)) {
        return 0;
    }

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM antrean
         WHERE tanggal_antrean = ?
           AND id_antrean <> ?
           AND status IN ('Menunggu', 'Dipanggil')
           AND (waktu_daftar < ? OR (waktu_daftar = ? AND nomor_antrean < ?))"
    );
    $stmt->execute([
        $antrean['tanggal_antrean'],
        $antrean['id_antrean'],
        $antrean['waktu_daftar'],
        $antrean['waktu_daftar'],
        $antrean['nomor_antrean'],
    ]);

    return (int) $stmt->fetchColumn();
}

/**
 * Perkiraan waktu tunggu (menit) berdasarkan durasi layanan antrean di depan.
 */
function estimasiTunggu(PDO $pdo, array $antrean): int
{
    if ($antrean['status'] !== STATUS_MENUNGGU) {
        return 0;
    }

    $menit    = 0;
    $dilayani = antreanSedangDilayani($pdo, $antrean['tanggal_antrean']);
    if ($dilayani !== null) {
        $menit += (int) $dilayani['durasi'];
    }

    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(l.durasi), 0)
         FROM antrean a
         JOIN layanan l ON l.id_layanan = a.id_layanan
         WHERE a.tanggal_antrean = ?
           AND a.status IN ('Menunggu', 'Dipanggil')
           AND a.id_antrean <> ?
           AND (a.waktu_daftar < ? OR (a.waktu_daftar = ? AND a.nomor_antrean < ?))"
    );
    $stmt->execute([
        $antrean['tanggal_antrean'],
        $antrean['id_antrean'],
        $antrean['waktu_daftar'],
        $antrean['waktu_daftar'],
        $antrean['nomor_antrean'],
    ]);

    return $menit + (int) $stmt->fetchColumn();
}

/* ---------------------------------------------------------------------
 * Pendaftaran antrean (online & walk-in)
 * ------------------------------------------------------------------- */

/**
 * Menyimpan pendaftaran antrean dalam satu transaksi database.
 *
 * @throws RuntimeException apabila metode pendaftaran tidak dikenal.
 * @throws Throwable apabila penyimpanan gagal.
 */
function simpanPendaftaran(PDO $pdo, array $data, string $metode = METODE_ONLINE): array
{
    if (!in_array($metode, [METODE_ONLINE, METODE_WALK_IN], true)) {
        throw new RuntimeException('Metode pendaftaran tidak dikenal.');
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('INSERT INTO pelanggan (nama, no_whatsapp) VALUES (?, ?)');
        $stmt->execute([$data['nama'], $data['no_whatsapp']]);
        $idPelanggan = (int) $pdo->lastInsertId();

        $tanggal = tanggalHariIni();
        $waktu   = date('Y-m-d H:i:s');
        $idBaru  = 0;

        for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
            $nomor = nomorAntreanBerikutnya($pdo, $tanggal);
            $kode  = buatKodeReferensi($pdo);

            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO antrean
                        (id_pelanggan, id_layanan, nomor_antrean, kode_referensi,
                         metode_pendaftaran, tanggal_antrean, waktu_daftar, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $idPelanggan,
                    (int) $data['id_layanan'],
                    $nomor,
                    $kode,
                    $metode,
                    $tanggal,
                    $waktu,
                    STATUS_MENUNGGU,
                ]);
                $idBaru = (int) $pdo->lastInsertId();
                break;
            } catch (PDOException $e) {
                // Nomor/kode bentrok karena pendaftaran bersamaan: ulangi.
                if ($percobaan === 5 || $e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }

        if ($idBaru === 0) {
            throw new RuntimeException('Gagal menyimpan antrean.');
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $antrean = cariAntreanById($pdo, $idBaru);
    if ($antrean === null) {
        throw new RuntimeException('Data antrean tidak ditemukan setelah disimpan.');
    }

    return $antrean;
}

/* ---------------------------------------------------------------------
 * Pengelolaan antrean
 * ------------------------------------------------------------------- */

/**
 * Memanggil antrean Menunggu paling awal (FIFO).
 *
 * @return array{ok: bool, pesan: string, antrean?: array}
 */
function panggilAntreanBerikutnya(PDO $pdo, ?string $tanggal = null): array
{
    $tanggal = $tanggal ?? tanggalHariIni();

    $dilayani = antreanSedangDilayani($pdo, $tanggal);
    if ($dilayani !== null) {
        return [
            'ok'    => false,
            'pesan' => 'Antrean #' . $dilayani['nomor_antrean'] . ' (' . $dilayani['nama']
                . ') masih Sedang Dilayani. Selesaikan dulu sebelum memanggil antrean berikutnya.',
        ];
    }

    $dipanggil = antreanDenganStatus($pdo, $tanggal, STATUS_DIPANGGIL, 1);
    if ($dipanggil !== []) {
        return [
            'ok'    => false,
            'pesan' => 'Antrean #' . $dipanggil[0]['nomor_antrean'] . ' (' . $dipanggil[0]['nama']
                . ') sudah Dipanggil. Tandai Sedang Dilayani atau batalkan terlebih dahulu.',
        ];
    }

    $menunggu = antreanDenganStatus($pdo, $tanggal, STATUS_MENUNGGU, 1);
    if ($menunggu === []) {
        return [
            'ok'    => false,
            'pesan' => 'Belum ada antrean berstatus Menunggu untuk hari ini.',
        ];
    }

    $antrean = $menunggu[0];
    $stmt    = $pdo->prepare('UPDATE antrean SET status = ? WHERE id_antrean = ? AND status = ?');
    $stmt->execute([STATUS_DIPANGGIL, $antrean['id_antrean'], STATUS_MENUNGGU]);

    if ($stmt->rowCount() !== 1) {
        return ['ok' => false, 'pesan' => 'Antrean gagal dipanggil karena data telah berubah. Muat ulang halaman.'];
    }

    $antrean['status'] = STATUS_DIPANGGIL;

    return [
        'ok'      => true,
        'pesan'   => 'Antrean #' . $antrean['nomor_antrean'] . ' atas nama ' . $antrean['nama']
            . ' berhasil dipanggil.',
        'antrean' => $antrean,
    ];
}

/**
 * Mengubah status antrean sesuai alur yang diizinkan.
 *
 * Alur: Menunggu -> Dipanggil -> Sedang Dilayani -> Selesai.
 * Menunggu/Dipanggil dapat dibatalkan. Antrean yang sedang dilayani tidak
 * dapat dipanggil kembali.
 *
 * @return array{ok: bool, pesan: string}
 */
function ubahStatusAntrean(PDO $pdo, int $idAntrean, string $statusBaru): array
{
    $antrean = cariAntreanById($pdo, $idAntrean);
    if ($antrean === null) {
        return ['ok' => false, 'pesan' => 'Data antrean tidak ditemukan.'];
    }

    $statusLama = $antrean['status'];
    $nomor      = $antrean['nomor_antrean'];

    if ($statusLama === $statusBaru) {
        return ['ok' => false, 'pesan' => 'Antrean #' . $nomor . ' sudah berstatus ' . $statusBaru . '.'];
    }

    $diizinkan = [
        STATUS_MENUNGGU   => [STATUS_DIPANGGIL, STATUS_DIBATALKAN],
        STATUS_DIPANGGIL  => [STATUS_DILAYANI, STATUS_DIBATALKAN],
        STATUS_DILAYANI   => [STATUS_SELESAI],
        STATUS_SELESAI    => [],
        STATUS_DIBATALKAN => [],
    ];

    if (!in_array($statusBaru, $diizinkan[$statusLama] ?? [], true)) {
        return [
            'ok'    => false,
            'pesan' => 'Perubahan status dari ' . $statusLama . ' ke ' . $statusBaru . ' tidak diizinkan.',
        ];
    }

    $tanggal = $antrean['tanggal_antrean'];

    if ($statusBaru === STATUS_DIPANGGIL) {
        $dilayani = antreanSedangDilayani($pdo, $tanggal);
        if ($dilayani !== null && (int) $dilayani['id_antrean'] !== $idAntrean) {
            return [
                'ok'    => false,
                'pesan' => 'Antrean #' . $dilayani['nomor_antrean']
                    . ' masih Sedang Dilayani. Selesaikan dulu sebelum memanggil antrean lain.',
            ];
        }

        $daftarDipanggil = antreanDenganStatus($pdo, $tanggal, STATUS_DIPANGGIL, 1);
        if ($daftarDipanggil !== [] && (int) $daftarDipanggil[0]['id_antrean'] !== $idAntrean) {
            return [
                'ok'    => false,
                'pesan' => 'Antrean #' . $daftarDipanggil[0]['nomor_antrean']
                    . ' sudah Dipanggil. Tandai Sedang Dilayani atau batalkan terlebih dahulu.',
            ];
        }
    }

    if ($statusBaru === STATUS_DILAYANI) {
        foreach (antreanDenganStatus($pdo, $tanggal, STATUS_DILAYANI) as $lain) {
            if ((int) $lain['id_antrean'] !== $idAntrean) {
                return [
                    'ok'    => false,
                    'pesan' => 'Antrean #' . $lain['nomor_antrean']
                        . ' masih Sedang Dilayani. Selesaikan dulu sebelum melayani antrean lain.',
                ];
            }
        }
    }

    $stmt = $pdo->prepare('UPDATE antrean SET status = ? WHERE id_antrean = ? AND status = ?');
    $stmt->execute([$statusBaru, $idAntrean, $statusLama]);

    if ($stmt->rowCount() !== 1) {
        return ['ok' => false, 'pesan' => 'Status antrean gagal diubah karena data telah berubah. Muat ulang halaman.'];
    }

    return [
        'ok'    => true,
        'pesan' => 'Antrean #' . $nomor . ' (' . $antrean['nama'] . ') sekarang berstatus ' . $statusBaru . '.',
    ];
}

/* ---------------------------------------------------------------------
 * Tampilan status
 * ------------------------------------------------------------------- */

function kelasBadgeStatus(string $status): string
{
    return match ($status) {
        STATUS_MENUNGGU   => 'text-bg-warning',
        STATUS_DIPANGGIL  => 'text-bg-info',
        STATUS_DILAYANI   => 'text-bg-primary',
        STATUS_SELESAI    => 'text-bg-success',
        STATUS_DIBATALKAN => 'text-bg-secondary',
        default           => 'text-bg-light',
    };
}

function labelMetode(string $metode): string
{
    return $metode === METODE_WALK_IN ? 'Walk-in' : 'Online';
}
