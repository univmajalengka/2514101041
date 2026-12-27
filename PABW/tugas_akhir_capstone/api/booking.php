<?php
/**
 * Endpoint Pemrosesan Reservasi Paket Wisata Talaga Nila
 * Menerima POST (JSON/AJAX maupun Form standar), memvalidasi input,
 * menghitung total harga di sisi server, dan menyimpan ke MySQL XAMPP.
 *
 * @package TalagaNilaMajalengka
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function respondBooking(bool $ok, string $message, array $data = [], int $statusCode = 200): void
{
    global $isAjax;

    if ($isAjax) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'      => $ok,
            'message' => $message,
            'data'    => $data,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    setFlash($ok ? 'success' : 'error', $message);
    if ($ok && !empty($data['kode_booking'])) {
        header('Location: ../cek_booking.php?kode=' . urlencode($data['kode_booking']));
        exit;
    }

    header('Location: ../index.php#paket');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondBooking(false, 'Metode request tidak valid.', [], 405);
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    respondBooking(false, 'Sesi formulir kedaluwarsa. Silakan muat ulang halaman.', [], 403);
}

$pdo = getDB();
if (!$pdo) {
    respondBooking(
        false,
        'Database MySQL XAMPP belum terhubung. Aktifkan MySQL di XAMPP lalu jalankan install.php.',
        [],
        503
    );
}

// Ambil dan sanitasi input
$paketId          = (int) ($_POST['paket_id'] ?? 0);
$namaPemesan      = trim((string) ($_POST['nama_pemesan'] ?? ''));
$email            = trim((string) ($_POST['email'] ?? ''));
$noHp             = preg_replace('/[^0-9+\-\s]/', '', trim((string) ($_POST['no_hp'] ?? ''))) ?? '';
$tanggalKunjungan = trim((string) ($_POST['tanggal_kunjungan'] ?? ''));
$jumlahUnit       = (int) ($_POST['jumlah_unit'] ?? 1);
$metodeBayar      = (string) ($_POST['metode_bayar'] ?? 'bayar_di_lokasi');
$catatan          = trim((string) ($_POST['catatan'] ?? ''));

$allowedMetode = ['bayar_di_lokasi', 'transfer_bank', 'qris'];

if ($paketId <= 0) {
    respondBooking(false, 'Silakan pilih paket wisata terlebih dahulu.', [], 422);
}
if (mb_strlen($namaPemesan) < 3) {
    respondBooking(false, 'Nama lengkap minimal terdiri dari 3 karakter.', [], 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respondBooking(false, 'Format alamat email tidak valid.', [], 422);
}
if (strlen(preg_replace('/\D/', '', $noHp) ?? '') < 9) {
    respondBooking(false, 'Nomor WhatsApp / HP minimal 9 digit angka.', [], 422);
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalKunjungan)) {
    respondBooking(false, 'Tanggal kunjungan tidak valid.', [], 422);
}
if ($jumlahUnit < 1 || $jumlahUnit > 50) {
    respondBooking(false, 'Jumlah paket/peserta harus antara 1 sampai 50.', [], 422);
}
if (!in_array($metodeBayar, $allowedMetode, true)) {
    $metodeBayar = 'bayar_di_lokasi';
}

try {
    // Pastikan paket tersedia & aktif di database
    $stmtPaket = $pdo->prepare(
        'SELECT id, nama_paket, harga, satuan FROM paket_wisata WHERE id = :id AND status = "aktif" LIMIT 1'
    );
    $stmtPaket->execute([':id' => $paketId]);
    $paket = $stmtPaket->fetch();

    if (!$paket) {
        respondBooking(false, 'Paket wisata yang dipilih tidak ditemukan atau tidak aktif.', [], 404);
    }

    $hargaSatuan = (int) $paket['harga'];
    $totalHarga  = $hargaSatuan * $jumlahUnit;
    $kodeBooking = generateBookingCode();

    $stmtInsert = $pdo->prepare(
        'INSERT INTO pemesanan
            (kode_booking, paket_id, nama_pemesan, email, no_hp, tanggal_kunjungan,
             jumlah_unit, harga_satuan, total_harga, metode_bayar, catatan, status)
         VALUES
            (:kode, :paket_id, :nama, :email, :no_hp, :tanggal,
             :jumlah, :harga_satuan, :total_harga, :metode, :catatan, "pending")'
    );

    $stmtInsert->execute([
        ':kode'         => $kodeBooking,
        ':paket_id'     => $paketId,
        ':nama'         => $namaPemesan,
        ':email'        => $email,
        ':no_hp'        => $noHp,
        ':tanggal'      => $tanggalKunjungan,
        ':jumlah'       => $jumlahUnit,
        ':harga_satuan' => $hargaSatuan,
        ':total_harga'  => $totalHarga,
        ':metode'       => $metodeBayar,
        ':catatan'      => $catatan !== '' ? $catatan : null,
    ]);

    respondBooking(true, 'Reservasi berhasil dibuat! Simpan kode booking Anda.', [
        'kode_booking'      => $kodeBooking,
        'nama_paket'        => $paket['nama_paket'],
        'nama_pemesan'      => $namaPemesan,
        'tanggal_kunjungan' => formatTanggalIndo($tanggalKunjungan),
        'jumlah_unit'       => $jumlahUnit,
        'satuan'            => $paket['satuan'],
        'total_harga_fmt'   => formatRupiah($totalHarga),
        'metode_bayar_fmt'  => metodeBayarLabel($metodeBayar),
        'ticket_url'        => 'cek_booking.php?kode=' . urlencode($kodeBooking),
    ], 201);
} catch (Throwable $e) {
    respondBooking(false, 'Terjadi kesalahan saat menyimpan reservasi ke MySQL.', [], 500);
}
