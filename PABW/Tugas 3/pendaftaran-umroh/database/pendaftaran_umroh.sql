-- Database: pendaftaran_umroh
-- Skema MySQL untuk sistem pendaftaran jamaah umroh
-- Menggunakan charset utf8mb4 dan engine InnoDB untuk dukungan relasi dan transaksi.

CREATE DATABASE IF NOT EXISTS `pendaftaran_umroh`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pendaftaran_umroh`;

-- Tabel master paket keberangkatan umroh
CREATE TABLE IF NOT EXISTS `paket_umroh` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_paket` VARCHAR(24) NOT NULL,
  `nama_paket` VARCHAR(120) NOT NULL,
  `durasi_hari` TINYINT UNSIGNED NOT NULL,
  `tanggal_berangkat` DATE NOT NULL,
  `kota_keberangkatan` VARCHAR(80) NOT NULL,
  `maskapai` VARCHAR(80) NOT NULL,
  `hotel_makkah` VARCHAR(120) NOT NULL,
  `hotel_madinah` VARCHAR(120) NOT NULL,
  `harga_quad` BIGINT UNSIGNED NOT NULL,
  `tambahan_triple` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `tambahan_double` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `kuota` SMALLINT UNSIGNED NOT NULL,
  `terisi` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `status_paket` ENUM('tersedia', 'penuh', 'ditutup') NOT NULL DEFAULT 'tersedia',
  `deskripsi_singkat` TEXT NOT NULL,
  `is_contoh` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_paket_kode` (`kode_paket`),
  KEY `idx_paket_status_tanggal` (`status_paket`, `tanggal_berangkat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel utama pendaftar / calon jamaah umroh
CREATE TABLE IF NOT EXISTS `jamaah_umroh` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_pendaftaran` VARCHAR(32) NOT NULL,
  `paket_id` INT UNSIGNED NOT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `nik` CHAR(16) NOT NULL,
  `jenis_kelamin` ENUM('Laki-laki', 'Perempuan') NOT NULL,
  `tempat_lahir` VARCHAR(80) NOT NULL,
  `tanggal_lahir` DATE NOT NULL,
  `alamat` VARCHAR(255) NOT NULL,
  `no_telepon` VARCHAR(24) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `no_paspor` VARCHAR(32) DEFAULT NULL,
  `masa_berlaku_paspor` DATE DEFAULT NULL,
  `tipe_kamar` ENUM('Quad', 'Triple', 'Double') NOT NULL DEFAULT 'Quad',
  `ukuran_seragam` ENUM('S', 'M', 'L', 'XL', 'XXL') NOT NULL DEFAULT 'L',
  `kontak_darurat_nama` VARCHAR(120) NOT NULL,
  `kontak_darurat_telp` VARCHAR(24) NOT NULL,
  `riwayat_kesehatan` TEXT DEFAULT NULL,
  `total_biaya` BIGINT UNSIGNED NOT NULL,
  `status_pendaftaran` ENUM('menunggu_verifikasi', 'terverifikasi', 'lunas', 'dibatalkan') NOT NULL DEFAULT 'menunggu_verifikasi',
  `catatan_admin` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jamaah_kode` (`kode_pendaftaran`),
  KEY `idx_jamaah_nik` (`nik`),
  KEY `idx_jamaah_paket` (`paket_id`),
  KEY `idx_jamaah_status` (`status_pendaftaran`),
  KEY `idx_jamaah_created` (`created_at`),
  CONSTRAINT `fk_jamaah_paket`
    FOREIGN KEY (`paket_id`) REFERENCES `paket_umroh` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel pencatatan pembayaran (DP, cicilan, pelunasan)
CREATE TABLE IF NOT EXISTS `pembayaran_umroh` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `jamaah_id` INT UNSIGNED NOT NULL,
  `tanggal_bayar` DATE NOT NULL,
  `jumlah_bayar` BIGINT UNSIGNED NOT NULL,
  `jenis_pembayaran` ENUM('dp', 'cicilan', 'pelunasan') NOT NULL DEFAULT 'dp',
  `metode_pembayaran` VARCHAR(60) NOT NULL,
  `status_verifikasi` ENUM('menunggu', 'diterima', 'ditolak') NOT NULL DEFAULT 'diterima',
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pembayaran_jamaah` (`jamaah_id`),
  KEY `idx_pembayaran_status` (`status_verifikasi`),
  CONSTRAINT `fk_pembayaran_jamaah`
    FOREIGN KEY (`jamaah_id`) REFERENCES `jamaah_umroh` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data contoh paket umroh (ditandai is_contoh = 1 agar dapat diganti dengan jadwal resmi biro)
INSERT INTO `paket_umroh` (
  `kode_paket`, `nama_paket`, `durasi_hari`, `tanggal_berangkat`,
  `kota_keberangkatan`, `maskapai`, `hotel_makkah`, `hotel_madinah`,
  `harga_quad`, `tambahan_triple`, `tambahan_double`,
  `kuota`, `terisi`, `status_paket`, `deskripsi_singkat`, `is_contoh`
) VALUES
(
  'UMR-CONTOH-01',
  'Paket Umroh Reguler 9 Hari (Data Contoh)',
  9,
  '2027-02-14',
  'Jakarta (CGK)',
  '[Nama Maskapai Contoh]',
  '[Hotel Makkah Setaraf Bintang 4]',
  '[Hotel Madinah Setaraf Bintang 4]',
  28500000,
  2500000,
  4500000,
  45,
  0,
  'tersedia',
  'Contoh jadwal reguler 9 hari mencakup tiket pesawat pulang-pergi, visa umroh, hotel, makan 3 kali sehari, dan pembimbing ibadah. Ganti dengan rincian resmi biro Anda.',
  1
),
(
  'UMR-CONTOH-02',
  'Paket Umroh 12 Hari Lebih Lama di Madinah (Data Contoh)',
  12,
  '2027-03-08',
  'Jakarta (CGK)',
  '[Nama Maskapai Contoh]',
  '[Hotel Makkah Setaraf Bintang 4]',
  '[Hotel Madinah Setaraf Bintang 4]',
  32900000,
  3000000,
  5500000,
  40,
  0,
  'tersedia',
  'Contoh jadwal 12 hari dengan durasi menginap lebih panjang di Madinah dan Makkah. Sesuaikan fasilitas, tanggal, dan biaya pada tabel paket_umroh.',
  1
),
(
  'UMR-CONTOH-03',
  'Paket Umroh Awal Syawal 10 Hari (Data Contoh)',
  10,
  '2027-04-05',
  'Surabaya (SUB)',
  '[Nama Maskapai Contoh]',
  '[Hotel Makkah Setaraf Bintang 5]',
  '[Hotel Madinah Setaraf Bintang 5]',
  37500000,
  3500000,
  6500000,
  35,
  0,
  'tersedia',
  'Contoh paket 10 hari berangkat dari Surabaya dengan jarak hotel dekat pelataran masjid. Ganti rincian akomodasi sesuai kontrak biro Anda.',
  1
),
(
  'UMR-CONTOH-04',
  'Paket Umroh Januari 9 Hari (Data Contoh Penuh)',
  9,
  '2027-01-18',
  'Jakarta (CGK)',
  '[Nama Maskapai Contoh]',
  '[Hotel Makkah Setaraf Bintang 4]',
  '[Hotel Madinah Setaraf Bintang 4]',
  27900000,
  2500000,
  4500000,
  45,
  45,
  'penuh',
  'Contoh paket berstatus penuh untuk menguji filter ketersediaan dan status tombol nonaktif pada antarmuka.',
  1
)
ON DUPLICATE KEY UPDATE
  `nama_paket` = VALUES(`nama_paket`),
  `updated_at` = CURRENT_TIMESTAMP;
