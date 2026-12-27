<?php
/**
 * Komponen Footer Global Website Talaga Nila Majalengka
 */
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand-col">
            <a href="index.php#beranda" class="brand footer-brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 28 28" fill="none">
                        <path d="M14 4.5C10.2 9.1 7.5 13 7.5 17a6.5 6.5 0 1 0 13 0c0-4-2.7-7.9-6.5-12.5Z" stroke="currentColor" stroke-width="2"/>
                        <path d="M10.5 17.5c.8 1.5 2.2 2.4 3.9 2.4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="brand-text">Talaga<span class="brand-accent">Nila</span></span>
            </a>
            <p class="footer-desc">
                Platform informasi wisata alam dan reservasi paket resmi destinasi
                Telaga Biru Nila, Kabupaten Majalengka, Jawa Barat. Dibangun menggunakan
                PHP 8 &amp; MySQL XAMPP.
            </p>
            <div class="footer-meta-pills">
                <span>Buka Setiap Hari</span>
                <span>07.00 – 17.00 WIB</span>
            </div>
        </div>

        <div class="footer-col">
            <h3>Eksplorasi</h3>
            <a href="index.php#tentang">Tentang Talaga Nila</a>
            <a href="index.php#paket">Harga Paket Wisata</a>
            <a href="index.php#tarif">Tarif Wahana &amp; Parkir</a>
            <a href="index.php#galeri">Galeri Foto</a>
            <a href="index.php#ulasan">Ulasan Pengunjung</a>
        </div>

        <div class="footer-col">
            <h3>Layanan Online</h3>
            <a href="index.php#paket">Reservasi Tiket</a>
            <a href="cek_booking.php">Cek Status &amp; E-Ticket</a>
            <a href="admin.php">Dashboard Admin</a>
            <a href="install.php">Setup Database XAMPP</a>
        </div>

        <div class="footer-col">
            <h3>Lokasi Wisata</h3>
            <p class="footer-address">
                Desa Lengkong Kulon, Kec. Sindangwangi,<br>
                Kabupaten Majalengka, Jawa Barat 45474
            </p>
            <a
                href="https://www.google.com/maps/search/?api=1&query=Telaga+Biru+Nila+Majalengka"
                target="_blank"
                rel="noopener noreferrer"
                class="footer-map-link"
            >
                Buka di Google Maps &rarr;
            </a>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>
            &copy; <?= date('Y') ?> Talaga Nila Majalengka. Dikembangkan oleh
            <strong>Raihan Alfattah</strong> (Teknik Informatika).
        </p>
        <a href="#top" class="footer-top-link" id="footerBackTop">Kembali ke atas &uarr;</a>
    </div>
</footer>

<button type="button" class="fab-top" id="backToTop" aria-label="Kembali ke atas halaman">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
        <path d="M12 19V5M5 12l7-7 7 7" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</button>

<script src="assets/js/script.js"></script>
</body>
</html>
