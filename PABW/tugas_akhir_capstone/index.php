<?php
/**
 * Halaman Utama Website Promosi & Reservasi Wisata Talaga Nila Majalengka
 * Dibangun menggunakan PHP 8 + MySQL (XAMPP) dengan PDO Prepared Statements.
 *
 * @package TalagaNilaMajalengka
 * @author  Raihan Alfattah (Teknik Informatika - Semester 3)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$dbConnected = $pdo instanceof PDO;
$fallback = getFallbackData();

if ($dbConnected) {
    $paketList = $pdo->query(
        'SELECT * FROM paket_wisata WHERE status = "aktif" ORDER BY is_featured DESC, harga ASC'
    )->fetchAll();

    $fasilitasList = $pdo->query(
        'SELECT * FROM fasilitas_harga ORDER BY FIELD(kategori, "parkir", "wahana", "sewa", "dokumentasi"), harga ASC'
    )->fetchAll();

    $galeriList = $pdo->query(
        'SELECT * FROM galeri ORDER BY urutan ASC, id ASC'
    )->fetchAll();

    $ulasanList = $pdo->query(
        'SELECT * FROM ulasan WHERE status = "tampil" ORDER BY created_at DESC LIMIT 6'
    )->fetchAll();

    $statsRow = $pdo->query(
        'SELECT COUNT(*) AS total_ulasan, COALESCE(ROUND(AVG(rating), 1), 4.9) AS avg_rating
         FROM ulasan WHERE status = "tampil"'
    )->fetch();

    $totalBooking = (int) $pdo->query('SELECT COUNT(*) FROM pemesanan')->fetchColumn();
} else {
    $paketList     = $fallback['paket'];
    $fasilitasList = $fallback['fasilitas'];
    $galeriList    = $fallback['galeri'];
    $ulasanList    = $fallback['ulasan'];
    $statsRow      = ['total_ulasan' => count($ulasanList), 'avg_rating' => 4.8];
    $totalBooking  = 3;
}

// Hitung harga termurah untuk badge hero
$minHarga = !empty($paketList) ? min(array_column($paketList, 'harga')) : 15000;
$flash    = getFlash();
$csrf     = csrfToken();

$pageTitle  = 'Talaga Nila Majalengka | Wisata Alam Air Jernih & Harga Paket';
$activePage = 'home';
$isSolidNav = false;

require __DIR__ . '/includes/header.php';
?>

<main id="top">

    <?php if (!$dbConnected): ?>
        <div class="db-notice-bar" role="status">
            <div class="container db-notice-inner">
                <span>
                    <strong>Mode Preview Offline:</strong> Database MySQL XAMPP (<code>db_talaga_nila</code>) belum terhubung.
                    Nyalakan MySQL di XAMPP Control Panel lalu klik tombol instalasi otomatis.
                </span>
                <a href="install.php" class="btn btn-sm btn-accent">Setup Database XAMPP</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($flash): ?>
        <div class="toast-banner toast-<?= e($flash['type']) ?>" role="alert">
            <div class="container toast-inner">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="toast-close" onclick="this.closest('.toast-banner').remove()" aria-label="Tutup notifikasi">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <!-- ================================================================
         1. HERO SECTION
    ================================================================ -->
    <section class="hero" id="beranda">
        <div class="hero-bg" style="background-image: url('img/1.jpg');" aria-hidden="true"></div>
        <div class="hero-scrim" aria-hidden="true"></div>

        <div class="container hero-layout">
            <div class="hero-copy">
                <div class="hero-pill">
                    <span class="pulse-dot" aria-hidden="true"></span>
                    BUKA SETIAP HARI · 07.00 – 17.00 WIB · MAJALENGKA
                </div>

                <h1>
                    Kejernihan Alami
                    <span class="hero-serif">Telaga Biru Nila</span>
                </h1>

                <p class="hero-lead">
                    Destinasi mata air pegunungan sebening kristal di Sindangwangi, Majalengka.
                    Pilih paket wisata transparan untuk solo traveler, keluarga, hingga rombongan
                    dan pesan tiket langsung secara online.
                </p>

                <div class="hero-actions">
                    <a href="#paket" class="btn btn-primary btn-lg">
                        Lihat Harga Paket
                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 10h12M11 5l5 5-5 5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                    <button type="button" class="btn btn-glass btn-lg" data-open-booking>
                        Reservasi Sekarang
                    </button>
                </div>

                <div class="hero-location-chip">
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 2a6 6 0 00-6 6c0 4.5 6 10 6 10s6-5.5 6-10a6 6 0 00-6-6zm0 8a2 2 0 110-4 2 2 0 010 4z" clip-rule="evenodd"/>
                    </svg>
                    <span>Desa Lengkong Kulon, Kec. Sindangwangi, Kab. Majalengka, Jawa Barat</span>
                </div>
            </div>

            <!-- Kartu Highlight Harga Cepat -->
            <aside class="hero-ticket-card" aria-label="Ringkasan Tiket Cepat">
                <div class="ticket-card-top">
                    <span class="ticket-tag">Tiket Mulai Dari</span>
                    <span class="ticket-live"><?= $dbConnected ? 'MySQL Live' : 'Preview' ?></span>
                </div>
                <div class="ticket-price-row">
                    <strong><?= formatRupiah($minHarga) ?></strong>
                    <span>/ orang</span>
                </div>
                <p class="ticket-sub">
                    Sudah termasuk akses kawasan wisata, berenang di kolam alami, dan spot foto dermaga ikonik.
                </p>
                <div class="ticket-divider"></div>
                <div class="ticket-metrics">
                    <div>
                        <strong><?= e((string) $statsRow['avg_rating']) ?> ★</strong>
                        <span><?= (int) $statsRow['total_ulasan'] ?>+ Ulasan</span>
                    </div>
                    <div>
                        <strong><?= count($paketList) ?> Paket</strong>
                        <span>Pilihan Lengkap</span>
                    </div>
                    <div>
                        <strong><?= $totalBooking ?>+</strong>
                        <span>Reservasi</span>
                    </div>
                </div>
                <button type="button" class="btn btn-primary btn-block" data-open-booking>
                    Booking Instan &rarr;
                </button>
            </aside>
        </div>

        <!-- Bar Statistik Ringkas -->
        <div class="hero-bottom-bar">
            <div class="container quick-highlights">
                <div class="qh-item">
                    <div class="qh-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 3c-4 5-7 8.5-7 12a7 7 0 1 0 14 0c0-3.5-3-7-7-12Z"/>
                        </svg>
                    </div>
                    <div>
                        <strong>Mata Air Pegunungan</strong>
                        <span>Air biru kehijauan jernih alami</span>
                    </div>
                </div>
                <div class="qh-item">
                    <div class="qh-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="5" width="18" height="14" rx="3"/>
                            <path d="M3 10h18M8 15h4"/>
                        </svg>
                    </div>
                    <div>
                        <strong>Harga Paket Transparan</strong>
                        <span>Mulai Rp 15rb, tanpa biaya tersembunyi</span>
                    </div>
                </div>
                <div class="qh-item">
                    <div class="qh-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <strong>E-Ticket Online Otomatis</strong>
                        <span>Cek kode booking kapan saja</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         2. TENTANG WISATA (EDITORIAL BENTO)
    ================================================================ -->
    <section class="section about-section" id="tentang">
        <div class="container about-grid">
            <div class="about-visual reveal">
                <figure class="about-photo-main">
                    <img src="img/utama 1.jpeg" alt="Papan ikonik Selamat Datang di Telaga Biru Nila Majalengka" loading="lazy">
                </figure>
                <figure class="about-photo-inset">
                    <img src="img/utama 2.jpeg" alt="Gradasi warna air biru kehijauan Talaga Nila" loading="lazy">
                </figure>
                <div class="about-floating-badge">
                    <span class="badge-icon-circle" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="currentColor" style="width:18px;height:18px">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.967a1 1 0 00.95.69h4.173c.969 0 1.371 1.24.588 1.81l-3.376 2.453a1 1 0 00-.364 1.118l1.286 3.967c.3.921-.755 1.688-1.54 1.118l-3.376-2.453a1 1 0 00-1.175 0l-3.376 2.453c-.784.57-1.838-.197-1.539-1.118l1.285-3.967a1 1 0 00-.364-1.118L2.05 9.394c-.783-.57-.38-1.81.588-1.81h4.173a1 1 0 00.95-.69l1.288-3.967z"/>
                        </svg>
                    </span>
                    <div>
                        <strong>Hidden Gem Majalengka</strong>
                        <span>Dikelilingi hutan asri Sindangwangi</span>
                    </div>
                </div>
            </div>

            <div class="about-content reveal">
                <span class="eyebrow">MENGENAL TALAGA NILA</span>
                <h2>Surga Air Sebening Kristal di <span>Kaki Ciremai</span></h2>
                <p>
                    Telaga Biru Nila (Talaga Nila) merupakan oase wisata alam unggulan di
                    Kabupaten Majalengka yang terkenal dengan kejernihan mata air alami
                    berwarna biru toska dan zamrud yang berubah indah mengikuti pantulan sinar matahari.
                </p>
                <p>
                    Dikelilingi pepohonan rindang yang menyejukkan, tempat ini sangat ideal untuk
                    berenang santai, bermain perahu bebek bersama keluarga, fotografi bawah air
                    (<em>underwater</em>), hingga kegiatan berkemah menyambut kabut pagi.
                </p>

                <div class="about-checks">
                    <div class="check-pill">
                        <span class="check-mark">✓</span>
                        <span>Air alami sejuk &amp; bebas polusi</span>
                    </div>
                    <div class="check-pill">
                        <span class="check-mark">✓</span>
                        <span>Ramah keluarga, anak &amp; rombongan</span>
                    </div>
                    <div class="check-pill">
                        <span class="check-mark">✓</span>
                        <span>Spot foto underwater &amp; dermaga ikonik</span>
                    </div>
                    <div class="check-pill">
                        <span class="check-mark">✓</span>
                        <span>Gazebo, musala, loker &amp; kuliner lokal</span>
                    </div>
                </div>

                <div class="about-cta-row">
                    <a href="#paket" class="btn btn-primary">Jelajahi Pilihan Paket</a>
                    <a href="#lokasi" class="btn btn-outline-dark">Lihat Rute Lokasi &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         3. HARGA PAKET WISATA (DINAMIS DARI MYSQL + FILTER)
    ================================================================ -->
    <section class="section pricing-section" id="paket">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">HARGA PAKET WISATA</span>
                <h2>Pilih Paket Kunjungan <span>Sesuai Kebutuhanmu</span></h2>
                <p>
                    Seluruh harga paket di bawah ini dikelola langsung melalui database
                    <strong>MySQL XAMPP</strong> dan selalu menampilkan tarif terbaru secara transparan.
                </p>
            </div>

            <!-- Filter Kategori Paket -->
            <div class="filter-bar reveal" role="tablist" aria-label="Filter kategori paket wisata">
                <button type="button" class="filter-pill is-active" data-filter-paket="all" role="tab" aria-selected="true">
                    Semua Paket (<?= count($paketList) ?>)
                </button>
                <button type="button" class="filter-pill" data-filter-paket="reguler" role="tab" aria-selected="false">
                    Reguler &amp; Solo
                </button>
                <button type="button" class="filter-pill" data-filter-paket="keluarga" role="tab" aria-selected="false">
                    Keluarga
                </button>
                <button type="button" class="filter-pill" data-filter-paket="rombongan" role="tab" aria-selected="false">
                    Rombongan / Kampus
                </button>
                <button type="button" class="filter-pill" data-filter-paket="camping" role="tab" aria-selected="false">
                    Camping
                </button>
            </div>

            <!-- Grid Kartu Paket -->
            <div class="pricing-grid" id="paketGrid">
                <?php foreach ($paketList as $paket): ?>
                    <?php
                    $isFeatured = !empty($paket['is_featured']);
                    $fasilitasItems = parseFasilitas((string) $paket['fasilitas']);
                    ?>
                    <article
                        class="pricing-card reveal <?= $isFeatured ? 'is-featured' : '' ?>"
                        data-kategori="<?= e($paket['kategori']) ?>"
                    >
                        <div class="pricing-thumb">
                            <img src="<?= e($paket['gambar']) ?>" alt="<?= e($paket['nama_paket']) ?>" loading="lazy">
                            <span class="cat-chip"><?= e(kategoriLabel($paket['kategori'])) ?></span>
                            <?php if (!empty($paket['badge'])): ?>
                                <span class="promo-badge"><?= e($paket['badge']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="pricing-body">
                            <div class="pricing-duration">
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <circle cx="10" cy="10" r="7.5"/>
                                    <path d="M10 6v4l2.5 1.5" stroke-linecap="round"/>
                                </svg>
                                <span><?= e($paket['durasi']) ?></span>
                            </div>

                            <h3><?= e($paket['nama_paket']) ?></h3>
                            <p class="pricing-desc"><?= e($paket['deskripsi']) ?></p>

                            <div class="pricing-price-box">
                                <span class="price-amount"><?= formatRupiah((int) $paket['harga']) ?></span>
                                <span class="price-unit"><?= e($paket['satuan']) ?></span>
                            </div>

                            <ul class="pricing-features">
                                <?php foreach ($fasilitasItems as $item): ?>
                                    <li>
                                        <span class="feat-check" aria-hidden="true">✓</span>
                                        <span><?= e($item) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                            <button
                                type="button"
                                class="btn <?= $isFeatured ? 'btn-primary' : 'btn-outline-dark' ?> btn-block btn-book-paket"
                                data-open-booking
                                data-paket-id="<?= (int) $paket['id'] ?>"
                                data-paket-nama="<?= e($paket['nama_paket']) ?>"
                                data-paket-harga="<?= (int) $paket['harga'] ?>"
                                data-paket-satuan="<?= e($paket['satuan']) ?>"
                            >
                                Pesan Paket Ini &rarr;
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================================================================
         4. TARIF WAHANA, SEWA & PARKIR (DINAMIS DARI MYSQL)
    ================================================================ -->
    <section class="section rates-section" id="tarif">
        <div class="container">
            <div class="rates-layout">
                <div class="rates-main reveal">
                    <span class="eyebrow">TARIF TAMBAHAN &amp; WAHANA</span>
                    <h2>Daftar Harga Sewa, Wahana <span>&amp; Parkir</span></h2>
                    <p class="rates-intro">
                        Selain paket bundling di atas, pengunjung juga dapat menyewa wahana,
                        gazebo, pelampung, maupun jasa foto underwater secara satuan di lokasi.
                    </p>

                    <div class="rates-table-wrap">
                        <table class="rates-table">
                            <thead>
                                <tr>
                                    <th>Layanan / Wahana</th>
                                    <th>Kategori</th>
                                    <th>Tarif</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($fasilitasList as $fas): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($fas['nama_layanan']) ?></strong>
                                            <?php if (!empty($fas['keterangan'])): ?>
                                                <small><?= e($fas['keterangan']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="rate-cat-badge cat-<?= e($fas['kategori']) ?>">
                                                <?= e(kategoriLabel($fas['kategori'])) ?>
                                            </span>
                                        </td>
                                        <td class="rate-price-cell">
                                            <strong><?= formatRupiah((int) $fas['harga']) ?></strong>
                                            <span><?= e($fas['satuan']) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside class="rates-sidebar reveal">
                    <div class="info-panel-dark">
                        <span class="eyebrow eyebrow-light">INFO KUNJUNGAN</span>
                        <h3>Jam Operasional &amp; Tips Hemat</h3>
                        <ul class="ops-list">
                            <li>
                                <span>Senin – Jumat</span>
                                <strong>07.00 – 17.00 WIB</strong>
                            </li>
                            <li>
                                <span>Sabtu – Minggu &amp; Libur</span>
                                <strong>06.30 – 17.30 WIB</strong>
                            </li>
                            <li>
                                <span>Waktu Terbaik Foto</span>
                                <strong>08.00 – 11.00 WIB</strong>
                            </li>
                            <li>
                                <span>Metode Pembayaran</span>
                                <strong>Tunai, QRIS, Transfer</strong>
                            </li>
                        </ul>

                        <div class="tips-box">
                            <strong>Tips Pengunjung:</strong>
                            <p>
                                Datanglah pada pagi hari untuk mendapatkan kejernihan air maksimal
                                dan pantulan cahaya matahari terbaik. Untuk rombongan di atas 10 orang,
                                reservasi H-1 agar gazebo tepi danau langsung disiapkan.
                            </p>
                        </div>

                        <a href="cek_booking.php" class="btn btn-glass btn-block">
                            Sudah Pesan? Cek E-Ticket &rarr;
                        </a>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <!-- ================================================================
         5. AKTIVITAS & PENGALAMAN WISATA
    ================================================================ -->
    <section class="section activities-section" id="aktivitas">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">AKTIVITAS SERU</span>
                <h2>Pengalaman Tak Terlupakan <span>di Talaga Nila</span></h2>
                <p>Beragam kegiatan alam yang cocok dinikmati bersama teman, keluarga, maupun komunitas.</p>
            </div>

            <div class="activity-grid">
                <article class="activity-card reveal">
                    <div class="activity-top">
                        <span class="activity-num">01</span>
                        <span class="activity-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M2 16c2 1.5 4 1.5 6 0s4-1.5 6 0 4 1.5 6 0M2 20c2 1.5 4 1.5 6 0s4-1.5 6 0 4 1.5 6 0M12 12a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/>
                            </svg>
                        </span>
                    </div>
                    <h3>Berenang di Mata Air Alami</h3>
                    <p>Rasakan kesegaran air pegunungan yang jernih tanpa kaporit. Tersedia pelampung keselamatan untuk segala usia.</p>
                </article>

                <article class="activity-card reveal">
                    <div class="activity-top">
                        <span class="activity-num">02</span>
                        <span class="activity-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M3 16l2-5h14l2 5M5 11l2-4h10l2 4M2 19c2 1 4 1 6 0s4-1 6 0 4 1 6 0"/>
                            </svg>
                        </span>
                    </div>
                    <h3>Wahana Perahu Bebek</h3>
                    <p>Kelilingi permukaan danau biru toska dengan santai menggunakan perahu bebek kayuh yang aman dan ramah keluarga.</p>
                </article>

                <article class="activity-card reveal">
                    <div class="activity-top">
                        <span class="activity-num">03</span>
                        <span class="activity-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M4 8h3l2-3h6l2 3h3a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2v-8a2 2 0 012-2z"/>
                                <circle cx="12" cy="14" r="3.5"/>
                            </svg>
                        </span>
                    </div>
                    <h3>Foto Underwater &amp; Spot Ikonik</h3>
                    <p>Abadikan momen bawah air sebening kristal serta berfoto di papan ikonik Telaga Biru Nila dan dermaga kayu.</p>
                </article>

                <article class="activity-card reveal">
                    <div class="activity-top">
                        <span class="activity-num">04</span>
                        <span class="activity-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M12 3L3 20h18L12 3zm0 8l4 9H8l4-9z"/>
                            </svg>
                        </span>
                    </div>
                    <h3>Gazebo Kuliner &amp; Camping</h3>
                    <p>Nikmati sajian nasi liwet hangat khas Sunda di gazebo tepi telaga atau rasakan suasana berkemah menyambut sunrise.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- ================================================================
         6. GALERI FOTO INTERAKTIF (DINAMIS DARI MYSQL)
    ================================================================ -->
    <section class="section gallery-section" id="galeri">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">GALERI DOKUMENTASI</span>
                <h2>Setiap Sudut Menyimpan <span>Keindahan</span></h2>
                <p>Klik foto untuk memperbesar tampilan galeri asli destinasi wisata Talaga Nila Majalengka.</p>
            </div>

            <div class="filter-bar reveal" role="tablist" aria-label="Filter galeri foto">
                <button type="button" class="filter-pill is-active" data-filter-galeri="all" role="tab" aria-selected="true">Semua Foto</button>
                <button type="button" class="filter-pill" data-filter-galeri="air-jernih" role="tab" aria-selected="false">Air Jernih</button>
                <button type="button" class="filter-pill" data-filter-galeri="aktivitas" role="tab" aria-selected="false">Aktivitas</button>
                <button type="button" class="filter-pill" data-filter-galeri="panorama" role="tab" aria-selected="false">Panorama</button>
            </div>

            <div class="gallery-bento" id="galeriGrid">
                <?php foreach ($galeriList as $idx => $foto): ?>
                    <button
                        type="button"
                        class="gallery-tile reveal <?= !empty($foto['is_highlight']) ? 'is-wide' : '' ?>"
                        data-galeri-cat="<?= e($foto['kategori']) ?>"
                        data-lightbox-src="<?= e($foto['file_path']) ?>"
                        data-lightbox-title="<?= e($foto['judul']) ?>"
                        data-lightbox-sub="<?= e($foto['subjudul']) ?>"
                        aria-label="Perbesar foto <?= e($foto['judul']) ?>"
                    >
                        <img src="<?= e($foto['file_path']) ?>" alt="<?= e($foto['judul']) ?>" loading="lazy">
                        <span class="gallery-overlay">
                            <span class="gallery-cat"><?= e(kategoriLabel($foto['kategori'])) ?></span>
                            <strong><?= e($foto['judul']) ?></strong>
                            <small><?= e($foto['subjudul']) ?></small>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================================================================
         7. ULASAN PENGUNJUNG & FORM TESTIMONI (DINAMIS MYSQL)
    ================================================================ -->
    <section class="section reviews-section" id="ulasan">
        <div class="container">
            <div class="reviews-layout">
                <div class="reviews-list-col">
                    <div class="section-head section-head-left reveal">
                        <span class="eyebrow">ULASAN PENGUNJUNG</span>
                        <h2>Cerita Nyata dari <span>Para Wisatawan</span></h2>
                        <p>
                            Rating rata-rata <strong><?= e((string) $statsRow['avg_rating']) ?> / 5.0</strong>
                            dari <?= (int) $statsRow['total_ulasan'] ?> ulasan terverifikasi di database MySQL.
                        </p>
                    </div>

                    <div class="reviews-grid">
                        <?php foreach ($ulasanList as $ulasan): ?>
                            <?php
                            $initial = strtoupper(mb_substr((string) $ulasan['nama_pengunjung'], 0, 1));
                            ?>
                            <article class="review-card reveal">
                                <div class="review-header">
                                    <div class="review-avatar" aria-hidden="true"><?= e($initial) ?></div>
                                    <div>
                                        <strong><?= e($ulasan['nama_pengunjung']) ?></strong>
                                        <span><?= e($ulasan['asal_kota']) ?></span>
                                    </div>
                                    <?= renderStars((int) $ulasan['rating']) ?>
                                </div>
                                <p class="review-body">&ldquo;<?= e($ulasan['komentar']) ?>&rdquo;</p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Form Tambah Ulasan Baru -->
                <aside class="review-form-card reveal">
                    <span class="eyebrow">BAGIKAN PENGALAMANMU</span>
                    <h3>Tulis Ulasan Kunjungan</h3>
                    <p>Pernah berkunjung ke Talaga Nila? Bagikan kesanmu untuk calon wisatawan lainnya.</p>

                    <form action="api/ulasan.php" method="post" class="modern-form">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                        <div class="form-group">
                            <label for="revNama">Nama Lengkap</label>
                            <input type="text" id="revNama" name="nama_pengunjung" required minlength="2" maxlength="100" placeholder="Contoh: Raka Mahendra">
                        </div>

                        <div class="form-group">
                            <label for="revKota">Asal Kota</label>
                            <input type="text" id="revKota" name="asal_kota" required minlength="2" maxlength="80" placeholder="Contoh: Majalengka / Cirebon">
                        </div>

                        <div class="form-group">
                            <label for="revRating">Penilaian (Rating)</label>
                            <select id="revRating" name="rating" required>
                                <option value="5" selected>★★★★★ (5/5) — Sangat Memuaskan</option>
                                <option value="4">★★★★☆ (4/5) — Memuaskan</option>
                                <option value="3">★★★☆☆ (3/5) — Cukup Baik</option>
                                <option value="2">★★☆☆☆ (2/5) — Kurang</option>
                                <option value="1">★☆☆☆☆ (1/5) — Perlu Perbaikan</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="revKomentar">Komentar &amp; Kesan</label>
                            <textarea id="revKomentar" name="komentar" rows="3" required minlength="10" placeholder="Ceritakan pengalamanmu menikmati air jernih dan fasilitas Talaga Nila..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            Kirim Ulasan ke Database
                        </button>
                    </form>
                </aside>
            </div>
        </div>
    </section>

    <!-- ================================================================
         8. LOKASI & PETA INTERAKTIF
    ================================================================ -->
    <section class="section location-section" id="lokasi">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">LOKASI &amp; RUTE</span>
                <h2>Menuju Keindahan <span>Talaga Nila</span></h2>
                <p>Akses jalan beraspal nyaman dari pusat Kota Majalengka maupun Cirebon menuju Kecamatan Sindangwangi.</p>
            </div>

            <div class="location-grid reveal">
                <div class="map-frame">
                    <iframe
                        src="https://maps.google.com/maps?q=Telaga%20Biru%20Nila%20Majalengka&t=&z=14&ie=UTF8&iwloc=&output=embed"
                        title="Peta Lokasi Telaga Biru Nila Majalengka"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                    ></iframe>
                </div>

                <div class="location-panel">
                    <span class="eyebrow">ALAMAT RESMI</span>
                    <h3>Wisata Alam Telaga Biru Nila</h3>
                    <p class="loc-address">
                        Desa Lengkong Kulon, Kecamatan Sindangwangi, Kabupaten Majalengka,
                        Provinsi Jawa Barat 45474.
                    </p>

                    <div class="loc-details">
                        <div>
                            <span>Dari Kota Cirebon</span>
                            <strong>± 40 Menit (22 km)</strong>
                        </div>
                        <div>
                            <span>Dari Pusat Majalengka</span>
                            <strong>± 35 Menit (19 km)</strong>
                        </div>
                        <div>
                            <span>Akses Kendaraan</span>
                            <strong>Motor, Mobil, Elf / Minibus</strong>
                        </div>
                    </div>

                    <a
                        href="https://www.google.com/maps/search/?api=1&query=Telaga+Biru+Nila+Majalengka"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-primary btn-block"
                    >
                        Buka Petunjuk Arah Google Maps &nearr;
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         9. PROFIL PEMBUAT WEBSITE
    ================================================================ -->
    <section class="section creator-section" id="profil">
        <div class="container">
            <div class="creator-card reveal">
                <div class="creator-photo-wrap">
                    <img src="img/me.jpeg" alt="Foto Profil Raihan Alfattah" loading="lazy">
                </div>
                <div class="creator-info">
                    <span class="eyebrow">PROFIL PENGEMBANG WEBSITE</span>
                    <h2>Raihan <span>Alfattah</span></h2>
                    <p class="creator-role">Mahasiswa Teknik Informatika · Semester 3</p>
                    <p class="creator-bio">
                        Website promosi dan reservasi wisata Talaga Nila Majalengka ini dibangun ulang
                        menggunakan bahasa pemrograman <strong>PHP</strong> dan basis data
                        <strong>MySQL (XAMPP)</strong> sebagai implementasi aplikasi web dinamis
                        dengan fitur manajemen harga paket wisata, reservasi e-ticket, ulasan pengunjung,
                        dan panel administrator CRUD.
                    </p>
                    <div class="tech-pills">
                        <span>PHP 8+ (PDO)</span>
                        <span>MySQL XAMPP</span>
                        <span>HTML5 Semantik</span>
                        <span>Modern CSS3</span>
                        <span>JavaScript ES6</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<!-- ====================================================================
     NATIVE <dialog> MODAL RESERVASI TIKET & PAKET WISATA
==================================================================== -->
<dialog class="modern-dialog booking-dialog" id="bookingDialog" aria-labelledby="bookingDialogTitle">
    <div class="dialog-shell">
        <div class="dialog-header">
            <div>
                <span class="eyebrow">RESERVASI ONLINE</span>
                <h3 id="bookingDialogTitle">Pesan Paket Wisata Talaga Nila</h3>
            </div>
            <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup modal pemesanan">&times;</button>
        </div>

        <div id="bookingFormContainer">
            <form action="api/booking.php" method="post" id="bookingForm" class="modern-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="form-grid-2">
                    <div class="form-group form-span-2">
                        <label for="bookPaket">Pilih Paket Wisata</label>
                        <select id="bookPaket" name="paket_id" required>
                            <option value="" data-harga="0" data-satuan="">-- Pilih paket wisata --</option>
                            <?php foreach ($paketList as $p): ?>
                                <option
                                    value="<?= (int) $p['id'] ?>"
                                    data-harga="<?= (int) $p['harga'] ?>"
                                    data-satuan="<?= e($p['satuan']) ?>"
                                >
                                    <?= e($p['nama_paket']) ?> — <?= formatRupiah((int) $p['harga']) ?> <?= e($p['satuan']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error" data-error-for="bookPaket"></small>
                    </div>

                    <div class="form-group">
                        <label for="bookNama">Nama Pemesan</label>
                        <input type="text" id="bookNama" name="nama_pemesan" required minlength="3" placeholder="Nama lengkap sesuai KTP">
                        <small class="field-error" data-error-for="bookNama"></small>
                    </div>

                    <div class="form-group">
                        <label for="bookHp">No. WhatsApp / HP</label>
                        <input type="tel" id="bookHp" name="no_hp" required placeholder="0812xxxxxxxx">
                        <small class="field-error" data-error-for="bookHp"></small>
                    </div>

                    <div class="form-group">
                        <label for="bookEmail">Alamat Email</label>
                        <input type="email" id="bookEmail" name="email" required placeholder="nama@email.com">
                        <small class="field-error" data-error-for="bookEmail"></small>
                    </div>

                    <div class="form-group">
                        <label for="bookTanggal">Tanggal Kunjungan</label>
                        <input type="date" id="bookTanggal" name="tanggal_kunjungan" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                        <small class="field-error" data-error-for="bookTanggal"></small>
                    </div>

                    <div class="form-group">
                        <label for="bookJumlah">Jumlah Orang / Paket</label>
                        <input type="number" id="bookJumlah" name="jumlah_unit" required min="1" max="50" value="2">
                    </div>

                    <div class="form-group">
                        <label for="bookMetode">Metode Pembayaran</label>
                        <select id="bookMetode" name="metode_bayar" required>
                            <option value="bayar_di_lokasi">Bayar di Loket Wisata</option>
                            <option value="qris">QRIS (Scan Instan)</option>
                            <option value="transfer_bank">Transfer Bank (BRI / BCA)</option>
                        </select>
                    </div>

                    <div class="form-group form-span-2">
                        <label for="bookCatatan">Catatan Tambahan (Opsional)</label>
                        <input type="text" id="bookCatatan" name="catatan" placeholder="Misal: ukuran pelampung anak, jam kedatangan, dsb.">
                    </div>
                </div>

                <!-- Ringkasan Kalkulasi Harga Otomatis -->
                <div class="price-summary-box" aria-live="polite">
                    <div>
                        <span class="summary-label">Estimasi Total Pembayaran</span>
                        <small id="summaryFormula">2 × Rp 35.000</small>
                    </div>
                    <strong id="summaryTotal">Rp 70.000</strong>
                </div>

                <div class="form-error-msg" id="bookingErrorMsg" hidden></div>

                <div class="dialog-actions">
                    <button type="button" class="btn btn-outline-dark" data-close-dialog>Batal</button>
                    <button type="submit" class="btn btn-primary" id="bookingSubmitBtn">
                        Konfirmasi Reservasi &rarr;
                    </button>
                </div>
            </form>
        </div>

        <!-- Tampilan Sukses E-Ticket Instan -->
        <div id="bookingSuccessView" class="booking-success-view" hidden>
            <div class="success-icon-ring">✓</div>
            <h4>Reservasi Berhasil Tercatat!</h4>
            <p>Simpan kode booking di bawah ini dan tunjukkan di loket masuk Telaga Biru Nila.</p>
            <div class="booking-code-pill" id="resKodeBooking">TGN-20261227-XXXX</div>
            <div class="success-summary-grid">
                <div><span>Paket</span><strong id="resPaket">-</strong></div>
                <div><span>Tanggal</span><strong id="resTanggal">-</strong></div>
                <div><span>Jumlah</span><strong id="resJumlah">-</strong></div>
                <div><span>Total</span><strong id="resTotal">-</strong></div>
            </div>
            <div class="dialog-actions">
                <a href="cek_booking.php" id="resTicketLink" class="btn btn-primary">Lihat &amp; Cetak E-Ticket</a>
                <button type="button" class="btn btn-outline-dark" data-close-dialog>Selesai</button>
            </div>
        </div>
    </div>
</dialog>

<!-- ====================================================================
     NATIVE <dialog> LIGHTBOX GALERI FOTO
==================================================================== -->
<dialog class="modern-dialog lightbox-dialog" id="lightboxDialog" aria-label="Tampilan diperbesar foto galeri">
    <div class="lightbox-inner">
        <button type="button" class="lightbox-close-btn" data-close-dialog aria-label="Tutup galeri">&times;</button>
        <img src="" alt="" id="lightboxImg">
        <div class="lightbox-meta">
            <strong id="lightboxTitle"></strong>
            <span id="lightboxSub"></span>
        </div>
    </div>
</dialog>

<?php require __DIR__ . '/includes/footer.php'; ?>
