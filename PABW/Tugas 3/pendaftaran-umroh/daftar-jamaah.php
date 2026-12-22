<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

$pageTitle = 'Kelola Data Jamaah';
$activeNav = 'kelola';

$q = trim((string) ($_GET['q'] ?? ''));
$paketId = (int) ($_GET['paket_id'] ?? 0);
$status = trim((string) ($_GET['status'] ?? ''));
$hasFilter = ($q !== '' || $paketId > 0 || $status !== '');

$conn = getDbConnection();
$dbError = $conn['error'];
$db = $conn['db'];

$paketOptions = [];
$jamaahList = [];
$counts = [
    'total' => 0,
    'menunggu_verifikasi' => 0,
    'terverifikasi' => 0,
    'lunas' => 0,
];

if ($db !== null) {
    try {
        $resP = $db->query('SELECT id, kode_paket, nama_paket FROM paket_umroh ORDER BY tanggal_berangkat ASC');
        while ($row = $resP->fetch_assoc()) {
            $paketOptions[] = $row;
        }

        $resCounts = $db->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status_pendaftaran = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS menunggu_verifikasi,
                SUM(CASE WHEN status_pendaftaran = 'terverifikasi' THEN 1 ELSE 0 END) AS terverifikasi,
                SUM(CASE WHEN status_pendaftaran = 'lunas' THEN 1 ELSE 0 END) AS lunas
             FROM jamaah_umroh"
        );
        $countRow = $resCounts->fetch_assoc();
        if ($countRow) {
            $counts['total'] = (int) ($countRow['total'] ?? 0);
            $counts['menunggu_verifikasi'] = (int) ($countRow['menunggu_verifikasi'] ?? 0);
            $counts['terverifikasi'] = (int) ($countRow['terverifikasi'] ?? 0);
            $counts['lunas'] = (int) ($countRow['lunas'] ?? 0);
        }

        $where = [];
        $params = [];
        $types = '';

        if ($q !== '') {
            $where[] = '(j.nama_lengkap LIKE ? OR j.kode_pendaftaran LIKE ? OR j.nik LIKE ? OR j.no_paspor LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
            $types .= 'ssss';
        }
        if ($paketId > 0) {
            $where[] = 'j.paket_id = ?';
            $params[] = $paketId;
            $types .= 'i';
        }
        if (in_array($status, ['menunggu_verifikasi', 'terverifikasi', 'lunas', 'dibatalkan'], true)) {
            $where[] = 'j.status_pendaftaran = ?';
            $params[] = $status;
            $types .= 's';
        }

        $sql = "SELECT j.id, j.kode_pendaftaran, j.nama_lengkap, j.nik, j.no_telepon,
                       j.tipe_kamar, j.total_biaya, j.status_pendaftaran, j.created_at,
                       p.nama_paket, p.tanggal_berangkat,
                       COALESCE((SELECT SUM(b.jumlah_bayar) FROM pembayaran_umroh b WHERE b.jamaah_id = j.id AND b.status_verifikasi = 'diterima'), 0) AS total_dibayar
                FROM jamaah_umroh j
                INNER JOIN paket_umroh p ON p.id = j.paket_id";

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY j.created_at DESC, j.id DESC';

        $stmt = $db->prepare($sql);
        if ($params !== []) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resList = $stmt->get_result();
        while ($row = $resList->fetch_assoc()) {
            $jamaahList[] = $row;
        }
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        $dbError = 'Gagal memuat data jamaah (kode ' . $e->getCode() . '). Pastikan file database/pendaftaran_umroh.sql sudah diimpor.';
    }
}

$exportQuery = http_build_query(array_filter([
    'q' => $q,
    'paket_id' => $paketId > 0 ? (string) $paketId : '',
    'status' => $status,
], static fn (string $val): bool => $val !== ''));
$exportHref = 'export-csv.php' . ($exportQuery !== '' ? '?' . $exportQuery : '');

require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-bottom:48px;">
  <div class="page-header" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:14px;">
    <div>
      <h1>Kelola Data Jamaah Umroh</h1>
      <p class="page-lead">
        Cari pendaftar, periksa kelengkapan dokumen, perbarui status verifikasi dan pembayaran, atau unduh rekap CSV.
      </p>
    </div>
    <div class="state-actions" style="margin-top:0;">
      <a href="form-daftar.php" class="btn btn-primary">Tambah Pendaftaran</a>
      <?php if ($dbError === null && $jamaahList !== []): ?>
        <a href="<?= e($exportHref) ?>" class="btn btn-secondary">Unduh CSV (<?= count($jamaahList) ?>)</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($dbError !== null): ?>
    <div class="state-box state-box-err" role="alert">
      <h2>Database belum terhubung</h2>
      <p><?= e($dbError) ?></p>
      <p style="margin-bottom:0;">Jalankan layanan MySQL dan impor <code>database/pendaftaran_umroh.sql</code>, lalu muat ulang halaman ini.</p>
    </div>
  <?php else: ?>
    <section aria-label="Ringkasan jumlah pendaftar dari database">
      <div class="count-strip">
        <div class="count-item">
          <p class="count-label">Total Pendaftar</p>
          <p class="count-value tabular-nums"><?= $counts['total'] ?></p>
        </div>
        <div class="count-item">
          <p class="count-label">Menunggu Verifikasi</p>
          <p class="count-value tabular-nums"><?= $counts['menunggu_verifikasi'] ?></p>
        </div>
        <div class="count-item">
          <p class="count-label">Terverifikasi</p>
          <p class="count-value tabular-nums"><?= $counts['terverifikasi'] ?></p>
        </div>
        <div class="count-item">
          <p class="count-label">Lunas</p>
          <p class="count-value tabular-nums"><?= $counts['lunas'] ?></p>
        </div>
      </div>
    </section>

    <form method="GET" action="daftar-jamaah.php" class="filter-bar">
      <div class="filter-group">
        <label for="cari-jamaah">Cari Nama, Kode, NIK, atau Paspor</label>
        <input
          type="search"
          id="cari-jamaah"
          name="q"
          value="<?= e($q) ?>"
          placeholder="Ketik kata kunci pencarian"
        >
      </div>

      <div class="filter-group">
        <label for="filter-paket">Paket Umroh</label>
        <select id="filter-paket" name="paket_id">
          <option value="0">Semua paket</option>
          <?php foreach ($paketOptions as $opt): ?>
            <option value="<?= (int) $opt['id'] ?>" <?= $paketId === (int) $opt['id'] ? 'selected' : '' ?>>
              <?= e($opt['nama_paket']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-group">
        <label for="filter-status-jamaah">Status Pendaftaran</label>
        <select id="filter-status-jamaah" name="status">
          <option value="">Semua status</option>
          <option value="menunggu_verifikasi" <?= $status === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
          <option value="terverifikasi" <?= $status === 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
          <option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>Lunas</option>
          <option value="dibatalkan" <?= $status === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
        </select>
      </div>

      <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Cari &amp; Filter</button>
        <?php if ($hasFilter): ?>
          <a href="daftar-jamaah.php" class="btn btn-secondary btn-sm">Reset</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($counts['total'] === 0): ?>
      <div class="state-box">
        <h2>Belum ada jamaah terdaftar</h2>
        <p class="muted">
          Tabel <code>jamaah_umroh</code> masih kosong. Tambahkan pendaftar pertama melalui formulir pendaftaran agar data tampil di sini.
        </p>
        <div class="state-actions">
          <a href="form-daftar.php" class="btn btn-primary">Tambah Pendaftaran Pertama</a>
        </div>
      </div>
    <?php elseif ($jamaahList === []): ?>
      <div class="state-box">
        <h2>Tidak ada jamaah yang cocok dengan filter</h2>
        <p class="muted">
          Pencarian atau filter yang dipilih tidak menghasilkan data. Atur ulang filter untuk menampilkan seluruh <?= $counts['total'] ?> jamaah terdaftar.
        </p>
        <div class="state-actions">
          <a href="daftar-jamaah.php" class="btn btn-secondary">Reset Filter</a>
        </div>
      </div>
    <?php else: ?>
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">Kode &amp; Jamaah</th>
            <th scope="col">Paket &amp; Kamar</th>
            <th scope="col">Pembayaran</th>
            <th scope="col">Status</th>
            <th scope="col">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($jamaahList as $row): ?>
            <?php
              $statusMeta = getStatusPendaftaranMeta((string) $row['status_pendaftaran']);
              $totalBiaya = (int) $row['total_biaya'];
              $dibayar = (int) $row['total_dibayar'];
              $sisa = max(0, $totalBiaya - $dibayar);
            ?>
            <tr>
              <td data-label="Kode &amp; Jamaah">
                <strong class="tabular-nums"><?= e($row['kode_pendaftaran']) ?></strong>
                <div><?= e($row['nama_lengkap']) ?></div>
                <div class="muted tabular-nums" style="font-size:0.84rem;">NIK <?= e($row['nik']) ?> | <?= e($row['no_telepon']) ?></div>
              </td>
              <td data-label="Paket &amp; Kamar">
                <div><?= e($row['nama_paket']) ?></div>
                <div class="muted" style="font-size:0.84rem;">Berangkat <?= e(formatTanggalIndo($row['tanggal_berangkat'])) ?> | Kamar <?= e($row['tipe_kamar']) ?></div>
              </td>
              <td data-label="Pembayaran" class="tabular-nums">
                <div>Total: <strong><?= e(formatRupiah($totalBiaya)) ?></strong></div>
                <div class="muted" style="font-size:0.84rem;">Masuk: <?= e(formatRupiah($dibayar)) ?> | Sisa: <?= e(formatRupiah($sisa)) ?></div>
              </td>
              <td data-label="Status">
                <span class="badge badge-<?= e($statusMeta['variant']) ?>"><?= e($statusMeta['label']) ?></span>
              </td>
              <td data-label="Tindakan">
                <div class="row-actions">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    data-open-detail="<?= (int) $row['id'] ?>"
                  >Detail</button>
                  <a href="edit-jamaah.php?id=<?= (int) $row['id'] ?>" class="btn btn-secondary btn-sm">Edit &amp; Bayar</a>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    data-open-delete="<?= (int) $row['id'] ?>"
                    data-jamaah-nama="<?= e($row['nama_lengkap'] . ' (' . $row['kode_pendaftaran'] . ')') ?>"
                  >Hapus</button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  <?php endif; ?>
</div>

<dialog id="detail-jamaah-dialog" class="modal-dialog" aria-labelledby="detail-dialog-title">
  <div class="modal-header">
    <h2 id="detail-dialog-title">Detail Data Jamaah</h2>
    <button type="button" id="detail-jamaah-close" class="btn-utility" aria-label="Tutup dialog detail">Tutup</button>
  </div>
  <div id="detail-jamaah-body" class="modal-body" aria-live="polite">
    <p>Memuat detail jamaah...</p>
  </div>
  <div class="modal-footer">
    <a id="detail-jamaah-edit-link" href="daftar-jamaah.php" class="btn btn-primary btn-sm">Buka Halaman Edit &amp; Bayar</a>
  </div>
</dialog>

<dialog id="hapus-jamaah-dialog" class="modal-dialog" aria-labelledby="hapus-dialog-title">
  <div class="modal-header">
    <h2 id="hapus-dialog-title">Konfirmasi Hapus Data Jamaah</h2>
  </div>
  <form method="POST" action="hapus-jamaah.php">
    <div class="modal-body">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" id="hapus-jamaah-id" name="id" value="">
      <p>
        Anda akan menghapus data pendaftaran atas nama <strong id="hapus-jamaah-nama">jamaah ini</strong> beserta seluruh catatan pembayarannya. Kuota kursi paket akan dikembalikan jika status sebelumnya aktif.
      </p>
      <p class="muted" style="margin-bottom:0;">Tindakan ini tidak dapat dibatalkan setelah dijalankan.</p>
    </div>
    <div class="modal-footer">
      <button type="button" id="hapus-jamaah-batal" class="btn btn-secondary btn-sm">Batal</button>
      <button type="submit" class="btn btn-danger btn-sm">Ya, Hapus Data</button>
    </div>
  </form>
</dialog>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
