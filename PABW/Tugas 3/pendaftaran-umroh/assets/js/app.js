(function () {
  'use strict';

  function formatRupiah(amount) {
    var num = Number(amount) || 0;
    return 'Rp ' + num.toLocaleString('id-ID');
  }

  function escapeHtml(text) {
    var div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
  }

  // Tema terang dan gelap
  var themeToggle = document.getElementById('theme-toggle');
  var themeLabel = document.getElementById('theme-toggle-label');

  function syncThemeButton() {
    if (!themeToggle || !themeLabel) return;
    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    themeToggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    themeLabel.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
  }

  if (themeToggle) {
    syncThemeButton();
    themeToggle.addEventListener('click', function () {
      var current = document.documentElement.getAttribute('data-theme');
      var next = current === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      try {
        localStorage.setItem('umroh_theme', next);
      } catch (e) {}
      syncThemeButton();
    });
  }

  // Navigasi mobile berlabel dengan Escape dan pemulihan fokus
  var navToggle = document.getElementById('nav-toggle');
  var siteNav = document.getElementById('site-nav');

  function closeMobileNav(returnFocus) {
    if (!navToggle || !siteNav) return;
    siteNav.classList.remove('is-open');
    navToggle.setAttribute('aria-expanded', 'false');
    if (returnFocus) {
      navToggle.focus();
    }
  }

  if (navToggle && siteNav) {
    navToggle.addEventListener('click', function () {
      var expanded = navToggle.getAttribute('aria-expanded') === 'true';
      if (expanded) {
        closeMobileNav(false);
      } else {
        siteNav.classList.add('is-open');
        navToggle.setAttribute('aria-expanded', 'true');
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && siteNav.classList.contains('is-open')) {
        closeMobileNav(true);
      }
    });
  }

  // Filter paket dinamis di halaman beranda
  var paketFilterForm = document.getElementById('paket-filter-form');
  var paketListContainer = document.getElementById('paket-list-container');
  var paketLoading = document.getElementById('paket-loading');
  var paketCountText = document.getElementById('paket-count-text');

  function renderPaketCards(items) {
    if (!paketListContainer) return;

    if (!items || items.length === 0) {
      paketListContainer.innerHTML =
        '<div class="state-box">' +
        '<h3>Tidak ada paket yang cocok</h3>' +
        '<p class="muted">Filter yang dipilih belum menemukan jadwal keberangkatan. Atur ulang filter untuk melihat seluruh paket yang tersedia.</p>' +
        '<div class="state-actions">' +
        '<button type="button" class="btn btn-secondary btn-sm" id="reset-paket-btn">Tampilkan Semua Paket</button>' +
        '</div>' +
        '</div>';
      var resetBtn = document.getElementById('reset-paket-btn');
      if (resetBtn && paketFilterForm) {
        resetBtn.addEventListener('click', function () {
          paketFilterForm.reset();
          loadPaketFromApi();
        });
      }
      return;
    }

    var html = '<div class="package-layout">';
    items.forEach(function (item, idx) {
      var featuredClass = idx === 0 ? ' package-card-featured' : '';
      var contohBadge = item.is_contoh
        ? '<span class="badge badge-neutral">Data Contoh</span>'
        : '';
      var actionBtn = item.dapat_daftar
        ? '<a href="form-daftar.php?paket=' + encodeURIComponent(item.id) + '" class="btn btn-primary">Pilih Paket Ini</a>'
        : '<button type="button" class="btn btn-secondary" disabled>Kuota Penuh</button>';

      html +=
        '<article class="package-card' + featuredClass + '">' +
        '<div class="package-top">' +
        '<div>' +
        '<p class="muted" style="font-size:0.84rem;margin-bottom:4px;">' + escapeHtml(item.kode_paket) + ' | ' + escapeHtml(item.durasi_hari) + ' Hari</p>' +
        '<h3>' + escapeHtml(item.nama_paket) + '</h3>' +
        '</div>' +
        '<div class="package-badges">' +
        '<span class="badge badge-' + escapeHtml(item.status_variant) + '">' + escapeHtml(item.status_label) + '</span>' +
        contohBadge +
        '</div>' +
        '</div>' +
        '<p class="muted">' + escapeHtml(item.deskripsi_singkat) + '</p>' +
        '<dl class="package-specs">' +
        '<div><dt>Keberangkatan</dt><dd>' + escapeHtml(item.tanggal_berangkat_label) + ' (' + escapeHtml(item.kota_keberangkatan) + ')</dd></div>' +
        '<div><dt>Maskapai</dt><dd>' + escapeHtml(item.maskapai) + '</dd></div>' +
        '<div><dt>Hotel Makkah</dt><dd>' + escapeHtml(item.hotel_makkah) + '</dd></div>' +
        '<div><dt>Hotel Madinah</dt><dd>' + escapeHtml(item.hotel_madinah) + '</dd></div>' +
        '</dl>' +
        '<div class="package-footer">' +
        '<div>' +
        '<p class="muted" style="font-size:0.82rem;margin-bottom:2px;">Biaya sekamar berempat (Quad)</p>' +
        '<p class="price-figure tabular-nums" style="margin:0;">' + escapeHtml(item.harga_quad_label) + '</p>' +
        '</div>' +
        actionBtn +
        '</div>' +
        '</article>';
    });
    html += '</div>';
    paketListContainer.innerHTML = html;
  }

  function loadPaketFromApi() {
    if (!paketFilterForm || !paketListContainer) return;
    var statusVal = paketFilterForm.querySelector('[name="status"]').value;
    var sortVal = paketFilterForm.querySelector('[name="sort"]').value;
    var url = 'api/paket.php?status=' + encodeURIComponent(statusVal) + '&sort=' + encodeURIComponent(sortVal);

    if (paketLoading) {
      paketLoading.hidden = false;
    }

    fetch(url, { headers: { Accept: 'application/json' } })
      .then(function (res) {
        return res.json().then(function (data) {
          return { ok: res.ok, data: data };
        });
      })
      .then(function (payload) {
        if (paketLoading) {
          paketLoading.hidden = true;
        }
        if (!payload.ok || !payload.data.ok) {
          var errMsg = (payload.data && payload.data.error) || 'Gagal memuat daftar paket umroh.';
          paketListContainer.innerHTML =
            '<div class="state-box state-box-err" role="alert">' +
            '<h3>Gagal memuat daftar paket</h3>' +
            '<p>' + escapeHtml(errMsg) + '</p>' +
            '<div class="state-actions">' +
            '<button type="button" class="btn btn-secondary btn-sm" id="retry-paket-btn">Coba Muat Ulang</button>' +
            '</div>' +
            '</div>';
          var retryBtn = document.getElementById('retry-paket-btn');
          if (retryBtn) retryBtn.addEventListener('click', loadPaketFromApi);
          return;
        }
        if (paketCountText) {
          paketCountText.textContent = 'Menampilkan ' + payload.data.count + ' paket';
        }
        renderPaketCards(payload.data.items);
      })
      .catch(function () {
        if (paketLoading) {
          paketLoading.hidden = true;
        }
        paketListContainer.innerHTML =
          '<div class="state-box state-box-err" role="alert">' +
          '<h3>Gangguan koneksi ke server</h3>' +
          '<p>Daftar paket tidak dapat dimuat saat ini. Periksa layanan PHP dan MySQL lalu coba lagi.</p>' +
          '<div class="state-actions">' +
          '<button type="button" class="btn btn-secondary btn-sm" id="retry-paket-btn">Coba Muat Ulang</button>' +
          '</div>' +
          '</div>';
        var retryBtn = document.getElementById('retry-paket-btn');
        if (retryBtn) retryBtn.addEventListener('click', loadPaketFromApi);
      });
  }

  if (paketFilterForm && paketListContainer) {
    paketFilterForm.addEventListener('submit', function (e) {
      e.preventDefault();
      loadPaketFromApi();
    });
    var filterControls = paketFilterForm.querySelectorAll('select');
    filterControls.forEach(function (sel) {
      sel.addEventListener('change', loadPaketFromApi);
    });
  }

  // Ringkasan biaya dinamis dan validasi formulir pendaftaran
  var regForm = document.getElementById('form-pendaftaran-umroh');
  if (regForm) {
    var paketSelect = regForm.querySelector('#paket_id');
    var kamarInputs = regForm.querySelectorAll('input[name="tipe_kamar"]');
    var summaryNama = document.getElementById('summary-paket-nama');
    var summaryJadwal = document.getElementById('summary-paket-jadwal');
    var summaryKamar = document.getElementById('summary-kamar');
    var summaryDasar = document.getElementById('summary-harga-dasar');
    var summaryTambahan = document.getElementById('summary-tambahan');
    var summaryTotal = document.getElementById('summary-total');

    function updateSummary() {
      if (!paketSelect || !summaryTotal) return;
      var opt = paketSelect.options[paketSelect.selectedIndex];
      if (!opt || !opt.value) {
        if (summaryNama) summaryNama.textContent = 'Belum ada paket dipilih';
        if (summaryJadwal) summaryJadwal.textContent = 'Pilih paket untuk melihat jadwal dan rincian biaya';
        if (summaryDasar) summaryDasar.textContent = 'Rp 0';
        if (summaryTambahan) summaryTambahan.textContent = 'Rp 0';
        summaryTotal.textContent = 'Rp 0';
        return;
      }

      var selectedKamar = 'Quad';
      kamarInputs.forEach(function (inp) {
        if (inp.checked) selectedKamar = inp.value;
      });

      var dasar = Number(opt.getAttribute('data-quad')) || 0;
      var tambahan = 0;
      if (selectedKamar === 'Triple') tambahan = Number(opt.getAttribute('data-triple')) || 0;
      if (selectedKamar === 'Double') tambahan = Number(opt.getAttribute('data-double')) || 0;

      if (summaryNama) summaryNama.textContent = opt.getAttribute('data-nama') || opt.textContent;
      if (summaryJadwal) {
        summaryJadwal.textContent =
          (opt.getAttribute('data-tanggal') || '') + ' | ' + (opt.getAttribute('data-kota') || '');
      }
      if (summaryKamar) summaryKamar.textContent = selectedKamar;
      if (summaryDasar) summaryDasar.textContent = formatRupiah(dasar);
      if (summaryTambahan) summaryTambahan.textContent = formatRupiah(tambahan);
      summaryTotal.textContent = formatRupiah(dasar + tambahan);
    }

    if (paketSelect) paketSelect.addEventListener('change', updateSummary);
    kamarInputs.forEach(function (inp) {
      inp.addEventListener('change', updateSummary);
    });
    updateSummary();

    // Validasi sisi klien yang tetap selaras dengan validasi server
    var errorSummary = document.getElementById('client-error-summary');
    var errorList = document.getElementById('client-error-list');

    regForm.addEventListener('submit', function (e) {
      var errors = [];
      var firstField = null;

      function clearFieldError(el) {
        if (!el) return;
        el.removeAttribute('aria-invalid');
        var errEl = document.getElementById(el.id + '-error');
        if (errEl) {
          errEl.textContent = '';
          errEl.hidden = true;
        }
      }

      function markFieldError(el, msg) {
        errors.push({ el: el, msg: msg });
        if (!firstField && el) firstField = el;
        if (el) {
          el.setAttribute('aria-invalid', 'true');
          var errEl = document.getElementById(el.id + '-error');
          if (errEl) {
            errEl.textContent = msg;
            errEl.hidden = false;
          }
        }
      }

      var fieldsToClear = [
        'paket_id', 'nama_lengkap', 'nik', 'tempat_lahir', 'tanggal_lahir',
        'alamat', 'no_telepon', 'email', 'kontak_darurat_nama', 'kontak_darurat_telp', 'persetujuan'
      ];
      fieldsToClear.forEach(function (id) {
        clearFieldError(document.getElementById(id));
      });
      var jkErr = document.getElementById('jenis_kelamin-error');
      if (jkErr) {
        jkErr.textContent = '';
        jkErr.hidden = true;
      }

      var elPaket = document.getElementById('paket_id');
      if (elPaket && !elPaket.value) {
        markFieldError(elPaket, 'Pilih paket umroh yang tersedia.');
      }

      var elNama = document.getElementById('nama_lengkap');
      if (elNama && elNama.value.trim().length < 3) {
        markFieldError(elNama, 'Nama lengkap minimal 3 karakter.');
      }

      var elNik = document.getElementById('nik');
      if (elNik && !/^[0-9]{16}$/.test(elNik.value.trim())) {
        markFieldError(elNik, 'NIK harus terdiri dari tepat 16 digit angka.');
      }

      var jkChecked = regForm.querySelector('input[name="jenis_kelamin"]:checked');
      if (!jkChecked) {
        var firstJk = regForm.querySelector('input[name="jenis_kelamin"]');
        errors.push({ el: firstJk, msg: 'Pilih jenis kelamin calon jamaah.' });
        if (!firstField) firstField = firstJk;
        if (jkErr) {
          jkErr.textContent = 'Pilih jenis kelamin calon jamaah.';
          jkErr.hidden = false;
        }
      }

      var elTempat = document.getElementById('tempat_lahir');
      if (elTempat && elTempat.value.trim().length < 2) {
        markFieldError(elTempat, 'Tempat lahir wajib diisi.');
      }

      var elTgl = document.getElementById('tanggal_lahir');
      if (elTgl && !elTgl.value) {
        markFieldError(elTgl, 'Tanggal lahir wajib diisi.');
      }

      var elAlamat = document.getElementById('alamat');
      if (elAlamat && elAlamat.value.trim().length < 10) {
        markFieldError(elAlamat, 'Alamat domisili minimal 10 karakter.');
      }

      var elTelp = document.getElementById('no_telepon');
      if (elTelp && !/^[0-9+\-\s]{9,20}$/.test(elTelp.value.trim())) {
        markFieldError(elTelp, 'Masukkan nomor telepon atau WhatsApp yang valid.');
      }

      var elEmail = document.getElementById('email');
      if (elEmail && elEmail.value.trim() !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(elEmail.value.trim())) {
        markFieldError(elEmail, 'Format email tidak valid.');
      }

      var elDaruratNama = document.getElementById('kontak_darurat_nama');
      if (elDaruratNama && elDaruratNama.value.trim().length < 3) {
        markFieldError(elDaruratNama, 'Nama kontak darurat wajib diisi.');
      }

      var elDaruratTelp = document.getElementById('kontak_darurat_telp');
      if (elDaruratTelp && !/^[0-9+\-\s]{9,20}$/.test(elDaruratTelp.value.trim())) {
        markFieldError(elDaruratTelp, 'Nomor telepon kontak darurat wajib diisi dengan benar.');
      }

      var elSetuju = document.getElementById('persetujuan');
      if (elSetuju && !elSetuju.checked) {
        markFieldError(elSetuju, 'Centang pernyataan kebenaran data sebelum mengirim.');
      }

      if (errors.length > 0) {
        e.preventDefault();
        if (errorSummary && errorList) {
          errorList.innerHTML = errors.map(function (item) {
            return '<li>' + escapeHtml(item.msg) + '</li>';
          }).join('');
          errorSummary.hidden = false;
          errorSummary.focus();
        } else if (firstField) {
          firstField.focus();
        }
        return;
      }

      if (errorSummary) errorSummary.hidden = true;
      var submitBtn = regForm.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.setAttribute('aria-disabled', 'true');
        submitBtn.textContent = 'Menyimpan pendaftaran...';
      }
    });
  }

  // Modal Detail Jamaah (native <dialog>, closable via Escape, fokus kembali ke pemicu)
  var detailDialog = document.getElementById('detail-jamaah-dialog');
  var detailBody = document.getElementById('detail-jamaah-body');
  var detailCloseBtn = document.getElementById('detail-jamaah-close');
  var detailEditLink = document.getElementById('detail-jamaah-edit-link');
  var lastModalTrigger = null;

  function renderDetailContent(data) {
    var j = data.jamaah;
    var pays = data.pembayaran || [];
    var payHtml = '';
    if (pays.length === 0) {
      payHtml = '<p class="muted">Belum ada catatan pembayaran untuk jamaah ini.</p>';
    } else {
      payHtml = '<ul style="padding-left:18px;margin:8px 0 0;">';
      pays.forEach(function (p) {
        payHtml +=
          '<li style="margin-bottom:6px;">' +
          '<strong>' + escapeHtml(p.jenis_label) + '</strong> ' +
          '<span class="tabular-nums">' + escapeHtml(p.jumlah_bayar) + '</span> ' +
          '(' + escapeHtml(p.tanggal_bayar) + ', ' + escapeHtml(p.metode_pembayaran) + ') ' +
          '<span class="badge badge-' + escapeHtml(p.status_variant) + '">' + escapeHtml(p.status_label) + '</span>' +
          '</li>';
      });
      payHtml += '</ul>';
    }

    return (
      '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;margin-bottom:14px;">' +
      '<div><p class="muted" style="margin:0;font-size:0.84rem;">Kode Pendaftaran</p><p class="slip-code tabular-nums" style="margin:0;">' + escapeHtml(j.kode_pendaftaran) + '</p></div>' +
      '<span class="badge badge-' + escapeHtml(j.status_variant) + '">' + escapeHtml(j.status_label) + '</span>' +
      '</div>' +
      '<dl class="detail-grid">' +
      '<div><dt>Nama Lengkap</dt><dd>' + escapeHtml(j.nama_lengkap) + '</dd></div>' +
      '<div><dt>NIK</dt><dd class="tabular-nums">' + escapeHtml(j.nik) + '</dd></div>' +
      '<div><dt>Jenis Kelamin</dt><dd>' + escapeHtml(j.jenis_kelamin) + '</dd></div>' +
      '<div><dt>Tempat, Tanggal Lahir</dt><dd>' + escapeHtml(j.ttl) + '</dd></div>' +
      '<div><dt>Nomor Telepon / WA</dt><dd class="tabular-nums">' + escapeHtml(j.no_telepon) + '</dd></div>' +
      '<div><dt>Email</dt><dd>' + escapeHtml(j.email) + '</dd></div>' +
      '<div><dt>Nomor Paspor</dt><dd class="tabular-nums">' + escapeHtml(j.no_paspor) + '</dd></div>' +
      '<div><dt>Masa Berlaku Paspor</dt><dd>' + escapeHtml(j.masa_berlaku_paspor) + '</dd></div>' +
      '<div><dt>Paket Umroh</dt><dd>' + escapeHtml(j.nama_paket) + ' (' + escapeHtml(j.tanggal_berangkat) + ')</dd></div>' +
      '<div><dt>Kamar &amp; Seragam</dt><dd>' + escapeHtml(j.tipe_kamar) + ' | Ukuran ' + escapeHtml(j.ukuran_seragam) + '</dd></div>' +
      '<div><dt>Kontak Darurat</dt><dd>' + escapeHtml(j.kontak_darurat) + '</dd></div>' +
      '<div><dt>Riwayat Kesehatan</dt><dd>' + escapeHtml(j.riwayat_kesehatan) + '</dd></div>' +
      '<div><dt>Total Biaya</dt><dd class="tabular-nums">' + escapeHtml(j.total_biaya) + '</dd></div>' +
      '<div><dt>Dibayar / Sisa</dt><dd class="tabular-nums">' + escapeHtml(j.total_dibayar) + ' / Sisa ' + escapeHtml(j.sisa_tagihan) + '</dd></div>' +
      '</dl>' +
      '<div><p style="font-weight:700;margin-bottom:4px;">Alamat Domisili</p><p class="muted">' + escapeHtml(j.alamat) + '</p></div>' +
      '<div><p style="font-weight:700;margin-bottom:4px;">Riwayat Pembayaran</p>' + payHtml + '</div>'
    );
  }

  if (detailDialog && detailBody) {
    document.querySelectorAll('[data-open-detail]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-open-detail');
        lastModalTrigger = btn;
        if (detailEditLink) {
          detailEditLink.setAttribute('href', 'edit-jamaah.php?id=' + encodeURIComponent(id));
        }
        detailBody.innerHTML = '<p>Memuat detail data jamaah...</p>';
        detailDialog.showModal();

        fetch('api/jamaah.php?id=' + encodeURIComponent(id), { headers: { Accept: 'application/json' } })
          .then(function (res) {
            return res.json().then(function (data) {
              return { ok: res.ok, data: data };
            });
          })
          .then(function (payload) {
            if (!payload.ok || !payload.data.ok) {
              var msg = (payload.data && payload.data.error) || 'Detail jamaah gagal dimuat.';
              detailBody.innerHTML = '<div class="alert alert-err" role="alert"><span>' + escapeHtml(msg) + '</span></div>';
              return;
            }
            detailBody.innerHTML = renderDetailContent(payload.data);
          })
          .catch(function () {
            detailBody.innerHTML = '<div class="alert alert-err" role="alert"><span>Tidak dapat terhubung ke server untuk memuat detail jamaah.</span></div>';
          });
      });
    });

    if (detailCloseBtn) {
      detailCloseBtn.addEventListener('click', function () {
        detailDialog.close();
      });
    }

    detailDialog.addEventListener('close', function () {
      var trigger = lastModalTrigger;
      if (trigger && typeof trigger.focus === 'function') {
        requestAnimationFrame(function () {
          trigger.focus();
        });
      }
    });
  }

  // Modal Konfirmasi Hapus Jamaah
  var deleteDialog = document.getElementById('hapus-jamaah-dialog');
  var deleteIdInput = document.getElementById('hapus-jamaah-id');
  var deleteNameLabel = document.getElementById('hapus-jamaah-nama');
  var deleteCancelBtn = document.getElementById('hapus-jamaah-batal');
  var lastDeleteTrigger = null;

  if (deleteDialog && deleteIdInput && deleteNameLabel) {
    document.querySelectorAll('[data-open-delete]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        lastDeleteTrigger = btn;
        deleteIdInput.value = btn.getAttribute('data-open-delete') || '';
        deleteNameLabel.textContent = btn.getAttribute('data-jamaah-nama') || 'jamaah ini';
        deleteDialog.showModal();
      });
    });

    if (deleteCancelBtn) {
      deleteCancelBtn.addEventListener('click', function () {
        deleteDialog.close();
      });
    }

    deleteDialog.addEventListener('close', function () {
      var trigger = lastDeleteTrigger;
      if (trigger && typeof trigger.focus === 'function') {
        requestAnimationFrame(function () {
          trigger.focus();
        });
      }
    });
  }

  // Cetak slip bukti pendaftaran
  var printBtn = document.getElementById('btn-print-slip');
  if (printBtn) {
    printBtn.addEventListener('click', function () {
      window.print();
    });
  }
})();
