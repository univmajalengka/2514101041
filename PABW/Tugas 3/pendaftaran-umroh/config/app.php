<?php
declare(strict_types=1);

// Ubah placeholder di bawah dengan identitas resmi biro perjalanan umroh Anda.
const APP_BRAND_NAME = '[NAMA TRAVEL UMROH]';
const APP_LOGO_MARKER = '[LOGO]';
const APP_TAGLINE = 'Portal pendaftaran calon jamaah dan pengecekan status keberangkatan umroh.';
const APP_OFFICE_ADDRESS = '[ALAMAT KANTOR BIRO TRAVEL]';
const APP_CONTACT_PHONE = '[NOMOR TELEPON / WHATSAPP RESMI]';
const APP_CONTACT_EMAIL = '[EMAIL RESMI BIRO]';
const APP_SERVICE_HOURS = '[JAM LAYANAN, MISAL: SENIN - SABTU 08.00 - 17.00 WIB]';

// Konfigurasi koneksi MySQL. Default mengikuti XAMPP/Laragon lokal dan bisa ditimpa via env.
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int) (getenv('DB_PORT') ?: 3306));
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'pendaftaran_umroh');
