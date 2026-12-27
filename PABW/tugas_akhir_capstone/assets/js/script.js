/**
 * Talaga Nila Majalengka — Interactive Client Script (ES6+)
 * Menangani: Navbar, Filter Paket & Galeri, Kalkulator Harga Real-time,
 * Modal Reservasi (<dialog>), Pengiriman AJAX ke api/booking.php, & Lightbox.
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const header = document.getElementById('siteHeader');
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    const backToTop = document.getElementById('backToTop');
    const themeToggle = document.getElementById('themeToggle');

    // =========================================================================
    // 0. DARK / LIGHT MODE TOGGLE & PERSISTENCE
    // =========================================================================
    const THEME_KEY = 'talaga-nila-theme';
    const rootEl = document.documentElement;
    const themeMeta = document.querySelector('meta[name="theme-color"]');

    const applyTheme = (theme, persist = false) => {
        const isDark = theme === 'dark';
        rootEl.setAttribute('data-theme', isDark ? 'dark' : 'light');

        if (themeToggle) {
            themeToggle.setAttribute('aria-pressed', String(isDark));
            themeToggle.setAttribute(
                'aria-label',
                isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'
            );
            themeToggle.setAttribute(
                'title',
                isDark ? 'Ganti ke Light Mode' : 'Ganti ke Dark Mode'
            );
        }

        if (themeMeta) {
            themeMeta.setAttribute('content', isDark ? '#06121b' : '#062538');
        }

        if (persist) {
            try {
                localStorage.setItem(THEME_KEY, isDark ? 'dark' : 'light');
            } catch (e) {}
        }
    };

    const currentTheme = rootEl.getAttribute('data-theme') || 'light';
    applyTheme(currentTheme, false);

    themeToggle?.addEventListener('click', () => {
        const next = rootEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        applyTheme(next, true);
    });

    if (window.matchMedia) {
        const mq = window.matchMedia('(prefers-color-scheme: dark)');
        mq.addEventListener?.('change', (e) => {
            try {
                if (!localStorage.getItem(THEME_KEY)) {
                    applyTheme(e.matches ? 'dark' : 'light', false);
                }
            } catch (err) {}
        });
    }

    // =========================================================================
    // 1. NAVBAR SCROLL & MOBILE DRAWER
    // =========================================================================
    const updateScrollState = () => {
        const y = window.scrollY;
        if (header && !header.classList.contains('is-solid')) {
            header.classList.toggle('is-scrolled', y > 24);
        }
        if (backToTop) {
            backToTop.classList.toggle('show', y > 420);
        }
    };

    window.addEventListener('scroll', updateScrollState, { passive: true });
    updateScrollState();

    if (navToggle && mainNav) {
        const closeNav = () => {
            mainNav.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
        };

        navToggle.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
        });

        mainNav.querySelectorAll('a, button').forEach((item) => {
            item.addEventListener('click', closeNav);
        });

        document.addEventListener('click', (e) => {
            if (!mainNav.contains(e.target) && !navToggle.contains(e.target)) {
                closeNav();
            }
        });
    }

    if (backToTop) {
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // =========================================================================
    // 2. SCROLL REVEAL (INTERSECTION OBSERVER)
    // =========================================================================
    const reveals = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.08 }
        );
        reveals.forEach((el) => observer.observe(el));
    } else {
        reveals.forEach((el) => el.classList.add('is-visible'));
    }

    // =========================================================================
    // 3. FILTER KATEGORI HARGA PAKET WISATA
    // =========================================================================
    const paketFilterBtns = document.querySelectorAll('[data-filter-paket]');
    const paketCards = document.querySelectorAll('#paketGrid .pricing-card');

    paketFilterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.filterPaket;
            paketFilterBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-selected', String(active));
            });

            paketCards.forEach((card) => {
                const match = target === 'all' || card.dataset.kategori === target;
                card.classList.toggle('is-hidden', !match);
                if (match) card.classList.add('is-visible');
            });
        });
    });

    // =========================================================================
    // 4. FILTER KATEGORI GALERI FOTO
    // =========================================================================
    const galeriFilterBtns = document.querySelectorAll('[data-filter-galeri]');
    const galeriTiles = document.querySelectorAll('#galeriGrid .gallery-tile');

    galeriFilterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.filterGaleri;
            galeriFilterBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-selected', String(active));
            });

            galeriTiles.forEach((tile) => {
                const match = target === 'all' || tile.dataset.galeriCat === target;
                tile.classList.toggle('is-hidden', !match);
                if (match) tile.classList.add('is-visible');
            });
        });
    });

    // =========================================================================
    // 5. MODAL RESERVASI (<dialog>) & KALKULATOR HARGA REAL-TIME
    // =========================================================================
    const bookingDialog = document.getElementById('bookingDialog');
    const bookingForm = document.getElementById('bookingForm');
    const bookPaketSelect = document.getElementById('bookPaket');
    const bookJumlahInput = document.getElementById('bookJumlah');
    const summaryFormula = document.getElementById('summaryFormula');
    const summaryTotal = document.getElementById('summaryTotal');
    const bookingErrorMsg = document.getElementById('bookingErrorMsg');
    const bookingFormContainer = document.getElementById('bookingFormContainer');
    const bookingSuccessView = document.getElementById('bookingSuccessView');
    const bookingSubmitBtn = document.getElementById('bookingSubmitBtn');

    const formatIDR = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');

    const updateBookingTotal = () => {
        if (!bookPaketSelect || !bookJumlahInput) return;
        const selectedOption = bookPaketSelect.options[bookPaketSelect.selectedIndex];
        const harga = Number(selectedOption?.dataset.harga || 0);
        const qty = Math.max(1, Math.min(50, Number(bookJumlahInput.value || 1)));
        const total = harga * qty;

        if (summaryFormula) summaryFormula.textContent = `${qty} × ${formatIDR(harga)}`;
        if (summaryTotal) summaryTotal.textContent = formatIDR(total);
    };

    const openBookingModal = (paketId = null) => {
        if (!bookingDialog) return;

        // Reset tampilan ke mode formulir
        if (bookingFormContainer) bookingFormContainer.hidden = false;
        if (bookingSuccessView) bookingSuccessView.hidden = true;
        if (bookingErrorMsg) bookingErrorMsg.hidden = true;

        if (paketId && bookPaketSelect) {
            bookPaketSelect.value = String(paketId);
        }
        updateBookingTotal();

        if (typeof bookingDialog.showModal === 'function') {
            bookingDialog.showModal();
        } else {
            bookingDialog.setAttribute('open', '');
        }
    };

    document.querySelectorAll('[data-open-booking]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            openBookingModal(trigger.dataset.paketId || null);
        });
    });

    bookPaketSelect?.addEventListener('change', updateBookingTotal);
    bookJumlahInput?.addEventListener('input', updateBookingTotal);
    updateBookingTotal();

    // Kirim reservasi via Fetch API ke api/booking.php + Validasi inline
    const clearBookingFieldErrors = () => {
        bookingForm?.querySelectorAll('.field-error').forEach((el) => {
            el.textContent = '';
        });
        bookingForm?.querySelectorAll('.is-invalid').forEach((el) => {
            el.classList.remove('is-invalid');
        });
    };

    const setFieldError = (id, msg) => {
        const input = document.getElementById(id);
        const err = bookingForm?.querySelector(`[data-error-for="${id}"]`);
        if (input) input.classList.add('is-invalid');
        if (err) err.textContent = msg;
    };

    bookingForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearBookingFieldErrors();
        if (bookingErrorMsg) bookingErrorMsg.hidden = true;

        const paketVal = (bookPaketSelect?.value || '').trim();
        const namaVal = (document.getElementById('bookNama')?.value || '').trim();
        const hpVal = (document.getElementById('bookHp')?.value || '').replace(/\D/g, '');
        const emailVal = (document.getElementById('bookEmail')?.value || '').trim();
        const tglVal = (document.getElementById('bookTanggal')?.value || '').trim();

        let hasErr = false;
        if (!paketVal) {
            setFieldError('bookPaket', 'Pilih salah satu paket wisata yang tersedia.');
            hasErr = true;
        }
        if (namaVal.length < 3) {
            setFieldError('bookNama', 'Masukkan nama lengkap minimal 3 karakter.');
            hasErr = true;
        }
        if (hpVal.length < 9) {
            setFieldError('bookHp', 'Masukkan nomor WhatsApp/HP valid (minimal 9 digit).');
            hasErr = true;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
            setFieldError('bookEmail', 'Masukkan alamat email yang valid (contoh: nama@email.com).');
            hasErr = true;
        }
        if (!tglVal) {
            setFieldError('bookTanggal', 'Pilih tanggal rencana kunjungan.');
            hasErr = true;
        }

        if (hasErr) {
            if (bookingErrorMsg) {
                bookingErrorMsg.textContent = 'Mohon lengkapi seluruh kolom wajib yang ditandai merah di atas.';
                bookingErrorMsg.hidden = false;
            }
            return;
        }

        const originalText = bookingSubmitBtn?.textContent || 'Konfirmasi Reservasi';
        if (bookingSubmitBtn) {
            bookingSubmitBtn.disabled = true;
            bookingSubmitBtn.textContent = 'Memproses Reservasi...';
        }

        try {
            const response = await fetch(bookingForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(bookingForm),
            });

            const result = await response.json();

            if (!response.ok || !result.ok) {
                throw new Error(result.message || 'Gagal memproses reservasi.');
            }

            const d = result.data;
            document.getElementById('resKodeBooking').textContent = d.kode_booking;
            document.getElementById('resPaket').textContent = d.nama_paket;
            document.getElementById('resTanggal').textContent = d.tanggal_kunjungan;
            document.getElementById('resJumlah').textContent = `${d.jumlah_unit} ${d.satuan}`;
            document.getElementById('resTotal').textContent = d.total_harga_fmt;
            document.getElementById('resTicketLink').setAttribute('href', d.ticket_url);

            if (bookingFormContainer) bookingFormContainer.hidden = true;
            if (bookingSuccessView) bookingSuccessView.hidden = false;
            bookingForm.reset();
        } catch (err) {
            if (bookingErrorMsg) {
                bookingErrorMsg.textContent = err.message;
                bookingErrorMsg.hidden = false;
            }
        } finally {
            if (bookingSubmitBtn) {
                bookingSubmitBtn.disabled = false;
                bookingSubmitBtn.textContent = originalText;
            }
        }
    });

    // =========================================================================
    // 6. LIGHTBOX GALERI (<dialog>)
    // =========================================================================
    const lightboxDialog = document.getElementById('lightboxDialog');
    const lightboxImg = document.getElementById('lightboxImg');
    const lightboxTitle = document.getElementById('lightboxTitle');
    const lightboxSub = document.getElementById('lightboxSub');

    document.querySelectorAll('[data-lightbox-src]').forEach((tile) => {
        tile.addEventListener('click', () => {
            if (!lightboxDialog || !lightboxImg) return;
            lightboxImg.src = tile.dataset.lightboxSrc;
            lightboxImg.alt = tile.dataset.lightboxTitle || '';
            if (lightboxTitle) lightboxTitle.textContent = tile.dataset.lightboxTitle || '';
            if (lightboxSub) lightboxSub.textContent = tile.dataset.lightboxSub || '';

            if (typeof lightboxDialog.showModal === 'function') {
                lightboxDialog.showModal();
            } else {
                lightboxDialog.setAttribute('open', '');
            }
        });
    });

    // Penutup global untuk semua native <dialog> (tombol tutup & klik backdrop)
    document.querySelectorAll('dialog.modern-dialog').forEach((dialog) => {
        dialog.querySelectorAll('[data-close-dialog]').forEach((btn) => {
            btn.addEventListener('click', () => dialog.close());
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    // =========================================================================
    // 7. POP-UP KONFIRMASI PENGHAPUSAN ADMIN (<dialog>)
    // =========================================================================
    const confirmDialog = document.getElementById('confirmDeleteDialog');
    const confirmMsgEl = document.getElementById('confirmDeleteMessage');
    const confirmCancelBtn = document.getElementById('confirmDeleteCancel');
    const confirmOkBtn = document.getElementById('confirmDeleteOk');
    let pendingDeleteForm = null;

    if (confirmDialog) {
        document.querySelectorAll('form[data-confirm-delete]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (form.dataset.confirmed === '1') return;
                e.preventDefault();
                pendingDeleteForm = form;
                if (confirmMsgEl) {
                    confirmMsgEl.textContent = form.dataset.confirmDelete;
                }
                if (typeof confirmDialog.showModal === 'function') {
                    confirmDialog.showModal();
                } else if (window.confirm(form.dataset.confirmDelete)) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        });

        confirmCancelBtn?.addEventListener('click', () => {
            pendingDeleteForm = null;
            confirmDialog.close();
        });

        confirmOkBtn?.addEventListener('click', () => {
            if (pendingDeleteForm) {
                pendingDeleteForm.dataset.confirmed = '1';
                pendingDeleteForm.submit();
            }
            confirmDialog.close();
        });
    }
});
