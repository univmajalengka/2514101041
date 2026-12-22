<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Location: daftar-jamaah.php');
    exit;
}

$jamaahId = (int) ($_POST['id'] ?? 0);
$action = trim((string) ($_POST['action'] ?? 'update_jamaah'));

if ($jamaahId <= 0) {
    setFlash('err', 'ID data jamaah tidak valid.');
    header('Location: daftar-jamaah.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('err', 'Token keamanan tidak valid. Muat ulang halaman lalu coba kembali.');
    header('Location: edit-jamaah.php?id=' . $jamaahId);
    exit;
}

$conn = getDbConnection();
if ($conn['db'] === null) {
    setFlash('err', $conn['error'] ?? 'Koneksi database tidak tersedia.');
    header('Location: edit-jamaah.php?id=' . $jamaahId);
    exit;
}
$db = $conn['db'];

if ($action === 'tambah_pembayaran') {
    $tanggalBayar = trim((string) ($_POST['tanggal_bayar'] ?? ''));
    $jumlahRaw = preg_replace('/[^0-9]/', '', (string) ($_POST['jumlah_bayar'] ?? '')) ?? '';
    $jumlahBayar = (int) $jumlahRaw;
    $jenis = trim((string) ($_POST['jenis_pembayaran'] ?? 'dp'));
    $metode = trim((string) ($_POST['metode_pembayaran'] ?? ''));
    $statusVerif = trim((string) ($_POST['status_verifikasi'] ?? 'diterima'));
    $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalBayar) || $jumlahBayar <= 0) {
        setFlash('err', 'Tanggal pembayaran dan nominal pembayaran (lebih dari Rp 0) wajib diisi.');
        header('Location: edit-jamaah.php?id=' . $jamaahId . '#pembayaran');
        exit;
    }
    if (!in_array($jenis, ['dp', 'cicilan', 'pelunasan'], true)) {
        $jenis = 'dp';
    }
    if (!in_array($statusVerif, ['menunggu', 'diterima', 'ditolak'], true)) {
        $statusVerif = 'diterima';
    }
    if ($metode === '') {
        $metode = 'Transfer Bank';
    }

    try {
        $db->begin_transaction();

        $stmtCheck = $db->prepare('SELECT id, total_biaya, status_pendaftaran FROM jamaah_umroh WHERE id = ? FOR UPDATE');
        $stmtCheck->bind_param('i', $jamaahId);
        $stmtCheck->execute();
        $jamaah = $stmtCheck->get_result()->fetch_assoc();
        $stmtCheck->close();

        if (!$jamaah) {
            $db->rollback();
            setFlash('err', 'Data jamaah tidak ditemukan.');
            header('Location: daftar-jamaah.php');
            exit;
        }

        $ketVal = $keterangan !== '' ? $keterangan : null;
        $stmtPay = $db->prepare(
            'INSERT INTO pembayaran_umroh (jamaah_id, tanggal_bayar, jumlah_bayar, jenis_pembayaran, metode_pembayaran, status_verifikasi, keterangan)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtPay->bind_param('isissss', $jamaahId, $tanggalBayar, $jumlahBayar, $jenis, $metode, $statusVerif, $ketVal);
        $stmtPay->execute();
        $stmtPay->close();

        // Naikkan status otomatis ke lunas jika total pembayaran diterima sudah memenuhi total biaya.
        if ($statusVerif === 'diterima' && $jamaah['status_pendaftaran'] !== 'dibatalkan') {
            $stmtSum = $db->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) AS total_dibayar FROM pembayaran_umroh WHERE jamaah_id = ? AND status_verifikasi = 'diterima'");
            $stmtSum->bind_param('i', $jamaahId);
            $stmtSum->execute();
            $sumRow = $stmtSum->get_result()->fetch_assoc();
            $stmtSum->close();

            if ((int) ($sumRow['total_dibayar'] ?? 0) >= (int) $jamaah['total_biaya']) {
                $stmtLunas = $db->prepare("UPDATE jamaah_umroh SET status_pendaftaran = 'lunas' WHERE id = ?");
                $stmtLunas->bind_param('i', $jamaahId);
                $stmtLunas->execute();
                $stmtLunas->close();
            }
        }

        $db->commit();
        setFlash('ok', 'Catatan pembayaran sebesar ' . formatRupiah($jumlahBayar) . ' berhasil disimpan.');
    } catch (mysqli_sql_exception $e) {
        try {
            $db->rollback();
        } catch (Throwable) {
        }
        setFlash('err', 'Gagal mencatat pembayaran (kode ' . $e->getCode() . ').');
    }

    header('Location: edit-jamaah.php?id=' . $jamaahId . '#pembayaran');
    exit;
}

if ($action === 'hapus_pembayaran') {
    $payId = (int) ($_POST['pembayaran_id'] ?? 0);
    if ($payId <= 0) {
        setFlash('err', 'ID pembayaran tidak valid.');
        header('Location: edit-jamaah.php?id=' . $jamaahId . '#pembayaran');
        exit;
    }

    try {
        $stmtDel = $db->prepare('DELETE FROM pembayaran_umroh WHERE id = ? AND jamaah_id = ?');
        $stmtDel->bind_param('ii', $payId, $jamaahId);
        $stmtDel->execute();
        $stmtDel->close();
        setFlash('ok', 'Catatan pembayaran berhasil dihapus.');
    } catch (mysqli_sql_exception $e) {
        setFlash('err', 'Gagal menghapus catatan pembayaran.');
    }

    header('Location: edit-jamaah.php?id=' . $jamaahId . '#pembayaran');
    exit;
}

$validation = validateJamaahInput($_POST, false);
$clean = $validation['clean'];
$errors = $validation['errors'];
$statusBaru = trim((string) ($_POST['status_pendaftaran'] ?? 'menunggu_verifikasi'));
$catatanAdmin = trim((string) ($_POST['catatan_admin'] ?? ''));

if (!in_array($statusBaru, ['menunggu_verifikasi', 'terverifikasi', 'lunas', 'dibatalkan'], true)) {
    $errors['status_pendaftaran'] = 'Status pendaftaran tidak valid.';
}

if ($errors !== []) {
    setFormState($_POST, $errors);
    setFlash('err', 'Periksa kembali ' . count($errors) . ' isian yang belum sesuai.');
    header('Location: edit-jamaah.php?id=' . $jamaahId);
    exit;
}

try {
    $db->begin_transaction();

    $stmtOld = $db->prepare('SELECT id, paket_id, status_pendaftaran FROM jamaah_umroh WHERE id = ? FOR UPDATE');
    $stmtOld->bind_param('i', $jamaahId);
    $stmtOld->execute();
    $oldRow = $stmtOld->get_result()->fetch_assoc();
    $stmtOld->close();

    if (!$oldRow) {
        $db->rollback();
        setFlash('err', 'Data jamaah tidak ditemukan.');
        header('Location: daftar-jamaah.php');
        exit;
    }

    $oldPaketId = (int) $oldRow['paket_id'];
    $newPaketId = (int) $clean['paket_id'];
    $oldStatus = (string) $oldRow['status_pendaftaran'];

    $stmtPaket = $db->prepare(
        'SELECT id, harga_quad, tambahan_triple, tambahan_double, kuota, terisi, status_paket
         FROM paket_umroh WHERE id = ? FOR UPDATE'
    );
    $stmtPaket->bind_param('i', $newPaketId);
    $stmtPaket->execute();
    $targetPaket = $stmtPaket->get_result()->fetch_assoc();
    $stmtPaket->close();

    if (!$targetPaket) {
        $db->rollback();
        setFlash('err', 'Paket umroh tujuan tidak ditemukan.');
        header('Location: edit-jamaah.php?id=' . $jamaahId);
        exit;
    }

    $wasOccupying = $oldStatus !== 'dibatalkan';
    $willOccupy = $statusBaru !== 'dibatalkan';

    // Selaraskan counter kuota saat jamaah pindah paket atau status batal berubah.
    if ($oldPaketId !== $newPaketId) {
        if ($wasOccupying) {
            $stmtDec = $db->prepare(
                "UPDATE paket_umroh
                 SET terisi = GREATEST(terisi - 1, 0),
                     status_paket = CASE WHEN status_paket = 'penuh' AND GREATEST(terisi - 1, 0) < kuota THEN 'tersedia' ELSE status_paket END
                 WHERE id = ?"
            );
            $stmtDec->bind_param('i', $oldPaketId);
            $stmtDec->execute();
            $stmtDec->close();
        }
        if ($willOccupy) {
            if ((int) $targetPaket['terisi'] >= (int) $targetPaket['kuota'] || $targetPaket['status_paket'] === 'ditutup') {
                $db->rollback();
                setFlash('err', 'Kuota paket tujuan sudah penuh atau ditutup.');
                header('Location: edit-jamaah.php?id=' . $jamaahId);
                exit;
            }
            $stmtInc = $db->prepare(
                "UPDATE paket_umroh
                 SET terisi = terisi + 1,
                     status_paket = CASE WHEN terisi + 1 >= kuota THEN 'penuh' ELSE status_paket END
                 WHERE id = ?"
            );
            $stmtInc->bind_param('i', $newPaketId);
            $stmtInc->execute();
            $stmtInc->close();
        }
    } elseif ($wasOccupying && !$willOccupy) {
        $stmtDec = $db->prepare(
            "UPDATE paket_umroh
             SET terisi = GREATEST(terisi - 1, 0),
                 status_paket = CASE WHEN status_paket = 'penuh' AND GREATEST(terisi - 1, 0) < kuota THEN 'tersedia' ELSE status_paket END
             WHERE id = ?"
        );
        $stmtDec->bind_param('i', $oldPaketId);
        $stmtDec->execute();
        $stmtDec->close();
    } elseif (!$wasOccupying && $willOccupy) {
        if ((int) $targetPaket['terisi'] >= (int) $targetPaket['kuota'] || $targetPaket['status_paket'] === 'ditutup') {
            $db->rollback();
            setFlash('err', 'Tidak dapat mengaktifkan kembali pendaftaran karena kuota paket sudah penuh.');
            header('Location: edit-jamaah.php?id=' . $jamaahId);
            exit;
        }
        $stmtInc = $db->prepare(
            "UPDATE paket_umroh
             SET terisi = terisi + 1,
                 status_paket = CASE WHEN terisi + 1 >= kuota THEN 'penuh' ELSE status_paket END
             WHERE id = ?"
        );
        $stmtInc->bind_param('i', $newPaketId);
        $stmtInc->execute();
        $stmtInc->close();
    }

    $totalBiaya = hitungTotalBiaya($targetPaket, (string) $clean['tipe_kamar']);
    $catatanVal = $catatanAdmin !== '' ? $catatanAdmin : null;

    $stmtUpd = $db->prepare(
        'UPDATE jamaah_umroh SET
            paket_id = ?, nama_lengkap = ?, nik = ?, jenis_kelamin = ?,
            tempat_lahir = ?, tanggal_lahir = ?, alamat = ?, no_telepon = ?, email = ?,
            no_paspor = ?, masa_berlaku_paspor = ?, tipe_kamar = ?, ukuran_seragam = ?,
            kontak_darurat_nama = ?, kontak_darurat_telp = ?, riwayat_kesehatan = ?,
            total_biaya = ?, status_pendaftaran = ?, catatan_admin = ?
         WHERE id = ?'
    );
    $stmtUpd->bind_param(
        'isssssssssssssssissi',
        $newPaketId,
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
        $totalBiaya,
        $statusBaru,
        $catatanVal,
        $jamaahId
    );
    $stmtUpd->execute();
    $stmtUpd->close();

    $db->commit();
    setFlash('ok', 'Perubahan data jamaah berhasil disimpan.');
    header('Location: edit-jamaah.php?id=' . $jamaahId);
    exit;
} catch (mysqli_sql_exception $e) {
    try {
        $db->rollback();
    } catch (Throwable) {
    }
    setFlash('err', 'Gagal menyimpan perubahan data (kode ' . $e->getCode() . ').');
    header('Location: edit-jamaah.php?id=' . $jamaahId);
    exit;
}
