<?php
/**
 * Auto-Installer Database MySQL XAMPP (One-Click Setup)
 * Membuat database `db_talaga_nila`, seluruh tabel, dan data awal otomatis.
 *
 * @package TalagaNilaMajalengka
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$status = 'idle';
$messages = [];
$errorDetail = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['run'])) {
    try {
        $isLocal = (DB_HOST === '127.0.0.1' || DB_HOST === 'localhost');

        if ($isLocal) {
            $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $sqlPath = __DIR__ . '/database/talaga_nila.sql';
        } else {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $sqlPath = __DIR__ . '/database/talaga_nila_infinityfree.sql';
        }

        if (!file_exists($sqlPath)) {
            throw new RuntimeException('File SQL tidak ditemukan: ' . basename($sqlPath));
        }

        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            throw new RuntimeException('Gagal membaca file SQL.');
        }

        $pdo->exec($sql);

        if ($isLocal) {
            $pdo->exec('USE `' . DB_NAME . '`');
        }

        // Pastikan hash password admin selalu valid di versi PHP server
        $hash = password_hash('talaganila123', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('UPDATE admin_users SET password_hash = :hash WHERE username = :user');
        $stmt->execute([':hash' => $hash, ':user' => 'admin']);

        $status = 'success';
        $messages[] = 'Database `' . DB_NAME . '` berhasil diinisialisasi pada host ' . DB_HOST . '.';
        $messages[] = 'Seluruh tabel (paket_wisata, fasilitas_harga, galeri, pemesanan, ulasan, admin_users) siap digunakan.';
        $messages[] = 'Akun Admin default: username `admin` | password `talaganila123`.';
    } catch (Throwable $e) {
        $status = 'error';
        $errorDetail = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database XAMPP | Talaga Nila Majalengka</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="utility-page">
    <main class="utility-shell">
        <div class="utility-card">
            <div class="brand-pill">
                <span class="brand-dot"></span>
                XAMPP MySQL Installer
            </div>
            <h1>Inisialisasi Database <span>Talaga Nila</span></h1>
            <p class="utility-lead">
                Pastikan modul <strong>Apache</strong> dan <strong>MySQL</strong> pada
                <em>XAMPP Control Panel</em> sudah dalam status <strong>Running</strong>,
                kemudian klik tombol di bawah untuk membuat database <code>db_talaga_nila</code> secara otomatis.
            </p>

            <?php if ($status === 'success'): ?>
                <div class="alert alert-success">
                    <strong>Instalasi Berhasil!</strong>
                    <ul class="setup-list">
                        <?php foreach ($messages as $msg): ?>
                            <li><?= e($msg) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="utility-actions">
                    <a href="index.php" class="btn btn-primary">Buka Website Utama</a>
                    <a href="admin.php" class="btn btn-secondary">Masuk Dashboard Admin</a>
                </div>
            <?php elseif ($status === 'error'): ?>
                <div class="alert alert-error">
                    <strong>Gagal Menghubungkan ke MySQL XAMPP:</strong>
                    <p><?= e($errorDetail) ?></p>
                </div>
                <form method="post" class="utility-actions">
                    <button type="submit" class="btn btn-primary">Coba Instal Ulang</button>
                    <a href="index.php" class="btn btn-secondary">Kembali ke Beranda</a>
                </form>
            <?php else: ?>
                <div class="config-preview">
                    <div><span>Host</span><strong><?= e(DB_HOST) ?>:<?= e(DB_PORT) ?></strong></div>
                    <div><span>Database</span><strong><?= e(DB_NAME) ?></strong></div>
                    <div><span>Username</span><strong><?= e(DB_USER) ?></strong></div>
                    <div><span>Password</span><strong>(kosong / default XAMPP)</strong></div>
                </div>
                <form method="post" class="utility-actions">
                    <button type="submit" class="btn btn-primary">Pasang Database Sekarang</button>
                    <a href="index.php" class="btn btn-secondary">Kembali ke Beranda</a>
                </form>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
