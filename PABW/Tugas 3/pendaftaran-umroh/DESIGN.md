# DESIGN.md

## Design Read
Reading this as: portal informasi paket dan pendaftaran ibadah umroh untuk calon jamaah dan petugas biro perjalanan, dengan bahasa visual hangat dan terpercaya (krem pasir, hijau zamrud, aksen emas hangat), dial ENERGY 2 / RHYTHM 2 / MOTION 1.

## Dials
- Dial: ENERGY 2 / RHYTHM 2 / MOTION 1
- ENERGY 2: tenang, berwibawa, dan mudah dibaca oleh calon jamaah lintas usia tanpa tampilan kaku atau berlebihan.
- RHYTHM 2: struktur konsisten antarhalaman dengan variasi komposisi antarseksi (hero asimetris, kartu unggulan horizontal + daftar 2 kolom, alur bernomor horizontal/vertikal, daftar syarat 2 kolom).
- MOTION 1: transisi hover, focus, active, dan dialog saja; tanpa animasi mengambang atau loop tanpa henti.

## Visual Identity & Palette
- Core 1 (Permukaan Krem Pasir): Light `#FAF7F0` (canvas), `#FFFFFF` (surface), `#F1ECE1` (band); Dark `#0E1714` (canvas), `#16231F` (surface), `#1C2C27` (band).
- Core 2 (Hijau Zamrud Primer): Light `#14533C` (hover `#0E3D2C`); Dark `#4CC396` (hover `#65D4AA`, link `#5ED1A5`).
- Accent (Emas Hangat): Light `#7E5610`, Dark `#E4B85F`. Digunakan hemat pada garis lengkung mihrab identitas, penanda keberangkatan terdekat, dan indikator fokus sekunder.
- Neutrals: Light text `#1A2420`, secondary `#4B5852`, border `#6D675B`; Dark text `#F3EFE6`, secondary `#B5C2BC`, border `#6F857D`.
- Semantic status (selalu berpasangan dengan label teks dan ikon): Terverifikasi/Lunas, Menunggu Verifikasi, Dibatalkan/Penuh.

## Typography
- Display / Heading: `Lora`, Georgia, serif. Memberi nuansa hangat dan rapi untuk portal ibadah tanpa huruf dekoratif yang sulit dibaca.
- Body / Form / Angka: `Plus Jakarta Sans`, Segoe UI, system-ui, sans-serif dengan `font-variant-numeric: tabular-nums` agar nominal Rupiah, NIK, dan kode pendaftaran sejajar rapi.
- Skala fluid menggunakan `clamp()` sehingga judul dan isi menyesuaikan layar ponsel, tablet, dan desktop.

## Identity Motif & Elevation
- Motif identitas: garis ganda tipis aksen emas hangat dengan sudut lengkung halus terinspirasi proporsi mihrab pada bingkai tanda merek `[LOGO]`, kartu keberangkatan terdekat, dan slip bukti pendaftaran.
- Radius terukur: `4px` (badge status), `6px` (input dan kontrol sekunder), `10px` (tombol utama dan panel).
- Elevasi: permukaan utama rata dengan batas tipis tegas; bayangan hanya pada modal `<dialog>` dan panel pop-up agar hierarki tetap datar dan tenang.

## Honesty & Placeholders (R-23, R-38)
- Nama biro, logo, alamat, dan kontak memakai placeholder terpusat di `config/app.php` (`[NAMA TRAVEL UMROH]`, `[ALAMAT KANTOR]`, `[NOMOR TELEPON RESMI]`, `[EMAIL RESMI]`).
- Data paket awal pada file SQL ditandai `is_contoh = 1` dan ditampilkan bersama penanda `Data Contoh` agar tidak menyamar sebagai penawaran komersial sungguhan.
- Tidak menampilkan statistik fiktif, testimoni fiktif, atau klaim izin tanpa data nyata.
