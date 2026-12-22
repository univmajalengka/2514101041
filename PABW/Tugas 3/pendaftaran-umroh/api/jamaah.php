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

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'Parameter id jamaah wajib diisi.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $db->prepare(
        'SELECT j.*, p.kode_paket, p.nama_paket, p.tanggal_berangkat, p.durasi_hari, p.kota_keberangkatan
         FROM jamaah_umroh j
         INNER JOIN paket_umroh p ON p.id = j.paket_id
         WHERE j.id = ?
         LIMIT 1'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        http_response_code(404);
        echo json_encode([
            'ok' => false,
            'error' => 'Data jamaah tidak ditemukan.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtPay = $db->prepare(
        'SELECT id, tanggal_bayar, jumlah_bayar, jenis_pembayaran, metode_pembayaran, status_verifikasi, keterangan
         FROM pembayaran_umroh
         WHERE jamaah_id = ?
         ORDER BY tanggal_bayar DESC, id DESC'
    );
    $stmtPay->bind_param('i', $id);
    $stmtPay->execute();
    $resPay = $stmtPay->get_result();

    $pembayaran = [];
    $totalDibayar = 0;
    while ($p = $resPay->fetch_assoc()) {
        if ($p['status_verifikasi'] === 'diterima') {
            $totalDibayar += (int) $p['jumlah_bayar'];
        }
        $payMeta = getStatusBayarMeta((string) $p['status_verifikasi']);
        $pembayaran[] = [
            'id' => (int) $p['id'],
            'tanggal_bayar' => formatTanggalIndo($p['tanggal_bayar']),
            'jumlah_bayar' => formatRupiah($p['jumlah_bayar']),
            'jenis_label' => getJenisPembayaranLabel((string) $p['jenis_pembayaran']),
            'metode_pembayaran' => $p['metode_pembayaran'],
            'status_label' => $payMeta['label'],
            'status_variant' => $payMeta['variant'],
            'keterangan' => $p['keterangan'] ?? '',
        ];
    }
    $stmtPay->close();

    $statusMeta = getStatusPendaftaranMeta((string) $row['status_pendaftaran']);
    $totalBiaya = (int) $row['total_biaya'];
    $sisaTagihan = max(0, $totalBiaya - $totalDibayar);

    echo json_encode([
        'ok' => true,
        'jamaah' => [
            'id' => (int) $row['id'],
            'kode_pendaftaran' => $row['kode_pendaftaran'],
            'nama_lengkap' => $row['nama_lengkap'],
            'nik' => $row['nik'],
            'jenis_kelamin' => $row['jenis_kelamin'],
            'ttl' => $row['tempat_lahir'] . ', ' . formatTanggalIndo($row['tanggal_lahir']),
            'alamat' => $row['alamat'],
            'no_telepon' => $row['no_telepon'],
            'email' => $row['email'] ?: 'Belum diisi',
            'no_paspor' => $row['no_paspor'] ?: 'Belum memiliki / belum diisi',
            'masa_berlaku_paspor' => formatTanggalIndo($row['masa_berlaku_paspor']),
            'nama_paket' => $row['nama_paket'],
            'kode_paket' => $row['kode_paket'],
            'tanggal_berangkat' => formatTanggalIndo($row['tanggal_berangkat']),
            'durasi_hari' => (int) $row['durasi_hari'],
            'kota_keberangkatan' => $row['kota_keberangkatan'],
            'tipe_kamar' => $row['tipe_kamar'],
            'ukuran_seragam' => $row['ukuran_seragam'],
            'kontak_darurat' => $row['kontak_darurat_nama'] . ' (' . $row['kontak_darurat_telp'] . ')',
            'riwayat_kesehatan' => $row['riwayat_kesehatan'] ?: 'Tidak ada catatan khusus',
            'total_biaya' => formatRupiah($totalBiaya),
            'total_dibayar' => formatRupiah($totalDibayar),
            'sisa_tagihan' => formatRupiah($sisaTagihan),
            'status_label' => $statusMeta['label'],
            'status_variant' => $statusMeta['variant'],
            'catatan_admin' => $row['catatan_admin'] ?: 'Belum ada catatan petugas',
            'created_at' => formatTanggalIndo($row['created_at']),
        ],
        'pembayaran' => $pembayaran,
    ], JSON_UNESCAPED_UNICODE);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Gagal membaca detail jamaah dari database (kode ' . $e->getCode() . ').',
    ], JSON_UNESCAPED_UNICODE);
}
