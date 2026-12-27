# Tugas Akhir Capstone: Website Wisata Talaga Nila Majalengka (PHP & MySQL CRUD)

**Identitas Mahasiswa**
- **Nama:** Raihan Alfattah
- **NPM:** 2514101041
- **Program Studi:** Teknik Informatika — Semester 3
- **Mata Kuliah:** Pengembangan Aplikasi Berbasis Web (PABW)

## Tautan Website Live & Dokumentasi

- **Website Online (HTTPS):** https://talaga-nila.42web.io/
- **Cek Booking & E-Ticket:** https://talaga-nila.42web.io/cek_booking.php?kode=TGN-20261228-A1B2
- **Dashboard Admin CRUD:** https://talaga-nila.42web.io/admin.php
- **Dokumentasi Capstone (PDF 2 Halaman):** `DOKUMENTASI_CAPSTONE.pdf` (tersedia langsung di folder ini)
- **Dokumentasi Word Lengkap (+ Screenshot VS Code macOS):** `Dokumentasi_Website_Talaga_Nila_PHP.docx` (tersedia langsung di folder ini)

## Ringkasan Fitur

1. **Halaman Publik Modern & Dinamis (`index.php`)**
   - Katalog **6 paket wisata** langsung dari tabel MySQL `paket_wisata` dilengkapi filter kategori (`Reguler`, `Keluarga`, `Rombongan`, `Camping`) dan badge promo.
   - Daftar **8 tarif wahana, sewa fasilitas & parkir** transparan dari tabel `fasilitas_harga`.
   - Galeri dokumentasi asli Talaga Nila dari tabel `galeri` dengan filter kategori dan lightbox modal `<dialog>`.
   - **Modal Reservasi Online** (`api/booking.php`) dengan kalkulator estimasi harga real-time, validasi server-side, proteksi CSRF/XSS, dan kode booking unik (`TGN-YYYYMMDD-XXXX`).
   - **Cek Status Reservasi & Cetak E-Ticket (`cek_booking.php`)** berbasis query `INNER JOIN` MySQL lengkap dengan dukungan cetak PDF.
   - **Ulasan Pengunjung Live (`api/ulasan.php`)** dengan perhitungan rata-rata rating otomatis (`AVG` SQL).
   - **Tema Light Mode & Dark Mode (Deep Lagoon)** tersimpan otomatis di `localStorage` tanpa kedipan (*zero flash*).

2. **Dashboard Admin CRUD (`admin.php`)**
   - Autentikasi sesi PHP aman menggunakan hash `bcrypt` (`password_hash` / `password_verify`), proteksi CSRF, dan PDO Prepared Statements.
   - Ringkasan KPI real-time (Paket Aktif, Total Reservasi, Estimasi Pendapatan, Rating Pengunjung).
   - **CRUD Paket Wisata:** Tambah, edit, ubah status aktif/nonaktif, tandai unggulan, dan hapus aman menggunakan transaksi PDO.
   - **Manajemen Reservasi:** Ubah status (`pending`, `dikonfirmasi`, `selesai`, `dibatalkan`) dan hapus data reservasi.
   - **Moderasi Ulasan:** Lihat dan hapus testimoni pengunjung.

## Struktur Folder

```text
tugas_akhir_capstone/
├── .htaccess
├── .gitignore
├── DOKUMENTASI_CAPSTONE.pdf
├── Dokumentasi_Website_Talaga_Nila_PHP.docx
├── Jalankan-PHP-Lokal.bat
├── Salin-Ke-XAMPP.bat
├── README.md
├── database.sql
├── database_infinityfree.sql
├── index.php
├── cek_booking.php
├── admin.php
├── install.php
├── api/
│   ├── booking.php
│   └── ulasan.php
├── assets/
│   ├── css/style.css
│   └── js/script.js
├── config/
│   ├── .htaccess
│   ├── database.php
│   └── db_hosting.example.php
├── database/
│   ├── talaga_nila.sql
│   └── talaga_nila_infinityfree.sql
├── img/
└── includes/
    ├── header.php
    ├── footer.php
    └── helpers.php
```

## Cara Menjalankan Secara Lokal (XAMPP)

1. Buka **XAMPP Control Panel** lalu nyalakan **Apache** dan **MySQL**.
2. Salin isi folder `tugas_akhir_capstone` ke `C:\xampp\htdocs\talaga-nila` (atau klik ganda `Salin-Ke-XAMPP.bat`).
3. Setup database (pilih salah satu):
   - **Otomatis:** buka `http://localhost/talaga-nila/install.php` lalu klik **Pasang Database Sekarang**.
   - **Manual:** buka `http://localhost/phpmyadmin`, buat database `db_talaga_nila`, lalu impor `database.sql` (`database_infinityfree.sql` untuk shared hosting).
4. Akses `http://localhost/talaga-nila/` di browser (atau jalankan `Jalankan-PHP-Lokal.bat` untuk server PHP lokal `localhost:8080`).
5. Untuk hosting di InfinityFree, salin `config/db_hosting.example.php` menjadi `config/db_hosting.php` dan isi kredensial MySQL hosting Anda.

## Akun Login Dashboard Admin Default

- **Username:** `admin`
- **Password:** `talaganila123`
