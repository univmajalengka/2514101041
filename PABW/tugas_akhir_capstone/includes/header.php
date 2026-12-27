<?php
/**
 * Komponen Header & Navbar Responsif
 *
 * @var string $pageTitle
 * @var string $activePage ('home' | 'booking' | 'admin')
 * @var bool   $isSolidNav
 */

$pageTitle  = $pageTitle ?? 'Talaga Nila Majalengka | Pesona Wisata Alam & Reservasi Paket';
$activePage = $activePage ?? 'home';
$isSolidNav = $isSolidNav ?? false;
$navBase    = $activePage === 'home' ? '' : 'index.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="Website resmi promosi dan reservasi paket wisata alam Telaga Biru Nila Majalengka berbasis PHP & MySQL XAMPP.">
    <meta name="theme-color" content="#062538">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('talaga-nila-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = saved || (prefersDark ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= $isSolidNav ? 'has-solid-nav' : '' ?>">

<header class="site-header <?= $isSolidNav ? 'is-scrolled is-solid' : '' ?>" id="siteHeader">
    <div class="container header-inner">
        <a href="index.php#beranda" class="brand" aria-label="Talaga Nila Majalengka Beranda">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 28 28" fill="none">
                    <path d="M14 3C9.5 8.2 6 12.6 6 17a8 8 0 1 0 16 0c0-4.4-3.5-8.8-8-14Z" fill="currentColor" opacity="0.22"/>
                    <path d="M14 4.5C10.2 9.1 7.5 13 7.5 17a6.5 6.5 0 1 0 13 0c0-4-2.7-7.9-6.5-12.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M10.5 17.5c.8 1.5 2.2 2.4 3.9 2.4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </span>
            <span class="brand-text">Talaga<span class="brand-accent">Nila</span></span>
        </a>

        <nav class="main-nav" id="mainNav" aria-label="Navigasi Utama">
            <a href="<?= $navBase ?>#beranda" class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>">Beranda</a>
            <a href="<?= $navBase ?>#tentang" class="nav-link">Tentang</a>
            <a href="<?= $navBase ?>#paket" class="nav-link">Harga Paket</a>
            <a href="<?= $navBase ?>#tarif" class="nav-link">Tarif Wahana</a>
            <a href="<?= $navBase ?>#galeri" class="nav-link">Galeri</a>
            <a href="<?= $navBase ?>#ulasan" class="nav-link">Ulasan</a>
            <a href="<?= $navBase ?>#lokasi" class="nav-link">Lokasi</a>
            <a href="cek_booking.php" class="nav-link <?= $activePage === 'booking' ? 'active' : '' ?>">Cek Booking</a>
            <a href="admin.php" class="nav-link nav-admin-link <?= $activePage === 'admin' ? 'active' : '' ?>">Admin</a>
            <?php if ($activePage === 'home'): ?>
                <button type="button" class="btn btn-primary btn-sm nav-cta" data-open-booking>
                    Pesan Tiket
                </button>
            <?php else: ?>
                <a href="index.php#paket" class="btn btn-primary btn-sm nav-cta">Pesan Tiket</a>
            <?php endif; ?>
        </nav>

        <div class="header-controls">
            <button
                type="button"
                class="theme-toggle"
                id="themeToggle"
                aria-label="Aktifkan mode gelap"
                aria-pressed="false"
                title="Ganti tema Terang / Gelap"
            >
                <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="4.5"/>
                    <path d="M12 2.5v2M12 19.5v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2.5 12h2M19.5 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" stroke-linecap="round"/>
                </svg>
                <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>

            <button
                type="button"
                class="nav-toggle"
                id="navToggle"
                aria-label="Buka menu navigasi"
                aria-expanded="false"
                aria-controls="mainNav"
            >
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>
