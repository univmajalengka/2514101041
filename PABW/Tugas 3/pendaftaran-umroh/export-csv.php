<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

$conn = getDbConnection();
if ($conn['db'] === null) {
    setFlash('err', $conn['error'] ?? 'Koneksi database tidak tersedia untuk ekspor CSV.');
    header('Location: daftar-jamaah.php');
    exit;
}
$db = $conn['db'];

$q = trim((string) ($_GET['q'] ?? ''));
$paketId = (int) ($_GET['paket_id'] ?? 0);
$status = trim((string) ($_GET['status'] ?? ''));

$where = [];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = '(j.nama_lengkap LIKE ? OR j.kode_pendaftaran LIKE ? OR j.nik LIKE ? OR j.no_paspor LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}
if ($paketId > 0) {
    $where[] = 'j.paket_id = ?';
    $params[] = $paketId;
    $types .= 'i';
}
if (in_array($status, ['menunggu_verifikasi', 'terverifikasi', 'lunas', 'dibatalkan'], true)) {
    $where[] = 'j.status_pendaftaran = ?';
    $params[] = $status;
    $types .= 's';
}

$sql = "SELECT j.kode_pendaftaran, j.nama_lengkap, j.nik, j.jenis_kelamin,
               j.tempat_lahir, j.tanggal_lahir, j.no_telepon, j.email,
               j.no_paspor, j.masa_berlaku_paspor, j.tipe_kamar, j.ukuran_seragam,
               j.kontak_darurat_nama, j.kontak_darurat_telp, j.total_biaya,
               j.status_pendaftaran, j.created_at,
               p.kode_paket, p.nama_paket, p.tanggal_berangkat,
               COALESCE((SELECT SUM(b.jumlah_bayar) FROM pembayaran_umroh b WHERE b.jamaah_id = j.id AND b.status_verifikasi = 'diterima'), 0) AS total_dibayar
        FROM jamaah_umroh j
        INNER JOIN paket_umroh p ON p.id = j.paket_id";

if ($where !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY j.created_at DESC';

try {
    $stmt = $db->prepare($sql);
    if ($params !== []) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $filename = 'daftar-jamaah-umroh-' . date('Ymd-His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'w');
    if ($out === false) {
        exit;
    }

    // BOM UTF-8 agar huruf dan simbol terbaca rapi saat dibuka langsung di Excel.
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'Kode Pendaftaran', 'Nama Lengkap', 'NIK', 'Jenis Kelamin',
        'Tempat Lahir', 'Tanggal Lahir', 'No Telepon', 'Email',
        'No Paspor', 'Masa Berlaku Paspor', 'Kode Paket', 'Nama Paket',
        'Tanggal Berangkat', 'Tipe Kamar', 'Ukuran Seragam',
        'Kontak Darurat', 'Telp Darurat', 'Total Biaya (Rp)',
        'Total Dibayar (Rp)', 'Sisa Tagihan (Rp)', 'Status Pendaftaran', 'Tanggal Daftar',
    ]);

    while ($row = $result->fetch_assoc()) {
        $totalBiaya = (int) $row['total_biaya'];
        $totalDibayar = (int) $row['total_dibayar'];
        $sisa = max(0, $totalBiaya - $totalDibayar);
        $statusMeta = getStatusPendaftaranMeta((string) $row['status_pendaftaran']);

        fputcsv($out, [
            sanitizeCsvCell($row['kode_pendaftaran']),
            sanitizeCsvCell($row['nama_lengkap']),
            sanitizeCsvCell($row['nik']),
            sanitizeCsvCell($row['jenis_kelamin']),
            sanitizeCsvCell($row['tempat_lahir']),
            sanitizeCsvCell($row['tanggal_lahir']),
            sanitizeCsvCell($row['no_telepon']),
            sanitizeCsvCell($row['email'] ?? ''),
            sanitizeCsvCell($row['no_paspor'] ?? ''),
            sanitizeCsvCell($row['masa_berlaku_paspor'] ?? ''),
            sanitizeCsvCell($row['kode_paket']),
            sanitizeCsvCell($row['nama_paket']),
            sanitizeCsvCell($row['tanggal_berangkat']),
            sanitizeCsvCell($row['tipe_kamar']),
            sanitizeCsvCell($row['ukuran_seragam']),
            sanitizeCsvCell($row['kontak_darurat_nama']),
            sanitizeCsvCell($row['kontak_darurat_telp']),
            (string) $totalBiaya,
            (string) $totalDibayar,
            (string) $sisa,
            $statusMeta['label'],
            sanitizeCsvCell($row['created_at']),
        ]);
    }

    fclose($out);
    $stmt->close();
    exit;
} catch (mysqli_sql_exception $e) {
    setFlash('err', 'Gagal mengekspor data jamaah ke CSV (kode ' . $e->getCode() . ').');
    header('Location: daftar-jamaah.php');
    exit;
}
