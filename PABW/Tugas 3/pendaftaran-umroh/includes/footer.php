  </main>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-identity">
        <p class="footer-brand"><?= e(APP_BRAND_NAME) ?></p>
        <p class="footer-meta"><?= e(APP_OFFICE_ADDRESS) ?></p>
        <p class="footer-meta">Telepon: <?= e(APP_CONTACT_PHONE) ?> | Email: <?= e(APP_CONTACT_EMAIL) ?></p>
        <p class="footer-meta">Jam layanan: <?= e(APP_SERVICE_HOURS) ?></p>
      </div>

      <div class="footer-links-col">
        <p class="footer-heading">Menu Portal</p>
        <ul class="footer-nav">
          <li><a href="index.php">Beranda &amp; Daftar Paket</a></li>
          <li><a href="form-daftar.php">Formulir Pendaftaran Umroh</a></li>
          <li><a href="cek-status.php">Cek Status Pendaftaran</a></li>
          <li><a href="daftar-jamaah.php">Kelola Data Jamaah</a></li>
        </ul>
      </div>
    </div>

    <div class="container footer-bottom">
      <p>Ganti seluruh teks bertanda kurung siku melalui file <code>config/app.php</code> sebelum digunakan secara publik.</p>
    </div>
  </footer>
</body>
</html>
