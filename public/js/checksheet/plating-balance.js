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
        const useBalanceCb = document.getElementById('useBalanceCheckbox');
        const balanceQtyWrapper = document.getElementById('balanceQtyInputWrapper');
        const balanceInInput = document.getElementById('qtyFromBalanceInput');
        const balanceInError = document.getElementById('balanceIncomingError');
        const balanceHiddenInputs = document.getElementById('balanceHiddenInputs');
        const leftoverErrorEl = document.getElementById('leftoverErrorHint');

        if (!config || !form || !itemSelect || !leftoverInput || !balanceInInput) return;

        let activeAbort = null;
        let currentBalances = [];
        let lastFetchKey = '';
        let lastFetchAt = 0;
        let lastScanMode = isScanMode();
        balanceInInput.readOnly = true;

        function isScanMode() {
            const isScannedEl = document.getElementById('isScannedInput');
            return isScannedEl && String(isScannedEl.value) === '1';
        }

        function isUseBalanceEnabled() {
            return !isScanMode() && (!useBalanceCb || useBalanceCb.checked);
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

            if (!isUseBalanceEnabled()) return;

            const eligible = getEligibleBalances();
            let idx = 0;

            for (let i = 0; i < eligible.length; i++) {
                const bal = eligible[i];
                if (bal.qty_sisa > 0) {
                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'balance_usages[' + idx + '][balance_id]';
                    idInput.value = String(bal.id);

                    const qtyInput = document.createElement('input');
                    qtyInput.type = 'hidden';
                    qtyInput.name = 'balance_usages[' + idx + '][qty_used]';
                    qtyInput.value = String(bal.qty_sisa);

                    balanceHiddenInputs.appendChild(idInput);
                    balanceHiddenInputs.appendChild(qtyInput);
                    idx++;
                }
            }
        }

        function validateBalanceIn() {
            if (!isUseBalanceEnabled()) {
                balanceInInput.value = '0';
                balanceInInput.classList.remove('is-invalid');
                if (balanceInError) balanceInError.classList.add('d-none');
                syncFifoHiddenInputs();
                return true;
            }

            const maxAvail = getTotalAvailable();
            if (maxAvail < 1) {
                balanceInInput.value = '0';
                balanceInInput.classList.add('is-invalid');
                if (balanceInError) {
                    balanceInError.textContent = 'Saldo Balance Part tidak tersedia.';
                    balanceInError.classList.remove('d-none');
                }
                if (balanceHiddenInputs) balanceHiddenInputs.innerHTML = '';
                return false;
            }

            balanceInInput.value = String(maxAvail);
            if (parseInt(balanceInInput.value || '0', 10) !== maxAvail) {
                balanceInInput.classList.add('is-invalid');
                if (balanceHiddenInputs) balanceHiddenInputs.innerHTML = '';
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

            const val = parseInt(leftoverInput.value || '0', 10) || 0;
            if (val < 0) {
                leftoverInput.classList.add('is-invalid');
                if (leftoverErrorEl) {
                    leftoverErrorEl.textContent = 'Min. 0 pcs';
                    leftoverErrorEl.classList.remove('d-none');
                }
                return false;
            }

            leftoverInput.classList.remove('is-invalid');
            if (leftoverErrorEl) leftoverErrorEl.classList.add('d-none');
            return true;
        }

        function renderInlineBoxes(resetSelection) {
            const eligible = getEligibleBalances();
            const totalAvail = eligible.reduce((s, b) => s + b.qty_sisa, 0);

            if (balanceInBox) {
                if (!isScanMode() && totalAvail > 0) {
                    const lotLines = eligible
                        .map(b => escapeHtml(b.display_date) + ' / Shf ' + escapeHtml(b.plating_shift) + ' / Lot <strong>' + escapeHtml(b.no_lot) + '</strong> (' + b.qty_sisa + ' pcs)')
                        .join('<br>');
                    if (balanceInHint) {
                        balanceInHint.innerHTML =
                            '<div><strong>Tersedia Balance Part : ' + totalAvail + ' pcs</strong></div>' +
                            '<div class="text-muted mt-1">' + lotLines + '</div>';
                    }

                    balanceInInput.readOnly = true;
                    balanceInInput.setAttribute('min', String(totalAvail));
                    balanceInInput.setAttribute('max', String(totalAvail));
                    if (resetSelection && useBalanceCb) {
                        useBalanceCb.checked = false;
                    }

                    const checked = isUseBalanceEnabled();
                    if (balanceQtyWrapper) {
                        balanceQtyWrapper.classList.toggle('d-none', !checked);
                    }
                    balanceInInput.value = checked ? String(totalAvail) : '0';

                    balanceInBox.classList.remove('d-none');
                } else {
                    balanceInBox.classList.add('d-none');
                    if (useBalanceCb) useBalanceCb.checked = false;
                    if (balanceQtyWrapper) balanceQtyWrapper.classList.add('d-none');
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
                lastFetchKey = '';
                renderInlineBoxes(true);
                return;
            }

            const now = Date.now();
            if (!forceRefresh && lastFetchKey === itemId && (now - lastFetchAt) < 400) {
                return;
            }
            lastFetchKey = itemId;
            lastFetchAt = now;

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

        if (useBalanceCb) {
            useBalanceCb.addEventListener('change', function () {
                const totalAvail = getTotalAvailable();
                if (useBalanceCb.checked && !isScanMode() && totalAvail > 0) {
                    if (balanceQtyWrapper) balanceQtyWrapper.classList.remove('d-none');
                    balanceInInput.value = String(totalAvail);
                    balanceInInput.setAttribute('min', String(totalAvail));
                    balanceInInput.setAttribute('max', String(totalAvail));
                    validateBalanceIn();
                    triggerJudgmentRecalc();
                    setTimeout(validateLeftover, 10);
                } else {
                    if (balanceQtyWrapper) balanceQtyWrapper.classList.add('d-none');
                    balanceInInput.value = '0';
                    validateBalanceIn();
                    triggerJudgmentRecalc();
                    setTimeout(validateLeftover, 10);
                }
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
                    renderInlineBoxes(false);
                });
                if (id === 'noLotInput') {
                    el.addEventListener('input', function () {
                        renderInlineBoxes(false);
                    });
                }
            }
        });

        document.addEventListener('plating:scanModeChanged', function (e) {
            const nextScanMode = (e && e.detail && typeof e.detail.isScanned === 'boolean')
                ? e.detail.isScanned
                : isScanMode();
            const modeChanged = nextScanMode !== lastScanMode;
            lastScanMode = nextScanMode;
            renderInlineBoxes(modeChanged);
        });

        form.addEventListener('reset', function () {
            currentBalances = [];
            lastFetchKey = '';
            lastFetchAt = 0;
            setLeftoverVisible(false);
            if (useBalanceCb) useBalanceCb.checked = false;
            if (balanceQtyWrapper) balanceQtyWrapper.classList.add('d-none');
            balanceInInput.value = '0';
            if (balanceHiddenInputs) balanceHiddenInputs.innerHTML = '';
            if (balanceInBox) balanceInBox.classList.add('d-none');
            validateLeftover();
        });

        form.addEventListener('submit', function (e) {
            if (isScanMode()) {
                if (useBalanceCb) useBalanceCb.checked = false;
                if (balanceQtyWrapper) balanceQtyWrapper.classList.add('d-none');
                balanceInInput.value = '0';
                leftoverInput.value = '';
                if (balanceHiddenInputs) balanceHiddenInputs.innerHTML = '';
                triggerJudgmentRecalc();
                return;
            }

            if (!validateBalanceIn()) {
                e.preventDefault();
                e.stopImmediatePropagation();
                const maxAvail = getTotalAvailable();
                showWarn(
                    'Balance Part Tidak Valid',
                    'Sesuai aturan FIFO, Qty Balance Part wajib digabung penuh (' + maxAvail + ' pcs), tidak boleh diambil sebagian.'
                );
                return;
            }

            if (!validateLeftover()) {
                e.preventDefault();
                e.stopImmediatePropagation();
                showWarn('Balance Part Tidak Valid', 'Qty Balance Part tidak boleh bernilai negatif.');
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
        // Cegah Bootstrap 4 modal focus-trap membajak input di dalam SweetAlert2
        if ($.fn.modal && $.fn.modal.Constructor) {
            $.fn.modal.Constructor.prototype._enforceFocus = function () {};
        }
        let currentOpenPage = 1;
        let currentLogPage = 1;
        let openSearchTimer = null;
        let logSearchTimer = null;

        function renderPagination($container, btnClass, res) {
            const cur = Number(res.current_page || 1);
            const last = Number(res.last_page || 1);
            const from = Number(res.from || 0);
            const to = Number(res.to || 0);
            const total = Number(res.total || 0);

            let itemsHtml = '';
            itemsHtml += '<li class="page-item ' + (cur <= 1 ? 'disabled' : '') + '">' +
                '<a class="page-link ' + btnClass + '" href="#" data-page="' + (cur - 1) + '" aria-label="Previous">&lsaquo;</a></li>';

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
                    itemsHtml += '<li class="page-item"><a class="page-link ' + btnClass + '" href="#" data-page="' + p + '">' + p + '</a></li>';
                }
            });

            itemsHtml += '<li class="page-item ' + (cur >= last ? 'disabled' : '') + '">' +
                '<a class="page-link ' + btnClass + '" href="#" data-page="' + (cur + 1) + '" aria-label="Next">&rsaquo;</a></li>';

            $container.html(
                '<div class="small text-muted">Showing ' + from + ' - ' + to + ' of ' + total + ' entries</div>' +
                '<nav><ul class="pagination pagination-sm mb-0">' + itemsHtml + '</ul></nav>'
            );
        }

        function loadOpenList(page) {
            currentOpenPage = page || 1;
            const $tbody = $('#platingBalanceOpenTbody');
            $tbody.html('<tr><td colspan="7" class="text-center py-3 text-muted">Loading Balance Part data...</td></tr>');

            $.get(cfg.listUrl, {
                page: currentOpenPage,
                per_page: 10,
                search: $('#filterBalanceOpenSearch').val() || ''
            })
                .done(function (res) {
                    const rows = (res && res.balances) ? res.balances : [];
                    const canEditQty = Boolean(res && (res.can_edit_qty !== undefined ? res.can_edit_qty : res.can_manage));
                    if (!rows.length) {
                        $tbody.html('<tr><td colspan="7" class="text-center py-4 text-muted">No Balance Part data available.</td></tr>');
                        $('#balanceOpenPagination').html('');
                        return;
                    }

                    currentOpenPage = Number(res.current_page || currentOpenPage);
                    const startNo = Number(res.from || 1);

                    const html = rows.map(function (b, idx) {
                        const qtyCellHtml = canEditQty
                            ? '<div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">' +
                            '<input type="number" class="form-control form-control-sm text-center font-weight-bold inline-balance-qty" ' +
                            'style="width: 72px; height: 24px; font-size: 0.72rem;" min="0" value="' + b.qty_sisa + '" ' +
                            'data-id="' + b.id + '" data-orig="' + b.qty_sisa + '" data-lot="' + escapeHtml(b.no_lot) + '" ' +
                            'title="Inline edit (enter 0 to remove from Balance Part)">' +
                            '<span class="text-muted">pcs</span>' +
                            '</div>'
                            : '<span class="font-weight-bold text-dark">' + b.qty_sisa + ' pcs</span>';

                        return '<tr>' +
                            '<td>' + (startNo + idx) + '</td>' +
                            '<td class="text-left"><strong>' + escapeHtml(b.item_name) + '</strong><br><small class="text-muted">' + escapeHtml(b.part_number) + '</small></td>' +
                            '<td class="text-left">' + escapeHtml(b.customer || '-') + '</td>' +
                            '<td>' + escapeHtml(b.plating_date) + ' / ' + escapeHtml(b.plating_shift) + ' / <strong>' + escapeHtml(b.no_lot) + '</strong></td>' +
                            '<td>' + qtyCellHtml + '</td>' +
                            '<td class="text-left text-muted" style="max-width: 190px; white-space: normal;">' + escapeHtml(b.remarks || '-') + '</td>' +
                            '<td class="text-nowrap">' + escapeHtml(b.updated_at || '-') + '</td>' +
                            '</tr>';
                    }).join('');
                    $tbody.html(html);
                    renderPagination($('#balanceOpenPagination'), 'btn-open-page', res);
                })
                .fail(function () {
                    $tbody.html('<tr><td colspan="7" class="text-center py-3 text-danger">Failed to load balance data.</td></tr>');
                    $('#balanceOpenPagination').html('');
                });
        }

        const ACTION_LABELS = {
            IN_CHECK: 'From Checksheet',
            IN_MANUAL: 'Manual Input',
            OUT_USED: 'Merged to New Lot',
            RESTORE_DELETE: 'Restored (Lot Deleted)',
            ADJUST_MANUAL: 'Balance Adjustment',
            SUPERSEDED: 'Replaced by Newer',
            VOID: 'Deleted'
        };

        function loadLogs(page) {
            currentLogPage = page || 1;
            const $tbody = $('#platingBalanceLogsTbody');
            $tbody.html('<tr><td colspan="9" class="text-center py-3 text-muted">Loading history...</td></tr>');

            $.get(cfg.logsUrl, {
                page: currentLogPage,
                per_page: 10,
                action_type: $('#filterBalanceLogAction').val() || '',
                search: $('#filterBalanceLogSearch').val() || ''
            }).done(function (res) {
                const logs = (res && res.logs) ? res.logs : [];
                if (!logs.length) {
                    $tbody.html('<tr><td colspan="9" class="text-center py-4 text-muted">No Balance Part update logs yet.</td></tr>');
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
                        '<td class="text-left text-muted" style="max-width: 220px; white-space: normal;">' + escapeHtml(l.description || '-') + '</td>' +
                        '</tr>';
                }).join('');
                $tbody.html(html);
                renderPagination($('#balanceLogsPagination'), 'btn-log-page', res);
            });
        }

        const $manualPanel = $('#manualBalanceFormPanel');
        const $manualForm = $('#manualBalanceForm');
        const $manualItemSelect = $('#manualBalanceItemSelect');

        function initManualItemSearch() {
            if ($manualItemSelect.length && typeof window.initItemSearch === 'function' && !$manualItemSelect[0].dataset.ipsInit) {
                window.initItemSearch('manualBalanceItemSelect', {
                    placeholder: 'Cari Nama Part / Part No / SAP...',
                    maxResults: 50,
                    hideSelect: true
                });
                const $ipsInput = $manualItemSelect.prev('.ips-wrapper').find('.ips-input');
                $ipsInput.addClass('form-control form-control-sm').css({ height: '31px', paddingRight: '28px' });
            }
        }

        function resetManualForm() {
            if (!$manualForm.length) return;
            $manualForm[0].reset();
            $manualItemSelect.val('');
            const $ipsWrap = $manualItemSelect.prev('.ips-wrapper');
            if ($ipsWrap.length) {
                $ipsWrap.find('.ips-input').val('');
                $ipsWrap.find('.ips-clear').hide();
            }
        }

        $('#btnToggleManualBalanceForm').on('click', function () {
            if (!$manualPanel.length) return;
            $('a[href="#tabBalanceOpen"]').tab('show');
            const willOpen = $manualPanel.hasClass('d-none');
            $manualPanel.toggleClass('d-none');
            if (willOpen) {
                initManualItemSearch();
                const $searchInput = $manualItemSelect.prev('.ips-wrapper').find('.ips-input');
                if ($searchInput.length) {
                    $searchInput.focus();
                } else {
                    $manualItemSelect.focus();
                }
            } else {
                resetManualForm();
            }
        });

        $('#btnCancelManualBalance').on('click', function () {
            resetManualForm();
            $manualPanel.addClass('d-none');
        });

        $('#manualBalanceNoLot').on('input', function () {
            const raw = String($(this).val() || '');
            const cleaned = raw.replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
            if (raw !== cleaned) {
                $(this).val(cleaned);
            }
        });

        $manualForm.on('submit', function (e) {
            e.preventDefault();
            if (!cfg.storeUrl) return;

            const itemId = String($manualItemSelect.val() || '').trim();
            const platingDate = String($('#manualBalanceDate').val() || '').trim();
            const platingShift = String($('#manualBalanceShift').val() || '').trim();
            const noLot = String($('#manualBalanceNoLot').val() || '').trim();
            const qtySisa = parseInt(String($('#manualBalanceQty').val() || '0'), 10);
            const remarks = String($('#manualBalanceRemarks').val() || '').trim();

            if (!itemId) {
                Swal.fire({ icon: 'warning', title: 'Item Part Belum Dipilih', text: 'Silakan pilih Item Part Plating terlebih dahulu.' });
                return;
            }
            if (!platingDate || !platingShift || !noLot || isNaN(qtySisa) || qtySisa < 1) {
                Swal.fire({ icon: 'warning', title: 'Data Belum Lengkap', text: 'Pastikan Tanggal Plating, Shift, No Lot, dan Qty Sisa (minimal 1 pcs) sudah diisi.' });
                return;
            }
            if (!/^\d+$/.test(noLot)) {
                Swal.fire({ icon: 'warning', title: 'Format No Lot Salah', text: 'No Lot wajib berupa angka saja (tanpa huruf atau spasi).' });
                $('#manualBalanceNoLot').focus();
                return;
            }
            const maxDate = String($('#manualBalanceDate').attr('max') || '').trim();
            if (maxDate && platingDate > maxDate) {
                Swal.fire({ icon: 'warning', title: 'Tanggal Tidak Valid', text: 'Tanggal Plating tidak boleh melebihi hari ini.' });
                $('#manualBalanceDate').focus();
                return;
            }

            const selectedOpt = $manualItemSelect.find('option:selected');
            const itemLabel = selectedOpt.length ? selectedOpt.text().trim() : '-';
            const dateParts = platingDate.split('-');
            const displayDate = dateParts.length === 3 ? (dateParts[2] + '/' + dateParts[1] + '/' + dateParts[0]) : platingDate;

            Swal.fire({
                icon: 'question',
                title: 'Konfirmasi Saldo Manual',
                html: '<div class="text-left small">' +
                    '<div class="mb-1"><strong>Item Part:</strong> ' + escapeHtml(itemLabel) + '</div>' +
                    '<div class="mb-1"><strong>Prod. Date / Shift / Lot:</strong> ' + escapeHtml(displayDate) + ' / Shift ' + escapeHtml(platingShift) + ' / <strong>' + escapeHtml(noLot) + '</strong></div>' +
                    '<div class="mb-1"><strong>Qty Sisa:</strong> <span class="text-primary font-weight-bold">' + qtySisa.toLocaleString('id-ID') + ' pcs</span></div>' +
                    '<div><strong>Keterangan:</strong> ' + escapeHtml(remarks || 'Saldo awal / sisa fisik manual') + '</div>' +
                    '</div>',
                showCancelButton: true,
                confirmButtonColor: '#4e73df',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Simpan Saldo',
                cancelButtonText: 'Periksa Lagi'
            }).then(function (result) {
                if (!result.isConfirmed) return;

                const $btnSave = $('#btnSaveManualBalance');
                const origHtml = $btnSave.html();
                $btnSave.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

                $.ajax({
                    url: cfg.storeUrl,
                    method: 'POST',
                    data: {
                        _token: cfg.csrfToken,
                        item_id: itemId,
                        plating_date: platingDate,
                        plating_shift: platingShift,
                        no_lot: noLot,
                        qty_sisa: qtySisa,
                        remarks: remarks
                    }
                }).done(function (res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: (res && res.message) ? res.message : 'Saldo Balance Part manual berhasil disimpan.',
                        timer: 1400,
                        showConfirmButton: false
                    });
                    resetManualForm();
                    loadOpenList();
                    const $searchInput = $manualItemSelect.prev('.ips-wrapper').find('.ips-input');
                    if ($searchInput.length) $searchInput.focus();
                }).fail(function (xhr) {
                    let msg = xhr.responseJSON?.message || 'Gagal menyimpan saldo manual.';
                    const errors = xhr.responseJSON?.errors;
                    if (errors && typeof errors === 'object') {
                        const firstKey = Object.keys(errors)[0];
                        if (firstKey && Array.isArray(errors[firstKey]) && errors[firstKey][0]) {
                            msg = errors[firstKey][0];
                        }
                    }
                    Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
                }).always(function () {
                    $btnSave.prop('disabled', false).html(origHtml);
                });
            });
        });

        $(modalEl).on('shown.bs.modal', function () {
            loadOpenList(1);
        });

        $(document).on('click', '.btn-open-page', function (e) {
            e.preventDefault();
            if ($(this).closest('.page-item').hasClass('disabled')) return;
            const page = parseInt($(this).data('page') || '1', 10);
            if (page >= 1) loadOpenList(page);
        });

        $(modalEl).on('hidden.bs.modal', function () {
            if ($manualPanel.length) {
                resetManualForm();
                $manualPanel.addClass('d-none');
            }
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

        $('#filterBalanceOpenSearch').on('input', function () {
            clearTimeout(openSearchTimer);
            openSearchTimer = setTimeout(function () {
                loadOpenList(1);
            }, 350);
        });

        $('#filterBalanceLogSearch').on('input', function () {
            clearTimeout(logSearchTimer);
            logSearchTimer = setTimeout(function () {
                loadLogs(1);
            }, 350);
        });

        function submitInlineBalanceQty($input, id, newQty, origQty, remarks) {
            $input.prop('disabled', true);
            $.ajax({
                url: cfg.updateUrlPattern.replace('BALANCE_ID', id),
                method: 'PUT',
                data: {
                    _token: cfg.csrfToken,
                    action: 'adjust',
                    qty_sisa: newQty,
                    remarks: remarks
                }
            }).done(function (res) {
                if (res && res.deleted) {
                    Swal.fire({ icon: 'success', title: 'Dihapus', text: res.message, timer: 1200, showConfirmButton: false });
                    loadOpenList(currentOpenPage);
                } else {
                    $input.data('orig', newQty).attr('data-orig', newQty);
                    $input.addClass('border-success');
                    setTimeout(function () {
                        $input.removeClass('border-success');
                    }, 900);
                    loadOpenList(currentOpenPage);
                }
            }).fail(function (xhr) {
                $input.val(origQty);
                let msg = xhr.responseJSON?.message || 'Gagal memperbarui saldo.';
                const errors = xhr.responseJSON?.errors;
                if (errors && typeof errors === 'object') {
                    const firstKey = Object.keys(errors)[0];
                    if (firstKey && Array.isArray(errors[firstKey]) && errors[firstKey][0]) {
                        msg = errors[firstKey][0];
                    }
                }
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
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

            const isDelete = newQty === 0;
            Swal.fire({
                icon: isDelete ? 'warning' : 'question',
                title: isDelete
                    ? 'Hapus Balance Part Lot ' + noLot + '?'
                    : 'Koreksi Balance Part Lot ' + noLot + '?',
                text: isDelete
                    ? 'Mengubah Qty menjadi 0 akan menghapus lot ini dari daftar Balance Part.'
                    : 'Ubah Qty sisa dari ' + origQty + ' pcs menjadi ' + newQty + ' pcs?',
                input: 'text',
                inputLabel: 'Alasan Perubahan (Wajib)',
                inputPlaceholder: isDelete
                    ? 'Contoh: Part NG/jatuh, salah input, habis dipakai...'
                    : 'Contoh: Salah hitung fisik, part NG/jatuh, ambil sample...',
                inputAttributes: {
                    maxlength: 255,
                    autocomplete: 'off'
                },
                inputValidator: function (value) {
                    if (String(value || '').trim().length < 3) {
                        return 'Alasan perubahan wajib diisi (minimal 3 karakter).';
                    }
                    return null;
                },
                showCancelButton: true,
                focusConfirm: false,
                confirmButtonColor: isDelete ? '#e74a3b' : '#4e73df',
                cancelButtonColor: '#858796',
                confirmButtonText: isDelete ? 'Ya, Hapus' : 'Ya, Simpan',
                cancelButtonText: 'Batal',
                didOpen: function () {
                    $(document).off('focusin.bs.modal');
                    const swalInput = Swal.getInput ? Swal.getInput() : null;
                    if (swalInput) {
                        swalInput.focus();
                    }
                }
            }).then(function (result) {
                if (result.isConfirmed) {
                    submitInlineBalanceQty($input, id, newQty, origQty, String(result.value || '').trim());
                } else {
                    $input.val(origQty);
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initCreateFormBalance();
        initIndexBalanceModal();
    });
})();
