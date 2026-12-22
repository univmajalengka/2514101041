<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Location: daftar-jamaah.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('err', 'Token keamanan tidak valid. Muat ulang halaman daftar jamaah lalu coba kembali.');
    header('Location: daftar-jamaah.php');
    exit;
}

$jamaahId = (int) ($_POST['id'] ?? 0);
if ($jamaahId <= 0) {
    setFlash('err', 'ID data jamaah tidak valid.');
    header('Location: daftar-jamaah.php');
    exit;
}

$conn = getDbConnection();
if ($conn['db'] === null) {
    setFlash('err', $conn['error'] ?? 'Koneksi database tidak tersedia.');
    header('Location: daftar-jamaah.php');
    exit;
}
$db = $conn['db'];

try {
    $db->begin_transaction();

    $stmtGet = $db->prepare('SELECT id, nama_lengkap, kode_pendaftaran, paket_id, status_pendaftaran FROM jamaah_umroh WHERE id = ? FOR UPDATE');
    $stmtGet->bind_param('i', $jamaahId);
    $stmtGet->execute();
    $row = $stmtGet->get_result()->fetch_assoc();
    $stmtGet->close();

    if (!$row) {
        $db->rollback();
        setFlash('err', 'Data jamaah tidak ditemukan atau sudah dihapus sebelumnya.');
        header('Location: daftar-jamaah.php');
        exit;
    }

    $stmtDel = $db->prepare('DELETE FROM jamaah_umroh WHERE id = ?');
    $stmtDel->bind_param('i', $jamaahId);
    $stmtDel->execute();
    $stmtDel->close();

    // Kembalikan kursi ke kuota paket bila pendaftaran sebelumnya masih aktif.
    if ($row['status_pendaftaran'] !== 'dibatalkan') {
        $paketId = (int) $row['paket_id'];
        $stmtKuota = $db->prepare(
            "UPDATE paket_umroh
             SET terisi = GREATEST(terisi - 1, 0),
                 status_paket = CASE WHEN status_paket = 'penuh' AND GREATEST(terisi - 1, 0) < kuota THEN 'tersedia' ELSE status_paket END
             WHERE id = ?"
        );
        $stmtKuota->bind_param('i', $paketId);
        $stmtKuota->execute();
        $stmtKuota->close();
    }

    $db->commit();
    setFlash('ok', 'Data jamaah ' . $row['nama_lengkap'] . ' (' . $row['kode_pendaftaran'] . ') berhasil dihapus.');
} catch (mysqli_sql_exception $e) {
    try {
        $db->rollback();
    } catch (Throwable) {
    }
    setFlash('err', 'Gagal menghapus data jamaah dari database (kode ' . $e->getCode() . ').');
}

header('Location: daftar-jamaah.php');
exit;
