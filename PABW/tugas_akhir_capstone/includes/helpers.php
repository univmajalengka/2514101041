<?php
/**
 * Kumpulan Fungsi Helper & Keamanan Aplikasi
 *
 * @package TalagaNilaMajalengka
 * @author  Raihan Alfattah
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

/**
 * Sanitasi output HTML untuk mencegah serangan XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format angka nominal menjadi mata uang Rupiah (Rp).
 */
function formatRupiah(int|float $nominal): string
{
    return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
}

/**
 * Format tanggal YYYY-MM-DD menjadi format Indonesia (mis. 27 Desember 2026).
 */
function formatTanggalIndo(?string $dateString): string
{
    if (!$dateString) {
        return '-';
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    $timestamp = strtotime($dateString);
    if ($timestamp === false) {
        return e($dateString);
    }

    $hari = date('d', $timestamp);
    $idxBulan = (int) date('n', $timestamp);
    $tahun = date('Y', $timestamp);

    return sprintf('%s %s %s', $hari, $bulan[$idxBulan] ?? '', $tahun);
}

/**
 * Menghasilkan atau mengambil token CSRF dalam sesi pengguna.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Validasi token CSRF yang dikirim dari form POST.
 */
function verifyCsrf(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Menyimpan pesan notifikasi (flash message) satu kali tampil.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil lalu menghapus flash message dari sesi.
 */
function getFlash(): ?array
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }

    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return $flash;
}

/**
 * Membuat kode booking unik dengan format TGN-YYYYMMDD-XXXX.
 */
function generateBookingCode(): string
{
    $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    return 'TGN-' . date('Ymd') . '-' . $random;
}

/**
 * Membuat slug URL-friendly dari nama paket.
 */
function createSlug(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') ?: 'paket-' . time();
}

/**
 * Memecah string fasilitas berpemisah "|" menjadi array rapi.
 */
function parseFasilitas(string $fasilitas): array
{
    $items = array_filter(array_map('trim', explode('|', $fasilitas)));
    return array_values($items);
}

/**
 * Label bahasa Indonesia untuk kategori paket & layanan.
 */
function kategoriLabel(string $kategori): string
{
    return match ($kategori) {
        'reguler'     => 'Reguler',
        'keluarga'    => 'Keluarga',
        'rombongan'   => 'Rombongan',
        'camping'     => 'Camping',
        'parkir'      => 'Parkir',
        'wahana'      => 'Wahana',
        'sewa'        => 'Sewa Fasilitas',
        'dokumentasi' => 'Dokumentasi',
        'air-jernih'  => 'Air Jernih',
        'aktivitas'   => 'Aktivitas',
        'panorama'    => 'Panorama',
        default       => ucfirst($kategori),
    };
}

/**
 * Label bahasa Indonesia untuk metode pembayaran.
 */
function metodeBayarLabel(string $metode): string
{
    return match ($metode) {
        'qris'            => 'QRIS (Scan Instan)',
        'transfer_bank'   => 'Transfer Bank (BRI / BCA)',
        'bayar_di_lokasi' => 'Bayar di Loket Wisata',
        default           => ucfirst($metode),
    };
}

/**
 * Mengembalikan kelas CSS badge sesuai status booking.
 */
function statusBadgeClass(string $status): string
{
    return match ($status) {
        'dikonfirmasi' => 'badge-confirmed',
        'selesai'      => 'badge-completed',
        'dibatalkan'   => 'badge-cancelled',
        default        => 'badge-pending',
    };
}

/**
 * Render ikon bintang SVG untuk rating pengunjung (1 - 5).
 */
function renderStars(int $rating): string
{
    $rating = max(1, min(5, $rating));
    $html = '<span class="star-rating" aria-label="Rating ' . $rating . ' dari 5 bintang">';

    for ($i = 1; $i <= 5; $i++) {
        $filled = $i <= $rating ? 'star-filled' : 'star-empty';
        $html .= '<svg class="star-icon ' . $filled . '" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">'
            . '<path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.967a1 1 0 00.95.69h4.173c.969 0 1.371 1.24.588 1.81l-3.376 2.453a1 1 0 00-.364 1.118l1.286 3.967c.3.921-.755 1.688-1.54 1.118l-3.376-2.453a1 1 0 00-1.175 0l-3.376 2.453c-.784.57-1.838-.197-1.539-1.118l1.285-3.967a1 1 0 00-.364-1.118L2.05 9.394c-.783-.57-.38-1.81.588-1.81h4.173a1 1 0 00.95-.69l1.288-3.967z"/>'
            . '</svg>';
    }

    $html .= '</span>';
    return $html;
}
