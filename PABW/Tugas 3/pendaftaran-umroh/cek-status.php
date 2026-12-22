<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

$pageTitle = 'Cek Status Pendaftaran';
$activeNav = 'status';

$kodeInput = trim((string) ($_GET['kode'] ?? ''));
$isBaru = ((string) ($_GET['baru'] ?? '')) === '1';

$conn = getDbConnection();
$dbError = $conn['error'];
$db = $conn['db'];

$jamaah = null;
$pembayaranList = [];
$totalDibayar = 0;

if ($db !== null && $kodeInput !== '') {
    try {
        $stmt = $db->prepare(
            'SELECT j.*, p.kode_paket, p.nama_paket, p.durasi_hari, p.tanggal_berangkat,
                    p.kota_keberangkatan, p.maskapai, p.hotel_makkah, p.hotel_madinah
             FROM jamaah_umroh j
             INNER JOIN paket_umroh p ON p.id = j.paket_id
             WHERE j.kode_pendaftaran = ? OR j.nik = ?
             ORDER BY j.created_at DESC
             LIMIT 1'
        );
        $stmt->bind_param('ss', $kodeInput, $kodeInput);
        $stmt->execute();
        $jamaah = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();

        if ($jamaah !== null) {
            $jamaahId = (int) $jamaah['id'];
            $stmtPay = $db->prepare(
                'SELECT tanggal_bayar, jumlah_bayar, jenis_pembayaran, metode_pembayaran, status_verifikasi, keterangan
                 FROM pembayaran_umroh
                 WHERE jamaah_id = ?
                 ORDER BY tanggal_bayar DESC, id DESC'
            );
            $stmtPay->bind_param('i', $jamaahId);
            $stmtPay->execute();
            $resPay = $stmtPay->get_result();
            while ($row = $resPay->fetch_assoc()) {
                if ($row['status_verifikasi'] === 'diterima') {
                    $totalDibayar += (int) $row['jumlah_bayar'];
                }
                $pembayaranList[] = $row;
            }
            $stmtPay->close();
        }
    } catch (mysqli_sql_exception $e) {
        $dbError = 'Gagal mencari data pendaftaran (kode ' . $e->getCode() . ').';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-bottom:48px;">
  <div class="page-header no-print">
    <h1>Cek Status dan Bukti Pendaftaran</h1>
    <p class="page-lead">
      Masukkan kode pendaftaran (contoh format: <code>UMR-YYYYMMDD-XXXX</code>) atau 16 digit NIK untuk melihat status verifikasi dan rincian pembayaran.
    </p>
  </div>

  <form method="GET" action="cek-status.php" class="filter-bar-search no-print">
    <div class="filter-group">
      <label for="kode-cari">Kode Pendaftaran atau NIK (16 Digit)</label>
      <input
        type="search"
        id="kode-cari"
        name="kode"
        value="<?= e($kodeInput) ?>"
        placeholder="Masukkan kode pendaftaran atau NIK Anda"
        required
      >
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn btn-primary">Cari Data Pendaftaran</button>
      <?php if ($kodeInput !== ''): ?>
        <a href="cek-status.php" class="btn btn-secondary">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if ($dbError !== null): ?>
    <div class="state-box state-box-err" role="alert">
      <h2>Pencarian tidak dapat diproses</h2>
      <p><?= e($dbError) ?></p>
    </div>
  <?php elseif ($kodeInput === ''): ?>
    <div class="state-box">
      <h2>Belum ada kode yang dicari</h2>
      <p class="muted">
        Masukkan kode pendaftaran yang Anda terima setelah mendaftar, atau gunakan NIK 16 digit yang didaftarkan.
      </p>
      <div class="state-actions">
        <a href="form-daftar.php" class="btn btn-primary btn-sm">Belum Mendaftar? Isi Formulir</a>
      </div>
    </div>
  <?php elseif ($jamaah === null): ?>
    <div class="state-box">
      <h2>Data pendaftaran tidak ditemukan</h2>
      <p class="muted">
        Tidak ditemukan catatan untuk kode atau NIK <strong><?= e($kodeInput) ?></strong>. Periksa kembali penulisan huruf kapital dan angka, atau hubungi petugas biro perjalanan.
      </p>
      <div class="state-actions">
        <a href="cek-status.php" class="btn btn-secondary btn-sm">Cari Ulang</a>
        <a href="form-daftar.php" class="btn btn-primary btn-sm">Daftar Umroh Baru</a>
      </div>
    </div>
  <?php else: ?>
    <?php
      $statusMeta = getStatusPendaftaranMeta((string) $jamaah['status_pendaftaran']);
      $totalBiaya = (int) $jamaah['total_biaya'];
      $sisaTagihan = max(0, $totalBiaya - $totalDibayar);
    ?>
    <?php if ($isBaru): ?>
      <div class="alert alert-ok no-print" role="status" style="margin-bottom:20px;">
        <span class="alert-label">Bukti Pendaftaran Siap:</span>
        <span>Simpan kode <strong><?= e($jamaah['kode_pendaftaran']) ?></strong> atau cetak halaman ini sebagai arsip pendaftaran Anda.</span>
      </div>
    <?php endif; ?>

    <section class="slip-card" aria-label="Bukti pendaftaran calon jamaah">
      <div class="slip-header">
        <div>
          <p class="arch-kicker">Bukti Pendaftaran Jamaah | <?= e(APP_BRAND_NAME) ?></p>
          <p class="slip-code tabular-nums" style="margin-bottom:4px;"><?= e($jamaah['kode_pendaftaran']) ?></p>
          <p class="muted" style="margin:0;font-size:0.88rem;">Terdaftar pada <?= e(formatTanggalIndo($jamaah['created_at'])) ?></p>
        </div>
        <div class="package-badges">
          <span class="badge badge-<?= e($statusMeta['variant']) ?>"><?= e($statusMeta['label']) ?></span>
        </div>
      </div>

      <h2 style="font-size:1.18rem;">Data Calon Jamaah</h2>
      <dl class="detail-grid">
        <div>
          <dt>Nama Lengkap</dt>
          <dd><?= e($jamaah['nama_lengkap']) ?></dd>
        </div>
        <div>
          <dt>NIK</dt>
          <dd class="tabular-nums"><?= e($jamaah['nik']) ?></dd>
        </div>
        <div>
          <dt>Jenis Kelamin</dt>
          <dd><?= e($jamaah['jenis_kelamin']) ?></dd>
        </div>
        <div>
          <dt>Tempat, Tanggal Lahir</dt>
          <dd><?= e($jamaah['tempat_lahir']) ?>, <?= e(formatTanggalIndo($jamaah['tanggal_lahir'])) ?></dd>
        </div>
        <div>
          <dt>Telepon / WhatsApp</dt>
          <dd class="tabular-nums"><?= e($jamaah['no_telepon']) ?></dd>
        </div>
        <div>
          <dt>Nomor Paspor</dt>
          <dd class="tabular-nums"><?= e($jamaah['no_paspor'] ?: 'Belum diisi') ?></dd>
        </div>
        <div>
          <dt>Alamat Domisili</dt>
          <dd><?= e($jamaah['alamat']) ?></dd>
        </div>
        <div>
          <dt>Kontak Darurat</dt>
          <dd><?= e($jamaah['kontak_darurat_nama']) ?> (<?= e($jamaah['kontak_darurat_telp']) ?>)</dd>
        </div>
      </dl>

      <h2 style="font-size:1.18rem;">Rincian Paket dan Biaya</h2>
      <dl class="detail-grid">
        <div>
          <dt>Paket Dipilih</dt>
          <dd><?= e($jamaah['nama_paket']) ?> (<?= e($jamaah['kode_paket']) ?>)</dd>
        </div>
        <div>
          <dt>Jadwal Keberangkatan</dt>
          <dd><?= e(formatTanggalIndo($jamaah['tanggal_berangkat'])) ?> | <?= (int) $jamaah['durasi_hari'] ?> Hari dari <?= e($jamaah['kota_keberangkatan']) ?></dd>
        </div>
        <div>
          <dt>Tipe Kamar &amp; Seragam</dt>
          <dd><?= e($jamaah['tipe_kamar']) ?> | Ukuran <?= e($jamaah['ukuran_seragam']) ?></dd>
        </div>
        <div>
          <dt>Total Biaya Paket</dt>
          <dd class="tabular-nums"><?= e(formatRupiah($totalBiaya)) ?></dd>
        </div>
        <div>
          <dt>Total Pembayaran Diterima</dt>
          <dd class="tabular-nums"><?= e(formatRupiah($totalDibayar)) ?></dd>
        </div>
        <div>
          <dt>Sisa Tagihan</dt>
          <dd class="price-figure tabular-nums" style="font-size:1.25rem;"><?= e(formatRupiah($sisaTagihan)) ?></dd>
        </div>
      </dl>

      <?php if (!empty($jamaah['catatan_admin'])): ?>
        <div class="alert alert-warn" style="margin-bottom:20px;">
          <span class="alert-label">Catatan Petugas:</span>
          <span><?= e($jamaah['catatan_admin']) ?></span>
        </div>
      <?php endif; ?>

      <h2 style="font-size:1.18rem;">Riwayat Pembayaran</h2>
      <?php if ($pembayaranList === []): ?>
        <p class="muted">Belum ada catatan pembayaran yang masuk untuk pendaftaran ini.</p>
      <?php else: ?>
        <table class="data-table" style="margin-bottom:18px;">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Jenis</th>
              <th>Metode</th>
              <th>Nominal</th>
              <th>Status</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pembayaranList as $pay): ?>
              <?php $payMeta = getStatusBayarMeta((string) $pay['status_verifikasi']); ?>
              <tr>
                <td data-label="Tanggal"><?= e(formatTanggalIndo($pay['tanggal_bayar'])) ?></td>
                <td data-label="Jenis"><?= e(getJenisPembayaranLabel((string) $pay['jenis_pembayaran'])) ?></td>
                <td data-label="Metode"><?= e($pay['metode_pembayaran']) ?></td>
                <td data-label="Nominal" class="tabular-nums"><?= e(formatRupiah($pay['jumlah_bayar'])) ?></td>
                <td data-label="Status"><span class="badge badge-<?= e($payMeta['variant']) ?>"><?= e($payMeta['label']) ?></span></td>
                <td data-label="Keterangan"><?= e($pay['keterangan'] ?: '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <div class="state-actions no-print">
        <button type="button" id="btn-print-slip" class="btn btn-primary">Cetak Bukti Pendaftaran</button>
        <a href="edit-jamaah.php?id=<?= (int) $jamaah['id'] ?>" class="btn btn-secondary">Kelola Data &amp; Pembayaran</a>
        <a href="index.php" class="btn btn-secondary">Kembali ke Beranda</a>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
