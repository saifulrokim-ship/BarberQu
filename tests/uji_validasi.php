<?php
/**
 * Uji validasi pendaftaran BarberQ (dapat dijalankan lewat CLI).
 *
 *   php tests/uji_validasi.php
 *
 * Seluruh perubahan data dilakukan di dalam transaksi lalu di-rollback,
 * sehingga data database tidak berubah. Pastikan database barberq sudah
 * diimpor terlebih dahulu.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = koneksi();

$lulus = 0;
$gagal = 0;

function cek(string $namaKasus, bool $kondisi, string $keterangan = ''): void
{
    global $lulus, $gagal;

    if ($kondisi) {
        $lulus++;
        echo "  [LULUS] {$namaKasus}\n";
    } else {
        $gagal++;
        echo "  [GAGAL] {$namaKasus}" . ($keterangan !== '' ? " -> {$keterangan}" : '') . "\n";
    }
}

function input(string $nama, string $whatsapp, string $idLayanan): array
{
    return ['nama' => $nama, 'no_whatsapp' => $whatsapp, 'id_layanan' => $idLayanan];
}

$layananPertama = daftarLayanan($pdo)[0] ?? null;
if ($layananPertama === null) {
    fwrite(STDERR, "Database belum memiliki data layanan. Impor database/barberq.sql terlebih dahulu.\n");
    exit(1);
}
$idLayanan = (string) $layananPertama['id_layanan'];

echo "== Validasi nama ==\n";
cek('Nama kosong ditolak', validasiPendaftaran($pdo, input('', '081234567890', $idLayanan))['valid'] === false);
cek('Nama hanya spasi ditolak', validasiPendaftaran($pdo, input('   ', '081234567890', $idLayanan))['valid'] === false);
$nama100 = str_repeat('A', 100);
cek('Nama 100 karakter diterima', validasiPendaftaran($pdo, input($nama100, '081234567890', $idLayanan))['valid'] === true);
$nama101 = str_repeat('A', 101);
cek('Nama 101 karakter ditolak', validasiPendaftaran($pdo, input($nama101, '081234567890', $idLayanan))['valid'] === false);
cek('Nama dengan karakter aneh ditolak', validasiPendaftaran($pdo, input('Budi<script>', '081234567890', $idLayanan))['valid'] === false);

echo "== Validasi nomor WhatsApp ==\n";
cek('WhatsApp kosong ditolak', validasiPendaftaran($pdo, input('Budi', '', $idLayanan))['valid'] === false);
cek('WhatsApp 9 digit ditolak', validasiPendaftaran($pdo, input('Budi', '081234567', $idLayanan))['valid'] === false);
cek('WhatsApp 10 digit diterima', validasiPendaftaran($pdo, input('Budi', '0812345678', $idLayanan))['valid'] === true);
cek('WhatsApp 13 digit diterima', validasiPendaftaran($pdo, input('Budi', '0812345678901', $idLayanan))['valid'] === true);
cek('WhatsApp 14 digit ditolak', validasiPendaftaran($pdo, input('Budi', '08123456789012', $idLayanan))['valid'] === false);
cek('WhatsApp berisi huruf ditolak', validasiPendaftaran($pdo, input('Budi', '0812abc45678', $idLayanan))['valid'] === false);
cek('WhatsApp tidak diawali 08 ditolak', validasiPendaftaran($pdo, input('Budi', '1234567890', $idLayanan))['valid'] === false);

$normal = normalisasiWhatsapp('+62 812-3456-7890');
cek('Normalisasi +62 812-3456-7890 menjadi 081234567890', $normal === '081234567890', $normal);
cek('WhatsApp format +62 diterima', validasiPendaftaran($pdo, input('Budi', '+62 812-3456-7890', $idLayanan))['valid'] === true);

echo "== Validasi layanan ==\n";
cek('Layanan kosong ditolak', validasiPendaftaran($pdo, input('Budi', '081234567890', ''))['valid'] === false);
cek('Layanan tidak tersedia ditolak', validasiPendaftaran($pdo, input('Budi', '081234567890', '9999'))['valid'] === false);

echo "== Validasi kapasitas (batas 20 antrean aktif) ==\n";
$pdo->beginTransaction();

try {
    $pdo->exec('DELETE FROM antrean WHERE tanggal_antrean = CURDATE()');

    $stmt = $pdo->prepare('INSERT INTO pelanggan (nama, no_whatsapp) VALUES (?, ?)');
    $stmt->execute(['Pelanggan Uji', '081200000000']);
    $idPelanggan = (int) $pdo->lastInsertId();

    $sisip = $pdo->prepare(
        'INSERT INTO antrean (id_pelanggan, id_layanan, nomor_antrean, kode_referensi,
                              metode_pendaftaran, tanggal_antrean, waktu_daftar, status)
         VALUES (?, ?, ?, ?, "online", CURDATE(), NOW(), "Menunggu")'
    );

    for ($i = 1; $i <= 19; $i++) {
        $sisip->execute([$idPelanggan, $idLayanan, $i, 'UJI-' . $i]);
    }

    $hasil19 = validasiPendaftaran($pdo, input('Budi', '081234567890', $idLayanan));
    cek('19 antrean aktif: pendaftaran diterima', $hasil19['valid'] === true);
    cek('19 antrean aktif: tidak ada pesan kapasitas', !isset($hasil19['errors']['kapasitas']));

    $sisip->execute([$idPelanggan, $idLayanan, 20, 'UJI-20']);
    $hasil20 = validasiPendaftaran($pdo, input('Budi', '081234567890', $idLayanan));
    cek('20 antrean aktif: pendaftaran ditolak', $hasil20['valid'] === false);
    cek('20 antrean aktif: pesan kapasitas penuh muncul', isset($hasil20['errors']['kapasitas']));
} finally {
    $pdo->rollBack();
}

echo "== Pendaftaran valid ==\n";
$hasilValid = validasiPendaftaran($pdo, input('  Budi Santoso  ', '0812 3456 7890', $idLayanan));
cek('Data valid diterima', $hasilValid['valid'] === true, implode(' ', $hasilValid['errors']));
cek('Nama di-trim', $hasilValid['data']['nama'] === 'Budi Santoso');
cek('WhatsApp dinormalisasi', $hasilValid['data']['no_whatsapp'] === '081234567890');
cek('ID layanan dikembalikan sebagai integer', $hasilValid['data']['id_layanan'] === (int) $idLayanan);

echo "== Penyamaran nama ==\n";
cek('Nama "Budi Santoso" disamarkan menjadi "B*** S******"', maskNama('Budi Santoso') === 'B*** S******', maskNama('Budi Santoso'));

echo "\nHasil: {$lulus} lulus, {$gagal} gagal.\n";
exit($gagal === 0 ? 0 : 1);
