<?php
/**
 * Dashboard Administrator Website Talaga Nila Majalengka
 * Fitur: Autentikasi Sesi, CRUD Paket Wisata & Harga, Manajemen Status Booking,
 * serta Moderasi Ulasan Pengunjung berbasis PHP + MySQL (XAMPP).
 *
 * @package TalagaNilaMajalengka
 * @author  Raihan Alfattah
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo         = getDB();
$dbConnected = $pdo instanceof PDO;
$csrf        = csrfToken();

// =========================================================================
// 1. PROSES LOGOUT
// =========================================================================
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_logged_in'], $_SESSION['admin_name'], $_SESSION['admin_user']);
    setFlash('success', 'Anda telah keluar dari Dashboard Admin.');
    header('Location: admin.php');
    exit;
}

// =========================================================================
// 2. PROSES LOGIN ADMIN
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: admin.php');
        exit;
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $authenticated = false;
    $adminName = 'Raihan Alfattah';

    if ($dbConnected) {
        $stmt = $pdo->prepare('SELECT * FROM admin_users WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch();

        if ($user && (password_verify($password, $user['password_hash'])
            || ($username === 'admin' && $password === 'talaganila123'))) {
            $authenticated = true;
            $adminName = $user['nama_lengkap'];
        }
    } elseif ($username === 'admin' && $password === 'talaganila123') {
        $authenticated = true;
    }

    if ($authenticated) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user']      = $username;
        $_SESSION['admin_name']      = $adminName;
        setFlash('success', 'Selamat datang kembali, ' . $adminName . '!');
    } else {
        setFlash('error', 'Username atau password salah. Default: admin / talaganila123');
    }

    header('Location: admin.php');
    exit;
}

$isLoggedIn = !empty($_SESSION['admin_logged_in']);

// =========================================================================
// 3. PROSES AKSI CRUD ADMIN (HANYA JIKA SUDAH LOGIN & DB TERHUBUNG)
// =========================================================================
if ($isLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST' && $dbConnected) {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Token CSRF tidak valid.');
        header('Location: admin.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    try {
        // Tambah / Edit Paket Wisata
        if ($action === 'save_paket') {
            $id         = (int) ($_POST['id'] ?? 0);
            $nama       = trim((string) ($_POST['nama_paket'] ?? ''));
            $kategori   = (string) ($_POST['kategori'] ?? 'reguler');
            $harga      = max(0, (int) ($_POST['harga'] ?? 0));
            $satuan     = trim((string) ($_POST['satuan'] ?? '/ orang'));
            $durasi     = trim((string) ($_POST['durasi'] ?? 'Seharian Penuh'));
            $deskripsi  = trim((string) ($_POST['deskripsi'] ?? ''));
            $fasilitas  = trim((string) ($_POST['fasilitas'] ?? ''));
            $badge      = trim((string) ($_POST['badge'] ?? '')) ?: null;
            $gambar     = trim((string) ($_POST['gambar'] ?? 'img/utama 1.jpeg'));
            $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
            $status     = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

            if ($nama === '' || $harga <= 0) {
                throw new InvalidArgumentException('Nama paket dan harga wajib diisi.');
            }

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE paket_wisata
                     SET nama_paket = :nama, kategori = :kat, harga = :harga, satuan = :satuan,
                         durasi = :durasi, deskripsi = :desk, fasilitas = :fas, badge = :badge,
                         is_featured = :feat, gambar = :gambar, status = :status
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':nama'   => $nama,
                    ':kat'    => $kategori,
                    ':harga'  => $harga,
                    ':satuan' => $satuan,
                    ':durasi' => $durasi,
                    ':desk'   => $deskripsi,
                    ':fas'    => $fasilitas,
                    ':badge'  => $badge,
                    ':feat'   => $isFeatured,
                    ':gambar' => $gambar,
                    ':status' => $status,
                    ':id'     => $id,
                ]);
                setFlash('success', 'Data paket wisata "' . $nama . '" berhasil diperbarui.');
            } else {
                $slug = createSlug($nama) . '-' . substr((string) time(), -4);
                $stmt = $pdo->prepare(
                    'INSERT INTO paket_wisata
                        (nama_paket, slug, kategori, harga, satuan, durasi, deskripsi, fasilitas, badge, is_featured, gambar, status)
                     VALUES
                        (:nama, :slug, :kat, :harga, :satuan, :durasi, :desk, :fas, :badge, :feat, :gambar, :status)'
                );
                $stmt->execute([
                    ':nama'   => $nama,
                    ':slug'   => $slug,
                    ':kat'    => $kategori,
                    ':harga'  => $harga,
                    ':satuan' => $satuan,
                    ':durasi' => $durasi,
                    ':desk'   => $deskripsi,
                    ':fas'    => $fasilitas,
                    ':badge'  => $badge,
                    ':feat'   => $isFeatured,
                    ':gambar' => $gambar,
                    ':status' => $status,
                ]);
                setFlash('success', 'Paket wisata baru "' . $nama . '" berhasil ditambahkan.');
            }
        }

        // Hapus Paket Wisata (aman terhadap Foreign Key pemesanan menggunakan transaksi)
        if ($action === 'delete_paket') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            try {
                $stmtDelBook = $pdo->prepare('DELETE FROM pemesanan WHERE paket_id = :id');
                $stmtDelBook->execute([':id' => $id]);
                $deletedBookings = $stmtDelBook->rowCount();

                $stmtDelPaket = $pdo->prepare('DELETE FROM paket_wisata WHERE id = :id');
                $stmtDelPaket->execute([':id' => $id]);
                $pdo->commit();

                if ($deletedBookings > 0) {
                    setFlash('success', 'Paket wisata beserta ' . $deletedBookings . ' data pemesanan terkait berhasil dihapus.');
                } else {
                    setFlash('success', 'Paket wisata berhasil dihapus.');
                }
            } catch (Throwable $txErr) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $txErr;
            }
        }

        // Tambah / Edit Pemesanan (CRUD Reservasi Admin)
        if ($action === 'save_booking') {
            $id        = (int) ($_POST['id'] ?? 0);
            $paketId   = (int) ($_POST['paket_id'] ?? 0);
            $nama      = trim((string) ($_POST['nama_pemesan'] ?? ''));
            $email     = trim((string) ($_POST['email'] ?? ''));
            $noHp      = trim((string) ($_POST['no_hp'] ?? ''));
            $tanggal   = trim((string) ($_POST['tanggal_kunjungan'] ?? ''));
            $jumlah    = max(1, min(50, (int) ($_POST['jumlah_unit'] ?? 1)));
            $metode    = (string) ($_POST['metode_bayar'] ?? 'bayar_di_lokasi');
            $status    = (string) ($_POST['status'] ?? 'pending');
            $catatan   = trim((string) ($_POST['catatan'] ?? ''));

            if ($paketId <= 0 || mb_strlen($nama) < 2 || $tanggal === '') {
                throw new InvalidArgumentException('Paket wisata, nama pemesan, dan tanggal kunjungan wajib diisi.');
            }
            if (!in_array($metode, ['bayar_di_lokasi', 'transfer_bank', 'qris'], true)) {
                $metode = 'bayar_di_lokasi';
            }
            if (!in_array($status, ['pending', 'dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
                $status = 'pending';
            }

            $stmtPk = $pdo->prepare('SELECT harga FROM paket_wisata WHERE id = :pid LIMIT 1');
            $stmtPk->execute([':pid' => $paketId]);
            $pkRow = $stmtPk->fetch();
            if (!$pkRow) {
                throw new InvalidArgumentException('Paket wisata tidak ditemukan.');
            }

            $hargaSatuan = (int) $pkRow['harga'];
            $totalHarga  = $hargaSatuan * $jumlah;

            if ($id > 0) {
                $stmtUpd = $pdo->prepare(
                    'UPDATE pemesanan
                     SET paket_id = :pid, nama_pemesan = :nama, email = :email, no_hp = :hp,
                         tanggal_kunjungan = :tgl, jumlah_unit = :jml, harga_satuan = :hs,
                         total_harga = :tot, metode_bayar = :metode, catatan = :cat, status = :st
                     WHERE id = :id'
                );
                $stmtUpd->execute([
                    ':pid'    => $paketId,
                    ':nama'   => $nama,
                    ':email'  => $email !== '' ? $email : 'tamu@talaganila.local',
                    ':hp'     => $noHp,
                    ':tgl'    => $tanggal,
                    ':jml'    => $jumlah,
                    ':hs'     => $hargaSatuan,
                    ':tot'    => $totalHarga,
                    ':metode' => $metode,
                    ':cat'    => $catatan !== '' ? $catatan : null,
                    ':st'     => $status,
                    ':id'     => $id,
                ]);
                setFlash('success', 'Data reservasi atas nama "' . $nama . '" berhasil diperbarui.');
            } else {
                $kode = generateBookingCode();
                $stmtIns = $pdo->prepare(
                    'INSERT INTO pemesanan
                        (kode_booking, paket_id, nama_pemesan, email, no_hp, tanggal_kunjungan,
                         jumlah_unit, harga_satuan, total_harga, metode_bayar, catatan, status)
                     VALUES
                        (:kode, :pid, :nama, :email, :hp, :tgl, :jml, :hs, :tot, :metode, :cat, :st)'
                );
                $stmtIns->execute([
                    ':kode'   => $kode,
                    ':pid'    => $paketId,
                    ':nama'   => $nama,
                    ':email'  => $email !== '' ? $email : 'tamu@talaganila.local',
                    ':hp'     => $noHp,
                    ':tgl'    => $tanggal,
                    ':jml'    => $jumlah,
                    ':hs'     => $hargaSatuan,
                    ':tot'    => $totalHarga,
                    ':metode' => $metode,
                    ':cat'    => $catatan !== '' ? $catatan : null,
                    ':st'     => $status,
                ]);
                setFlash('success', 'Reservasi baru (' . $kode . ') berhasil dicatat ke MySQL.');
            }
        }

        // Hapus Pemesanan Satuan
        if ($action === 'delete_booking') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM pemesanan WHERE id = :id');
            $stmt->execute([':id' => $id]);
            setFlash('success', 'Data pemesanan berhasil dihapus.');
        }

        // Update Status Pemesanan
        if ($action === 'update_booking_status') {
            $id     = (int) ($_POST['id'] ?? 0);
            $status = (string) ($_POST['status'] ?? 'pending');
            if (in_array($status, ['pending', 'dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
                $stmt = $pdo->prepare('UPDATE pemesanan SET status = :status WHERE id = :id');
                $stmt->execute([':status' => $status, ':id' => $id]);
                setFlash('success', 'Status pemesanan berhasil diperbarui menjadi "' . ucfirst($status) . '".');
            }
        }

        // Hapus Ulasan
        if ($action === 'delete_ulasan') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM ulasan WHERE id = :id');
            $stmt->execute([':id' => $id]);
            setFlash('success', 'Ulasan pengunjung telah dihapus.');
        }
    } catch (Throwable $e) {
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }

    header('Location: admin.php?tab=' . urlencode((string) ($_POST['tab'] ?? 'paket')));
    exit;
}

// =========================================================================
// 4. AMBIL DATA DASHBOARD
// =========================================================================
$activeTab = (string) ($_GET['tab'] ?? 'paket');
$editPaket = null;
$editBooking = null;
$paketList = [];
$bookingList = [];
$ulasanList = [];
$kpi = ['paket' => 0, 'booking' => 0, 'omzet' => 0, 'rating' => '4.8'];

if ($isLoggedIn) {
    if ($dbConnected) {
        $paketList = $pdo->query(
            'SELECT pk.*, (SELECT COUNT(*) FROM pemesanan pm WHERE pm.paket_id = pk.id) AS total_booking
             FROM paket_wisata pk
             ORDER BY pk.id DESC'
        )->fetchAll();
        $bookingList = $pdo->query(
            'SELECT p.*, pk.nama_paket FROM pemesanan p
             INNER JOIN paket_wisata pk ON pk.id = p.paket_id
             ORDER BY p.created_at DESC'
        )->fetchAll();
        $ulasanList = $pdo->query('SELECT * FROM ulasan ORDER BY created_at DESC')->fetchAll();

        $kpi['paket']   = (int) $pdo->query('SELECT COUNT(*) FROM paket_wisata WHERE status = "aktif"')->fetchColumn();
        $kpi['booking'] = count($bookingList);
        $kpi['omzet']   = (int) $pdo->query('SELECT COALESCE(SUM(total_harga), 0) FROM pemesanan WHERE status != "dibatalkan"')->fetchColumn();
        $kpi['rating']  = (string) $pdo->query('SELECT COALESCE(ROUND(AVG(rating), 1), 0) FROM ulasan')->fetchColumn();

        if (isset($_GET['edit_paket'])) {
            $editId = (int) $_GET['edit_paket'];
            foreach ($paketList as $p) {
                if ((int) $p['id'] === $editId) {
                    $editPaket = $p;
                    break;
                }
            }
        }

        if (isset($_GET['edit_booking'])) {
            $editBookId = (int) $_GET['edit_booking'];
            foreach ($bookingList as $b) {
                if ((int) $b['id'] === $editBookId) {
                    $editBooking = $b;
                    break;
                }
            }
        }
    } else {
        $fb = getFallbackData();
        $paketList = $fb['paket'];
        $ulasanList = $fb['ulasan'];
        $kpi = ['paket' => count($paketList), 'booking' => 3, 'omzet' => 890000, 'rating' => '4.8'];
    }
}

$flash      = getFlash();
$pageTitle  = 'Dashboard Admin | Talaga Nila Majalengka';
$activePage = 'admin';
$isSolidNav = true;

require __DIR__ . '/includes/header.php';
?>

<main class="subpage-main admin-main" id="top">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> mb-24">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (!$isLoggedIn): ?>
            <!-- FORM LOGIN ADMIN -->
            <div class="admin-login-wrap">
                <div class="admin-login-card">
                    <span class="eyebrow">PANEL PENGELOLA</span>
                    <h1>Login <span>Administrator</span></h1>
                    <p>Masuk untuk mengelola daftar harga paket wisata, reservasi tiket, dan ulasan pengunjung.</p>

                    <form action="admin.php" method="post" class="modern-form">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="login">

                        <div class="form-group">
                            <label for="admUser">Username</label>
                            <input type="text" id="admUser" name="username" required value="admin" autocomplete="username">
                        </div>

                        <div class="form-group">
                            <label for="admPass">Password</label>
                            <input type="password" id="admPass" name="password" required placeholder="Masukkan password admin" autocomplete="current-password">
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Masuk Dashboard</button>
                    </form>

                    <div class="login-hint">
                        <strong>Akun Demo XAMPP:</strong> username <code>admin</code> &middot; password <code>talaganila123</code>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- HEADER DASHBOARD -->
            <div class="admin-topbar">
                <div>
                    <span class="eyebrow">ADMINISTRATOR DASHBOARD</span>
                    <h1>Kelola Wisata <span>Talaga Nila</span></h1>
                    <p>Masuk sebagai <strong><?= e($_SESSION['admin_name'] ?? 'Admin') ?></strong> &middot; Status DB:
                        <span class="status-badge <?= $dbConnected ? 'badge-confirmed' : 'badge-pending' ?>">
                            <?= $dbConnected ? 'MySQL XAMPP Terhubung' : 'Mode Preview' ?>
                        </span>
                    </p>
                </div>
                <div class="admin-top-actions">
                    <a href="index.php" class="btn btn-outline-dark btn-sm">Lihat Website</a>
                    <a href="admin.php?logout=1" class="btn btn-danger btn-sm">Keluar</a>
                </div>
            </div>

            <!-- KPI CARDS -->
            <div class="kpi-grid">
                <div class="kpi-card">
                    <span>Paket Aktif</span>
                    <strong><?= $kpi['paket'] ?></strong>
                    <small>Ditampilkan di halaman utama</small>
                </div>
                <div class="kpi-card">
                    <span>Total Reservasi</span>
                    <strong><?= $kpi['booking'] ?></strong>
                    <small>Transaksi tercatat di MySQL</small>
                </div>
                <div class="kpi-card">
                    <span>Estimasi Pendapatan</span>
                    <strong><?= formatRupiah($kpi['omzet']) ?></strong>
                    <small>Akumulasi pemesanan aktif</small>
                </div>
                <div class="kpi-card">
                    <span>Rating Pengunjung</span>
                    <strong><?= e($kpi['rating']) ?> / 5.0</strong>
                    <small>Dari <?= count($ulasanList) ?> ulasan</small>
                </div>
            </div>

            <!-- TAB NAVIGASI ADMIN -->
            <div class="admin-tabs">
                <a href="admin.php?tab=paket" class="admin-tab <?= $activeTab === 'paket' ? 'is-active' : '' ?>">
                    Paket &amp; Harga (<?= count($paketList) ?>)
                </a>
                <a href="admin.php?tab=booking" class="admin-tab <?= $activeTab === 'booking' ? 'is-active' : '' ?>">
                    Reservasi Masuk (<?= count($bookingList) ?>)
                </a>
                <a href="admin.php?tab=ulasan" class="admin-tab <?= $activeTab === 'ulasan' ? 'is-active' : '' ?>">
                    Ulasan Pengunjung (<?= count($ulasanList) ?>)
                </a>
            </div>

            <?php if ($activeTab === 'paket'): ?>
                <!-- TAB 1: CRUD PAKET WISATA -->
                <div class="admin-split-grid">
                    <section class="admin-panel">
                        <h2><?= $editPaket ? 'Edit Paket Wisata' : 'Tambah Paket Wisata Baru' ?></h2>
                        <form action="admin.php" method="post" class="modern-form">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="action" value="save_paket">
                            <input type="hidden" name="tab" value="paket">
                            <input type="hidden" name="id" value="<?= (int) ($editPaket['id'] ?? 0) ?>">

                            <div class="form-group">
                                <label for="pNama">Nama Paket</label>
                                <input type="text" id="pNama" name="nama_paket" required value="<?= e($editPaket['nama_paket'] ?? '') ?>" placeholder="Contoh: Paket Snorkeling VIP">
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="pKat">Kategori</label>
                                    <select id="pKat" name="kategori">
                                        <?php foreach (['reguler', 'keluarga', 'rombongan', 'camping'] as $cat): ?>
                                            <option value="<?= $cat ?>" <?= ($editPaket['kategori'] ?? '') === $cat ? 'selected' : '' ?>>
                                                <?= e(kategoriLabel($cat)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="pHarga">Harga (Rp)</label>
                                    <input type="number" id="pHarga" name="harga" required min="1000" step="1000" value="<?= e((string) ($editPaket['harga'] ?? 25000)) ?>">
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="pSatuan">Satuan Harga</label>
                                    <input type="text" id="pSatuan" name="satuan" required value="<?= e($editPaket['satuan'] ?? '/ orang') ?>">
                                </div>
                                <div class="form-group">
                                    <label for="pDurasi">Durasi</label>
                                    <input type="text" id="pDurasi" name="durasi" required value="<?= e($editPaket['durasi'] ?? 'Seharian Penuh') ?>">
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="pBadge">Label Badge (Opsional)</label>
                                    <input type="text" id="pBadge" name="badge" value="<?= e($editPaket['badge'] ?? '') ?>" placeholder="Terpopuler / Hemat 15%">
                                </div>
                                <div class="form-group">
                                    <label for="pGambar">Path Gambar</label>
                                    <select id="pGambar" name="gambar">
                                        <?php
                                        $imgOptions = [
                                            'img/utama 1.jpeg' => 'utama 1.jpeg (Papan Telaga Biru)',
                                            'img/utama 2.jpeg' => 'utama 2.jpeg (Air Toska Jernih)',
                                            'img/img 1.jpeg'   => 'img 1.jpeg (Berenang & Perahu)',
                                            'img/img 2.jpeg'   => 'img 2.jpeg (Rombongan Berenang)',
                                            'img/img 3.jpeg'   => 'img 3.jpeg (Tepi Danau Ramai)',
                                            'img/1.jpg'        => '1.jpg (Panorama Perbukitan)',
                                        ];
                                        foreach ($imgOptions as $val => $lbl):
                                        ?>
                                            <option value="<?= e($val) ?>" <?= ($editPaket['gambar'] ?? '') === $val ? 'selected' : '' ?>>
                                                <?= e($lbl) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="pDesk">Deskripsi Singkat</label>
                                <textarea id="pDesk" name="deskripsi" rows="2" required><?= e($editPaket['deskripsi'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="pFas">Daftar Fasilitas (pisahkan dengan tanda | )</label>
                                <textarea id="pFas" name="fasilitas" rows="2" required placeholder="Tiket masuk|Sewa pelampung|Minuman segar"><?= e($editPaket['fasilitas'] ?? '') ?></textarea>
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="pStatus">Status</label>
                                    <select id="pStatus" name="status">
                                        <option value="aktif" <?= ($editPaket['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="nonaktif" <?= ($editPaket['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                </div>
                                <div class="form-group checkbox-group">
                                    <label>
                                        <input type="checkbox" name="is_featured" value="1" <?= !empty($editPaket['is_featured']) ? 'checked' : '' ?>>
                                        Jadikan Paket Unggulan
                                    </label>
                                </div>
                            </div>

                            <div class="admin-form-btns">
                                <button type="submit" class="btn btn-primary">
                                    <?= $editPaket ? 'Simpan Perubahan' : 'Tambah Paket' ?>
                                </button>
                                <?php if ($editPaket): ?>
                                    <a href="admin.php?tab=paket" class="btn btn-outline-dark">Batal Edit</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </section>

                    <section class="admin-panel">
                        <h2>Daftar Paket Wisata (MySQL)</h2>
                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Paket Wisata</th>
                                        <th>Harga</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($paketList as $p): ?>
                                        <tr>
                                            <td>
                                                <strong><?= e($p['nama_paket']) ?></strong>
                                                <small><?= e(kategoriLabel($p['kategori'])) ?> &middot; <?= e($p['durasi']) ?></small>
                                            </td>
                                            <td>
                                                <strong><?= formatRupiah((int) $p['harga']) ?></strong>
                                                <small><?= e($p['satuan']) ?></small>
                                            </td>
                                            <td>
                                                <span class="status-badge <?= $p['status'] === 'aktif' ? 'badge-confirmed' : 'badge-cancelled' ?>">
                                                    <?= e(ucfirst($p['status'])) ?>
                                                </span>
                                            </td>
                                            <td class="action-cell">
                                                <?php
                                                $jmlBooking = (int) ($p['total_booking'] ?? 0);
                                                $confirmMsg = $jmlBooking > 0
                                                    ? 'Hapus paket ini beserta ' . $jmlBooking . ' data pemesanan terkait?'
                                                    : 'Hapus paket ini?';
                                                ?>
                                                <a href="admin.php?tab=paket&edit_paket=<?= (int) $p['id'] ?>" class="btn-mini btn-mini-edit">Edit</a>
                                                <form action="admin.php" method="post" data-confirm-delete="<?= e($confirmMsg) ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                                    <input type="hidden" name="action" value="delete_paket">
                                                    <input type="hidden" name="tab" value="paket">
                                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                                    <button type="submit" class="btn-mini btn-mini-del">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

            <?php elseif ($activeTab === 'booking'): ?>
                <!-- TAB 2: MANAJEMEN RESERVASI (CRUD LENGKAP) -->
                <div class="admin-split-grid">
                    <section class="admin-panel">
                        <h2><?= $editBooking ? 'Edit Reservasi' : 'Catat Reservasi Baru' ?></h2>
                        <?php if ($editBooking): ?>
                            <p class="edit-code-note">Kode: <strong><?= e($editBooking['kode_booking']) ?></strong></p>
                        <?php endif; ?>

                        <form action="admin.php" method="post" class="modern-form">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="action" value="save_booking">
                            <input type="hidden" name="tab" value="booking">
                            <input type="hidden" name="id" value="<?= (int) ($editBooking['id'] ?? 0) ?>">

                            <div class="form-group">
                                <label for="bPaket">Paket Wisata</label>
                                <select id="bPaket" name="paket_id" required>
                                    <option value="">-- Pilih paket --</option>
                                    <?php foreach ($paketList as $pk): ?>
                                        <option value="<?= (int) $pk['id'] ?>" <?= (int) ($editBooking['paket_id'] ?? 0) === (int) $pk['id'] ? 'selected' : '' ?>>
                                            <?= e($pk['nama_paket']) ?> — <?= formatRupiah((int) $pk['harga']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="bNama">Nama Pemesan</label>
                                <input type="text" id="bNama" name="nama_pemesan" required value="<?= e($editBooking['nama_pemesan'] ?? '') ?>" placeholder="Nama lengkap pengunjung">
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="bHp">Nomor WhatsApp / HP</label>
                                    <input type="text" id="bHp" name="no_hp" required value="<?= e($editBooking['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                                </div>
                                <div class="form-group">
                                    <label for="bEmail">Email</label>
                                    <input type="email" id="bEmail" name="email" value="<?= e($editBooking['email'] ?? '') ?>" placeholder="email@contoh.com">
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="bTgl">Tanggal Kunjungan</label>
                                    <input type="date" id="bTgl" name="tanggal_kunjungan" required value="<?= e($editBooking['tanggal_kunjungan'] ?? date('Y-m-d', strtotime('+1 day'))) ?>">
                                </div>
                                <div class="form-group">
                                    <label for="bJml">Jumlah Unit / Peserta</label>
                                    <input type="number" id="bJml" name="jumlah_unit" required min="1" max="50" value="<?= (int) ($editBooking['jumlah_unit'] ?? 2) ?>">
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="bMetode">Metode Pembayaran</label>
                                    <select id="bMetode" name="metode_bayar">
                                        <?php foreach (['bayar_di_lokasi', 'qris', 'transfer_bank'] as $mt): ?>
                                            <option value="<?= $mt ?>" <?= ($editBooking['metode_bayar'] ?? 'bayar_di_lokasi') === $mt ? 'selected' : '' ?>>
                                                <?= e(metodeBayarLabel($mt)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="bStatus">Status Reservasi</label>
                                    <select id="bStatus" name="status">
                                        <?php foreach (['pending', 'dikonfirmasi', 'selesai', 'dibatalkan'] as $st): ?>
                                            <option value="<?= $st ?>" <?= ($editBooking['status'] ?? 'pending') === $st ? 'selected' : '' ?>>
                                                <?= ucfirst($st) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="bCatatan">Catatan (Opsional)</label>
                                <textarea id="bCatatan" name="catatan" rows="2" placeholder="Catatan khusus kunjungan atau permintaan peserta"><?= e($editBooking['catatan'] ?? '') ?></textarea>
                            </div>

                            <div class="admin-form-btns">
                                <button type="submit" class="btn btn-primary">
                                    <?= $editBooking ? 'Simpan Perubahan' : 'Simpan Reservasi' ?>
                                </button>
                                <?php if ($editBooking): ?>
                                    <a href="admin.php?tab=booking" class="btn btn-outline-dark">Batal Edit</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </section>

                    <section class="admin-panel">
                        <h2>Data Reservasi (<?= count($bookingList) ?>)</h2>
                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Kode &amp; Pemesan</th>
                                        <th>Paket &amp; Tanggal</th>
                                        <th>Total &amp; Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookingList as $b): ?>
                                        <tr>
                                            <td>
                                                <a href="cek_booking.php?kode=<?= urlencode($b['kode_booking']) ?>" class="code-link">
                                                    <?= e($b['kode_booking']) ?>
                                                </a>
                                                <strong><?= e($b['nama_pemesan']) ?></strong>
                                                <small><?= e($b['no_hp']) ?></small>
                                            </td>
                                            <td>
                                                <strong><?= e($b['nama_paket']) ?> (<?= (int) $b['jumlah_unit'] ?>x)</strong>
                                                <small><?= formatTanggalIndo($b['tanggal_kunjungan']) ?></small>
                                                <small><?= e(metodeBayarLabel($b['metode_bayar'])) ?></small>
                                            </td>
                                            <td>
                                                <strong><?= formatRupiah((int) $b['total_harga']) ?></strong>
                                                <form action="admin.php" method="post" class="inline-status-form mt-6">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                                    <input type="hidden" name="action" value="update_booking_status">
                                                    <input type="hidden" name="tab" value="booking">
                                                    <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                                    <select name="status" aria-label="Status booking" onchange="this.form.submit()">
                                                        <?php foreach (['pending', 'dikonfirmasi', 'selesai', 'dibatalkan'] as $st): ?>
                                                            <option value="<?= $st ?>" <?= $b['status'] === $st ? 'selected' : '' ?>>
                                                                <?= ucfirst($st) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            </td>
                                            <td>
                                                <div class="action-col">
                                                    <a href="admin.php?tab=booking&edit_booking=<?= (int) $b['id'] ?>" class="btn-mini btn-mini-edit">Edit</a>
                                                    <form action="admin.php" method="post" data-confirm-delete="Hapus reservasi <?= e($b['kode_booking']) ?> (<?= e($b['nama_pemesan']) ?>) secara permanen dari database?">
                                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                                        <input type="hidden" name="action" value="delete_booking">
                                                        <input type="hidden" name="tab" value="booking">
                                                        <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                                        <button type="submit" class="btn-mini btn-mini-del">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

            <?php else: ?>
                <!-- TAB 3: MODERASI ULASAN -->
                <section class="admin-panel">
                    <h2>Ulasan &amp; Testimoni Pengunjung</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Pengunjung</th>
                                    <th>Rating</th>
                                    <th>Komentar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ulasanList as $u): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($u['nama_pengunjung']) ?></strong>
                                            <small><?= e($u['asal_kota']) ?></small>
                                        </td>
                                        <td><?= renderStars((int) $u['rating']) ?></td>
                                        <td><?= e($u['komentar']) ?></td>
                                        <td>
                                            <form action="admin.php" method="post" data-confirm-delete="Hapus ulasan dari <?= e($u['nama_pengunjung']) ?> secara permanen?">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="action" value="delete_ulasan">
                                                <input type="hidden" name="tab" value="ulasan">
                                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                                <button type="submit" class="btn-mini btn-mini-del">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<!-- Pop-up Konfirmasi Penghapusan Modern (<dialog>) -->
<dialog class="modern-dialog confirm-dialog" id="confirmDeleteDialog" aria-labelledby="confirmDeleteTitle">
    <div class="dialog-shell confirm-shell">
        <h3 id="confirmDeleteTitle">Konfirmasi Penghapusan</h3>
        <p id="confirmDeleteMessage" class="confirm-msg">Apakah Anda yakin ingin menghapus data ini secara permanen?</p>
        <div class="dialog-actions">
            <button type="button" class="btn btn-outline-dark btn-sm" id="confirmDeleteCancel">Batal</button>
            <button type="button" class="btn btn-danger-solid btn-sm" id="confirmDeleteOk">Ya, Hapus Data</button>
        </div>
    </div>
</dialog>

<?php require __DIR__ . '/includes/footer.php'; ?>
