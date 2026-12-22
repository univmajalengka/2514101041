<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Membuka koneksi MySQL dengan mode exception agar kegagalan koneksi
 * dapat ditangani sebagai tampilan error yang jelas bagi pengguna.
 *
 * @return array{db: ?mysqli, error: ?string}
 */
function getDbConnection(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    if (!extension_loaded('mysqli')) {
        $cached = [
            'db' => null,
            'error' => 'Ekstensi PHP mysqli belum aktif. Aktifkan extension=mysqli pada php.ini lalu mulai ulang web server.',
        ];
        return $cached;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $db = mysqli_init();
        if ($db === false) {
            throw new RuntimeException('Inisialisasi mysqli gagal.');
        }

        // Batas waktu koneksi 5 detik agar halaman tidak menggantung saat MySQL mati.
        $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
        $db->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $db->set_charset('utf8mb4');

        $cached = ['db' => $db, 'error' => null];
    } catch (mysqli_sql_exception $e) {
        $code = (int) $e->getCode();
        if ($code === 1049) {
            $msg = 'Database "' . DB_NAME . '" belum ditemukan. Impor file database/pendaftaran_umroh.sql melalui phpMyAdmin atau MySQL CLI terlebih dahulu.';
        } elseif ($code === 1045) {
            $msg = 'Akses database ditolak untuk pengguna "' . DB_USER . '". Periksa pengaturan DB_USER dan DB_PASS pada config/app.php.';
        } elseif ($code === 2002) {
            $msg = 'Server MySQL di ' . DB_HOST . ':' . DB_PORT . ' tidak merespons. Pastikan layanan MySQL di XAMPP/Laragon sudah dijalankan.';
        } else {
            $msg = 'Gagal terhubung ke database MySQL (kode ' . $code . '). Periksa layanan MySQL dan konfigurasi di config/app.php.';
        }

        $cached = ['db' => null, 'error' => $msg];
    } catch (Throwable $e) {
        $cached = [
            'db' => null,
            'error' => 'Terjadi gangguan internal saat membuka koneksi database.',
        ];
    }

    return $cached;
}
