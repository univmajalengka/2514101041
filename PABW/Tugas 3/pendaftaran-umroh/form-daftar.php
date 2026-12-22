<?php
declare(strict_types=1);

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

$pageTitle = 'Formulir Pendaftaran Umroh';
$activeNav = 'daftar';

$formState = pullFormState();
$old = $formState['old'];
$errors = $formState['errors'];

$selectedPaketId = (int) ($old['paket_id'] ?? ($_GET['paket'] ?? 0));
$selectedKamar = (string) ($old['tipe_kamar'] ?? 'Quad');
$selectedJk = (string) ($old['jenis_kelamin'] ?? '');
$selectedUkuran = (string) ($old['ukuran_seragam'] ?? 'L');

$conn = getDbConnection();
$dbError = $conn['error'];
$db = $conn['db'];
$paketTersedia = [];

if ($db !== null) {
    try {
        $res = $db->query(
            "SELECT id, kode_paket, nama_paket, durasi_hari, tanggal_berangkat,
                    kota_keberangkatan, harga_quad, tambahan_triple, tambahan_double,
                    kuota, terisi, status_paket, is_contoh
             FROM paket_umroh
             WHERE status_paket = 'tersedia' AND terisi < kuota
             ORDER BY tanggal_berangkat ASC, id ASC"
        );
        while ($row = $res->fetch_assoc()) {
            $paketTersedia[] = $row;
        }
    } catch (mysqli_sql_exception $e) {
        $dbError = 'Gagal mengambil daftar paket umroh (kode ' . $e->getCode() . '). Pastikan database/pendaftaran_umroh.sql sudah diimpor.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="page-header">
    <h1>Formulir Pendaftaran Calon Jamaah Umroh</h1>
    <p class="page-lead">
      Lengkapi seluruh kolom bertanda wajib (*) sesuai dokumen kependudukan. Setelah terkirim, Anda akan menerima kode pendaftaran untuk memantau verifikasi.
    </p>
  </div>

  <?php if ($dbError !== null): ?>
    <div class="state-box state-box-err" role="alert" style="margin-bottom:40px;">
      <h2>Formulir belum dapat digunakan</h2>
      <p><?= e($dbError) ?></p>
      <div class="state-actions">
        <a href="index.php" class="btn btn-secondary btn-sm">Kembali ke Beranda</a>
      </div>
    </div>
  <?php elseif ($paketTersedia === []): ?>
    <div class="state-box" style="margin-bottom:40px;">
      <h2>Belum ada paket dengan kursi tersedia</h2>
      <p class="muted">
        Semua jadwal paket umroh pada database saat ini berstatus penuh atau belum ditambahkan. Tambahkan jadwal pada tabel <code>paket_umroh</code> sebelum membuka pendaftaran.
      </p>
      <div class="state-actions">
        <a href="index.php" class="btn btn-secondary btn-sm">Lihat Daftar Paket</a>
      </div>
    </div>
  <?php else: ?>
    <div class="form-page-grid">
      <div class="form-surface">
        <?php if ($errors !== []): ?>
          <div class="error-summary" role="alert">
            <h2>Periksa kembali isian formulir Anda</h2>
            <ul>
              <?php foreach ($errors as $msg): ?>
                <li><?= e($msg) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <div id="client-error-summary" class="error-summary" role="alert" tabindex="-1" hidden>
          <h2>Terdapat isian yang belum lengkap atau belum sesuai</h2>
          <ul id="client-error-list"></ul>
        </div>

        <form id="form-pendaftaran-umroh" action="proses-pendaftaran.php" method="POST" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

          <fieldset class="form-fieldset">
            <legend>1. Pilihan Paket dan Tipe Kamar</legend>
            <div class="field-grid">
              <div class="field field-full">
                <label for="paket_id">Paket Keberangkatan <span class="required-mark">*</span></label>
                <select
                  id="paket_id"
                  name="paket_id"
                  required
                  <?= isset($errors['paket_id']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="paket_id-error"
                >
                  <option value="">Pilih jadwal paket umroh</option>
                  <?php foreach ($paketTersedia as $p): ?>
                    <?php
                      $sisa = (int) $p['kuota'] - (int) $p['terisi'];
                      $labelContoh = (int) $p['is_contoh'] === 1 ? ' [Data Contoh]' : '';
                    ?>
                    <option
                      value="<?= (int) $p['id'] ?>"
                      data-nama="<?= e($p['nama_paket']) ?>"
                      data-tanggal="<?= e(formatTanggalIndo($p['tanggal_berangkat'])) ?>"
                      data-kota="<?= e($p['kota_keberangkatan']) ?>"
                      data-quad="<?= (int) $p['harga_quad'] ?>"
                      data-triple="<?= (int) $p['tambahan_triple'] ?>"
                      data-double="<?= (int) $p['tambahan_double'] ?>"
                      <?= $selectedPaketId === (int) $p['id'] ? 'selected' : '' ?>
                    >
                      <?= e($p['nama_paket']) ?><?= e($labelContoh) ?> | <?= e(formatTanggalIndo($p['tanggal_berangkat'])) ?> (Sisa <?= $sisa ?> kursi)
                    </option>
                  <?php endforeach; ?>
                </select>
                <p id="paket_id-error" class="field-error" role="alert" <?= isset($errors['paket_id']) ? '' : 'hidden' ?>>
                  <?= e($errors['paket_id'] ?? '') ?>
                </p>
              </div>

              <div class="field field-full">
                <span class="field-label">Tipe Kamar Hotel <span class="required-mark">*</span></span>
                <div class="choice-row">
                  <label class="choice-option">
                    <input type="radio" name="tipe_kamar" value="Quad" <?= $selectedKamar === 'Quad' ? 'checked' : '' ?>>
                    <span>Quad (Sekamar berempat)</span>
                  </label>
                  <label class="choice-option">
                    <input type="radio" name="tipe_kamar" value="Triple" <?= $selectedKamar === 'Triple' ? 'checked' : '' ?>>
                    <span>Triple (Sekamar bertiga)</span>
                  </label>
                  <label class="choice-option">
                    <input type="radio" name="tipe_kamar" value="Double" <?= $selectedKamar === 'Double' ? 'checked' : '' ?>>
                    <span>Double (Sekamar berdua)</span>
                  </label>
                </div>
                <p class="field-hint">Pilihan kamar Triple dan Double menambah selisih biaya sesuai ketentuan paket.</p>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-fieldset">
            <legend>2. Identitas Calon Jamaah</legend>
            <div class="field-grid">
              <div class="field field-full">
                <label for="nama_lengkap">Nama Lengkap <span class="required-mark">*</span></label>
                <input
                  type="text"
                  id="nama_lengkap"
                  name="nama_lengkap"
                  value="<?= e((string) ($old['nama_lengkap'] ?? '')) ?>"
                  placeholder="Nama lengkap sesuai KTP atau paspor"
                  autocomplete="name"
                  required
                  <?= isset($errors['nama_lengkap']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="nama_lengkap-error"
                >
                <p id="nama_lengkap-error" class="field-error" role="alert" <?= isset($errors['nama_lengkap']) ? '' : 'hidden' ?>>
                  <?= e($errors['nama_lengkap'] ?? '') ?>
                </p>
              </div>

              <div class="field">
                <label for="nik">NIK (16 Digit) <span class="required-mark">*</span></label>
                <input
                  type="text"
                  id="nik"
                  name="nik"
                  inputmode="numeric"
                  maxlength="16"
                  value="<?= e((string) ($old['nik'] ?? '')) ?>"
                  placeholder="Masukkan 16 digit angka NIK"
                  required
                  <?= isset($errors['nik']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="nik-hint nik-error"
                >
                <p id="nik-hint" class="field-hint">Tulis tanpa spasi atau tanda titik.</p>
                <p id="nik-error" class="field-error" role="alert" <?= isset($errors['nik']) ? '' : 'hidden' ?>>
                  <?= e($errors['nik'] ?? '') ?>
                </p>
              </div>

              <div class="field">
                <span class="field-label">Jenis Kelamin <span class="required-mark">*</span></span>
                <div class="choice-row">
                  <label class="choice-option">
                    <input type="radio" name="jenis_kelamin" value="Laki-laki" <?= $selectedJk === 'Laki-laki' ? 'checked' : '' ?> required>
                    <span>Laki-laki</span>
                  </label>
                  <label class="choice-option">
                    <input type="radio" name="jenis_kelamin" value="Perempuan" <?= $selectedJk === 'Perempuan' ? 'checked' : '' ?> required>
                    <span>Perempuan</span>
                  </label>
                </div>
                <p id="jenis_kelamin-error" class="field-error" role="alert" <?= isset($errors['jenis_kelamin']) ? '' : 'hidden' ?>>
                  <?= e($errors['jenis_kelamin'] ?? '') ?>
                </p>
              </div>

              <div class="field">
                <label for="tempat_lahir">Tempat Lahir <span class="required-mark">*</span></label>
                <input
                  type="text"
                  id="tempat_lahir"
                  name="tempat_lahir"
                  value="<?= e((string) ($old['tempat_lahir'] ?? '')) ?>"
                  placeholder="Kota atau kabupaten tempat lahir"
                  required
                  <?= isset($errors['tempat_lahir']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="tempat_lahir-error"
                >
                <p id="tempat_lahir-error" class="field-error" role="alert" <?= isset($errors['tempat_lahir']) ? '' : 'hidden' ?>>
                  <?= e($errors['tempat_lahir'] ?? '') ?>
                </p>
              </div>

              <div class="field">
                <label for="tanggal_lahir">Tanggal Lahir <span class="required-mark">*</span></label>
                <input
                  type="date"
                  id="tanggal_lahir"
                  name="tanggal_lahir"
                  value="<?= e((string) ($old['tanggal_lahir'] ?? '')) ?>"
                  max="<?= e(date('Y-m-d')) ?>"
                  required
                  <?= isset($errors['tanggal_lahir']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="tanggal_lahir-error"
                >
                <p id="tanggal_lahir-error" class="field-error" role="alert" <?= isset($errors['tanggal_lahir']) ? '' : 'hidden' ?>>
                  <?= e($errors['tanggal_lahir'] ?? '') ?>
                </p>
              </div>

              <div class="field field-full">
                <label for="alamat">Alamat Domisili Lengkap <span class="required-mark">*</span></label>
                <textarea
                  id="alamat"
                  name="alamat"
                  placeholder="Nama jalan, RT/RW, kelurahan, kecamatan, dan kota"
                  required
                  <?= isset($errors['alamat']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="alamat-error"
                ><?= e((string) ($old['alamat'] ?? '')) ?></textarea>
                <p id="alamat-error" class="field-error" role="alert" <?= isset($errors['alamat']) ? '' : 'hidden' ?>>
                  <?= e($errors['alamat'] ?? '') ?>
                </p>
              </div>

              <div class="field">
                <label for="no_telepon">Nomor WhatsApp / Telepon <span class="required-mark">*</span></label>
                <input
                  type="tel"
                  id="no_telepon"
                  name="no_telepon"
                  value="<?= e((string) ($old['no_telepon'] ?? '')) ?>"
                  placeholder="08xxxxxxxxxx"
                  autocomplete="tel"
                  required
                  <?= isset($errors['no_telepon']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="no_telepon-error"
                >
                <p id="no_telepon-error" class="field-error" role="alert" <?= isset($errors['no_telepon']) ? '' : 'hidden' ?>>
                  <?= e($errors['no_telepon'] ?? '') ?>
                </p>
              </div>

              <div class="field">
                <label for="email">Alamat Email (Opsional)</label>
                <input
                  type="email"
                  id="email"
                  name="email"
                  value="<?= e((string) ($old['email'] ?? '')) ?>"
                  placeholder="nama@contoh.com"
                  autocomplete="email"
                  <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="email-error"
                >
                <p id="email-error" class="field-error" role="alert" <?= isset($errors['email']) ? '' : 'hidden' ?>>
                  <?= e($errors['email'] ?? '') ?>
                </p>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-fieldset">
            <legend>3. Dokumen Paspor dan Perlengkapan</legend>
            <div class="field-grid">
              <div class="field">
                <label for="no_paspor">Nomor Paspor (Opsional)</label>
                <input
                  type="text"
                  id="no_paspor"
                  name="no_paspor"
                  value="<?= e((string) ($old['no_paspor'] ?? '')) ?>"
                  placeholder="Kosongkan jika paspor belum terbit"
                  <?= isset($errors['no_paspor']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="no_paspor-error"
                >
                <p id="no_paspor-error" class="field-error" role="alert" <?= isset($errors['no_paspor']) ? '' : 'hidden' ?>>
                  <?= e($errors['no_paspor'] ?? '') ?>
                </p>
              </div>

              <div class="field">
                <label for="masa_berlaku_paspor">Masa Berlaku Paspor (Opsional)</label>
                <input
                  type="date"
                  id="masa_berlaku_paspor"
                  name="masa_berlaku_paspor"
                  value="<?= e((string) ($old['masa_berlaku_paspor'] ?? '')) ?>"
                  <?= isset($errors['masa_berlaku_paspor']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="masa_berlaku_paspor-error"
                >
                <p id="masa_berlaku_paspor-error" class="field-error" role="alert" <?= isset($errors['masa_berlaku_paspor']) ? '' : 'hidden' ?>>
                  <?= e($errors['masa_berlaku_paspor'] ?? '') ?>
                </p>
              </div>

              <div class="field">
                <label for="ukuran_seragam">Ukuran Seragam / Perlengkapan <span class="required-mark">*</span></label>
                <select id="ukuran_seragam" name="ukuran_seragam">
                  <?php foreach (['S', 'M', 'L', 'XL', 'XXL'] as $uk): ?>
                    <option value="<?= e($uk) ?>" <?= $selectedUkuran === $uk ? 'selected' : '' ?>><?= e($uk) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-fieldset">
            <legend>4. Kontak Darurat dan Catatan Kesehatan</legend>
            <div class="field-grid">
              <div class="field">
                <label for="kontak_darurat_nama">Nama Kontak Darurat / Keluarga <span class="required-mark">*</span></label>
                <input
                  type="text"
                  id="kontak_darurat_nama"
                  name="kontak_darurat_nama"
                  value="<?= e((string) ($old['kontak_darurat_nama'] ?? '')) ?>"
                  placeholder="Nama anggota keluarga yang dapat dihubungi"
                  required
                  <?= isset($errors['kontak_darurat_nama']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="kontak_darurat_nama-error"
                >
                <p id="kontak_darurat_nama-error" class="field-error" role="alert" <?= isset($errors['kontak_darurat_nama']) ? '' : 'hidden' ?>>
                  <?= e($errors['kontak_darurat_nama'] ?? '') ?>
                </p>
              </div>

              <div class="field">
                <label for="kontak_darurat_telp">Nomor Telepon Darurat <span class="required-mark">*</span></label>
                <input
                  type="tel"
                  id="kontak_darurat_telp"
                  name="kontak_darurat_telp"
                  value="<?= e((string) ($old['kontak_darurat_telp'] ?? '')) ?>"
                  placeholder="08xxxxxxxxxx"
                  required
                  <?= isset($errors['kontak_darurat_telp']) ? 'aria-invalid="true"' : '' ?>
                  aria-describedby="kontak_darurat_telp-error"
                >
                <p id="kontak_darurat_telp-error" class="field-error" role="alert" <?= isset($errors['kontak_darurat_telp']) ? '' : 'hidden' ?>>
                  <?= e($errors['kontak_darurat_telp'] ?? '') ?>
                </p>
              </div>

              <div class="field field-full">
                <label for="riwayat_kesehatan">Riwayat Kesehatan / Kebutuhan Khusus (Opsional)</label>
                <textarea
                  id="riwayat_kesehatan"
                  name="riwayat_kesehatan"
                  placeholder="Tuliskan kebutuhan kursi roda, alergi makanan, atau catatan medis jika ada"
                ><?= e((string) ($old['riwayat_kesehatan'] ?? '')) ?></textarea>
              </div>

              <div class="field field-full">
                <label class="checkbox-row">
                  <input
                    type="checkbox"
                    id="persetujuan"
                    name="persetujuan"
                    value="1"
                    <?= ((string) ($old['persetujuan'] ?? '')) === '1' ? 'checked' : '' ?>
                    required
                    aria-describedby="persetujuan-error"
                  >
                  <span>Saya menyatakan data yang diisikan sudah benar sesuai dokumen kependudukan dan bersedia mengikuti proses verifikasi petugas.</span>
                </label>
                <p id="persetujuan-error" class="field-error" role="alert" <?= isset($errors['persetujuan']) ? '' : 'hidden' ?>>
                  <?= e($errors['persetujuan'] ?? '') ?>
                </p>
              </div>
            </div>
          </fieldset>

          <div class="state-actions">
            <button type="submit" name="daftar" value="1" class="btn btn-primary">Kirim Pendaftaran Umroh</button>
            <a href="index.php" class="btn btn-secondary">Batal &amp; Kembali</a>
          </div>
        </form>
      </div>

      <aside class="summary-sidebar" aria-label="Ringkasan biaya paket dipilih">
        <p class="arch-kicker">Ringkasan Pilihan</p>
        <h2 id="summary-paket-nama" style="font-size:1.25rem;">Belum ada paket dipilih</h2>
        <p id="summary-paket-jadwal" class="muted">Pilih paket untuk melihat jadwal dan rincian biaya</p>

        <dl class="key-facts">
          <div class="key-fact">
            <dt>Tipe Kamar</dt>
            <dd id="summary-kamar"><?= e($selectedKamar) ?></dd>
          </div>
          <div class="key-fact">
            <dt>Biaya Dasar (Quad)</dt>
            <dd id="summary-harga-dasar" class="tabular-nums">Rp 0</dd>
          </div>
          <div class="key-fact">
            <dt>Tambahan Kamar</dt>
            <dd id="summary-tambahan" class="tabular-nums">Rp 0</dd>
          </div>
          <div class="key-fact">
            <dt>Estimasi Total Biaya</dt>
            <dd id="summary-total" class="price-figure tabular-nums">Rp 0</dd>
          </div>
        </dl>

        <p class="field-hint">
          Biaya final dihitung ulang di sisi server saat pendaftaran disimpan agar selalu konsisten dengan data paket di MySQL.
        </p>
      </aside>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
