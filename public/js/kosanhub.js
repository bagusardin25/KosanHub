/* KosanHub — peningkatan interaksi progresif (zero dependency).
   Semua fitur tetap bekerja penuh di server meski JavaScript nonaktif. */

(function () {
    'use strict';

    const formatRupiah = (nilai) => {
        const bulat = Math.round(Number(nilai) || 0);
        return 'Rp' + bulat.toLocaleString('id-ID');
    };

    /* 1. Tombol tutup untuk flash alert */
    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.alert');
            if (!alert) return;
            alert.classList.add('is-hiding');
            window.setTimeout(() => alert.remove(), 180);
        });
    });

    /* 2. Auto-submit select filter */
    document.querySelectorAll('select[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => {
            select.form?.requestSubmit();
        });
    });

    /* 3. Dialog konfirmasi aksesibel untuk aksi sensitif (fallback ke window.confirm) */
    const dialog = document.getElementById('kosanhub-confirm');
    const dialogTitle = dialog?.querySelector('[data-confirm-title]');
    const dialogMessage = dialog?.querySelector('[data-confirm-message]');
    const dialogOk = dialog?.querySelector('[data-confirm-ok]');
    const dialogCancel = dialog?.querySelector('[data-confirm-cancel]');
    let pendingForm = null;

    if (dialog && typeof dialog.showModal === 'function') {
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmed === 'true') {
                    return;
                }
                event.preventDefault();
                pendingForm = form;
                if (dialogTitle) {
                    dialogTitle.textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
                }
                if (dialogMessage) {
                    dialogMessage.textContent = form.dataset.confirm || 'Lanjutkan tindakan ini?';
                }
                if (dialogOk) {
                    dialogOk.textContent = form.dataset.confirmButton || 'Ya, lanjutkan';
                }
                dialog.showModal();
            });
        });

        dialogOk?.addEventListener('click', () => {
            const form = pendingForm;
            pendingForm = null;
            dialog.close();
            if (form) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
        });

        dialogCancel?.addEventListener('click', () => {
            pendingForm = null;
            dialog.close();
        });

        dialog.addEventListener('cancel', () => {
            pendingForm = null;
        });
    } else {
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.confirm || 'Lanjutkan tindakan ini?')) {
                    event.preventDefault();
                }
            });
        });
    }

    /* 4. Kalkulator estimasi prorata di form Sewakan Kamar */
    const contractForm = document.querySelector('[data-prorata-form]');
    if (contractForm) {
        const roomSelect = contractForm.querySelector('#room_id');
        const dateInput = contractForm.querySelector('#tanggal_mulai');
        const priceInput = contractForm.querySelector('#harga_bulanan');
        const previewBox = contractForm.querySelector('[data-prorata-preview]');
        const previewAmount = contractForm.querySelector('[data-prorata-amount]');
        const previewNote = contractForm.querySelector('[data-prorata-note]');

        const updateProrata = () => {
            if (!roomSelect || !dateInput || !previewBox || !previewAmount || !previewNote) return;

            const selected = roomSelect.options[roomSelect.selectedIndex];
            const roomPrice = Number(selected?.dataset.harga || 0);
            const customPrice = Number(priceInput?.value || 0);
            const harga = customPrice > 0 ? customPrice : roomPrice;
            const properti = selected?.dataset.properti || '';
            const kamar = selected?.dataset.kamar || '';

            if (!selected?.value || harga <= 0 || !dateInput.value) {
                previewBox.hidden = true;
                return;
            }

            const parts = dateInput.value.split('-').map(Number);
            if (parts.length !== 3 || parts.some(Number.isNaN)) {
                previewBox.hidden = true;
                return;
            }

            const [year, month, day] = parts;
            const daysInMonth = new Date(year, month, 0).getDate();
            const daysOccupied = daysInMonth - day + 1;
            const prorataAmount = day <= 1 ? harga : Math.round((harga * daysOccupied) / daysInMonth);

            previewBox.hidden = false;
            previewAmount.textContent = formatRupiah(prorataAmount);

            if (day <= 1) {
                previewNote.textContent = `${properti} · Kamar ${kamar} — masuk tanggal 1, dikenakan harga sewa penuh (${formatRupiah(harga)}).`;
            } else {
                previewNote.textContent = `${properti} · Kamar ${kamar} — prorata ${daysOccupied} dari ${daysInMonth} hari (tarif ${formatRupiah(harga)} / bulan).`;
            }
        };

        roomSelect?.addEventListener('change', updateProrata);
        dateInput?.addEventListener('input', updateProrata);
        priceInput?.addEventListener('input', updateProrata);
        updateProrata();
    }

    /* 5. Kalkulator estimasi denda di Detail Tagihan */
    const payForm = document.querySelector('[data-denda-form]');
    if (payForm) {
        const payDateInput = payForm.querySelector('#tanggal_bayar');
        const previewBox = payForm.querySelector('[data-denda-preview]');
        const previewTitle = payForm.querySelector('[data-denda-title]');
        const previewAmount = payForm.querySelector('[data-denda-amount]');
        const previewNote = payForm.querySelector('[data-denda-note]');
        const dueStr = payForm.dataset.jatuhTempo;
        const baseAmount = Number(payForm.dataset.jumlah || 0);

        const parseIsoUtc = (iso) => {
            const [y, m, d] = (iso || '').split('-').map(Number);
            return Date.UTC(y, m - 1, d);
        };

        const updateDenda = () => {
            if (!payDateInput?.value || !dueStr || baseAmount <= 0 || !previewBox) return;

            const diffDays = Math.floor((parseIsoUtc(payDateInput.value) - parseIsoUtc(dueStr)) / 86400000);
            const lateDays = Math.max(0, diffDays);
            const percent = lateDays <= 0 ? 0 : Math.min(10, Math.ceil(lateDays / 7) * 2);
            const fee = Math.round((baseAmount * percent) / 100);
            const total = baseAmount + fee;

            previewBox.hidden = false;
            previewBox.classList.toggle('calc-preview-warn', fee > 0);
            if (previewTitle) {
                previewTitle.textContent = fee > 0
                    ? `Estimasi total bayar (telat ${lateDays} hari · denda ${percent}%)`
                    : 'Estimasi total bayar (tepat waktu · tanpa denda)';
            }
            if (previewAmount) {
                previewAmount.textContent = formatRupiah(total);
            }
            if (previewNote) {
                previewNote.textContent = fee > 0
                    ? `Sewa ${formatRupiah(baseAmount)} + denda ${formatRupiah(fee)}. Nominal akhir tetap divalidasi server.`
                    : `Sewa pokok ${formatRupiah(baseAmount)} tanpa denda keterlambatan.`;
            }
        };

        payDateInput?.addEventListener('input', updateDenda);
        updateDenda();
    }
})();
