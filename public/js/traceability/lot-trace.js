(function ($) {
    'use strict';

    const state = {
        date: '',
        shift: '',
        lotNo: '',
        partName: '',
        partNumber: '',
        scope: 'aktual'
    };

    let currentXhr = null;

    const TABLE_STYLE = 'font-size: 0.76rem;';
    const LABEL_STYLE = 'width: 32%; background-color: #f8fafc; color: #64748b; font-weight: 600;';

    function escapeHtml(str) {
        if (str === null || str === undefined) return '-';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDisplayDate(isoDate) {
        if (!isoDate) return '-';
        const parts = String(isoDate).split('-');
        if (parts.length === 3) {
            return parts[2] + '/' + parts[1] + '/' + parts[0];
        }
        return isoDate;
    }

    function judgmentBadge(judgment) {
        const val = String(judgment || '-').trim().toUpperCase();
        if (val === 'OK') return '<span class="text-success font-weight-bold">OK</span>';
        if (val === 'NG') return '<span class="text-danger font-weight-bold">NG</span>';
        return '<span class="text-muted font-weight-bold">' + escapeHtml(val) + '</span>';
    }

    function inlineDetailLink(url) {
        if (!url) return '';
        return '<a href="' + escapeHtml(url) + '" target="_blank" class="text-dark font-weight-bold ml-3 text-nowrap" style="text-decoration: underline; font-size: 0.72rem;">View Data</a>';
    }

    function emptyState(text) {
        return '<div class="text-muted small text-center py-4">' + text + '</div>';
    }

    // Tabel 2 kolom label : nilai (mendukung baris splitRows 2 kolom menyatu dalam tabel yang sama),
    // dengan link "Lihat Data" di pojok kanan bawah.
    function kvTable(pairs, detailUrl) {
        const hasSplit = pairs.some(function (p) { return Array.isArray(p[1]); });
        const lastIdx = pairs.length - 1;
        const linkHtml = inlineDetailLink(detailUrl);
        const rowsHtml = pairs.map(function (p, i) {
            const label = p[0];
            const val = p[1];
            const isLast = i === lastIdx;

            if (Array.isArray(val)) {
                return val.map(function (cols, rIdx) {
                    const thHtml = rIdx === 0
                        ? '<th class="align-middle py-1 px-2" rowspan="' + val.length + '" style="' + LABEL_STYLE + '">' + label + '</th>'
                        : '';
                    const isLastSubRow = isLast && rIdx === val.length - 1;
                    const secondColHtml = (isLastSubRow && linkHtml)
                        ? '<div class="d-flex justify-content-between align-items-center"><span>' + cols[1] + '</span>' + linkHtml + '</div>'
                        : cols[1];
                    return '<tr>' + thHtml +
                        '<td class="align-middle py-1 px-2 text-gray-800">' + cols[0] + '</td>' +
                        '<td class="align-middle py-1 px-2 text-gray-800">' + secondColHtml + '</td>' +
                        '</tr>';
                }).join('');
            }

            const colspanAttr = hasSplit ? ' colspan="2"' : '';
            const valHtml = (isLast && linkHtml)
                ? '<div class="d-flex justify-content-between align-items-end"><div>' + val + '</div>' + linkHtml + '</div>'
                : val;
            return '<tr><th class="align-middle py-1 px-2" style="' + LABEL_STYLE + '">' + label + '</th>' +
                '<td' + colspanAttr + ' class="align-middle py-1 px-2 text-gray-800">' + valHtml + '</td></tr>';
        }).join('');
        return '<table class="table table-sm table-bordered mb-0" style="' + TABLE_STYLE + '"><tbody>' + rowsHtml + '</tbody></table>';
    }

    function recordBlock(idx, tableHtml) {
        return '<div class="' + (idx > 0 ? 'mt-2' : '') + '">' + tableHtml + '</div>';
    }

    function formatShiftCheckRows(dateStr, shiftStr, operatorStr, stage, totalStages) {
        const s = String(shiftStr || '').trim();
        const op = String(operatorStr || '').trim();
        const stageHtml = (Number(totalStages) > 1 && Number(stage) > 0)
            ? ' <span class="font-weight-bold text-gray-700 ml-1">#' + escapeHtml(stage) + '</span>'
            : '';

        return [
            ['<span class="text-muted">Date</span>', escapeHtml(dateStr) + stageHtml],
            ['<span class="text-muted">Shift</span>', s && s !== '-' ? 'Shift ' + escapeHtml(s) : '-'],
            ['<span class="text-muted">Inspector</span>', op ? escapeHtml(op) : '-']
        ];
    }

    function formatDurabilityDetailRows(detailStr) {
        const parts = String(detailStr || '').split('|').map(function (s) { return s.trim(); }).filter(Boolean);
        if (!parts.length) {
            return [['-', '-']];
        }
        return parts.map(function (part) {
            const colonIdx = part.indexOf(':');
            if (colonIdx === -1) {
                return [escapeHtml(part), '-'];
            }
            const k = part.slice(0, colonIdx).trim();
            const v = part.slice(colonIdx + 1).trim();
            return [
                '<span class="text-muted">' + escapeHtml(k) + '</span>',
                '<span class="font-weight-bold">' + escapeHtml(v || '-') + '</span>'
            ];
        });
    }

    function formatPartIdentityHtml(partName, partNumber) {
        const name = String(partName || '').trim();
        const no = String(partNumber || '').trim();
        return '<strong>' + escapeHtml(name || '-') + '</strong>' +
            (no && no !== '-' ? '<br><small class="text-muted">' + escapeHtml(no) + '</small>' : '');
    }

    function renderPlatingList(rows) {
        if (!rows.length) {
            $('#tracePlatingList').html(emptyState('No matching Plating Checksheet data for this lot.'));
            return;
        }

        let summaryHtml = '';
        if (rows.length > 1) {
            let sumQty = 0;
            let sumOk = 0;
            let sumNg = 0;
            rows.forEach(function (r) {
                sumQty += Number(r.total_qty || 0);
                sumOk += Number(r.total_ok || 0);
                sumNg += Number(r.total_ng || 0);
            });
            summaryHtml =
                '<div class="px-2 py-1 mb-2 rounded border bg-light d-flex flex-wrap justify-content-between align-items-center" style="font-size: 0.75rem;">' +
                '<span class="font-weight-bold text-gray-700">Accumulated (' + rows.length + ' Check' + (rows.length > 1 ? 's' : '') + ')</span>' +
                '<span>Total: <strong>' + escapeHtml(sumQty) + '</strong>' +
                ' <span class="text-muted">/</span> OK: <strong class="text-success">' + escapeHtml(sumOk) + '</strong>' +
                ' <span class="text-muted">/</span> NG: <strong class="text-danger">' + escapeHtml(sumNg) + '</strong></span>' +
                '</div>';
        }

        const html = rows.map(function (row, idx) {
            const qtyRows = [
                ['<span class="text-muted">Total</span>', '<strong>' + escapeHtml(row.total_qty) + ' pcs</strong>'],
                ['<span class="text-muted">OK</span>', '<strong class="text-success">' + escapeHtml(row.total_ok) + ' pcs</strong>'],
                ['<span class="text-muted">NG</span>', '<strong class="text-danger">' + escapeHtml(row.total_ng) + ' pcs</strong>']
            ];

            const partHtml = formatPartIdentityHtml(row.part_name, row.part_number);

            const pairs = [
                ['Part Name / Part No', partHtml],
                ['Check Date', formatShiftCheckRows(row.check_date, row.qc_shift, row.operator_name || row.operator_initials, row.stage, row.total_stages || rows.length)],
                ['Qty', qtyRows]
            ];

            if (Array.isArray(row.defects) && row.defects.length > 0) {
                const defectRows = row.defects.map(function (d) {
                    return [
                        '<span class="text-danger font-weight-bold">' + escapeHtml(d.type || d.name || '-') + '</span>',
                        '<span class="text-danger font-weight-bold">' + escapeHtml(d.qty ?? 0) + ' pcs</span>'
                    ];
                });
                pairs.push(['Defects', defectRows]);
            }

            const nextProses = String(row.next_proses || '').trim();
            if (nextProses !== '' && nextProses !== '-') {
                pairs.push(['Next Process', escapeHtml(nextProses)]);
            }

            return recordBlock(idx, kvTable(pairs, row.detail_url));
        }).join('');

        $('#tracePlatingList').html(summaryHtml + html);
    }

    function renderDurabilityList(rows) {
        if (!rows.length) {
            $('#traceDurabilityList').html(emptyState('No matching Performance Test data for this lot.'));
            return;
        }

        const blocks = [];
        rows.forEach(function (row) {
            const tests = row.tests || [];

            tests.forEach(function (t) {
                const table = kvTable([
                    ['Part Name / Part No', formatPartIdentityHtml(row.part_name, row.part_number)],
                    ['Test Type', '<strong>' + escapeHtml(t.type) + '</strong>'],
                    ['Check Date', escapeHtml(t.check_date)],
                    ['Test Result', formatDurabilityDetailRows(t.detail)],
                    ['Judgment', judgmentBadge(t.judgment)]
                ], t.detail_url);

                blocks.push(recordBlock(blocks.length, table));
            });
        });

        $('#traceDurabilityList').html(blocks.length ? blocks.join('') : emptyState('No test details available.'));
    }

    function renderCrossCutList(rows) {
        if (!rows.length) {
            $('#traceCrossCutList').html(emptyState('No matching Cross Cut Plating data for this lot.'));
            return;
        }

        const html = rows.map(function (row, idx) {
            const chemicalRows = [
                ['<span class="text-muted">Catalyst</span>', '<strong>' + escapeHtml(row.catalyst) + '</strong>'],
                ['<span class="text-muted">Copper</span>', '<strong>' + escapeHtml(row.copper) + '</strong>']
            ];

            const table = kvTable([
                ['Part Name / Part No', formatPartIdentityHtml(row.part_name, row.part_number)],
                ['Check Date', formatShiftCheckRows(row.check_date, row.qc_shift, row.operator_name || row.operator_initials)],
                ['Catalyst / Copper', chemicalRows],
                ['Judgment', judgmentBadge(row.judgment)]
            ], row.detail_url);

            return recordBlock(idx, table);
        }).join('');

        $('#traceCrossCutList').html(html);
    }

    function renderQrVerificationList(qrData) {
        const $container = $('#traceQrVerificationList');
        if (!$container.length) return;

        const summary = (qrData && qrData.summary) ? qrData.summary : {};
        const items = (qrData && Array.isArray(qrData.items)) ? qrData.items : [];
        const boxes = Number(summary.verified_boxes || 0);
        const verifiedQty = Number(summary.verified_qty || 0);
        const targetQty = Number(summary.target_packing_qty || 0);
        const hasTarget = Boolean(summary.has_manual_target);

        let statusHtml = '<span class="text-muted">Manual Checksheet Not Inputted Yet</span>';
        if (hasTarget) {
            const variance = Number(summary.variance_qty || 0);
            if (variance === 0) {
                statusHtml = '<span class="text-success font-weight-bold">Matched</span>';
            } else if (variance < 0) {
                statusHtml = '<span class="text-warning font-weight-bold">Short ' + escapeHtml(Math.abs(variance)) + ' pcs</span>';
            } else {
                statusHtml = '<span class="text-danger font-weight-bold">Excess +' + escapeHtml(variance) + ' pcs</span>';
            }
        }

        const listLinkHtml = summary.list_url
            ? '<a href="' + escapeHtml(summary.list_url) + '" target="_blank" class="text-dark font-weight-bold text-nowrap" style="text-decoration: underline; font-size: 0.72rem;">View Data</a>'
            : '';

        const summaryHtml =
            '<div class="px-2 py-1 mb-2 rounded border bg-light d-flex flex-wrap justify-content-between align-items-center" style="font-size: 0.75rem; gap: 8px;">' +
            '<span>Verified: <strong>' + escapeHtml(boxes) + ' Packing</strong> (<strong class="text-dark">' + escapeHtml(verifiedQty) + ' pcs</strong>)</span>' +
            '<span>' + (hasTarget ? ('Target Packing: <strong>' + escapeHtml(targetQty) + ' pcs</strong> &bull; ') : '') + statusHtml + '</span>' +
            '</div>';

        if (!items.length) {
            $container.html((hasTarget ? summaryHtml : '') + emptyState('No QR Code Verification data for this lot.'));
            return;
        }

        const rowsHtml = items.map(function (row, idx) {
            const opLabel = row.operator_name || row.operator_initials || '-';
            const shiftLabel = (row.qc_shift && row.qc_shift !== '-') ? ('Shift ' + row.qc_shift) : '-';
            const sapHtml = (row.sap_code && row.sap_code !== '-')
                ? '<br><small class="text-muted">SAP: ' + escapeHtml(row.sap_code) + '</small>'
                : '';
            const timeHtml = (row.scan_time && row.scan_time !== '-')
                ? '<br><small class="text-muted">' + escapeHtml(row.scan_time) + '</small>'
                : '';
            const linkHtml = row.detail_url
                ? '<a href="' + escapeHtml(row.detail_url) + '" target="_blank" class="text-dark font-weight-bold text-nowrap" style="text-decoration: underline;">View</a>'
                : '-';
            return '<tr>' +
                '<td class="align-middle text-center">' + (idx + 1) + '</td>' +
                '<td class="align-middle text-left">' + formatPartIdentityHtml(row.part_name, row.part_number) + '</td>' +
                '<td class="align-middle text-left"><code>' + escapeHtml(row.unique_code_id) + '</code>' + sapHtml + '</td>' +
                '<td class="align-middle text-center font-weight-bold">' + escapeHtml(row.qty) + ' pcs</td>' +
                '<td class="align-middle text-center text-nowrap">' + escapeHtml(row.check_date) + timeHtml + '</td>' +
                '<td class="align-middle text-center text-nowrap">' + escapeHtml(shiftLabel) + '</td>' +
                '<td class="align-middle text-center text-nowrap">' + escapeHtml(opLabel) + '</td>' +
                '<td class="align-middle text-center">' + linkHtml + '</td>' +
                '</tr>';
        }).join('');

        const tableHtml =
            '<div class="table-responsive" style="max-height: 240px; overflow-y: auto;">' +
            '<table class="table table-sm table-bordered mb-0" style="' + TABLE_STYLE + '">' +
            '<thead><tr>' +
            '<th class="text-center">No</th>' +
            '<th>Part Name / Part No</th>' +
            '<th>Unique ID / SAP</th>' +
            '<th class="text-center">Qty</th>' +
            '<th class="text-center">Date / Time</th>' +
            '<th class="text-center">Shift</th>' +
            '<th class="text-center">Inspector</th>' +
            '<th class="text-center">Action</th>' +
            '</tr></thead>' +
            '<tbody>' + rowsHtml + '</tbody>' +
            '</table></div>' +
            (listLinkHtml ? '<div class="text-right mt-2">' + listLinkHtml + '</div>' : '');

        $container.html(summaryHtml + tableHtml);
    }

    function jumpTraceLink(dateIso, shift, lotNo, label) {
        if (!dateIso || !shift || !lotNo) return '';
        return '<button type="button" class="text-dark font-weight-bold text-nowrap btn-jump-trace-lot ml-3" ' +
            'data-date="' + escapeHtml(dateIso) + '" ' +
            'data-shift="' + escapeHtml(shift) + '" ' +
            'data-lot="' + escapeHtml(lotNo) + '" ' +
            'style="background: none; border: 0; padding: 0; font-size: 0.72rem; text-decoration: underline; cursor: pointer;">' + escapeHtml(label) + '</button>';
    }

    function formatPlatingDateShiftRows(dateStr, shiftStr) {
        const s = String(shiftStr || '').trim();
        return [
            ['<span class="text-muted">Date</span>', escapeHtml(dateStr || '-')],
            ['<span class="text-muted">Shift</span>', s && s !== '-' ? 'Shift ' + escapeHtml(s) : '-']
        ];
    }

    function renderUpstreamBalances(rows) {
        const $col = $('#traceUpstreamBalanceCol');
        if (!Array.isArray(rows) || !rows.length) {
            $col.addClass('d-none');
            $('#traceUpstreamBalanceList').html('');
            return;
        }

        const totalUsed = rows.reduce((sum, r) => sum + Number(r.qty_used || 0), 0);
        const summary =
            '<div class="px-2 py-1 mb-2 rounded border bg-light d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">' +
            '<span class="font-weight-bold text-gray-700">Total Merged from ' + rows.length + ' Balance Lot' + (rows.length > 1 ? 's' : '') + '</span>' +
            '<strong class="text-dark">+' + escapeHtml(totalUsed) + ' pcs</strong>' +
            '</div>';

        const html = rows.map(function (row, idx) {
            const traceBtn = jumpTraceLink(row.source_plating_date_iso, row.source_plating_shift, row.source_no_lot, 'Trace Source Lot');
            const lotHtml = '<div class="d-flex justify-content-between align-items-center">' +
                '<strong>' + escapeHtml(row.source_no_lot) + '</strong>' + traceBtn + '</div>';

            const pairs = [
                ['Source Lot No', lotHtml],
                ['Plating Date / Shift', formatPlatingDateShiftRows(row.source_plating_date, row.source_plating_shift)],
                ['Merged Qty', '<strong class="text-primary">+' + escapeHtml(row.qty_used) + ' pcs</strong>']
            ];

            return recordBlock(idx, kvTable(pairs, row.detail_url));
        }).join('');

        $('#traceUpstreamBalanceList').html(summary + html);
        $col.removeClass('d-none');
    }

    function renderDownstreamBalances(balances) {
        const $col = $('#traceDownstreamBalanceCol');
        if (!Array.isArray(balances) || !balances.length) {
            $col.addClass('d-none');
            $('#traceDownstreamBalanceList').html('');
            return;
        }

        const blocks = [];
        balances.forEach(function (bal) {
            const statusCls = bal.status === 'COMPLETED' ? 'badge-success' : (bal.status === 'OPEN' ? 'badge-primary' : 'badge-secondary');
            const summaryHtml =
                '<div class="px-2 py-1 mb-2 rounded border bg-light d-flex flex-wrap justify-content-between align-items-center" style="font-size: 0.75rem;">' +
                '<span>Initial Balance: <strong>' + escapeHtml(bal.qty_awal_sisa) + ' pcs</strong> &bull; Remaining: <strong>' + escapeHtml(bal.qty_sisa) + ' pcs</strong></span>' +
                '<span class="badge ' + statusCls + '">' + escapeHtml(bal.status) + '</span>' +
                '</div>';
            blocks.push(summaryHtml);

            const usages = bal.usages || [];
            if (!usages.length) {
                blocks.push(emptyState('This Balance Part has not been merged into a new lot yet.'));
            } else {
                usages.forEach(function (u, idx) {
                    const traceBtn = jumpTraceLink(u.target_plating_date_iso, u.target_plating_shift, u.target_no_lot, 'Trace Target Lot');
                    const targetLotHtml = '<div class="d-flex justify-content-between align-items-center">' +
                        '<strong>' + escapeHtml(u.target_no_lot) + '</strong>' + traceBtn + '</div>';
                    const table = kvTable([
                        ['Target Lot Used', targetLotHtml],
                        ['Plating Date / Shift', formatPlatingDateShiftRows(u.target_plating_date, u.target_plating_shift)],
                        ['Used Qty', '<strong class="text-success">' + escapeHtml(u.qty_used) + ' pcs</strong>'],
                        ['Target Lot Judgment', judgmentBadge(u.judgment)]
                    ], u.detail_url);
                    blocks.push(recordBlock(idx, table));
                });
            }
        });

        $('#traceDownstreamBalanceList').html(blocks.join(''));
        $col.removeClass('d-none');
    }

    function fetchTraceability() {
        const $modal = $('#modalLotTraceability');
        const url = $modal.data('trace-url');
        if (!url) return;

        if (currentXhr && currentXhr.readyState !== 4) {
            currentXhr.abort();
        }

        $('#traceErrorState').addClass('d-none').text('');
        $('#traceContentContainer').addClass('d-none');
        $('#traceLoadingState').removeClass('d-none');

        const reqXhr = $.get(url, {
            date: state.date,
            shift: state.shift,
            lot_no: state.lotNo,
            part_name: state.partName,
            part_number: state.partNumber,
            scope: state.scope
        });
        currentXhr = reqXhr;

        reqXhr
            .done(function (res) {
                if (reqXhr !== currentXhr) return;
                const payload = (res && res.data) ? res.data : {};
                renderPlatingList(payload.plating_checksheets || []);
                renderDurabilityList(payload.durability_reports || []);
                renderCrossCutList(payload.cross_cut_checksheets || []);
                renderQrVerificationList(payload.qr_verifications || {});
                renderUpstreamBalances(payload.upstream_balances || []);
                renderDownstreamBalances(payload.downstream_usages || []);
                $('#traceContentContainer').removeClass('d-none');
            })
            .fail(function (xhr, textStatus) {
                if (textStatus === 'abort' || reqXhr !== currentXhr) return;
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Failed to load traceability data.';
                $('#traceErrorState').removeClass('d-none').text(msg);
            })
            .always(function () {
                if (reqXhr === currentXhr) {
                    $('#traceLoadingState').addClass('d-none');
                }
            });
    }

    $(document).on('click', '.btn-trace-lot', function (e) {
        e.preventDefault();
        const $btn = $(this);
        const $modal = $('#modalLotTraceability');
        const requestedScope = String($btn.data('scope') || 'auto').trim();

        state.date = String($btn.data('date') || '').trim();
        state.shift = String($btn.data('shift') || '').trim();
        state.lotNo = String($btn.data('lot') || '').trim();
        state.partName = String($btn.data('part-name') || '').trim();
        state.partNumber = String($btn.data('part-number') || '').trim();
        state.scope = requestedScope || 'auto';

        $('#tracePartName').text(state.partName || '-');
        $('#tracePartNumber').text(state.partNumber ? '(' + state.partNumber + ')' : '');
        $('#traceProdDate').text(formatDisplayDate(state.date));
        $('#traceProdShift').text(state.shift ? ('Shift ' + state.shift) : '-');
        $('#traceLotNo').text(state.lotNo || '-');
        $('#traceMetaSubtitle').text(state.partName + ' (' + state.partNumber + ') — Lot ' + state.lotNo);

        $modal.modal('show');
        fetchTraceability();
    });

    $(document).on('click', '.btn-jump-trace-lot', function (e) {
        e.preventDefault();
        const $btn = $(this);
        state.date = String($btn.data('date') || '').trim();
        state.shift = String($btn.data('shift') || '').trim();
        state.lotNo = String($btn.data('lot') || '').trim();

        $('#traceProdDate').text(formatDisplayDate(state.date));
        $('#traceProdShift').text(state.shift ? ('Shift ' + state.shift) : '-');
        $('#traceLotNo').text(state.lotNo || '-');
        $('#traceMetaSubtitle').text(state.partName + ' (' + state.partNumber + ') — Lot ' + state.lotNo);

        fetchTraceability();
    });

    $('#modalLotTraceability').on('hidden.bs.modal', function () {
        if (currentXhr && currentXhr.readyState !== 4) {
            currentXhr.abort();
            currentXhr = null;
        }
    });
})(jQuery);
