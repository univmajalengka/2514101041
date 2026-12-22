<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/helpers.php';

$pageTitle = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'Pendaftaran Umroh';
$activeNav = isset($activeNav) && is_string($activeNav) ? $activeNav : 'beranda';
$flash = pullFlash();

$navItems = [
    ['key' => 'beranda', 'label' => 'Beranda & Paket', 'href' => 'index.php'],
    ['key' => 'daftar', 'label' => 'Daftar Umroh', 'href' => 'form-daftar.php'],
    ['key' => 'status', 'label' => 'Cek Status', 'href' => 'cek-status.php'],
    ['key' => 'kelola', 'label' => 'Kelola Jamaah', 'href' => 'daftar-jamaah.php'],
];
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e(APP_BRAND_NAME) ?></title>
  <meta name="description" content="<?= e(APP_TAGLINE) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('umroh_theme');
        if (saved === 'dark' || saved === 'light') {
          document.documentElement.setAttribute('data-theme', saved);
        }
      } catch (e) {}
    })();
  </script>
  <script src="assets/js/app.js" defer></script>
</head>
<body>
  <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand-link">
        <span class="brand-mark" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M4 20V11C4 6.8 8 4 12 3C16 4 20 6.8 20 11V20" />
            <path d="M7.5 20V12.2C7.5 9.6 9.5 7.7 12 7C14.5 7.7 16.5 9.6 16.5 12.2V20" />
            <path d="M2.5 20H21.5" />
          </svg>
        </span>
        <span class="brand-text">
          <span class="brand-name"><?= e(APP_BRAND_NAME) ?></span>
          <span class="brand-marker"><?= e(APP_LOGO_MARKER) ?> Layanan Pendaftaran Umroh</span>
        </span>
      </a>

      <div class="header-controls">
        <button type="button" id="theme-toggle" class="btn-utility" aria-pressed="false">
          <svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M12 2V5M12 19V22M4.93 4.93L7.05 7.05M16.95 16.95L19.07 19.07M2 12H5M19 12H22M4.93 19.07L7.05 16.95M16.95 7.05L19.07 4.93"></path>
          </svg>
          <svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M20.5 14.5A8.5 8.5 0 1 1 9.5 3.5a7 7 0 0 0 11 11Z"></path>
          </svg>
          <span id="theme-toggle-label">Mode Gelap</span>
        </button>

        <button type="button" id="nav-toggle" class="btn-utility nav-toggle" aria-expanded="false" aria-controls="site-nav">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M3 6H21M3 12H21M3 18H21"></path>
          </svg>
          <span>Menu</span>
        </button>
      </div>

      <nav id="site-nav" class="site-nav" aria-label="Navigasi utama">
        <ul class="nav-list">
          <?php foreach ($navItems as $item): ?>
            <li>
              <a
                href="<?= e($item['href']) ?>"
                class="nav-link<?= $activeNav === $item['key'] ? ' is-active' : '' ?>"
                <?= $activeNav === $item['key'] ? 'aria-current="page"' : '' ?>
              >
                <?= e($item['label']) ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </div>
  </header>

  <main id="main-content" tabindex="-1">
    <?php if ($flash !== null): ?>
      <div class="container flash-wrap">
        <div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'err' ? 'alert' : 'status' ?>">
          <span class="alert-label"><?= $flash['type'] === 'err' ? 'Perhatian:' : 'Berhasil:' ?></span>
          <span><?= e($flash['message']) ?></span>
        </div>
      </div>
    <?php endif; ?>
