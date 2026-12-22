<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * @return ?array{type: string, message: string}
 */
function pullFlash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * @param array<string, mixed> $data
 */
function setFormState(array $data, array $errors): void
{
    $_SESSION['old_input'] = $data;
    $_SESSION['form_errors'] = $errors;
}

/**
 * @return array{old: array<string, mixed>, errors: array<string, string>}
 */
function pullFormState(): array
{
    $old = isset($_SESSION['old_input']) && is_array($_SESSION['old_input']) ? $_SESSION['old_input'] : [];
    $errors = isset($_SESSION['form_errors']) && is_array($_SESSION['form_errors']) ? $_SESSION['form_errors'] : [];
    unset($_SESSION['old_input'], $_SESSION['form_errors']);
    return ['old' => $old, 'errors' => $errors];
}

function formatRupiah(int|float|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function formatTanggalIndo(?string $dateStr): string
{
    if ($dateStr === null || trim($dateStr) === '') {
        return 'Belum diisi';
    }

    $timestamp = strtotime($dateStr);
    if ($timestamp === false) {
        return $dateStr;
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    $hari = (int) date('j', $timestamp);
    $indeksBulan = (int) date('n', $timestamp);
    $tahun = date('Y', $timestamp);

    return $hari . ' ' . ($bulan[$indeksBulan] ?? '') . ' ' . $tahun;
}

/**
 * @param array<string, mixed> $paket
 */
function hitungTotalBiaya(array $paket, string $tipeKamar): int
{
    $dasar = (int) ($paket['harga_quad'] ?? 0);
    if ($tipeKamar === 'Triple') {
        return $dasar + (int) ($paket['tambahan_triple'] ?? 0);
    }
    if ($tipeKamar === 'Double') {
        return $dasar + (int) ($paket['tambahan_double'] ?? 0);
    }
    return $dasar;
}

/**
 * @return array{label: string, variant: string}
 */
function getStatusPendaftaranMeta(string $status): array
{
    return match ($status) {
        'terverifikasi' => ['label' => 'Terverifikasi', 'variant' => 'ok'],
        'lunas' => ['label' => 'Lunas', 'variant' => 'ok'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'variant' => 'err'],
        default => ['label' => 'Menunggu Verifikasi', 'variant' => 'warn'],
    };
}

/**
 * @return array{label: string, variant: string}
 */
function getStatusPaketMeta(string $status, int $sisaKuota): array
{
    if ($status === 'ditutup') {
        return ['label' => 'Ditutup', 'variant' => 'err'];
    }
    if ($status === 'penuh' || $sisaKuota <= 0) {
        return ['label' => 'Kuota Penuh', 'variant' => 'err'];
    }
    if ($sisaKuota <= 5) {
        return ['label' => 'Sisa ' . $sisaKuota . ' Kursi', 'variant' => 'warn'];
    }
    return ['label' => 'Tersedia (' . $sisaKuota . ' Kursi)', 'variant' => 'ok'];
}

function getJenisPembayaranLabel(string $jenis): string
{
    return match ($jenis) {
        'dp' => 'Uang Muka (DP)',
        'cicilan' => 'Cicilan',
        'pelunasan' => 'Pelunasan',
        default => ucfirst($jenis),
    };
}

function getStatusBayarMeta(string $status): array
{
    return match ($status) {
        'diterima' => ['label' => 'Diterima', 'variant' => 'ok'],
        'ditolak' => ['label' => 'Ditolak', 'variant' => 'err'],
        default => ['label' => 'Menunggu', 'variant' => 'warn'],
    };
}

function generateKodePendaftaran(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $suffix = '';
    for ($i = 0; $i < 4; $i++) {
        $suffix .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return 'UMR-' . date('Ymd') . '-' . $suffix;
}

/**
 * Validasi input jamaah untuk proses pendaftaran baru maupun perubahan data.
 *
 * @param array<string, mixed> $input
 * @return array{clean: array<string, mixed>, errors: array<string, string>}
 */
function validateJamaahInput(array $input, bool $requireAgreement = true): array
{
    $errors = [];

    $paketId = (int) ($input['paket_id'] ?? 0);
    $nama = trim((string) ($input['nama_lengkap'] ?? ''));
    $nik = preg_replace('/\s+/', '', (string) ($input['nik'] ?? '')) ?? '';
    $jk = trim((string) ($input['jenis_kelamin'] ?? ''));
    $tempatLahir = trim((string) ($input['tempat_lahir'] ?? ''));
    $tanggalLahir = trim((string) ($input['tanggal_lahir'] ?? ''));
    $alamat = trim((string) ($input['alamat'] ?? ''));
    $noTelp = trim((string) ($input['no_telepon'] ?? ''));
    $email = trim((string) ($input['email'] ?? ''));
    $noPaspor = strtoupper(trim((string) ($input['no_paspor'] ?? '')));
    $masaPaspor = trim((string) ($input['masa_berlaku_paspor'] ?? ''));
    $tipeKamar = trim((string) ($input['tipe_kamar'] ?? 'Quad'));
    $ukuranSeragam = trim((string) ($input['ukuran_seragam'] ?? 'L'));
    $daruratNama = trim((string) ($input['kontak_darurat_nama'] ?? ''));
    $daruratTelp = trim((string) ($input['kontak_darurat_telp'] ?? ''));
    $riwayat = trim((string) ($input['riwayat_kesehatan'] ?? ''));
    $setuju = isset($input['persetujuan']) && (string) $input['persetujuan'] === '1';

    if ($paketId <= 0) {
        $errors['paket_id'] = 'Pilih salah satu paket umroh yang tersedia.';
    }
    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 120) {
        $errors['nama_lengkap'] = 'Nama lengkap wajib diisi antara 3 sampai 120 karakter.';
    }
    if (!preg_match('/^[0-9]{16}$/', $nik)) {
        $errors['nik'] = 'NIK harus terdiri dari tepat 16 digit angka tanpa spasi.';
    }
    if (!in_array($jk, ['Laki-laki', 'Perempuan'], true)) {
        $errors['jenis_kelamin'] = 'Pilih jenis kelamin calon jamaah.';
    }
    if (mb_strlen($tempatLahir) < 2 || mb_strlen($tempatLahir) > 80) {
        $errors['tempat_lahir'] = 'Tempat lahir wajib diisi.';
    }
    if ($tanggalLahir === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLahir)) {
        $errors['tanggal_lahir'] = 'Tanggal lahir wajib diisi dengan format yang valid.';
    } else {
        $birthTs = strtotime($tanggalLahir);
        if ($birthTs === false || $birthTs > time()) {
            $errors['tanggal_lahir'] = 'Tanggal lahir tidak boleh melebihi tanggal hari ini.';
        }
    }
    if (mb_strlen($alamat) < 10 || mb_strlen($alamat) > 255) {
        $errors['alamat'] = 'Alamat domisili minimal 10 karakter agar mudah diverifikasi.';
    }
    if (!preg_match('/^[0-9+\-\s]{9,20}$/', $noTelp)) {
        $errors['no_telepon'] = 'Masukkan nomor telepon atau WhatsApp yang valid (9 sampai 20 karakter).';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format alamat email tidak valid.';
    }
    if ($noPaspor !== '' && !preg_match('/^[A-Z0-9\-]{5,24}$/', $noPaspor)) {
        $errors['no_paspor'] = 'Nomor paspor hanya boleh berisi huruf kapital, angka, atau tanda hubung.';
    }
    if ($masaPaspor !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $masaPaspor)) {
        $errors['masa_berlaku_paspor'] = 'Format tanggal masa berlaku paspor tidak valid.';
    }
    if (!in_array($tipeKamar, ['Quad', 'Triple', 'Double'], true)) {
        $errors['tipe_kamar'] = 'Pilih tipe kamar Quad, Triple, atau Double.';
    }
    if (!in_array($ukuranSeragam, ['S', 'M', 'L', 'XL', 'XXL'], true)) {
        $errors['ukuran_seragam'] = 'Pilih ukuran seragam yang tersedia.';
    }
    if (mb_strlen($daruratNama) < 3 || mb_strlen($daruratNama) > 120) {
        $errors['kontak_darurat_nama'] = 'Nama kontak darurat atau keluarga wajib diisi.';
    }
    if (!preg_match('/^[0-9+\-\s]{9,20}$/', $daruratTelp)) {
        $errors['kontak_darurat_telp'] = 'Nomor telepon kontak darurat wajib diisi dengan format valid.';
    }
    if ($requireAgreement && !$setuju) {
        $errors['persetujuan'] = 'Centang pernyataan kebenaran data sebelum mengirim pendaftaran.';
    }

    return [
        'clean' => [
            'paket_id' => $paketId,
            'nama_lengkap' => $nama,
            'nik' => $nik,
            'jenis_kelamin' => $jk,
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tanggalLahir,
            'alamat' => $alamat,
            'no_telepon' => $noTelp,
            'email' => $email !== '' ? $email : null,
            'no_paspor' => $noPaspor !== '' ? $noPaspor : null,
            'masa_berlaku_paspor' => $masaPaspor !== '' ? $masaPaspor : null,
            'tipe_kamar' => $tipeKamar,
            'ukuran_seragam' => $ukuranSeragam,
            'kontak_darurat_nama' => $daruratNama,
            'kontak_darurat_telp' => $daruratTelp,
            'riwayat_kesehatan' => $riwayat !== '' ? $riwayat : null,
            'persetujuan' => $setuju ? '1' : '',
        ],
        'errors' => $errors,
    ];
}

// Lindungi sel CSV dari injeksi formula spreadsheet saat dibuka di Excel.
function sanitizeCsvCell(?string $value): string
{
    $str = (string) $value;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}
