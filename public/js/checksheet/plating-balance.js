(function () {
    'use strict';

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function showWarn(title, text) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: title,
                text: text,
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#e74a3b'
            });
        } else {
            window.alert(title + ': ' + text);
        }
    }

    function initCreateFormBalance() {
        const config = window.platingBalanceConfig;
        const form = document.getElementById('checksheetForm');
        const itemSelect = document.getElementById('itemSelect');
        const leftoverInput = document.getElementById('qtyLeftoverOutInput');
        const leftoverSection = document.getElementById('leftoverSection');
        const btnShowLeftover = document.getElementById('btnShowLeftoverInput');
        const btnHideLeftover = document.getElementById('btnHideLeftoverInput');
        const leftoverWrapper = document.getElementById('leftoverInputWrapper');
        const balanceInBox = document.getElementById('balanceIncomingBox');
        const balanceInHint = document.getElementById('balanceIncomingHint');
        const balanceInInput = document.getElementById('qtyFromBalanceInput');
        const balanceInError = document.getElementById('balanceIncomingError');
        const balanceHiddenInputs = document.getElementById('balanceHiddenInputs');
        const leftoverErrorEl = document.getElementById('leftoverErrorHint');

        if (!config || !form || !itemSelect || !leftoverInput || !balanceInInput) return;

        const cache = new Map();
        let activeAbort = null;
        let currentBalances = [];

        function isScanMode() {
            const isScannedEl = document.getElementById('isScannedInput');
            const qrEl = document.getElementById('qrcodeInput');
            return isScannedEl && String(isScannedEl.value) === '1' && qrEl && String(qrEl.value || '').trim() !== '';
        }

        function getCurrentLotIdentity() {
            return {
                date: (document.getElementById('platingDateInput')?.value || '').trim().slice(0, 10),
                shift: (document.getElementById('platingShiftInput')?.value || '').trim(),
                lot: (document.getElementById('noLotInput')?.value || '').trim()
            };
        }

        function getEligibleBalances() {
            const curr = getCurrentLotIdentity();
            return currentBalances.filter(function (b) {
                if (!curr.date || !curr.shift || !curr.lot) return true;
                return !(
                    b.plating_date === curr.date &&
                    String(b.plating_shift) === String(curr.shift) &&
                    String(b.no_lot) === String(curr.lot)
                );
            });
        }

        function getTotalAvailable() {
            return getEligibleBalances().reduce((sum, b) => sum + b.qty_sisa, 0);
        }

        function getTotalOk() {
            const okEl = form.querySelector('input[name="total_ok"]');
            return Math.max(0, parseInt(okEl ? okEl.value : '0', 10) || 0);
        }

        function triggerJudgmentRecalc() {
            if (window.jQuery) {
                window.jQuery(balanceInInput).trigger('input');
            } else {
                balanceInInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }

        function syncFifoHiddenInputs() {
            if (!balanceHiddenInputs) return;
            balanceHiddenInputs.innerHTML = '';

            if (isScanMode()) return;

            const requested = Math.max(0, parseInt(balanceInInput.value || '0', 10) || 0);
            const eligible = getEligibleBalances();
            let remaining = requested;
            let idx = 0;

            for (let i = 0; i < eligible.length && remaining > 0; i++) {
                const bal = eligible[i];
                const take = Math.min(remaining, bal.qty_sisa);
                if (take > 0) {
                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'balance_usages[' + idx + '][balance_id]';
                    idInput.value = String(bal.id);

                    const qtyInput = document.createElement('input');
                    qtyInput.type = 'hidden';
                    qtyInput.name = 'balance_usages[' + idx + '][qty_used]';
                    qtyInput.value = String(take);

                    balanceHiddenInputs.appendChild(idInput);
                    balanceHiddenInputs.appendChild(qtyInput);
                    remaining -= take;
                    idx++;
                }
            }
        }

        function validateBalanceIn() {
            if (isScanMode()) {
                balanceInInput.value = '0';
                balanceInInput.classList.remove('is-invalid');
                if (balanceInError) balanceInError.classList.add('d-none');
                syncFifoHiddenInputs();
                return true;
            }

            const maxAvail = getTotalAvailable();
            const val = parseInt(balanceInInput.value || '0', 10) || 0;

            if (val < 0 || val > maxAvail) {
                balanceInInput.classList.add('is-invalid');
                if (balanceInError) {
                    balanceInError.textContent = 'Max. ' + maxAvail + ' pcs';
                    balanceInError.classList.remove('d-none');
                }
                return false;
            }

            balanceInInput.classList.remove('is-invalid');
            if (balanceInError) balanceInError.classList.add('d-none');
            syncFifoHiddenInputs();
            return true;
        }

        function setLeftoverVisible(show) {
            if (!leftoverWrapper || !btnShowLeftover) return;
            if (show && !isScanMode()) {
                btnShowLeftover.classList.add('d-none');
                leftoverWrapper.classList.remove('d-none');
                if (!leftoverInput.disabled) {
                    leftoverInput.focus();
                }
            } else {
                leftoverWrapper.classList.add('d-none');
                btnShowLeftover.classList.remove('d-none');
                leftoverInput.value = '';
                leftoverInput.classList.remove('is-invalid');
                if (leftoverErrorEl) leftoverErrorEl.classList.add('d-none');
            }
        }

        if (btnShowLeftover) {
            btnShowLeftover.addEventListener('click', function (e) {
                e.preventDefault();
                if (form.classList.contains('inputs-locked')) return;
                setLeftoverVisible(true);
            });
        }

        if (btnHideLeftover) {
            btnHideLeftover.addEventListener('click', function (e) {
                e.preventDefault();
                setLeftoverVisible(false);
            });
        }

        function validateLeftover() {
            if (isScanMode()) {
                leftoverInput.value = '';
                leftoverInput.classList.remove('is-invalid');
                if (leftoverErrorEl) leftoverErrorEl.classList.add('d-none');
                return true;
            }

            const totalOk = getTotalOk();
            const val = parseInt(leftoverInput.value || '0', 10) || 0;
            if (val < 0 || val > totalOk) {
                leftoverInput.classList.add('is-invalid');
                if (leftoverErrorEl) {
                    leftoverErrorEl.textContent = 'Max. ' + totalOk + ' pcs (Total OK)';
                    leftoverErrorEl.classList.remove('d-none');
                }
                return false;
            }

            leftoverInput.classList.remove('is-invalid');
            if (leftoverErrorEl) leftoverErrorEl.classList.add('d-none');
            return true;
        }

        function renderInlineBoxes(autoFillQty) {
            const eligible = getEligibleBalances();
            const totalAvail = eligible.reduce((s, b) => s + b.qty_sisa, 0);

            if (balanceInBox) {
                if (!isScanMode() && totalAvail > 0) {
                    const lotLines = eligible
                        .map(b => 'Prod. Date / Shift / Lot No : ' + escapeHtml(b.display_date) + ' / ' + escapeHtml(b.plating_shift) + ' / ' + escapeHtml(b.no_lot))
                        .join('<br>');
                    if (balanceInHint) {
                        balanceInHint.innerHTML =
                            '<div><strong>Remaining Balance : ' + totalAvail + ' pcs</strong></div>' +
                            '<div class="text-muted">' + lotLines + '</div>';
                    }
                    balanceInInput.value = String(totalAvail);
                    balanceInBox.classList.remove('d-none');
                } else {
                    balanceInBox.classList.add('d-none');
                    balanceInInput.value = '0';
                    if (balanceInHint) balanceInHint.textContent = '';
                }
            }

            if (leftoverSection) {
                leftoverSection.classList.toggle('d-none', isScanMode());
                if (isScanMode()) {
                    setLeftoverVisible(false);
                }
            }

            validateBalanceIn();
            triggerJudgmentRecalc();
            validateLeftover();
        }

        async function loadOpenBalances(itemId, forceRefresh) {
            if (!itemId) {
                currentBalances = [];
                renderInlineBoxes(true);
                return;
            }

            if (!forceRefresh && cache.has(itemId)) {
                currentBalances = cache.get(itemId);
                renderInlineBoxes(true);
                return;
            }

            if (activeAbort) activeAbort.abort();
            activeAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;

            try {
                const url = config.openBalancesUrl + '?item_id=' + encodeURIComponent(itemId);
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: activeAbort ? activeAbort.signal : undefined
                });
                if (!res.ok) return;
                const data = await res.json();
                currentBalances = Array.isArray(data.balances) ? data.balances : [];
                cache.set(itemId, currentBalances);
                renderInlineBoxes(true);
            } catch (e) {
                if (e && e.name === 'AbortError') return;
            }
        }

        itemSelect.addEventListener('change', function () {
            loadOpenBalances(itemSelect.value, false);
        });
        if (window.jQuery) {
            window.jQuery(itemSelect).on('change.platingBalance', function () {
                loadOpenBalances(itemSelect.value, false);
            });
        }

        balanceInInput.addEventListener('input', function () {
            validateBalanceIn();
            setTimeout(validateLeftover, 10);
        });

        leftoverInput.addEventListener('input', validateLeftover);
        form.addEventListener('input', function (e) {
            if (e.target && (e.target.name === 'total_qty' || e.target.classList.contains('defect-qty'))) {
                setTimeout(validateLeftover, 10);
            }
        });

        ['platingDateInput', 'platingShiftInput', 'noLotInput'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', function () {
                    renderInlineBoxes(true);
                });
                if (id === 'noLotInput') {
                    el.addEventListener('input', function () {
                        renderInlineBoxes(true);
                    });
                }
            }
        });

        const isScannedEl = document.getElementById('isScannedInput');
        if (isScannedEl && typeof MutationObserver !== 'undefined') {
            const obs = new MutationObserver(function () {
                renderInlineBoxes(false);
            });
            obs.observe(isScannedEl, { attributes: true, attributeFilter: ['value'] });
        }

        form.addEventListener('reset', function () {
            cache.clear();
            currentBalances = [];
            setLeftoverVisible(false);
            balanceInInput.value = '0';
            if (balanceHiddenInputs) balanceHiddenInputs.innerHTML = '';
            if (balanceInBox) balanceInBox.classList.add('d-none');
            validateLeftover();
        });

        form.addEventListener('submit', function (e) {
            if (isScanMode()) {
                balanceInInput.value = '0';
                leftoverInput.value = '';
                if (balanceHiddenInputs) balanceHiddenInputs.innerHTML = '';
                return;
            }

            if (!validateBalanceIn()) {
                e.preventDefault();
                e.stopImmediatePropagation();
                showWarn('Balance Part Tidak Valid', 'Qty Balance Part tidak boleh melebihi stok tersedia (' + getTotalAvailable() + ' pcs).');
                balanceInInput.focus();
                return;
            }

            if (!validateLeftover()) {
                e.preventDefault();
                e.stopImmediatePropagation();
                showWarn('Balance Part Tidak Valid', 'Qty Balance Part yang disimpan tidak boleh melebihi Total OK (' + getTotalOk() + ' pcs).');
                leftoverInput.focus();
            }
        }, true);

        if (itemSelect.value) {
            loadOpenBalances(itemSelect.value, false);
        }
    }

    function initIndexBalanceModal() {
        const cfg = window.platingBalanceIndexConfig;
        const modalEl = document.getElementById('modalPlatingBalances');
        if (!cfg || !modalEl || typeof jQuery === 'undefined') return;

        const $ = jQuery;
        let currentLogPage = 1;
        let logSearchTimer = null;

        function loadOpenList() {
            const $tbody = $('#platingBalanceOpenTbody');
            $tbody.html('<tr><td colspan="6" class="text-center py-3 text-muted">Loading Balance Part data...</td></tr>');

            $.get(cfg.listUrl)
                .done(function (res) {
                    const rows = (res && res.balances) ? res.balances : [];
                    const canManage = Boolean(res && res.can_manage);
                    if (!rows.length) {
                        $tbody.html('<tr><td colspan="6" class="text-center py-4 text-muted">No Balance Part data available.</td></tr>');
                        return;
                    }

                    const html = rows.map(function (b, idx) {
                        const qtyCellHtml = canManage
                            ? '<div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">' +
                            '<input type="number" class="form-control form-control-sm text-center font-weight-bold inline-balance-qty" ' +
                            'style="width: 72px; height: 24px; font-size: 0.72rem;" min="0" value="' + b.qty_sisa + '" ' +
                            'data-id="' + b.id + '" data-orig="' + b.qty_sisa + '" data-lot="' + escapeHtml(b.no_lot) + '" ' +
                            'title="Inline edit (enter 0 to remove from Balance Part)">' +
                            '<span class="text-muted">pcs</span>' +
                            '</div>'
                            : '<span class="font-weight-bold text-dark">' + b.qty_sisa + ' pcs</span>';

                        return '<tr>' +
                            '<td>' + (idx + 1) + '</td>' +
                            '<td class="text-left"><strong>' + escapeHtml(b.item_name) + '</strong><br><small class="text-muted">' + escapeHtml(b.part_number) + '</small></td>' +
                            '<td class="text-left">' + escapeHtml(b.customer || '-') + '</td>' +
                            '<td>' + escapeHtml(b.plating_date) + ' / ' + escapeHtml(b.plating_shift) + ' / <strong>' + escapeHtml(b.no_lot) + '</strong></td>' +
                            '<td>' + qtyCellHtml + '</td>' +
                            '<td class="text-nowrap">' + escapeHtml(b.updated_at || '-') + '</td>' +
                            '</tr>';
                    }).join('');
                    $tbody.html(html);
                })
                .fail(function () {
                    $tbody.html('<tr><td colspan="6" class="text-center py-3 text-danger">Failed to load balance data.</td></tr>');
                });
        }

        const ACTION_LABELS = {
            IN_CHECK: 'From Checksheet',
            OUT_USED: 'Merged to New Lot',
            RESTORE_DELETE: 'Restored (Lot Deleted)',
            ADJUST_MANUAL: 'Balance Adjustment',
            VOID: 'Deleted'
        };

        function loadLogs(page) {
            currentLogPage = page || 1;
            const $tbody = $('#platingBalanceLogsTbody');
            $tbody.html('<tr><td colspan="8" class="text-center py-3 text-muted">Loading history...</td></tr>');

            $.get(cfg.logsUrl, {
                page: currentLogPage,
                per_page: 10,
                action_type: $('#filterBalanceLogAction').val() || '',
                search: $('#filterBalanceLogSearch').val() || ''
            }).done(function (res) {
                const logs = (res && res.logs) ? res.logs : [];
                if (!logs.length) {
                    $tbody.html('<tr><td colspan="8" class="text-center py-4 text-muted">No Balance Part update logs yet.</td></tr>');
                    $('#balanceLogsPagination').html('');
                    return;
                }

                const html = logs.map(function (l) {
                    const cls = l.qty_change_raw > 0 ? 'text-success' : (l.qty_change_raw < 0 ? 'text-danger' : 'text-muted');
                    const lotProduksi = escapeHtml(l.plating_date) + ' / ' + escapeHtml(l.plating_shift) + ' / <strong>' + escapeHtml(l.no_lot) + '</strong>';
                    const statusLabel = ACTION_LABELS[l.action_type] || l.action_type;
                    return '<tr>' +
                        '<td class="text-nowrap">' + escapeHtml(l.created_at) + '</td>' +
                        '<td>' + escapeHtml(l.user_name) + '</td>' +
                        '<td class="text-left">' + escapeHtml(l.item_name) + '<br><small class="text-muted">' + escapeHtml(l.part_number) + '</small></td>' +
                        '<td class="text-nowrap">' + lotProduksi + '</td>' +
                        '<td><span class="badge badge-light border text-dark">' + escapeHtml(statusLabel) + '</span></td>' +
                        '<td>' + escapeHtml(l.qty_before) + ' pcs</td>' +
                        '<td class="font-weight-bold ' + cls + '">' + escapeHtml(l.qty_change) + ' pcs</td>' +
                        '<td class="font-weight-bold">' + escapeHtml(l.qty_after) + ' pcs</td>' +
                        '</tr>';
                }).join('');
                $tbody.html(html);

                const cur = Number(res.current_page || 1);
                const last = Number(res.last_page || 1);
                const from = Number(res.from || 0);
                const to = Number(res.to || 0);
                const total = Number(res.total || 0);

                let itemsHtml = '';
                itemsHtml += '<li class="page-item ' + (cur <= 1 ? 'disabled' : '') + '">' +
                    '<a class="page-link btn-log-page" href="#" data-page="' + (cur - 1) + '" aria-label="Previous">&lsaquo;</a></li>';

                const pages = [];
                for (let p = 1; p <= last; p++) {
                    if (p === 1 || p === last || (p >= cur - 2 && p <= cur + 2)) {
                        pages.push(p);
                    } else if (pages[pages.length - 1] !== '...') {
                        pages.push('...');
                    }
                }

                pages.forEach(function (p) {
                    if (p === '...') {
                        itemsHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    } else if (p === cur) {
                        itemsHtml += '<li class="page-item active"><span class="page-link">' + p + '</span></li>';
                    } else {
                        itemsHtml += '<li class="page-item"><a class="page-link btn-log-page" href="#" data-page="' + p + '">' + p + '</a></li>';
                    }
                });

                itemsHtml += '<li class="page-item ' + (cur >= last ? 'disabled' : '') + '">' +
                    '<a class="page-link btn-log-page" href="#" data-page="' + (cur + 1) + '" aria-label="Next">&rsaquo;</a></li>';

                $('#balanceLogsPagination').html(
                    '<div class="small text-muted">Showing ' + from + ' - ' + to + ' of ' + total + ' entries</div>' +
                    '<nav><ul class="pagination pagination-sm mb-0">' + itemsHtml + '</ul></nav>'
                );
            });
        }

        $(modalEl).on('shown.bs.modal', function () {
            loadOpenList();
        });

        $('a[href="#tabBalanceLogs"]').on('shown.bs.tab', function () {
            loadLogs(1);
        });

        $(document).on('click', '.btn-log-page', function (e) {
            e.preventDefault();
            if ($(this).closest('.page-item').hasClass('disabled')) return;
            const page = parseInt($(this).data('page') || '1', 10);
            if (page >= 1) loadLogs(page);
        });

        $('#filterBalanceLogAction').on('change', function () {
            loadLogs(1);
        });

        $('#filterBalanceLogSearch').on('input', function () {
            clearTimeout(logSearchTimer);
            logSearchTimer = setTimeout(function () {
                loadLogs(1);
            }, 350);
        });

        function submitInlineBalanceQty($input, id, newQty, origQty) {
            $input.prop('disabled', true);
            $.ajax({
                url: cfg.updateUrlPattern.replace('BALANCE_ID', id),
                method: 'PUT',
                data: {
                    _token: cfg.csrfToken,
                    action: 'adjust',
                    qty_sisa: newQty
                }
            }).done(function (res) {
                if (res && res.deleted) {
                    Swal.fire({ icon: 'success', title: 'Dihapus', text: res.message, timer: 1200, showConfirmButton: false });
                    loadOpenList();
                } else {
                    $input.data('orig', newQty).attr('data-orig', newQty);
                    $input.addClass('border-success');
                    setTimeout(function () {
                        $input.removeClass('border-success');
                    }, 900);
                    loadOpenList();
                }
            }).fail(function (xhr) {
                $input.val(origQty);
                Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Gagal memperbarui saldo.' });
            }).always(function () {
                $input.prop('disabled', false);
            });
        }

        $(document).on('keydown', '.inline-balance-qty', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $(this).blur();
            }
        });

        $(document).on('change', '.inline-balance-qty', function () {
            const $input = $(this);
            const id = $input.data('id');
            const origQty = parseInt($input.attr('data-orig') || '0', 10);
            const noLot = $input.data('lot');
            const rawVal = String($input.val() || '').trim();
            const newQty = rawVal === '' ? 0 : parseInt(rawVal, 10);

            if (isNaN(newQty) || newQty < 0) {
                $input.val(origQty);
                return;
            }
            if (newQty === origQty) {
                $input.val(origQty);
                return;
            }

            if (newQty === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Hapus Balance Part Lot ' + noLot + '?',
                    text: 'Mengubah Qty menjadi 0 akan menghapus lot ini dari daftar Balance Part.',
                    showCancelButton: true,
                    confirmButtonColor: '#e74a3b',
                    cancelButtonColor: '#858796',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        submitInlineBalanceQty($input, id, 0, origQty);
                    } else {
                        $input.val(origQty);
                    }
                });
                return;
            }

            submitInlineBalanceQty($input, id, newQty, origQty);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initCreateFormBalance();
        initIndexBalanceModal();
    });
})();
