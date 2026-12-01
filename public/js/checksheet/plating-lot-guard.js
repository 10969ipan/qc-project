(function () {
    'use strict';

    function debounce(fn, wait) {
        let timer = null;
        return function () {
            const args = arguments;
            const ctx = this;
            clearTimeout(timer);
            timer = setTimeout(function () {
                fn.apply(ctx, args);
            }, wait);
        };
    }

    function ensureHintEl(lotInput) {
        let hint = lotInput.parentElement.querySelector('.lot-conflict-warning');
        if (!hint) {
            hint = document.createElement('small');
            hint.className = 'lot-conflict-warning font-weight-bold d-none mt-1';
            hint.style.fontSize = '0.68rem';
            hint.style.lineHeight = '1.2';
            lotInput.parentElement.appendChild(hint);
        }
        return hint;
    }

    function clearWarningState(lotInput, hint) {
        hint.classList.add('d-none');
        hint.classList.remove('d-block', 'text-warning', 'text-danger');
        hint.textContent = '';
        lotInput.classList.remove('border-warning', 'border-danger');
    }

    function bindConflictChecker(lotInputSelector, selectors) {
        const lotInput = document.querySelector(lotInputSelector);
        if (!lotInput || lotInput.dataset.lotGuardBound === '1') return;

        const checkUrl = lotInput.dataset.checkLotUrl;
        if (!checkUrl) return;

        lotInput.dataset.lotGuardBound = '1';
        const moduleLabel = lotInput.dataset.moduleLabel || 'Checksheet Plating';
        const form = lotInput.closest('form');
        const hint = ensureHintEl(lotInput);
        let conflictInfo = null;

        async function runCheck() {
            const itemEl = form ? form.querySelector(selectors.item) : document.querySelector(selectors.item);
            const dateEl = form ? form.querySelector(selectors.date) : document.querySelector(selectors.date);
            const shiftEl = form ? form.querySelector(selectors.shift) : document.querySelector(selectors.shift);

            const itemId = itemEl ? itemEl.value : '';
            const rawDate = dateEl ? String(dateEl.value || '').trim() : '';
            const prodDate = rawDate ? rawDate.slice(0, 10) : '';
            const prodShift = shiftEl ? shiftEl.value : '';
            const noLot = lotInput.value.trim();
            const ignoreId = lotInput.dataset.ignoreId || '';

                if (!itemId || !prodDate || !prodShift || !noLot) {
                    conflictInfo = null;
                    clearWarningState(lotInput, hint);
                    return;
                }

                try {
                    const params = new URLSearchParams({
                        item_id: itemId,
                        plating_date: prodDate,
                        plating_shift: prodShift,
                        no_lot: noLot
                    });
                    if (ignoreId) params.set('ignore_id', ignoreId);

                    const res = await fetch(checkUrl + '?' + params.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) return;

                    const data = await res.json();
                    clearWarningState(lotInput, hint);

                    if (data && data.duplicate_same_part) {
                        conflictInfo = data;
                        hint.textContent = '⚠ Data untuk Part, Tanggal, Shift, dan No Lot ini sudah ada (hanya boleh 1 data).';
                        hint.classList.remove('d-none');
                        hint.classList.add('d-block', 'text-danger');
                        lotInput.classList.add('border-danger');
                    } else if (data && data.conflict) {
                        conflictInfo = data;
                        const partLabel = data.part_number ? `${data.part_name} (${data.part_number})` : data.part_name;
                        hint.textContent = `⚠ Tgl/Shift/No Lot ini sudah dipakai part lain: ${partLabel}`;
                        hint.classList.remove('d-none');
                        hint.classList.add('d-block', 'text-warning');
                        lotInput.classList.add('border-warning');
                    } else {
                        conflictInfo = null;
                    }
                } catch (e) {
                    // Silent fail agar tidak mengganggu input operator
                }
            }

            const debouncedCheck = debounce(runCheck, 350);

            lotInput.addEventListener('input', debouncedCheck);
            lotInput.addEventListener('change', runCheck);

            const itemEl = form ? form.querySelector(selectors.item) : document.querySelector(selectors.item);
            const dateEl = form ? form.querySelector(selectors.date) : document.querySelector(selectors.date);
            const shiftEl = form ? form.querySelector(selectors.shift) : document.querySelector(selectors.shift);

            if (itemEl) {
                itemEl.addEventListener('change', runCheck);
                if (window.jQuery) {
                    window.jQuery(itemEl).on('change.lotGuard', runCheck);
                }
            }
            if (dateEl) dateEl.addEventListener('change', runCheck);
            if (shiftEl) shiftEl.addEventListener('change', runCheck);

            if (form) {
                form.addEventListener('reset', function () {
                    conflictInfo = null;
                    delete form.dataset.lotConflictConfirmed;
                    clearWarningState(lotInput, hint);
                });

                form.addEventListener('submit', function (e) {
                    // 1. Blokir keras jika Part + Tgl + Shift + No Lot sama persis
                    if (conflictInfo && conflictInfo.duplicate_same_part) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        const dupMsg = `Data ${moduleLabel} untuk Part, Tanggal Produksi, Shift Produksi, dan No Lot ini sudah ada (hanya boleh 1 data).`;
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'error', title: 'Data Lot Sudah Ada', text: dupMsg });
                        } else {
                            window.alert(dupMsg);
                        }
                        lotInput.focus();
                        return;
                    }

                    // 2. Peringatan konfirmasi jika dipakai oleh Part berbeda
                    if (form.dataset.lotConflictConfirmed === '1') {
                        delete form.dataset.lotConflictConfirmed;
                        return;
                    }

                    if (!conflictInfo) {
                        return;
                    }

                    e.preventDefault();
                    e.stopImmediatePropagation();

                    const partLabel = conflictInfo.part_number
                        ? `${conflictInfo.part_name} (${conflictInfo.part_number})`
                        : conflictInfo.part_name;

                    const msg = `Tanggal, Shift, dan No Lot yang sama sudah digunakan oleh part lain (${partLabel}). Pastikan tidak salah pilih part atau No Lot. Tetap lanjutkan simpan?`;

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Peringatan No Lot Duplikat',
                            text: msg,
                            showCancelButton: true,
                            confirmButtonText: 'Ya, Tetap Simpan',
                            cancelButtonText: 'Periksa Kembali',
                            confirmButtonColor: '#d33'
                        }).then(function (result) {
                            if (result.isConfirmed) {
                                form.dataset.lotConflictConfirmed = '1';
                                if (typeof form.requestSubmit === 'function') {
                                    form.requestSubmit();
                                } else {
                                    form.submit();
                                }
                            }
                        });
                    } else if (window.confirm(msg)) {
                        form.dataset.lotConflictConfirmed = '1';
                        if (typeof form.requestSubmit === 'function') {
                            form.requestSubmit();
                        } else {
                            form.submit();
                        }
                    }
                }, true);
            }
        }

            function bindEditModalInputs() {
                // Checksheet Plating Edit Modal
                bindConflictChecker('#editNoLotInput', {
                    item: 'select[name="item_id"]',
                    date: 'input[name="plating_date"]',
                    shift: 'select[name="plating_shift"]'
                });

                // Cross Cut Plating Edit Modal / Page
                bindConflictChecker('#no_lot_edit', {
                    item: '#item_id_edit, select[name="item_id"]',
                    date: '#production_datetime_edit, input[name="production_datetime"]',
                    shift: '#production_shift_edit, select[name="production_shift"]'
                });
            }

            document.addEventListener('DOMContentLoaded', function () {
                // Checksheet Plating Create
                bindConflictChecker('#noLotInput', {
                    item: '#itemSelect, select[name="item_id"]',
                    date: '#platingDateInput, input[name="plating_date"]',
                    shift: '#platingShiftInput, select[name="plating_shift"]'
                });

                // Cross Cut Plating Create
                bindConflictChecker('#productionNoLotInput', {
                    item: '#item_id, select[name="item_id"]',
                    date: '#productionDateInput, input[name="production_date"]',
                    shift: '#productionShiftInput, select[name="production_shift"]'
                });

                // Cross Cut / Plating standalone Edit page
                bindEditModalInputs();

                const editModalBody = document.getElementById('editModalBody');
                if (editModalBody && typeof MutationObserver !== 'undefined') {
                    const observer = new MutationObserver(function () {
                        bindEditModalInputs();
                    });
                    observer.observe(editModalBody, { childList: true, subtree: true });
                }
            });

            if (window.jQuery) {
                window.jQuery(document).on('shown.bs.modal', '#editModal', bindEditModalInputs);
                window.jQuery(document).ajaxComplete(bindEditModalInputs);
            }
        }) ();
