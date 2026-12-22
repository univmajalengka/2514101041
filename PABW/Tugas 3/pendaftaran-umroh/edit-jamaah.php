<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

$pageTitle = 'Edit Data Jamaah & Pembayaran';
$activeNav = 'kelola';

$jamaahId = (int) ($_GET['id'] ?? 0);
$formState = pullFormState();
$old = $formState['old'];
$errors = $formState['errors'];

$conn = getDbConnection();
$dbError = $conn['error'];
$db = $conn['db'];

$jamaah = null;
$paketList = [];
$pembayaranList = [];
$totalDibayar = 0;

if ($db !== null && $jamaahId > 0) {
    try {
        $stmt = $db->prepare('SELECT * FROM jamaah_umroh WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $jamaahId);
        $stmt->execute();
        $jamaah = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();

        if ($jamaah !== null) {
            $resP = $db->query('SELECT id, kode_paket, nama_paket, tanggal_berangkat, kuota, terisi, status_paket FROM paket_umroh ORDER BY tanggal_berangkat ASC');
            while ($row = $resP->fetch_assoc()) {
                $paketList[] = $row;
            }

            $stmtPay = $db->prepare('SELECT * FROM pembayaran_umroh WHERE jamaah_id = ? ORDER BY tanggal_bayar DESC, id DESC');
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
        $dbError = 'Gagal mengambil data jamaah dari database (kode ' . $e->getCode() . ').';
    }
}

$val = static function (string $key) use ($old, $jamaah): string {
    if (array_key_exists($key, $old)) {
        return (string) $old[$key];
    }
    return (string) ($jamaah[$key] ?? '');
};

require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-bottom:64px;">
  <div class="page-header" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:12px;">
    <div>
      <h1>Edit Data Jamaah &amp; Pembayaran</h1>
      <?php if ($jamaah !== null): ?>
        <p class="page-lead">
          Kode Pendaftaran: <strong class="tabular-nums"><?= e($jamaah['kode_pendaftaran']) ?></strong> | Terdaftar <?= e(formatTanggalIndo($jamaah['created_at'])) ?>
        </p>
      <?php endif; ?>
    </div>
    <div class="state-actions" style="margin-top:0;">
      <?php if ($jamaah !== null): ?>
        <a href="cek-status.php?kode=<?= urlencode($jamaah['kode_pendaftaran']) ?>" class="btn btn-secondary btn-sm">Lihat Bukti Pendaftaran</a>
      <?php endif; ?>
      <a href="daftar-jamaah.php" class="btn btn-secondary btn-sm">Kembali ke Daftar</a>
    </div>
  </div>

  <?php if ($dbError !== null): ?>
    <div class="state-box state-box-err" role="alert">
      <h2>Database belum tersedia</h2>
      <p><?= e($dbError) ?></p>
    </div>
  <?php elseif ($jamaah === null): ?>
    <div class="state-box">
      <h2>Data jamaah tidak ditemukan</h2>
      <p class="muted">ID jamaah yang diminta tidak ditemukan pada database atau sudah dihapus.</p>
      <div class="state-actions">
        <a href="daftar-jamaah.php" class="btn btn-primary btn-sm">Kembali ke Daftar Jamaah</a>
      </div>
    </div>
  <?php else: ?>
    <?php
      $totalBiaya = (int) $jamaah['total_biaya'];
      $sisaTagihan = max(0, $totalBiaya - $totalDibayar);
    ?>
    <div class="form-page-grid">
      <div class="form-surface">
        <?php if ($errors !== []): ?>
          <div class="error-summary" role="alert">
            <h2>Periksa kembali perubahan Anda</h2>
            <ul>
              <?php foreach ($errors as $msg): ?>
                <li><?= e($msg) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form action="proses-edit.php" method="POST">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="action" value="update_jamaah">
          <input type="hidden" name="id" value="<?= (int) $jamaah['id'] ?>">

          <fieldset class="form-fieldset">
            <legend>Status Verifikasi dan Paket</legend>
            <div class="field-grid">
              <div class="field">
                <label for="status_pendaftaran">Status Pendaftaran</label>
                <select id="status_pendaftaran" name="status_pendaftaran">
                  <?php
                    $statusOptions = [
                        'menunggu_verifikasi' => 'Menunggu Verifikasi',
                        'terverifikasi' => 'Terverifikasi',
                        'lunas' => 'Lunas',
                        'dibatalkan' => 'Dibatalkan',
                    ];
                    $curStatus = $val('status_pendaftaran');
                  ?>
                  <?php foreach ($statusOptions as $stVal => $stLabel): ?>
                    <option value="<?= e($stVal) ?>" <?= $curStatus === $stVal ? 'selected' : '' ?>><?= e($stLabel) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="field">
                <label for="tipe_kamar">Tipe Kamar</label>
                <select id="tipe_kamar" name="tipe_kamar">
                  <?php foreach (['Quad', 'Triple', 'Double'] as $km): ?>
                    <option value="<?= e($km) ?>" <?= $val('tipe_kamar') === $km ? 'selected' : '' ?>><?= e($km) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="field field-full">
                <label for="paket_id">Paket Keberangkatan</label>
                <select id="paket_id" name="paket_id">
                  <?php foreach ($paketList as $p): ?>
                    <?php $sisa = max(0, (int) $p['kuota'] - (int) $p['terisi']); ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int) $val('paket_id') === (int) $p['id'] ? 'selected' : '' ?>>
                      <?= e($p['nama_paket']) ?> | <?= e(formatTanggalIndo($p['tanggal_berangkat'])) ?> (Sisa <?= $sisa ?> kursi)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="field field-full">
                <label for="catatan_admin">Catatan Petugas (Ditampilkan di Cek Status)</label>
                <textarea id="catatan_admin" name="catatan_admin" placeholder="Contoh: Paspor sudah diterima, menunggu jadwal manasik"><?= e($val('catatan_admin')) ?></textarea>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-fieldset">
            <legend>Identitas dan Dokumen Jamaah</legend>
            <div class="field-grid">
              <div class="field field-full">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= e($val('nama_lengkap')) ?>" required>
              </div>

              <div class="field">
                <label for="nik">NIK (16 Digit)</label>
                <input type="text" id="nik" name="nik" maxlength="16" inputmode="numeric" value="<?= e($val('nik')) ?>" required>
              </div>

              <div class="field">
                <label for="jenis_kelamin">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin">
                  <option value="Laki-laki" <?= $val('jenis_kelamin') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                  <option value="Perempuan" <?= $val('jenis_kelamin') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                </select>
              </div>

              <div class="field">
                <label for="tempat_lahir">Tempat Lahir</label>
                <input type="text" id="tempat_lahir" name="tempat_lahir" value="<?= e($val('tempat_lahir')) ?>" required>
              </div>

              <div class="field">
                <label for="tanggal_lahir">Tanggal Lahir</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= e($val('tanggal_lahir')) ?>" required>
              </div>

              <div class="field field-full">
                <label for="alamat">Alamat Domisili</label>
                <textarea id="alamat" name="alamat" required><?= e($val('alamat')) ?></textarea>
              </div>

              <div class="field">
                <label for="no_telepon">Nomor WhatsApp / Telepon</label>
                <input type="tel" id="no_telepon" name="no_telepon" value="<?= e($val('no_telepon')) ?>" required>
              </div>

              <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($val('email')) ?>">
              </div>

              <div class="field">
                <label for="no_paspor">Nomor Paspor</label>
                <input type="text" id="no_paspor" name="no_paspor" value="<?= e($val('no_paspor')) ?>">
              </div>

              <div class="field">
                <label for="masa_berlaku_paspor">Masa Berlaku Paspor</label>
                <input type="date" id="masa_berlaku_paspor" name="masa_berlaku_paspor" value="<?= e($val('masa_berlaku_paspor')) ?>">
              </div>

              <div class="field">
                <label for="ukuran_seragam">Ukuran Seragam</label>
                <select id="ukuran_seragam" name="ukuran_seragam">
                  <?php foreach (['S', 'M', 'L', 'XL', 'XXL'] as $uk): ?>
                    <option value="<?= e($uk) ?>" <?= $val('ukuran_seragam') === $uk ? 'selected' : '' ?>><?= e($uk) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="field">
                <label for="kontak_darurat_nama">Kontak Darurat</label>
                <input type="text" id="kontak_darurat_nama" name="kontak_darurat_nama" value="<?= e($val('kontak_darurat_nama')) ?>" required>
              </div>

              <div class="field">
                <label for="kontak_darurat_telp">Telepon Darurat</label>
                <input type="tel" id="kontak_darurat_telp" name="kontak_darurat_telp" value="<?= e($val('kontak_darurat_telp')) ?>" required>
              </div>

              <div class="field field-full">
                <label for="riwayat_kesehatan">Riwayat Kesehatan</label>
                <textarea id="riwayat_kesehatan" name="riwayat_kesehatan"><?= e($val('riwayat_kesehatan')) ?></textarea>
              </div>
            </div>
          </fieldset>

          <button type="submit" class="btn btn-primary">Simpan Perubahan Data</button>
        </form>
      </div>

      <aside id="pembayaran" class="summary-sidebar" aria-label="Pencatatan pembayaran jamaah">
        <p class="arch-kicker">Keuangan &amp; Pembayaran</p>
        <h2 style="font-size:1.25rem;">Ringkasan Tagihan</h2>

        <dl class="key-facts">
          <div class="key-fact">
            <dt>Total Biaya Paket</dt>
            <dd class="tabular-nums"><?= e(formatRupiah($totalBiaya)) ?></dd>
          </div>
          <div class="key-fact">
            <dt>Pembayaran Diterima</dt>
            <dd class="tabular-nums"><?= e(formatRupiah($totalDibayar)) ?></dd>
          </div>
          <div class="key-fact">
            <dt>Sisa Tagihan</dt>
            <dd class="price-figure tabular-nums" style="font-size:1.3rem;"><?= e(formatRupiah($sisaTagihan)) ?></dd>
          </div>
        </dl>

        <h3 style="margin-top:18px;">Catat Pembayaran Baru</h3>
        <form action="proses-edit.php" method="POST" style="display:flex;flex-direction:column;gap:12px;">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="action" value="tambah_pembayaran">
          <input type="hidden" name="id" value="<?= (int) $jamaah['id'] ?>">

          <div class="field">
            <label for="tanggal_bayar">Tanggal Pembayaran</label>
            <input type="date" id="tanggal_bayar" name="tanggal_bayar" value="<?= e(date('Y-m-d')) ?>" required>
          </div>

          <div class="field">
            <label for="jumlah_bayar">Nominal (Rp)</label>
            <input type="number" id="jumlah_bayar" name="jumlah_bayar" min="10000" step="1000" placeholder="Contoh: 5000000" required>
          </div>

          <div class="field">
            <label for="jenis_pembayaran">Jenis Pembayaran</label>
            <select id="jenis_pembayaran" name="jenis_pembayaran">
              <option value="dp">Uang Muka (DP)</option>
              <option value="cicilan">Cicilan</option>
              <option value="pelunasan">Pelunasan</option>
            </select>
          </div>

          <div class="field">
            <label for="metode_pembayaran">Metode Pembayaran</label>
            <input type="text" id="metode_pembayaran" name="metode_pembayaran" value="Transfer Bank" required>
          </div>

          <div class="field">
            <label for="status_verifikasi">Status Verifikasi</label>
            <select id="status_verifikasi" name="status_verifikasi">
              <option value="diterima">Diterima</option>
              <option value="menunggu">Menunggu</option>
              <option value="ditolak">Ditolak</option>
            </select>
          </div>

          <div class="field">
            <label for="keterangan">Keterangan (Opsional)</label>
            <input type="text" id="keterangan" name="keterangan" placeholder="Nomor bukti transfer atau catatan">
          </div>

          <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
        </form>

        <h3 style="margin-top:24px;">Riwayat Pembayaran</h3>
        <?php if ($pembayaranList === []): ?>
          <p class="muted">Belum ada catatan pembayaran. Gunakan formulir di atas untuk mencatat DP, cicilan, atau pelunasan.</p>
        <?php else: ?>
          <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($pembayaranList as $pay): ?>
              <?php $payMeta = getStatusBayarMeta((string) $pay['status_verifikasi']); ?>
              <li style="padding-bottom:12px;border-bottom:1px solid var(--border-subtle);">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                  <strong><?= e(getJenisPembayaranLabel((string) $pay['jenis_pembayaran'])) ?></strong>
                  <span class="badge badge-<?= e($payMeta['variant']) ?>"><?= e($payMeta['label']) ?></span>
                </div>
                <div class="tabular-nums" style="font-weight:700;margin-top:2px;"><?= e(formatRupiah($pay['jumlah_bayar'])) ?></div>
                <div class="muted" style="font-size:0.84rem;"><?= e(formatTanggalIndo($pay['tanggal_bayar'])) ?> | <?= e($pay['metode_pembayaran']) ?></div>
                <?php if (!empty($pay['keterangan'])): ?>
                  <div class="muted" style="font-size:0.84rem;"><?= e($pay['keterangan']) ?></div>
                <?php endif; ?>
                <form action="proses-edit.php" method="POST" style="margin-top:8px;">
                  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                  <input type="hidden" name="action" value="hapus_pembayaran">
                  <input type="hidden" name="id" value="<?= (int) $jamaah['id'] ?>">
                  <input type="hidden" name="pembayaran_id" value="<?= (int) $pay['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus Catatan Ini</button>
                </form>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </aside>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
