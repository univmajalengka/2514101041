# Website Pendaftaran Umroh (PHP + MySQL)

Aplikasi web pendaftaran calon jamaah umroh menggunakan PHP native (`mysqli` prepared statements + transaksi) dan database MySQL relasional.

## Struktur Folder
- `database/pendaftaran_umroh.sql`: skema database `pendaftaran_umroh` berisi 3 tabel berelasi (`paket_umroh`, `jamaah_umroh`, `pembayaran_umroh`) serta 4 baris data contoh paket umroh (`is_contoh = 1`).
- `config/app.php`: konfigurasi identitas biro perjalanan (placeholder terpusat) dan kredensial koneksi MySQL.
- `config/koneksi.php`: helper koneksi `mysqli` dengan penanganan error ramah pengguna.
- `config/helpers.php`: CSRF token, escaping XSS (`e()`), format Rupiah/tanggal, dan validasi input jamaah.
- `index.php`: halaman beranda, kartu keberangkatan terdekat, daftar paket dengan filter dan urutan, alur pendaftaran 4 tahap, serta daftar dokumen persiapan.
- `form-daftar.php` & `proses-pendaftaran.php`: formulir pendaftaran jamaah dengan validasi sisi klien dan server, kunci baris kuota (`SELECT ... FOR UPDATE`), dan penerbitan kode pendaftaran unik.
- `cek-status.php`: pencarian bukti pendaftaran dan riwayat pembayaran berdasarkan kode pendaftaran atau NIK 16 digit, lengkap dengan fitur cetak.
- `daftar-jamaah.php`, `edit-jamaah.php`, `proses-edit.php`, `hapus-jamaah.php`, `export-csv.php`: pengelolaan data jamaah (CRUD, cari/filter, pencatatan pembayaran DP/cicilan/pelunasan, modal detail/konfirmasi hapus, dan ekspor CSV).
- `api/paket.php` & `api/jamaah.php`: endpoint JSON untuk filter paket dinamis dan modal detail jamaah.

## Cara Menjalankan di Lokal (XAMPP atau Laragon)

1. **Salin folder proyek** ke direktori web server Anda:
   - XAMPP: `C:\xampp\htdocs\pendaftaran-umroh`
   - Laragon: `C:\laragon\www\pendaftaran-umroh`
2. **Jalankan layanan Apache dan MySQL** melalui XAMPP Control Panel atau Laragon.
3. **Impor database MySQL**:
   - Via phpMyAdmin: buka `http://localhost/phpmyadmin`, pilih tab **Import**, unggah file `database/pendaftaran_umroh.sql`, lalu klik **Import / Go**.
   - Atau via MySQL CLI:
     ```bash
     mysql -u root < database/pendaftaran_umroh.sql
     ```
4. **Sesuaikan konfigurasi** pada `config/app.php`:
   - Ganti `APP_BRAND_NAME`, `APP_OFFICE_ADDRESS`, `APP_CONTACT_PHONE`, `APP_CONTACT_EMAIL`, dan `APP_SERVICE_HOURS` dengan identitas resmi biro perjalanan Anda.
   - Jika MySQL Anda menggunakan password selain kosong (`""`), perbarui konstanta `DB_PASS` (atau atur variabel lingkungan `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`).
5. **Buka di browser**:
   - `http://localhost/pendaftaran-umroh/`
