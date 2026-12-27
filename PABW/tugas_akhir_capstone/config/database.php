<?php
/**
 * Konfigurasi Koneksi Database MySQL (XAMPP)
 * Menggunakan PDO (PHP Data Objects) dengan Prepared Statements
 *
 * @package TalagaNilaMajalengka
 * @author  Raihan Alfattah
 */

declare(strict_types=1);

$httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$isLocalEnv = PHP_SAPI === 'cli'
    || $httpHost === ''
    || str_contains($httpHost, 'localhost')
    || str_starts_with($httpHost, '127.0.0.1');

$hostingConfigPath = __DIR__ . '/db_hosting.php';

if (!$isLocalEnv && file_exists($hostingConfigPath)) {
    // Konfigurasi Hosting Produksi (InfinityFree - dari config/db_hosting.php)
    $hosting = require $hostingConfigPath;
    define('DB_HOST', (string) ($hosting['host'] ?? '127.0.0.1'));
    define('DB_PORT', (string) ($hosting['port'] ?? '3306'));
    define('DB_NAME', (string) ($hosting['name'] ?? 'db_talaga_nila'));
    define('DB_USER', (string) ($hosting['user'] ?? 'root'));
    define('DB_PASS', (string) ($hosting['pass'] ?? ''));
} else {
    // Konfigurasi Lokal (XAMPP)
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
    define('DB_NAME', getenv('DB_NAME') ?: 'db_talaga_nila');
    define('DB_USER', getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
}

define('DB_CHARSET', 'utf8mb4');

$GLOBALS['db_connection_error'] = null;

/**
 * Mengembalikan instance koneksi PDO ke database MySQL XAMPP.
 * Jika MySQL belum berjalan atau database belum dibuat, mengembalikan null
 * dan menyimpan pesan error secara aman di $GLOBALS['db_connection_error'].
 */
function getDB(): ?PDO
{
    static $pdo = null;
    static $attempted = false;

    if ($attempted) {
        return $pdo;
    }

    $attempted = true;
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        $GLOBALS['db_connection_error'] = $e->getMessage();
        $pdo = null;
    }

    return $pdo;
}

/**
 * Mengecek apakah koneksi MySQL XAMPP sedang aktif.
 */
function isDatabaseConnected(): bool
{
    return getDB() instanceof PDO;
}

/**
 * Data fallback apabila database MySQL XAMPP belum diimport,
 * sehingga halaman preview tetap dapat tampil informatif.
 */
function getFallbackData(): array
{
    return [
        'paket' => [
            [
                'id' => 1,
                'nama_paket' => 'Tiket Reguler & Berenang',
                'slug' => 'tiket-reguler-berenang',
                'kategori' => 'reguler',
                'harga' => 15000,
                'satuan' => '/ orang',
                'durasi' => 'Bebas (07.00 - 17.00)',
                'deskripsi' => 'Akses masuk kawasan wisata Telaga Biru Nila untuk menikmati kejernihan mata air alami dan spot foto ikonik di tepi telaga.',
                'fasilitas' => 'Tiket masuk kawasan wisata|Akses berenang di telaga alami|Spot foto papan ikonik & dermaga|Akses musala dan area istirahat umum',
                'badge' => 'Hemat',
                'is_featured' => 0,
                'gambar' => 'img/utama 1.jpeg',
                'status' => 'aktif',
            ],
            [
                'id' => 2,
                'nama_paket' => 'Paket Santai & Pelampung',
                'slug' => 'paket-santai-pelampung',
                'kategori' => 'reguler',
                'harga' => 35000,
                'satuan' => '/ orang',
                'durasi' => 'Seharian Penuh',
                'deskripsi' => 'Pilihan paling diminati pengunjung untuk berenang nyaman dengan perlengkapan keselamatan, loker pribadi, serta minuman segar.',
                'fasilitas' => 'Tiket masuk kawasan wisata|Sewa pelampung keselamatan standar|Akses loker barang & kamar bilas|1x Kelapa muda segar / es teh manis|Voucher diskon parkir Rp 5.000',
                'badge' => 'Terpopuler',
                'is_featured' => 1,
                'gambar' => 'img/utama 2.jpeg',
                'status' => 'aktif',
            ],
            [
                'id' => 3,
                'nama_paket' => 'Paket Petualangan & Underwater',
                'slug' => 'paket-petualangan-underwater',
                'kategori' => 'reguler',
                'harga' => 75000,
                'satuan' => '/ orang',
                'durasi' => '3 - 5 Jam',
                'deskripsi' => 'Abadikan momen berenang di bawah air sebening kristal Telaga Biru Nila dengan fotografer lokal dan perlengkapan snorkeling ringan.',
                'fasilitas' => 'Tiket masuk & pelampung keselamatan|Kacamata renang / masker snorkel|Sesi foto underwater (10 file HD)|Pengiriman file cepat via Google Drive|Welcome snack khas Majalengka',
                'badge' => 'Favorit Gen-Z',
                'is_featured' => 0,
                'gambar' => 'img/img 1.jpeg',
                'status' => 'aktif',
            ],
            [
                'id' => 4,
                'nama_paket' => 'Paket Keluarga Bahagia',
                'slug' => 'paket-keluarga-bahagia',
                'kategori' => 'keluarga',
                'harga' => 145000,
                'satuan' => '/ paket (4 org)',
                'durasi' => 'Seharian Penuh',
                'deskripsi' => 'Paket lengkap untuk liburan keluarga kecil lengkap dengan gazebo santai tepi danau, wahana perahu bebek, dan hidangan liwet Sunda.',
                'fasilitas' => '4x Tiket masuk & 4x pelampung|1x Gazebo tepi telaga (3 jam)|1x Sewa perahu bebek (30 menit)|4x Paket nasi liwet & ikan bakar|Gratis parkir 1 kendaraan roda empat',
                'badge' => 'Hemat 15%',
                'is_featured' => 1,
                'gambar' => 'img/img 2.jpeg',
                'status' => 'aktif',
            ],
            [
                'id' => 5,
                'nama_paket' => 'Paket Rombongan & Study Tour',
                'slug' => 'paket-rombongan-study-tour',
                'kategori' => 'rombongan',
                'harga' => 320000,
                'satuan' => '/ paket (10 org)',
                'durasi' => 'Seharian Penuh',
                'deskripsi' => 'Dirancang khusus untuk rombongan sekolah, kampus, komunitas, atau gathering kantor dengan fasilitas area kumpul eksklusif.',
                'fasilitas' => '10x Tiket masuk & 10x pelampung|2x Gazebo besar area teduh|Pemandu lokal & sesi ice breaking|Dokumentasi foto grup (25 file HD)|Gratis parkir 1 Minibus / Hiace / Elf',
                'badge' => 'Best Value',
                'is_featured' => 0,
                'gambar' => 'img/img 3.jpeg',
                'status' => 'aktif',
            ],
            [
                'id' => 6,
                'nama_paket' => 'Paket Camping & Sunrise Talaga',
                'slug' => 'paket-camping-sunrise',
                'kategori' => 'camping',
                'harga' => 185000,
                'satuan' => '/ tenda (2 org)',
                'durasi' => '2 Hari 1 Malam',
                'deskripsi' => 'Rasakan ketenangan malam di bawah pepohonan rindang Majalengka dan sambut kabut pagi di atas air biru kehijauan.',
                'fasilitas' => 'Tiket masuk 2 hari 1 malam (2 org)|Tenda dome kapasitas 2-3 org + matras|2x Sleeping bag & lampu tenda|Area api unggun & kayu bakar|Sarapan pagi hangat + kopi/teh lokal',
                'badge' => 'Eksklusif',
                'is_featured' => 0,
                'gambar' => 'img/1.jpg',
                'status' => 'aktif',
            ],
        ],
        'fasilitas' => [
            ['id' => 1, 'nama_layanan' => 'Parkir Sepeda Motor', 'kategori' => 'parkir', 'harga' => 5000, 'satuan' => '/ kendaraan', 'keterangan' => 'Area parkir teduh dengan penjagaan petugas'],
            ['id' => 2, 'nama_layanan' => 'Parkir Mobil Pribadi', 'kategori' => 'parkir', 'harga' => 10000, 'satuan' => '/ kendaraan', 'keterangan' => 'Area parkir luas dekat gerbang utama'],
            ['id' => 3, 'nama_layanan' => 'Parkir Minibus / Elf / Bus', 'kategori' => 'parkir', 'harga' => 25000, 'satuan' => '/ kendaraan', 'keterangan' => 'Khusus rombongan wisata & study tour'],
            ['id' => 4, 'nama_layanan' => 'Sewa Pelampung Keselamatan', 'kategori' => 'sewa', 'harga' => 10000, 'satuan' => '/ unit', 'keterangan' => 'Wajib digunakan di area kolam kedalaman > 2 meter'],
            ['id' => 5, 'nama_layanan' => 'Wahana Perahu Bebek', 'kategori' => 'wahana', 'harga' => 25000, 'satuan' => '/ 20 menit', 'keterangan' => 'Kapasitas maksimal 2 dewasa + 1 anak'],
            ['id' => 6, 'nama_layanan' => 'Sewa Gazebo Tepi Telaga', 'kategori' => 'sewa', 'harga' => 50000, 'satuan' => '/ 3 jam', 'keterangan' => 'Kapasitas 6-8 orang, cocok untuk makan bersama'],
            ['id' => 7, 'nama_layanan' => 'Jasa Foto Underwater HD', 'kategori' => 'dokumentasi', 'harga' => 35000, 'satuan' => '/ sesi', 'keterangan' => 'Termasuk 10 foto hasil edit ringan kirim langsung'],
            ['id' => 8, 'nama_layanan' => 'Loker Penyimpanan & Kamar Bilas', 'kategori' => 'sewa', 'harga' => 5000, 'satuan' => '/ akses', 'keterangan' => 'Kamar bilas bersih dengan air pegunungan segar'],
        ],
        'galeri' => [
            ['id' => 1, 'judul' => 'Telaga Biru Nila Ikonik', 'subjudul' => 'Gerbang papan selamat datang di atas air jernih', 'kategori' => 'air-jernih', 'file_path' => 'img/utama 1.jpeg', 'is_highlight' => 1],
            ['id' => 2, 'judul' => 'Gradasi Air Zamrud & Toska', 'subjudul' => 'Pantulan warna air alami di bawah naungan pepohonan', 'kategori' => 'air-jernih', 'file_path' => 'img/utama 2.jpeg', 'is_highlight' => 0],
            ['id' => 3, 'judul' => 'Serunya Berenang Bersama Teman', 'subjudul' => 'Wahana perahu bebek dan area renang berpelampung', 'kategori' => 'aktivitas', 'file_path' => 'img/img 1.jpeg', 'is_highlight' => 1],
            ['id' => 4, 'judul' => 'Momen Kebersamaan di Air', 'subjudul' => 'Keceriaan pengunjung menikmati segarnya mata air', 'kategori' => 'aktivitas', 'file_path' => 'img/img 2.jpeg', 'is_highlight' => 0],
            ['id' => 5, 'judul' => 'Suasana Tepi Danau Alami', 'subjudul' => 'Pengunjung bersantai di tepian perairan yang jernih', 'kategori' => 'aktivitas', 'file_path' => 'img/img 3.jpeg', 'is_highlight' => 0],
            ['id' => 6, 'judul' => 'Panorama Perbukitan Hijau', 'subjudul' => 'Lanskap tenang perbukitan Sindangwangi Majalengka', 'kategori' => 'panorama', 'file_path' => 'img/1.jpg', 'is_highlight' => 0],
        ],
        'ulasan' => [
            ['id' => 1, 'nama_pengunjung' => 'Rizky Pratama', 'asal_kota' => 'Cirebon', 'rating' => 5, 'komentar' => 'Airnya benar-benar sejernih kaca dan warnanya biru kehijauan alami! Paket Santai & Pelampung sangat worth it, fasilitas kamar bilasnya juga bersih.', 'created_at' => '2026-12-20 09:30:00'],
            ['id' => 2, 'nama_pengunjung' => 'Siti Nurhaliza', 'asal_kota' => 'Bandung', 'rating' => 5, 'komentar' => 'Weekend kemarin ambil Paket Keluarga Bahagia. Anak-anak senang naik perahu bebek, makan nasi liwet di gazebo pinggir telaga benar-benar menenangkan.', 'created_at' => '2026-12-22 14:15:00'],
            ['id' => 3, 'nama_pengunjung' => 'Dimas Arya', 'asal_kota' => 'Majalengka', 'rating' => 5, 'komentar' => 'Spot foto underwater-nya juara banget! Datang pagi jam 08.00 saat matahari mulai masuk, gradasi airnya terlihat magis sekali.', 'created_at' => '2026-12-24 11:00:00'],
            ['id' => 4, 'nama_pengunjung' => 'Aulia Kusuma', 'asal_kota' => 'Kuningan', 'rating' => 4, 'komentar' => 'Suasana alamnya sangat asri dan sejuk. Harga tiket dan sewa wahana transparan dan ramah di kantong mahasiswa. Sangat direkomendasikan!', 'created_at' => '2026-12-26 16:45:00'],
        ],
    ];
}
