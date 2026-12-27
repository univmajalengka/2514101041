<?php
/**
 * Halaman Cek Status Reservasi & E-Ticket Digital
 * Menampilkan rincian tiket wisata berdasarkan kode booking dari MySQL XAMPP.
 *
 * @package TalagaNilaMajalengka
 * @author  Raihan Alfattah
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo         = getDB();
$dbConnected = $pdo instanceof PDO;
$kodeCari    = strtoupper(trim((string) ($_GET['kode'] ?? '')));
$booking     = null;
$notFound    = false;

if ($kodeCari !== '') {
    if ($dbConnected) {
        $stmt = $pdo->prepare(
            'SELECT p.*, pk.nama_paket, pk.satuan, pk.durasi, pk.kategori, pk.fasilitas
             FROM pemesanan p
             INNER JOIN paket_wisata pk ON pk.id = p.paket_id
             WHERE p.kode_booking = :kode
             LIMIT 1'
        );
        $stmt->execute([':kode' => $kodeCari]);
        $booking = $stmt->fetch() ?: null;
        $notFound = ($booking === null);
    } else {
        // Sampel preview jika MySQL belum aktif
        if ($kodeCari === 'TGN-20261228-A1B2') {
            $booking = [
                'kode_booking'      => 'TGN-20261228-A1B2',
                'nama_pemesan'      => 'Nabila Putri Rahayu',
                'email'             => 'nabila.putri@email.com',
                'no_hp'             => '081234567890',
                'nama_paket'        => 'Paket Santai & Pelampung',
                'kategori'          => 'reguler',
                'durasi'            => 'Seharian Penuh',
                'satuan'            => '/ orang',
                'tanggal_kunjungan' => '2026-12-28',
                'jumlah_unit'       => 3,
                'harga_satuan'      => 35000,
                'total_harga'       => 105000,
                'metode_bayar'      => 'qris',
                'catatan'           => 'Minta pelampung ukuran dewasa semua ya.',
                'status'            => 'dikonfirmasi',
                'fasilitas'         => 'Tiket masuk kawasan wisata|Sewa pelampung keselamatan standar|Akses loker barang & kamar bilas|1x Kelapa muda segar / es teh manis',
                'created_at'        => '2026-12-27 10:15:00',
            ];
        } else {
            $notFound = true;
        }
    }
}

$flash      = getFlash();
$pageTitle  = 'Cek Booking & E-Ticket | Talaga Nila Majalengka';
$activePage = 'booking';
$isSolidNav = true;

require __DIR__ . '/includes/header.php';
?>

<main class="subpage-main" id="top">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> mb-24">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="subpage-head">
            <span class="eyebrow">E-TICKET DIGITAL</span>
            <h1>Cek Status <span>Reservasi Tiket</span></h1>
            <p>
                Masukkan kode booking yang Anda terima setelah melakukan pemesanan untuk
                melihat status konfirmasi dan mencetak E-Ticket resmi Talaga Nila.
            </p>
        </div>

        <!-- Form Pencarian Kode Booking -->
        <form action="cek_booking.php" method="get" class="lookup-form-card">
            <div class="lookup-input-row">
                <input
                    type="text"
                    name="kode"
                    value="<?= e($kodeCari) ?>"
                    placeholder="Masukkan kode booking (contoh: TGN-20261228-A1B2)"
                    required
                    aria-label="Kode Booking"
                >
                <button type="submit" class="btn btn-primary">Cari E-Ticket</button>
            </div>
            <div class="lookup-samples">
                <span>Contoh kode booking sampel:</span>
                <a href="cek_booking.php?kode=TGN-20261228-A1B2">TGN-20261228-A1B2</a>
                <a href="cek_booking.php?kode=TGN-20261229-C3D4">TGN-20261229-C3D4</a>
                <a href="cek_booking.php?kode=TGN-20261230-E5F6">TGN-20261230-E5F6</a>
            </div>
        </form>

        <?php if ($notFound): ?>
            <div class="empty-state-card">
                <h3>Kode Booking Tidak Ditemukan</h3>
                <p>
                    Reservasi dengan kode <strong><?= e($kodeCari) ?></strong> tidak ditemukan
                    di database. Pastikan penulisan kode sudah sesuai atau buat reservasi baru.
                </p>
                <a href="index.php#paket" class="btn btn-primary">Lihat Paket &amp; Pesan Tiket</a>
            </div>
        <?php elseif ($booking): ?>
            <!-- Kartu E-Ticket Digital (Siap Cetak) -->
            <article class="eticket-card" id="eticketPrintable">
                <div class="eticket-banner">
                    <div>
                        <span class="eyebrow eyebrow-light">OFFICIAL E-TICKET · TELAGA BIRU NILA</span>
                        <h2><?= e($booking['nama_paket']) ?></h2>
                        <p class="eticket-loc">Desa Lengkong Kulon, Sindangwangi, Kab. Majalengka</p>
                    </div>
                    <div class="eticket-code-box">
                        <span>KODE BOOKING</span>
                        <strong><?= e($booking['kode_booking']) ?></strong>
                        <span class="status-badge <?= statusBadgeClass($booking['status']) ?>">
                            <?= e(ucfirst($booking['status'])) ?>
                        </span>
                    </div>
                </div>

                <div class="eticket-body">
                    <div class="eticket-grid">
                        <div class="eticket-field">
                            <span>Nama Pemesan</span>
                            <strong><?= e($booking['nama_pemesan']) ?></strong>
                        </div>
                        <div class="eticket-field">
                            <span>Tanggal Kunjungan</span>
                            <strong><?= formatTanggalIndo($booking['tanggal_kunjungan']) ?></strong>
                        </div>
                        <div class="eticket-field">
                            <span>No. WhatsApp / HP</span>
                            <strong><?= e($booking['no_hp']) ?></strong>
                        </div>
                        <div class="eticket-field">
                            <span>Email</span>
                            <strong><?= e($booking['email']) ?></strong>
                        </div>
                        <div class="eticket-field">
                            <span>Jumlah Unit / Peserta</span>
                            <strong><?= (int) $booking['jumlah_unit'] ?> &times; (<?= formatRupiah((int) $booking['harga_satuan']) ?> <?= e($booking['satuan']) ?>)</strong>
                        </div>
                        <div class="eticket-field">
                            <span>Metode Pembayaran</span>
                            <strong><?= e(metodeBayarLabel($booking['metode_bayar'])) ?></strong>
                        </div>
                    </div>

                    <?php if (!empty($booking['fasilitas'])): ?>
                        <div class="eticket-includes">
                            <h4>Fasilitas Termasuk dalam Paket:</h4>
                            <ul>
                                <?php foreach (parseFasilitas((string) $booking['fasilitas']) as $f): ?>
                                    <li>✓ <?= e($f) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($booking['catatan'])): ?>
                        <div class="eticket-note">
                            <strong>Catatan Pemesan:</strong> <?= e($booking['catatan']) ?>
                        </div>
                    <?php endif; ?>

                    <div class="eticket-footer">
                        <div>
                            <span class="eticket-total-label">Total Pembayaran</span>
                            <strong class="eticket-total-value"><?= formatRupiah((int) $booking['total_harga']) ?></strong>
                        </div>
                        <div class="eticket-actions no-print">
                            <button type="button" class="btn btn-primary" onclick="window.print()">
                                Cetak / Simpan PDF
                            </button>
                            <a href="index.php#paket" class="btn btn-outline-dark">Pesan Paket Lain</a>
                        </div>
                    </div>
                </div>
            </article>
        <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
