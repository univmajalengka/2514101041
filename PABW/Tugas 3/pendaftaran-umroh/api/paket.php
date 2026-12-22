<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/helpers.php';

header('Content-Type: application/json; charset=UTF-8');

$conn = getDbConnection();
if ($conn['db'] === null) {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'error' => $conn['error'] ?? 'Database belum terhubung.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
$db = $conn['db'];

$statusFilter = trim((string) ($_GET['status'] ?? 'semua'));
$sort = trim((string) ($_GET['sort'] ?? 'tanggal_asc'));

$where = [];
$params = [];
$types = '';

if ($statusFilter === 'tersedia') {
    $where[] = "status_paket = 'tersedia' AND terisi < kuota";
} elseif ($statusFilter === 'penuh') {
    $where[] = "(status_paket = 'penuh' OR terisi >= kuota)";
}

$orderBy = match ($sort) {
    'harga_asc' => 'harga_quad ASC, tanggal_berangkat ASC',
    'harga_desc' => 'harga_quad DESC, tanggal_berangkat ASC',
    default => 'tanggal_berangkat ASC, id ASC',
};

$sql = 'SELECT id, kode_paket, nama_paket, durasi_hari, tanggal_berangkat,
               kota_keberangkatan, maskapai, hotel_makkah, hotel_madinah,
               harga_quad, tambahan_triple, tambahan_double,
               kuota, terisi, status_paket, deskripsi_singkat, is_contoh
        FROM paket_umroh';

if ($where !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $orderBy;

try {
    $stmt = $db->prepare($sql);
    if ($params !== []) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $sisa = max(0, (int) $row['kuota'] - (int) $row['terisi']);
        $statusMeta = getStatusPaketMeta((string) $row['status_paket'], $sisa);
        $items[] = [
            'id' => (int) $row['id'],
            'kode_paket' => $row['kode_paket'],
            'nama_paket' => $row['nama_paket'],
            'durasi_hari' => (int) $row['durasi_hari'],
            'tanggal_berangkat' => $row['tanggal_berangkat'],
            'tanggal_berangkat_label' => formatTanggalIndo($row['tanggal_berangkat']),
            'kota_keberangkatan' => $row['kota_keberangkatan'],
            'maskapai' => $row['maskapai'],
            'hotel_makkah' => $row['hotel_makkah'],
            'hotel_madinah' => $row['hotel_madinah'],
            'harga_quad' => (int) $row['harga_quad'],
            'harga_quad_label' => formatRupiah($row['harga_quad']),
            'tambahan_triple' => (int) $row['tambahan_triple'],
            'tambahan_double' => (int) $row['tambahan_double'],
            'kuota' => (int) $row['kuota'],
            'terisi' => (int) $row['terisi'],
            'sisa_kuota' => $sisa,
            'status_paket' => $row['status_paket'],
            'status_label' => $statusMeta['label'],
            'status_variant' => $statusMeta['variant'],
            'dapat_daftar' => ($row['status_paket'] === 'tersedia' && $sisa > 0),
            'deskripsi_singkat' => $row['deskripsi_singkat'],
            'is_contoh' => (bool) $row['is_contoh'],
        ];
    }
    $stmt->close();

    echo json_encode([
        'ok' => true,
        'count' => count($items),
        'items' => $items,
    ], JSON_UNESCAPED_UNICODE);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Gagal membaca tabel paket_umroh (kode ' . $e->getCode() . ').',
    ], JSON_UNESCAPED_UNICODE);
}
