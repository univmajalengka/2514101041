<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    setFlash('err', 'Akses langsung ke halaman proses tidak diizinkan. Silakan isi formulir pendaftaran terlebih dahulu.');
    header('Location: form-daftar.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('err', 'Sesi formulir tidak valid atau kedaluwarsa. Muat ulang halaman lalu kirim kembali pendaftaran Anda.');
    header('Location: form-daftar.php');
    exit;
}

$validation = validateJamaahInput($_POST, true);
$clean = $validation['clean'];
$errors = $validation['errors'];

if ($errors !== []) {
    setFormState($_POST, $errors);
    setFlash('err', 'Terdapat ' . count($errors) . ' isian yang perlu diperbaiki pada formulir pendaftaran.');
    $query = $clean['paket_id'] > 0 ? '?paket=' . $clean['paket_id'] : '';
    header('Location: form-daftar.php' . $query);
    exit;
}

$conn = getDbConnection();
if ($conn['db'] === null) {
    setFormState($_POST, []);
    setFlash('err', $conn['error'] ?? 'Koneksi database tidak tersedia.');
    header('Location: form-daftar.php');
    exit;
}

$db = $conn['db'];

try {
    $db->begin_transaction();

    // Kunci baris paket selama transaksi agar kuota tidak terlampaui saat pendaftaran bersamaan.
    $stmtPaket = $db->prepare(
        'SELECT id, nama_paket, harga_quad, tambahan_triple, tambahan_double, kuota, terisi, status_paket
         FROM paket_umroh WHERE id = ? FOR UPDATE'
    );
    $stmtPaket->bind_param('i', $clean['paket_id']);
    $stmtPaket->execute();
    $paket = $stmtPaket->get_result()->fetch_assoc();
    $stmtPaket->close();

    if (!$paket) {
        $db->rollback();
        setFormState($_POST, ['paket_id' => 'Paket umroh yang dipilih tidak ditemukan di database.']);
        setFlash('err', 'Paket umroh yang Anda pilih tidak ditemukan.');
        header('Location: form-daftar.php');
        exit;
    }

    $sisaKuota = (int) $paket['kuota'] - (int) $paket['terisi'];
    if ($paket['status_paket'] !== 'tersedia' || $sisaKuota <= 0) {
        $db->rollback();
        setFormState($_POST, ['paket_id' => 'Kuota untuk paket ini sudah penuh atau ditutup. Pilih jadwal keberangkatan lain.']);
        setFlash('err', 'Kuota paket yang dipilih sudah penuh. Silakan pilih paket lain yang tersedia.');
        header('Location: form-daftar.php');
        exit;
    }

    // Cegah duplikasi NIK aktif pada paket keberangkatan yang sama.
    $stmtDup = $db->prepare(
        "SELECT id, kode_pendaftaran FROM jamaah_umroh
         WHERE nik = ? AND paket_id = ? AND status_pendaftaran <> 'dibatalkan'
         LIMIT 1"
    );
    $stmtDup->bind_param('si', $clean['nik'], $clean['paket_id']);
    $stmtDup->execute();
    $existing = $stmtDup->get_result()->fetch_assoc();
    $stmtDup->close();

    if ($existing) {
        $db->rollback();
        setFormState($_POST, [
            'nik' => 'NIK ini sudah terdaftar pada paket tersebut dengan kode ' . $existing['kode_pendaftaran'] . '.',
        ]);
        setFlash('err', 'NIK yang dimasukkan sudah tercatat pada paket yang sama. Gunakan halaman Cek Status untuk melihat bukti pendaftaran.');
        header('Location: form-daftar.php?paket=' . $clean['paket_id']);
        exit;
    }

    $kodePendaftaran = generateKodePendaftaran();
    $totalBiaya = hitungTotalBiaya($paket, (string) $clean['tipe_kamar']);

    $stmtInsert = $db->prepare(
        'INSERT INTO jamaah_umroh (
            kode_pendaftaran, paket_id, nama_lengkap, nik, jenis_kelamin,
            tempat_lahir, tanggal_lahir, alamat, no_telepon, email,
            no_paspor, masa_berlaku_paspor, tipe_kamar, ukuran_seragam,
            kontak_darurat_nama, kontak_darurat_telp, riwayat_kesehatan, total_biaya
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $stmtInsert->bind_param(
        'sisssssssssssssssi',
        $kodePendaftaran,
        $clean['paket_id'],
        $clean['nama_lengkap'],
        $clean['nik'],
        $clean['jenis_kelamin'],
        $clean['tempat_lahir'],
        $clean['tanggal_lahir'],
        $clean['alamat'],
        $clean['no_telepon'],
        $clean['email'],
        $clean['no_paspor'],
        $clean['masa_berlaku_paspor'],
        $clean['tipe_kamar'],
        $clean['ukuran_seragam'],
        $clean['kontak_darurat_nama'],
        $clean['kontak_darurat_telp'],
        $clean['riwayat_kesehatan'],
        $totalBiaya
    );
    $stmtInsert->execute();
    $stmtInsert->close();

    $stmtUpdateKuota = $db->prepare(
        "UPDATE paket_umroh
         SET terisi = terisi + 1,
             status_paket = CASE WHEN terisi + 1 >= kuota THEN 'penuh' ELSE status_paket END
         WHERE id = ?"
    );
    $stmtUpdateKuota->bind_param('i', $clean['paket_id']);
    $stmtUpdateKuota->execute();
    $stmtUpdateKuota->close();

    $db->commit();

    setFlash('ok', 'Pendaftaran berhasil disimpan dengan kode ' . $kodePendaftaran . '. Simpan kode ini untuk memantau status verifikasi Anda.');
    header('Location: cek-status.php?kode=' . urlencode($kodePendaftaran) . '&baru=1');
    exit;
} catch (mysqli_sql_exception $e) {
    try {
        $db->rollback();
    } catch (Throwable) {
    }
    setFormState($_POST, []);
    setFlash('err', 'Gagal menyimpan data pendaftaran ke database (kode ' . $e->getCode() . '). Pastikan struktur tabel sudah sesuai dengan database/pendaftaran_umroh.sql.');
    header('Location: form-daftar.php?paket=' . $clean['paket_id']);
    exit;
}
