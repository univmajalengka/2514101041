<?php
/**
 * Endpoint Penyimpanan Ulasan Pengunjung ke Database MySQL
 *
 * @package TalagaNilaMajalengka
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php#ulasan');
    exit;
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Token keamanan tidak valid. Silakan kirim ulang ulasan Anda.');
    header('Location: ../index.php#ulasan');
    exit;
}

$pdo = getDB();
if (!$pdo) {
    setFlash('error', 'Database MySQL XAMPP belum aktif. Aktifkan MySQL lalu jalankan install.php.');
    header('Location: ../index.php#ulasan');
    exit;
}

$nama     = trim((string) ($_POST['nama_pengunjung'] ?? ''));
$asalKota = trim((string) ($_POST['asal_kota'] ?? ''));
$rating   = (int) ($_POST['rating'] ?? 5);
$komentar = trim((string) ($_POST['komentar'] ?? ''));

if (mb_strlen($nama) < 2 || mb_strlen($asalKota) < 2 || mb_strlen($komentar) < 10) {
    setFlash('error', 'Mohon isi nama, asal kota, dan komentar minimal 10 karakter.');
    header('Location: ../index.php#ulasan');
    exit;
}

$rating = max(1, min(5, $rating));

try {
    $stmt = $pdo->prepare(
        'INSERT INTO ulasan (nama_pengunjung, asal_kota, rating, komentar, status)
         VALUES (:nama, :kota, :rating, :komentar, "tampil")'
    );
    $stmt->execute([
        ':nama'     => $nama,
        ':kota'     => $asalKota,
        ':rating'   => $rating,
        ':komentar' => $komentar,
    ]);

    setFlash('success', 'Terima kasih! Ulasan Anda berhasil ditambahkan dan langsung tampil.');
} catch (Throwable $e) {
    setFlash('error', 'Gagal menyimpan ulasan ke database.');
}

header('Location: ../index.php#ulasan');
exit;
