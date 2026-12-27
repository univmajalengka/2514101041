-- ============================================================================
-- DATABASE WEBSITE WISATA TALAGA NILA MAJALENGKA
-- Engine   : MySQL / MariaDB (XAMPP)
-- Database : db_talaga_nila
-- Author   : Raihan Alfattah (Teknik Informatika - Semester 3)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `db_talaga_nila`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_talaga_nila`;

-- ----------------------------------------------------------------------------
-- 1. Tabel Paket Wisata & Harga
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `paket_wisata` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_paket` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `kategori` ENUM('reguler', 'keluarga', 'rombongan', 'camping') NOT NULL DEFAULT 'reguler',
  `harga` INT UNSIGNED NOT NULL,
  `satuan` VARCHAR(60) NOT NULL DEFAULT '/ orang',
  `durasi` VARCHAR(80) NOT NULL DEFAULT '07.00 - 17.00 WIB',
  `deskripsi` TEXT NOT NULL,
  `fasilitas` TEXT NOT NULL COMMENT 'Daftar fasilitas dipisahkan karakter pipa (|)',
  `badge` VARCHAR(60) DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `gambar` VARCHAR(255) NOT NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_paket_slug` (`slug`),
  KEY `idx_paket_kategori_status` (`kategori`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel Daftar Harga Wahana, Sewa & Parkir
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fasilitas_harga` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_layanan` VARCHAR(120) NOT NULL,
  `kategori` ENUM('parkir', 'wahana', 'sewa', 'dokumentasi') NOT NULL,
  `harga` INT UNSIGNED NOT NULL,
  `satuan` VARCHAR(50) NOT NULL,
  `keterangan` VARCHAR(200) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel Galeri Foto Wisata
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `galeri` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(120) NOT NULL,
  `subjudul` VARCHAR(160) NOT NULL,
  `kategori` ENUM('panorama', 'air-jernih', 'aktivitas') NOT NULL DEFAULT 'panorama',
  `file_path` VARCHAR(255) NOT NULL,
  `is_highlight` TINYINT(1) NOT NULL DEFAULT 0,
  `urutan` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel Pemesanan / Reservasi Tiket Wisata
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pemesanan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_booking` VARCHAR(30) NOT NULL,
  `paket_id` INT UNSIGNED NOT NULL,
  `nama_pemesan` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `no_hp` VARCHAR(25) NOT NULL,
  `tanggal_kunjungan` DATE NOT NULL,
  `jumlah_unit` INT UNSIGNED NOT NULL DEFAULT 1,
  `harga_satuan` INT UNSIGNED NOT NULL,
  `total_harga` INT UNSIGNED NOT NULL,
  `metode_bayar` ENUM('bayar_di_lokasi', 'transfer_bank', 'qris') NOT NULL DEFAULT 'bayar_di_lokasi',
  `catatan` TEXT DEFAULT NULL,
  `status` ENUM('pending', 'dikonfirmasi', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kode_booking` (`kode_booking`),
  KEY `idx_pemesanan_paket` (`paket_id`),
  KEY `idx_pemesanan_tanggal` (`tanggal_kunjungan`),
  CONSTRAINT `fk_pemesanan_paket`
    FOREIGN KEY (`paket_id`) REFERENCES `paket_wisata` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabel Ulasan Pengunjung
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ulasan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_pengunjung` VARCHAR(100) NOT NULL,
  `asal_kota` VARCHAR(80) NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `komentar` TEXT NOT NULL,
  `status` ENUM('tampil', 'menunggu') NOT NULL DEFAULT 'tampil',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ulasan_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabel Akun Administrator
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `role` VARCHAR(40) NOT NULL DEFAULT 'Administrator',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL (SEED DATA)
-- ============================================================================

INSERT IGNORE INTO `paket_wisata`
(`id`, `nama_paket`, `slug`, `kategori`, `harga`, `satuan`, `durasi`, `deskripsi`, `fasilitas`, `badge`, `is_featured`, `gambar`, `status`) VALUES
(1, 'Tiket Reguler & Berenang', 'tiket-reguler-berenang', 'reguler', 15000, '/ orang', 'Bebas (07.00 - 17.00)',
 'Akses masuk kawasan wisata Telaga Biru Nila untuk menikmati kejernihan mata air alami dan spot foto ikonik di tepi telaga.',
 'Tiket masuk kawasan wisata|Akses berenang di telaga alami|Spot foto papan ikonik & dermaga|Akses musala dan area istirahat umum',
 'Hemat', 0, 'img/utama 1.jpeg', 'aktif'),

(2, 'Paket Santai & Pelampung', 'paket-santai-pelampung', 'reguler', 35000, '/ orang', 'Seharian Penuh',
 'Pilihan paling diminati pengunjung untuk berenang nyaman dengan perlengkapan keselamatan, loker pribadi, serta minuman segar.',
 'Tiket masuk kawasan wisata|Sewa pelampung keselamatan standar|Akses loker barang & kamar bilas|1x Kelapa muda segar / es teh manis|Voucher diskon parkir Rp 5.000',
 'Terpopuler', 1, 'img/utama 2.jpeg', 'aktif'),

(3, 'Paket Petualangan & Underwater', 'paket-petualangan-underwater', 'reguler', 75000, '/ orang', '3 - 5 Jam',
 'Abadikan momen berenang di bawah air sebening kristal Telaga Biru Nila dengan fotografer lokal dan perlengkapan snorkeling ringan.',
 'Tiket masuk & pelampung keselamatan|Kacamata renang / masker snorkel|Sesi foto underwater (10 file HD)|Pengiriman file cepat via Google Drive|Welcome snack khas Majalengka',
 'Favorit Gen-Z', 0, 'img/img 1.jpeg', 'aktif'),

(4, 'Paket Keluarga Bahagia', 'paket-keluarga-bahagia', 'keluarga', 145000, '/ paket (4 org)', 'Seharian Penuh',
 'Paket lengkap untuk liburan keluarga kecil lengkap dengan gazebo santai tepi danau, wahana perahu bebek, dan hidangan liwet Sunda.',
 '4x Tiket masuk & 4x pelampung|1x Gazebo tepi telaga (3 jam)|1x Sewa perahu bebek (30 menit)|4x Paket nasi liwet & ikan bakar|Gratis parkir 1 kendaraan roda empat',
 'Hemat 15%', 1, 'img/img 2.jpeg', 'aktif'),

(5, 'Paket Rombongan & Study Tour', 'paket-rombongan-study-tour', 'rombongan', 320000, '/ paket (10 org)', 'Seharian Penuh',
 'Dirancang khusus untuk rombongan sekolah, kampus, komunitas, atau gathering kantor dengan fasilitas area kumpul eksklusif.',
 '10x Tiket masuk & 10x pelampung|2x Gazebo besar area teduh|Pemandu lokal & sesi ice breaking|Dokumentasi foto grup (25 file HD)|Gratis parkir 1 Minibus / Hiace / Elf',
 'Best Value', 0, 'img/img 3.jpeg', 'aktif'),

(6, 'Paket Camping & Sunrise Talaga', 'paket-camping-sunrise', 'camping', 185000, '/ tenda (2 org)', '2 Hari 1 Malam',
 'Rasakan ketenangan malam di bawah pepohonan rindang Majalengka dan sambut kabut pagi di atas air biru kehijauan.',
 'Tiket masuk 2 hari 1 malam (2 org)|Tenda dome kapasitas 2-3 org + matras|2x Sleeping bag & lampu tenda|Area api unggun & kayu bakar|Sarapan pagi hangat + kopi/teh lokal',
 'Eksklusif', 0, 'img/1.jpg', 'aktif');

INSERT IGNORE INTO `fasilitas_harga`
(`id`, `nama_layanan`, `kategori`, `harga`, `satuan`, `keterangan`) VALUES
(1, 'Parkir Sepeda Motor', 'parkir', 5000, '/ kendaraan', 'Area parkir teduh dengan penjagaan petugas'),
(2, 'Parkir Mobil Pribadi', 'parkir', 10000, '/ kendaraan', 'Area parkir luas dekat gerbang utama'),
(3, 'Parkir Minibus / Elf / Bus', 'parkir', 25000, '/ kendaraan', 'Khusus rombongan wisata & study tour'),
(4, 'Sewa Pelampung Keselamatan', 'sewa', 10000, '/ unit', 'Wajib digunakan di area kolam kedalaman > 2 meter'),
(5, 'Wahana Perahu Bebek', 'wahana', 25000, '/ 20 menit', 'Kapasitas maksimal 2 dewasa + 1 anak'),
(6, 'Sewa Gazebo Tepi Telaga', 'sewa', 50000, '/ 3 jam', 'Kapasitas 6-8 orang, cocok untuk makan bersama'),
(7, 'Jasa Foto Underwater HD', 'dokumentasi', 35000, '/ sesi', 'Termasuk 10 foto hasil edit ringan kirim langsung'),
(8, 'Loker Penyimpanan & Kamar Bilas', 'sewa', 5000, '/ akses', 'Kamar bilas bersih dengan air pegunungan segar');

INSERT IGNORE INTO `galeri`
(`id`, `judul`, `subjudul`, `kategori`, `file_path`, `is_highlight`, `urutan`) VALUES
(1, 'Telaga Biru Nila Ikonik', 'Gerbang papan selamat datang di atas air jernih', 'air-jernih', 'img/utama 1.jpeg', 1, 1),
(2, 'Gradasi Air Zamrud & Toska', 'Pantulan warna air alami di bawah naungan pepohonan', 'air-jernih', 'img/utama 2.jpeg', 0, 2),
(3, 'Serunya Berenang Bersama Teman', 'Wahana perahu bebek dan area renang berpelampung', 'aktivitas', 'img/img 1.jpeg', 1, 3),
(4, 'Momen Kebersamaan di Air', 'Keceriaan pengunjung menikmati segarnya mata air', 'aktivitas', 'img/img 2.jpeg', 0, 4),
(5, 'Suasana Tepi Danau Alami', 'Pengunjung bersantai di tepian perairan yang jernih', 'aktivitas', 'img/img 3.jpeg', 0, 5),
(6, 'Panorama Perbukitan Hijau', 'Lanskap tenang perbukitan Sindangwangi Majalengka', 'panorama', 'img/1.jpg', 0, 6);

INSERT IGNORE INTO `pemesanan`
(`id`, `kode_booking`, `paket_id`, `nama_pemesan`, `email`, `no_hp`, `tanggal_kunjungan`, `jumlah_unit`, `harga_satuan`, `total_harga`, `metode_bayar`, `catatan`, `status`) VALUES
(1, 'TGN-20261228-A1B2', 2, 'Nabila Putri Rahayu', 'nabila.putri@email.com', '081234567890', '2026-12-28', 3, 35000, 105000, 'qris', 'Minta pelampung ukuran dewasa semua ya.', 'dikonfirmasi'),
(2, 'TGN-20261229-C3D4', 4, 'Budi Santoso', 'budi.santoso@email.com', '085678901234', '2026-12-29', 1, 145000, 145000, 'transfer_bank', 'Datang pagi sekitar jam 08.30 WIB bersama anak-anak.', 'pending'),
(3, 'TGN-20261230-E5F6', 5, 'Himpunan Mahasiswa Informatika', 'hmif.kampus@email.com', '082198765432', '2026-12-30', 2, 320000, 640000, 'bayar_di_lokasi', 'Total rombongan 20 mahasiswa untuk makrab.', 'selesai');

INSERT IGNORE INTO `ulasan`
(`id`, `nama_pengunjung`, `asal_kota`, `rating`, `komentar`, `status`) VALUES
(1, 'Rizky Pratama', 'Cirebon', 5, 'Airnya benar-benar sejernih kaca dan warnanya biru kehijauan alami! Paket Santai & Pelampung sangat worth it, fasilitas kamar bilasnya juga bersih.', 'tampil'),
(2, 'Siti Nurhaliza', 'Bandung', 5, 'Weekend kemarin ambil Paket Keluarga Bahagia. Anak-anak senang naik perahu bebek, makan nasi liwet di gazebo pinggir telaga benar-benar menenangkan.', 'tampil'),
(3, 'Dimas Arya', 'Majalengka', 5, 'Spot foto underwater-nya juara banget! Datang pagi jam 08.00 saat matahari mulai masuk, gradasi airnya terlihat magis sekali.', 'tampil'),
(4, 'Aulia Kusuma', 'Kuningan', 4, 'Suasana alamnya sangat asri dan sejuk. Harga tiket dan sewa wahana transparan dan ramah di kantong mahasiswa. Sangat direkomendasikan!', 'tampil');

-- Password default admin: talaganila123
INSERT IGNORE INTO `admin_users`
(`id`, `username`, `password_hash`, `nama_lengkap`, `role`) VALUES
(1, 'admin', '$2y$12$skvHI78d9ohUcu7WZroo0uliJJ0N3R.cxWojqQI78545M2LPsG9Su', 'Raihan Alfattah', 'Super Admin');
