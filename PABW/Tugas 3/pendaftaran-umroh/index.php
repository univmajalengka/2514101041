<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

$pageTitle = 'Beranda & Paket Umroh';
$activeNav = 'beranda';

$statusFilter = trim((string) ($_GET['status'] ?? 'semua'));
$sort = trim((string) ($_GET['sort'] ?? 'tanggal_asc'));

$conn = getDbConnection();
$dbError = $conn['error'];
$db = $conn['db'];

$featuredPaket = null;
$paketList = [];

if ($db !== null) {
    try {
        $resFeatured = $db->query(
            "SELECT * FROM paket_umroh
             WHERE status_paket = 'tersedia' AND terisi < kuota
             ORDER BY tanggal_berangkat ASC, id ASC
             LIMIT 1"
        );
        $featuredPaket = $resFeatured->fetch_assoc() ?: null;

        $where = [];
        if ($statusFilter === 'tersedia') {
            $where[] = "status_paket = 'tersedia' AND terisi < kuota";
        } elseif ($statusFilter === 'penuh') {
            $where[] = "(status_paket = 'penuh' OR terisi >= kuota)";
        }

        $orderBy = match ($sort) {
            'harga_asc' => 'harga_quad ASC, tanggal_berangkat ASC',
            'harga_desc' => 'harga_quad DESC, tanggal_berangkat ASC',
            default => 'tanggal_berangkat ASC, id ASC',
        };

        $sql = 'SELECT * FROM paket_umroh';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY ' . $orderBy;

        $resList = $db->query($sql);
        while ($row = $resList->fetch_assoc()) {
            $paketList[] = $row;
        }
    } catch (mysqli_sql_exception $e) {
        $dbError = 'Tabel paket_umroh belum tersedia atau struktur database tidak sesuai (kode ' . $e->getCode() . '). Impor file database/pendaftaran_umroh.sql terlebih dahulu.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <div class="container hero-grid">
    <div>
      <h1>Pendaftaran Umroh dan Jadwal Keberangkatan</h1>
      <p class="hero-lead">
        Pilih jadwal keberangkatan yang tersedia, lengkapi data calon jamaah secara daring, lalu simpan kode pendaftaran Anda untuk memantau verifikasi dokumen dan pembayaran.
      </p>
      <div class="hero-actions">
        <a href="form-daftar.php" class="btn btn-primary">Daftar Umroh Sekarang</a>
        <a href="cek-status.php" class="btn btn-secondary">Cek Status Pendaftaran</a>
      </div>
    </div>

    <aside class="arch-panel" aria-label="Jadwal keberangkatan terdekat">
      <?php if ($dbError !== null): ?>
        <p class="arch-kicker">Status Koneksi Database</p>
        <h2 style="font-size:1.2rem;">Database belum siap</h2>
        <p class="muted"><?= e($dbError) ?></p>
        <a href="daftar-jamaah.php" class="btn btn-secondary btn-sm">Periksa Koneksi &amp; Data</a>
      <?php elseif ($featuredPaket !== null): ?>
        <?php
          $sisaFeat = max(0, (int) $featuredPaket['kuota'] - (int) $featuredPaket['terisi']);
          $featMeta = getStatusPaketMeta((string) $featuredPaket['status_paket'], $sisaFeat);
        ?>
        <p class="arch-kicker">Keberangkatan Terdekat yang Dibuka</p>
        <h2 style="font-size:1.3rem;margin-bottom:8px;"><?= e($featuredPaket['nama_paket']) ?></h2>
        <div class="package-badges">
          <span class="badge badge-<?= e($featMeta['variant']) ?>"><?= e($featMeta['label']) ?></span>
          <?php if ((int) $featuredPaket['is_contoh'] === 1): ?>
            <span class="badge badge-neutral">Data Contoh</span>
          <?php endif; ?>
        </div>
        <dl class="key-facts">
          <div class="key-fact">
            <dt>Tanggal Berangkat</dt>
            <dd><?= e(formatTanggalIndo($featuredPaket['tanggal_berangkat'])) ?></dd>
          </div>
          <div class="key-fact">
            <dt>Durasi &amp; Keberangkatan</dt>
            <dd><?= (int) $featuredPaket['durasi_hari'] ?> Hari dari <?= e($featuredPaket['kota_keberangkatan']) ?></dd>
          </div>
          <div class="key-fact">
            <dt>Hotel Makkah</dt>
            <dd><?= e($featuredPaket['hotel_makkah']) ?></dd>
          </div>
          <div class="key-fact">
            <dt>Hotel Madinah</dt>
            <dd><?= e($featuredPaket['hotel_madinah']) ?></dd>
          </div>
        </dl>
        <div class="package-footer">
          <div>
            <p class="muted" style="font-size:0.82rem;margin-bottom:2px;">Biaya mulai (Kamar Quad)</p>
            <p class="price-figure tabular-nums" style="margin:0;"><?= e(formatRupiah($featuredPaket['harga_quad'])) ?></p>
          </div>
          <a href="form-daftar.php?paket=<?= (int) $featuredPaket['id'] ?>" class="btn btn-primary">Daftar di Jadwal Ini</a>
        </div>
      <?php else: ?>
        <p class="arch-kicker">Jadwal Keberangkatan</p>
        <h2 style="font-size:1.2rem;">Belum ada paket terbuka</h2>
        <p class="muted">Saat ini belum ada jadwal paket umroh berstatus tersedia pada tabel <code>paket_umroh</code>.</p>
      <?php endif; ?>
    </aside>
  </div>
</section>

<section id="paket-umroh" class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Daftar Paket Umroh</h2>
        <p class="muted" style="margin-bottom:0;">
          Bandingkan tanggal keberangkatan, akomodasi, dan kuota kursi langsung dari database.
        </p>
      </div>
      <p id="paket-count-text" class="muted tabular-nums" style="margin-bottom:0;font-weight:600;">
        <?php if ($dbError === null): ?>
          Menampilkan <?= count($paketList) ?> paket
        <?php endif; ?>
      </p>
    </div>

    <?php if ($dbError !== null): ?>
      <div class="state-box state-box-err" role="alert">
        <h3>Koneksi ke database MySQL gagal</h3>
        <p><?= e($dbError) ?></p>
        <p style="margin-bottom:0;">Langkah perbaikan: jalankan MySQL (XAMPP/Laragon), buat atau impor <code>database/pendaftaran_umroh.sql</code>, lalu sesuaikan kredensial pada <code>config/app.php</code>.</p>
      </div>
    <?php else: ?>
      <form id="paket-filter-form" class="filter-bar" method="GET" action="index.php#paket-umroh">
        <div class="filter-group">
          <label for="filter-status">Ketersediaan Kursi</label>
          <select id="filter-status" name="status">
            <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua status paket</option>
            <option value="tersedia" <?= $statusFilter === 'tersedia' ? 'selected' : '' ?>>Masih tersedia</option>
            <option value="penuh" <?= $statusFilter === 'penuh' ? 'selected' : '' ?>>Kuota penuh</option>
          </select>
        </div>

        <div class="filter-group">
          <label for="filter-sort">Urutkan Berdasarkan</label>
          <select id="filter-sort" name="sort">
            <option value="tanggal_asc" <?= $sort === 'tanggal_asc' ? 'selected' : '' ?>>Keberangkatan terdekat</option>
            <option value="harga_asc" <?= $sort === 'harga_asc' ? 'selected' : '' ?>>Biaya terendah</option>
            <option value="harga_desc" <?= $sort === 'harga_desc' ? 'selected' : '' ?>>Biaya tertinggi</option>
          </select>
        </div>

        <div class="filter-actions">
          <button type="submit" class="btn btn-secondary btn-sm">Terapkan Filter</button>
          <?php if ($statusFilter !== 'semua' || $sort !== 'tanggal_asc'): ?>
            <a href="index.php#paket-umroh" class="btn btn-secondary btn-sm">Reset</a>
          <?php endif; ?>
        </div>
      </form>

      <div id="paket-loading" class="loading-bar" role="status" aria-live="polite" hidden>
        <span>Memuat daftar paket umroh sesuai filter...</span>
      </div>

      <div id="paket-list-container">
        <?php if ($paketList === []): ?>
          <div class="state-box">
            <h3>Tidak ada paket yang cocok</h3>
            <p class="muted">
              Belum ada jadwal paket yang sesuai dengan filter saat ini, atau tabel <code>paket_umroh</code> belum berisi data.
            </p>
            <div class="state-actions">
              <a href="index.php#paket-umroh" class="btn btn-secondary btn-sm">Tampilkan Semua Paket</a>
            </div>
          </div>
        <?php else: ?>
          <div class="package-layout">
            <?php foreach ($paketList as $idx => $paket): ?>
              <?php
                $sisa = max(0, (int) $paket['kuota'] - (int) $paket['terisi']);
                $statusMeta = getStatusPaketMeta((string) $paket['status_paket'], $sisa);
                $dapatDaftar = ($paket['status_paket'] === 'tersedia' && $sisa > 0);
                $featuredClass = $idx === 0 ? ' package-card-featured' : '';
              ?>
              <article class="package-card<?= $featuredClass ?>">
                <div class="package-top">
                  <div>
                    <p class="muted" style="font-size:0.84rem;margin-bottom:4px;">
                      <?= e($paket['kode_paket']) ?> | <?= (int) $paket['durasi_hari'] ?> Hari
                    </p>
                    <h3><?= e($paket['nama_paket']) ?></h3>
                  </div>
                  <div class="package-badges">
                    <span class="badge badge-<?= e($statusMeta['variant']) ?>"><?= e($statusMeta['label']) ?></span>
                    <?php if ((int) $paket['is_contoh'] === 1): ?>
                      <span class="badge badge-neutral">Data Contoh</span>
                    <?php endif; ?>
                  </div>
                </div>

                <p class="muted"><?= e($paket['deskripsi_singkat']) ?></p>

                <dl class="package-specs">
                  <div>
                    <dt>Keberangkatan</dt>
                    <dd><?= e(formatTanggalIndo($paket['tanggal_berangkat'])) ?> (<?= e($paket['kota_keberangkatan']) ?>)</dd>
                  </div>
                  <div>
                    <dt>Maskapai</dt>
                    <dd><?= e($paket['maskapai']) ?></dd>
                  </div>
                  <div>
                    <dt>Hotel Makkah</dt>
                    <dd><?= e($paket['hotel_makkah']) ?></dd>
                  </div>
                  <div>
                    <dt>Hotel Madinah</dt>
                    <dd><?= e($paket['hotel_madinah']) ?></dd>
                  </div>
                </dl>

                <div class="package-footer">
                  <div>
                    <p class="muted" style="font-size:0.82rem;margin-bottom:2px;">Biaya sekamar berempat (Quad)</p>
                    <p class="price-figure tabular-nums" style="margin:0;"><?= e(formatRupiah($paket['harga_quad'])) ?></p>
                  </div>
                  <?php if ($dapatDaftar): ?>
                    <a href="form-daftar.php?paket=<?= (int) $paket['id'] ?>" class="btn btn-primary">Pilih Paket Ini</a>
                  <?php else: ?>
                    <button type="button" class="btn btn-secondary" disabled>Kuota Penuh</button>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section-band">
  <div class="container">
    <h2>Tahapan Pendaftaran Jamaah</h2>
    <p class="muted" style="max-width:64ch;">
      Alur pendaftaran dibagi menjadi empat tahap agar verifikasi dokumen dan pencatatan pembayaran tetap tercatat rapi.
    </p>
    <ol class="steps-ledger">
      <li class="step-row">
        <span class="step-num tabular-nums">01</span>
        <h3>Pilih Paket &amp; Isi Formulir</h3>
        <p class="muted">Tentukan jadwal keberangkatan dan tipe kamar, lalu isi identitas sesuai KTP serta paspor pada halaman Daftar Umroh.</p>
      </li>
      <li class="step-row">
        <span class="step-num tabular-nums">02</span>
        <h3>Simpan Kode Pendaftaran</h3>
        <p class="muted">Sistem menerbitkan kode pendaftaran unik segera setelah formulir tersimpan. Cetak atau catat kode tersebut untuk keperluan pengecekan.</p>
      </li>
      <li class="step-row">
        <span class="step-num tabular-nums">03</span>
        <h3>Verifikasi Berkas &amp; DP</h3>
        <p class="muted">Petugas memeriksa kesesuaian dokumen perjalanan serta mencatat uang muka (DP) atau cicilan pada menu Kelola Jamaah.</p>
      </li>
      <li class="step-row">
        <span class="step-num tabular-nums">04</span>
        <h3>Pantau Status Keberangkatan</h3>
        <p class="muted">Gunakan kode pendaftaran atau NIK pada halaman Cek Status kapan saja untuk melihat status verifikasi dan rincian pembayaran.</p>
      </li>
    </ol>
  </div>
</section>

<section class="section">
  <div class="container split-reading">
    <div>
      <h2>Dokumen yang Perlu Disiapkan</h2>
      <p class="muted">
        Calon jamaah tetap dapat mendaftar lebih awal meski paspor masih dalam proses pembuatan, lalu melengkapi nomor paspor saat verifikasi bersama petugas.
      </p>
      <a href="form-daftar.php" class="btn btn-primary">Mulai Isi Formulir</a>
    </div>

    <dl class="req-list">
      <div class="req-item">
        <dt>KTP dan Kartu Keluarga (KK)</dt>
        <dd>Pastikan NIK 16 digit, nama lengkap, serta tempat dan tanggal lahir yang diisikan sama persis dengan dokumen kependudukan.</dd>
      </div>
      <div class="req-item">
        <dt>Paspor Republik Indonesia</dt>
        <dd>Masa berlaku paspor idealnya minimal 6 bulan terhitung dari rencana tanggal keberangkatan. Kosongkan sementara bila paspor belum terbit.</dd>
      </div>
      <div class="req-item">
        <dt>Kontak Keluarga atau Pendamping</dt>
        <dd>Siapkan nama dan nomor telepon aktif anggota keluarga yang dapat dihubungi sewaktu-waktu selama masa persiapan hingga kepulangan.</dd>
      </div>
      <div class="req-item">
        <dt>Catatan Kesehatan Khusus</dt>
        <dd>Informasikan riwayat alergi, kebutuhan kursi roda, atau obat rutin agar pembimbing ibadah dapat menyiapkan pendampingan yang sesuai.</dd>
      </div>
    </dl>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
