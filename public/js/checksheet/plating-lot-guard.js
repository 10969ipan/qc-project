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

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function promptSameOperatorReason(initials, shift, onConfirmed) {
        const msg = 'Data lot ini sudah pernah diinput dengan Inisial (' + initials + ') dan Shift ' + shift +
            ' pada tanggal yang sama. Jika tetap ingin melanjutkan, wajib isi alasan (akan tampil di Keterangan).';
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'info',
                title: 'Alasan Lanjutkan Lot',
                text: msg,
                input: 'text',
                inputLabel: 'Alasan Melanjutkan Lot (Wajib)',
                inputPlaceholder: 'Contoh: Keranjang terpisah, part susulan, sambung check...',
                inputAttributes: {
                    maxlength: 255,
                    autocomplete: 'off'
                },
                inputValidator: function (value) {
                    if (String(value || '').trim().length < 3) {
                        return 'Alasan wajib diisi minimal 3 karakter.';
                    }
                    return null;
                },
                showCancelButton: true,
                confirmButtonColor: '#4e73df',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Lanjutkan Lot',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) {
                    onConfirmed(String(result.value || '').trim());
                }
            });
        } else {
            const val = window.prompt(msg + '\n\nMasukkan alasan (min. 3 karakter):');
            if (val !== null && val.trim().length >= 3) {
                onConfirmed(val.trim());
            }
        }
    }

    function ensureHintEl(lotInput) {
        let hint = lotInput.parentElement.querySelector('.lot-conflict-warning');
        if (!hint) {
            hint = document.createElement('div');
            hint.className = 'lot-conflict-warning font-weight-bold d-none mt-1';
            hint.style.fontSize = '0.68rem';
            hint.style.lineHeight = '1.25';
            lotInput.parentElement.appendChild(hint);
        }
        return hint;
    }

    function clearWarningState(lotInput, hint) {
        hint.classList.add('d-none');
        hint.classList.remove('d-block', 'text-warning', 'text-danger', 'text-primary', 'text-muted');
        hint.innerHTML = '';
        lotInput.classList.remove('border-warning', 'border-danger', 'border-primary');
    }

    function bindConflictChecker(lotInputSelector, selectors) {
        const lotInput = document.querySelector(lotInputSelector);
        if (!lotInput || lotInput.dataset.lotGuardBound === '1') return;

        const checkUrl = lotInput.dataset.checkLotUrl;
        if (!checkUrl) return;

        lotInput.dataset.lotGuardBound = '1';
        const moduleLabel = lotInput.dataset.moduleLabel || 'Plating Checksheet';
        const form = lotInput.closest('form');
        const hint = ensureHintEl(lotInput);
        const continuedInput = form ? form.querySelector('#continuedFromIdInput') : null;
        const bannerEl = document.getElementById('continueLotBanner');
        const bannerTitleEl = document.getElementById('continueBannerTitle');
        const bannerSummaryEl = document.getElementById('continueBannerSummary');
        const cancelContinueBtn = document.getElementById('btnCancelContinueMode');

        let conflictInfo = null;
        let activeContinueContext = null;
        let checkSeq = 0;
        let lastCheckedKey = '';

        let confirmSharedLotInput = form ? form.querySelector('input[name="confirm_shared_lot"]') : null;
        if (form && !confirmSharedLotInput) {
            confirmSharedLotInput = document.createElement('input');
            confirmSharedLotInput.type = 'hidden';
            confirmSharedLotInput.name = 'confirm_shared_lot';
            confirmSharedLotInput.value = '0';
            form.appendChild(confirmSharedLotInput);
        }

        let sameOpReasonInput = form ? form.querySelector('input[name="same_operator_reason"]') : null;
        if (form && !sameOpReasonInput) {
            sameOpReasonInput = document.createElement('input');
            sameOpReasonInput.type = 'hidden';
            sameOpReasonInput.name = 'same_operator_reason';
            sameOpReasonInput.value = '';
            form.appendChild(sameOpReasonInput);
        }

        function setSameOperatorReason(reason) {
            const clean = String(reason || '').trim();
            if (sameOpReasonInput) {
                sameOpReasonInput.value = clean;
            }
            if (!form) return;
            const remarksEl = form.querySelector('textarea[name="remarks"], input[name="remarks"]');
            if (!remarksEl) return;

            const current = String(remarksEl.value || '').replace(/\n?\[Continue Lot:[^\]]*\]/g, '').trim();
            if (clean === '') {
                remarksEl.value = current;
                return;
            }
            const tag = '[Continue Lot: ' + clean + ']';
            remarksEl.value = current ? (current + '\n' + tag) : tag;
        }

        function hasSameOperatorReason() {
            const hiddenVal = sameOpReasonInput ? String(sameOpReasonInput.value || '').trim() : '';
            if (hiddenVal.length >= 3) return true;
            if (!form) return false;
            const remarksEl = form.querySelector('textarea[name="remarks"], input[name="remarks"]');
            return Boolean(remarksEl && String(remarksEl.value || '').trim().length >= 3);
        }

        function setConfirmSharedLot(enabled) {
            if (confirmSharedLotInput) {
                confirmSharedLotInput.value = enabled ? '1' : '0';
            }
        }

        function getCurrentQcIdentity() {
            if (!form) return { date: '', shift: '', initials: '' };
            const qDateEl = form.querySelector('input[name="date"]');
            const qShiftEl = form.querySelector('select[name="shift"], #shiftInput');
            const qInitEl = form.querySelector('#operatorInitialsInput, input[name="operator_initials"]');
            return {
                date: qDateEl ? String(qDateEl.value || '').trim().slice(0, 10) : '',
                shift: qShiftEl ? String(qShiftEl.value || '').trim() : '',
                initials: qInitEl ? String(qInitEl.value || '').trim().toUpperCase() : ''
            };
        }

        function normalizeInitialsKey(val) {
            return String(val || '').replace(/[^a-zA-Z]/g, '').toUpperCase();
        }

        function findSameOperatorShiftMatch(ctx) {
            if (!ctx || !Array.isArray(ctx.existing_operators)) return null;
            const curr = getCurrentQcIdentity();
            const currInitKey = normalizeInitialsKey(curr.initials);
            if (!curr.date || !curr.shift || !currInitKey) return null;

            return ctx.existing_operators.find(function (op) {
                return String(op.date || '') === curr.date &&
                    String(op.shift || '') === curr.shift &&
                    normalizeInitialsKey(op.initials) === currInitKey;
            }) || null;
        }

        function applyIdentityLocks(lock) {
            if (!form || !continuedInput) return;

            const readonlySelectors = [
                '#injectionDateInput',
                '#injectionInitialsInput',
                '#platingDateInput',
                '#noLotInput',
                '#sapCodeInput'
            ];
            readonlySelectors.forEach(function (sel) {
                const el = form.querySelector(sel);
                if (!el) return;
                el.readOnly = lock;
                el.style.backgroundColor = lock ? '#eaecf4' : '';
            });

            const pointerLockSelectors = [
                '#itemSelect',
                '#injectionShiftInput',
                '#platingShiftInput',
                '#btnScanQR'
            ];
            pointerLockSelectors.forEach(function (sel) {
                const el = form.querySelector(sel);
                if (!el) return;
                el.style.pointerEvents = lock ? 'none' : '';
                el.style.backgroundColor = lock ? '#eaecf4' : '';
                if (lock) {
                    el.setAttribute('tabindex', '-1');
                } else {
                    el.removeAttribute('tabindex');
                }
            });

            // Kunci juga widget autocomplete item-search (.ips-wrapper) agar tidak bisa diganti
            const ipsWrapper = form.querySelector('.ips-wrapper');
            if (ipsWrapper) {
                ipsWrapper.style.pointerEvents = lock ? 'none' : '';
                const ipsInput = ipsWrapper.querySelector('.ips-input');
                const ipsClear = ipsWrapper.querySelector('.ips-clear');
                if (ipsInput) {
                    ipsInput.readOnly = lock;
                    ipsInput.style.backgroundColor = lock ? '#eaecf4' : '';
                }
                if (ipsClear) {
                    ipsClear.style.display = lock ? 'none' : ((ipsInput && ipsInput.value) ? 'block' : 'none');
                }
            }
        }

        function activateContinueMode(ctx) {
            if (!form || !continuedInput || !ctx || !ctx.lot_template) return;

            const sameMatch = findSameOperatorShiftMatch(ctx);
            if (sameMatch && !hasSameOperatorReason()) {
                promptSameOperatorReason(sameMatch.initials, sameMatch.shift, function (reason) {
                    setSameOperatorReason(reason);
                    applyContinueModeContext(ctx);
                });
                return;
            }

            applyContinueModeContext(ctx);
        }

        function applyContinueModeContext(ctx) {
            const tpl = ctx.lot_template;
            activeContinueContext = ctx;
            conflictInfo = null;
            continuedInput.value = String(ctx.root_id || '');

            const itemEl = form.querySelector('#itemSelect');
            const injDateEl = form.querySelector('#injectionDateInput');
            const injShiftEl = form.querySelector('#injectionShiftInput');
            const injInitEl = form.querySelector('#injectionInitialsInput');
            const platDateEl = form.querySelector('#platingDateInput');
            const platShiftEl = form.querySelector('#platingShiftInput');

            if (itemEl && tpl.item_id && String(itemEl.value) !== String(tpl.item_id)) {
                itemEl.value = String(tpl.item_id);
                itemEl.dispatchEvent(new Event('change', { bubbles: true }));
                if (window.jQuery) {
                    window.jQuery(itemEl).trigger('change');
                }
            } else if (itemEl && tpl.item_id) {
                const selectedOpt = itemEl.options[itemEl.selectedIndex];
                const ipsInput = form.querySelector('.ips-wrapper .ips-input');
                if (selectedOpt && ipsInput) {
                    ipsInput.value = selectedOpt.text.trim();
                }
            }

            if (injDateEl && tpl.injection_date) injDateEl.value = tpl.injection_date;
            if (injShiftEl && tpl.injection_shift) injShiftEl.value = tpl.injection_shift;
            if (injInitEl) injInitEl.value = tpl.injection_initials || '';
            if (platDateEl && tpl.plating_date) platDateEl.value = tpl.plating_date;
            if (platShiftEl && tpl.plating_shift) platShiftEl.value = tpl.plating_shift;
            lotInput.value = tpl.no_lot || lotInput.value;

            applyIdentityLocks(true);
            lotInput.dispatchEvent(new Event('change', { bubbles: true }));

            clearWarningState(lotInput, hint);
            hint.textContent = 'Continuation #' + ctx.next_stage;
            hint.classList.remove('d-none');
            hint.classList.add('d-block', 'text-muted');

            if (bannerEl) {
                if (bannerTitleEl) {
                    bannerTitleEl.textContent = 'Continuation Mode Lot ' + (tpl.no_lot || '-') + ' (#' + ctx.next_stage + ')';
                }
                if (bannerSummaryEl) {
                    bannerSummaryEl.textContent = '• Previous: ' + (ctx.stage_count || 1) + 'x check (' + (ctx.total_accumulated_qty || 0) + ' pcs)';
                }
                bannerEl.classList.remove('d-none');
            }
        }

        function exitContinueMode(options) {
            const opts = options || {};
            activeContinueContext = null;
            if (continuedInput) continuedInput.value = '';
            setSameOperatorReason('');
            applyIdentityLocks(false);
            if (bannerEl) bannerEl.classList.add('d-none');
            clearWarningState(lotInput, hint);

            if (!opts.silent) {
                lotInput.value = '';
                if (!lotInput.disabled) {
                    lotInput.focus();
                }
            }
        }

        function getCurrentLotKey() {
            const itemEl = form ? form.querySelector(selectors.item) : document.querySelector(selectors.item);
            const dateEl = form ? form.querySelector(selectors.date) : document.querySelector(selectors.date);
            const shiftEl = form ? form.querySelector(selectors.shift) : document.querySelector(selectors.shift);

            const itemId = itemEl ? String(itemEl.value || '').trim() : '';
            const rawDate = dateEl ? String(dateEl.value || '').trim() : '';
            const prodDate = rawDate ? rawDate.slice(0, 10) : '';
            const prodShift = shiftEl ? String(shiftEl.value || '').trim() : '';
            const noLot = lotInput.value.trim();

            if (!itemId || !prodDate || !prodShift || !noLot || noLot === '-') {
                return null;
            }

            return {
                key: itemId + '|' + prodDate + '|' + prodShift + '|' + noLot,
                itemId: itemId,
                prodDate: prodDate,
                prodShift: prodShift,
                noLot: noLot
            };
        }

        function invalidatePendingState() {
            if (activeContinueContext && continuedInput && continuedInput.value) {
                return;
            }
            checkSeq++;
            conflictInfo = null;
            lastCheckedKey = '';
            setConfirmSharedLot(false);
            clearWarningState(lotInput, hint);
        }

        async function runCheck() {
            if (activeContinueContext && continuedInput && continuedInput.value) {
                return;
            }

            const lotMeta = getCurrentLotKey();
            const ignoreId = lotInput.dataset.ignoreId || '';

            if (!lotMeta) {
                conflictInfo = null;
                lastCheckedKey = '';
                setConfirmSharedLot(false);
                clearWarningState(lotInput, hint);
                return;
            }

            const mySeq = ++checkSeq;

            try {
                const params = new URLSearchParams({
                    item_id: lotMeta.itemId,
                    plating_date: lotMeta.prodDate,
                    plating_shift: lotMeta.prodShift,
                    no_lot: lotMeta.noLot
                });
                if (ignoreId) params.set('ignore_id', ignoreId);

                const res = await fetch(checkUrl + '?' + params.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok || mySeq !== checkSeq) return;

                const data = await res.json();
                if (mySeq !== checkSeq || (activeContinueContext && continuedInput && continuedInput.value)) {
                    return;
                }

                lastCheckedKey = lotMeta.key;
                clearWarningState(lotInput, hint);

                if (data && data.duplicate_same_part) {
                    conflictInfo = data;
                    lotInput.classList.add('border-danger');
                    hint.classList.remove('d-none');
                    hint.classList.add('d-block', 'text-danger');

                    if (data.allow_continue && continuedInput) {
                        hint.innerHTML =
                            '<div>Lot sudah ada (' + escapeHtml(data.stage_count || 1) + 'x • ' + escapeHtml(data.total_accumulated_qty || 0) + ' pcs)</div>' +
                            '<button type="button" class="lot-min-btn mt-1 btn-activate-continue-lot">' +
                            'Continue Lot (#' + escapeHtml(data.next_stage || 2) + ')' +
                            '</button>';
                        const btnCont = hint.querySelector('.btn-activate-continue-lot');
                        if (btnCont) {
                            btnCont.addEventListener('click', function () {
                                activateContinueMode(data);
                            });
                        }
                    } else {
                        const ownerNote = data.owner_summary ? ' (' + data.owner_summary + ')' : '';
                        hint.textContent = '⚠ Data untuk Part, Tanggal, Shift, dan No Lot ini sudah ada (hanya boleh 1 data).' + ownerNote;
                    }
                } else if (data && data.conflict) {
                    conflictInfo = data;
                    const partLabel = data.part_number ? (data.part_name + ' (' + data.part_number + ')') : data.part_name;
                    const ownerHtml = data.owner_summary
                        ? '<div class="mt-1 font-weight-normal text-dark">' + escapeHtml(data.owner_summary) + '</div>'
                        : '';
                    hint.classList.remove('d-none');
                    hint.classList.add('d-block', 'text-danger');
                    lotInput.classList.add('border-danger');

                    if (data.allow_shared_lot_override) {
                        hint.innerHTML =
                            '<div>⚠ Tgl/Shift/No Lot ini sudah dipakai part lain: ' + escapeHtml(partLabel) + '.</div>' +
                            ownerHtml +
                            '<button type="button" class="lot-min-btn mt-1 btn-confirm-shared-lot">' +
                            'Continue (Same Set / Lot)' +
                            '</button>';
                        const btnShared = hint.querySelector('.btn-confirm-shared-lot');
                        if (btnShared) {
                            btnShared.addEventListener('click', function () {
                                setConfirmSharedLot(true);
                                conflictInfo = null;
                                clearWarningState(lotInput, hint);
                                lotInput.classList.add('border-primary');
                                hint.classList.remove('d-none');
                                hint.classList.add('d-block', 'text-primary');
                                hint.innerHTML = '<div>✓ Dikonfirmasi satu set / lot sama dengan ' + escapeHtml(partLabel) + '.</div>';
                            });
                        }
                    } else {
                        hint.innerHTML =
                            '<div>⚠ Tgl/Shift/No Lot ini sudah dipakai part lain: <strong>' + escapeHtml(partLabel) + '</strong> (tidak dapat digunakan).</div>' +
                            ownerHtml;
                    }
                } else {
                    conflictInfo = null;
                }
            } catch (e) {
                // Silent fail agar tidak mengganggu input operator
            }
        }

        function sanitizeLotInput() {
            const raw = String(lotInput.value || '');
            const cleaned = raw.replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
            if (raw !== cleaned) {
                lotInput.value = cleaned;
            }
        }

        const debouncedCheck = debounce(runCheck, 300);

        lotInput.addEventListener('input', function () {
            sanitizeLotInput();
            invalidatePendingState();
            debouncedCheck();
        });
        lotInput.addEventListener('change', function () {
            sanitizeLotInput();
            runCheck();
        });

        const itemEl = form ? form.querySelector(selectors.item) : document.querySelector(selectors.item);
        const dateEl = form ? form.querySelector(selectors.date) : document.querySelector(selectors.date);
        const shiftEl = form ? form.querySelector(selectors.shift) : document.querySelector(selectors.shift);

        function onContextFieldChange() {
            const isScanActive = form && form.querySelector('#isScannedInput')?.value === '1';
            if (isScanActive) {
                return;
            }
            invalidatePendingState();
            runCheck();
        }

        if (itemEl) {
            itemEl.addEventListener('change', onContextFieldChange);
            if (window.jQuery) {
                window.jQuery(itemEl).on('change.lotGuard', onContextFieldChange);
            }
        }
        if (dateEl) dateEl.addEventListener('change', onContextFieldChange);
        if (shiftEl) shiftEl.addEventListener('change', onContextFieldChange);

        if (cancelContinueBtn && continuedInput) {
            cancelContinueBtn.addEventListener('click', function () {
                exitContinueMode({ silent: false });
            });
        }

        if (form && continuedInput) {
            // Pertahankan penguncian identitas lot saat tombol Start timer diklik
            const startTimerBtn = document.getElementById('startTimerBtn');
            if (startTimerBtn) {
                startTimerBtn.addEventListener('click', function () {
                    if (activeContinueContext && continuedInput.value) {
                        setTimeout(function () {
                            applyIdentityLocks(true);
                            const lineEl = form.querySelector('#lineSelect');
                            if (lineEl && !lineEl.disabled) {
                                lineEl.focus();
                            }
                        }, 20);
                    }
                });
            }

            // Cek real-time jika operator mengganti Inisial QC / Shift QC saat Mode Lanjutan aktif
            const qcInitEl = form.querySelector('#operatorInitialsInput, input[name="operator_initials"]');
            const qcShiftEl = form.querySelector('select[name="shift"], #shiftInput');
            const qcDateEl = form.querySelector('input[name="date"]');

            function checkOperatorConflictWhileContinuing() {
                if (!activeContinueContext || !continuedInput.value) return;
                const sameMatch = findSameOperatorShiftMatch(activeContinueContext);
                if (sameMatch && !hasSameOperatorReason()) {
                    promptSameOperatorReason(sameMatch.initials, sameMatch.shift, function (reason) {
                        setSameOperatorReason(reason);
                    });
                }
            }

            if (qcInitEl) qcInitEl.addEventListener('change', checkOperatorConflictWhileContinuing);
            if (qcShiftEl) qcShiftEl.addEventListener('change', checkOperatorConflictWhileContinuing);
            if (qcDateEl) qcDateEl.addEventListener('change', checkOperatorConflictWhileContinuing);
        }

        function buildConflictTableHtml(rows, footerNote) {
            const thStyle = 'width: 32%; background-color: #f8fafc; color: #64748b; font-weight: 600;';
            const trs = rows.map(function (r) {
                return '<tr><th class="align-middle py-1 px-2" style="' + thStyle + '">' + escapeHtml(r[0]) + '</th>' +
                    '<td class="align-middle py-1 px-2 text-dark">' + r[1] + '</td></tr>';
            }).join('');
            return '<div class="table-responsive rounded border">' +
                '<table class="table table-sm table-bordered mb-0 text-left" style="font-size: 0.78rem;">' +
                '<tbody>' + trs + '</tbody></table></div>' +
                (footerNote ? '<div class="small text-muted mt-2">' + escapeHtml(footerNote) + '</div>' : '');
        }

        function appendOwnerRows(rows, info) {
            if (info && info.owner && typeof info.owner === 'object') {
                rows.push(['Tgl Check', escapeHtml(info.owner.qc_date || '-')]);
                rows.push(['Shift Check', escapeHtml(info.owner.qc_shift || '-')]);
                rows.push(['Inspector', escapeHtml(info.owner.inspector || '-')]);
                rows.push(['Meja', escapeHtml(info.owner.line || '-')]);
                return;
            }
            if (info && info.owner_summary) {
                rows.push(['Diinput QC', escapeHtml(String(info.owner_summary).replace(/^Diinput QC:\s*/i, ''))]);
            }
        }

        function showConflictBlockAlert() {
            if (conflictInfo && conflictInfo.duplicate_same_part) {
                const isContinue = Boolean(conflictInfo.allow_continue && continuedInput);
                const ownerClean = conflictInfo.owner_summary
                    ? String(conflictInfo.owner_summary).replace(/^Diinput QC:\s*/i, '')
                    : '';
                if (typeof Swal !== 'undefined') {
                    if (isContinue) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Data Lot Sudah Ada',
                            text: 'Klik "Continue Lot" di bawah kolom No Lot untuk melanjutkan lot ini.'
                        });
                    } else {
                        const rows = [['Status', '<strong class="text-danger">Lot sudah tercatat</strong>']];
                        appendOwnerRows(rows, conflictInfo);
                        Swal.fire({
                            icon: 'error',
                            title: 'Data Lot Sudah Ada',
                            html: buildConflictTableHtml(rows, 'Hanya boleh 1 data untuk Part, Tanggal, Shift, dan No Lot yang sama.')
                        });
                    }
                } else {
                    window.alert('Data Lot Sudah Ada' + (ownerClean ? ' (' + ownerClean + ')' : ''));
                }
                lotInput.focus();
                return true;
            }

            if (conflictInfo) {
                const partLabel = conflictInfo.part_number
                    ? (conflictInfo.part_name + ' (' + conflictInfo.part_number + ')')
                    : conflictInfo.part_name;
                const ownerClean = conflictInfo.owner_summary
                    ? String(conflictInfo.owner_summary).replace(/^Diinput QC:\s*/i, '')
                    : '';
                if (typeof Swal !== 'undefined') {
                    const rows = [['Dipakai Part', '<strong>' + escapeHtml(partLabel) + '</strong>']];
                    appendOwnerRows(rows, conflictInfo);
                    const footerNote = conflictInfo.allow_shared_lot_override
                        ? 'Klik "Continue (Same Set / Lot)" di bawah kolom No Lot jika masih satu set/lot.'
                        : 'Tgl/Shift/No Lot tidak dapat dipakai ulang.';
                    Swal.fire({
                        icon: 'error',
                        title: 'No Lot Sudah Digunakan',
                        html: buildConflictTableHtml(rows, footerNote)
                    });
                } else {
                    window.alert('No Lot sudah digunakan oleh ' + partLabel + (ownerClean ? ' (' + ownerClean + ')' : ''));
                }
                lotInput.focus();
                return true;
            }

            return false;
        }

        if (form) {
            form.addEventListener('reset', function () {
                conflictInfo = null;
                lastCheckedKey = '';
                setConfirmSharedLot(false);
                if (activeContinueContext) {
                    exitContinueMode({ silent: true });
                } else {
                    clearWarningState(lotInput, hint);
                }
            });

            form.addEventListener('submit', function (e) {
                // Abaikan pengecekan lot hanya jika benar-benar dalam mode Scan QR (is_scanned=1 DAN qrcode terisi)
                const isScannedEl = form.querySelector('#isScannedInput, input[name="is_scanned"]');
                const qrEl = form.querySelector('#qrcodeInput, input[name="qrcode"]');
                const hasQr = qrEl && String(qrEl.value || '').trim() !== '';
                if (isScannedEl && String(isScannedEl.value) === '1' && hasQr) {
                    if (activeContinueContext) {
                        exitContinueMode({ silent: true });
                    }
                    return;
                }

                // 0. Jika sedang Mode Lanjutan Lot dengan Inisial & Shift QC sama di tanggal sama: wajib isi alasan di Keterangan
                if (activeContinueContext && continuedInput && continuedInput.value) {
                    const sameMatch = findSameOperatorShiftMatch(activeContinueContext);
                    if (sameMatch && !hasSameOperatorReason()) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        promptSameOperatorReason(sameMatch.initials, sameMatch.shift, function (reason) {
                            setSameOperatorReason(reason);
                            if (typeof form.requestSubmit === 'function') {
                                form.requestSubmit();
                            } else if (window.jQuery) {
                                window.jQuery(form).trigger('submit');
                            } else {
                                form.submit();
                            }
                        });
                        return;
                    }
                    return;
                }

                // 1. Jika ada konflik yang sudah terdeteksi, blokir langsung
                if (showConflictBlockAlert()) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    return;
                }

                // 2. Jika operator langsung klik Simpan sebelum debounce check selesai, tunggu hasil cek dulu agar timer tidak terhenti sia-sia
                const currentLotMeta = getCurrentLotKey();
                if (currentLotMeta && lastCheckedKey !== currentLotMeta.key) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    runCheck().then(function () {
                        if (!showConflictBlockAlert()) {
                            lastCheckedKey = currentLotMeta.key;
                            if (typeof form.requestSubmit === 'function') {
                                form.requestSubmit();
                            } else if (window.jQuery) {
                                window.jQuery(form).trigger('submit');
                            } else {
                                form.submit();
                            }
                        }
                    });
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
})();
