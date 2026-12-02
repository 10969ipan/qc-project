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
        if (val === 'OK') return '<span class="badge badge-success px-2 py-1" style="font-size: 0.7rem;">OK</span>';
        if (val === 'NG') return '<span class="badge badge-danger px-2 py-1" style="font-size: 0.7rem;">NG</span>';
        return '<span class="badge badge-secondary px-2 py-1" style="font-size: 0.7rem;">' + escapeHtml(val) + '</span>';
    }

    function inlineDetailLink(url) {
        if (!url) return '';
        return '<a href="' + escapeHtml(url) + '" target="_blank" class="text-dark font-weight-bold ml-3 text-nowrap" style="text-decoration: underline; font-size: 0.72rem;">Lihat Data</a>';
    }

    function emptyState(text) {
        return '<div class="text-muted small text-center py-4">' + text + '</div>';
    }

    // Tabel 2 kolom label : nilai, dengan link "Lihat Data" di pojok kanan bawah dalam tabel.
    function kvTable(pairs, detailUrl) {
        const lastIdx = pairs.length - 1;
        const linkHtml = inlineDetailLink(detailUrl);
        const rowsHtml = pairs.map(function (p, i) {
            const valHtml = (i === lastIdx && linkHtml)
                ? '<div class="d-flex justify-content-between align-items-end"><div>' + p[1] + '</div>' + linkHtml + '</div>'
                : p[1];
            return '<tr><th class="align-middle py-1 px-2" style="' + LABEL_STYLE + '">' + p[0] + '</th>' +
                '<td class="align-middle py-1 px-2 text-gray-800">' + valHtml + '</td></tr>';
        }).join('');
        return '<table class="table table-sm table-bordered mb-0" style="' + TABLE_STYLE + '"><tbody>' + rowsHtml + '</tbody></table>';
    }

    function recordBlock(idx, tableHtml) {
        return '<div class="' + (idx > 0 ? 'mt-2' : '') + '">' + tableHtml + '</div>';
    }

    function formatShiftCheck(dateStr, shiftStr, initialsStr, stage, totalStages) {
        const d = escapeHtml(dateStr);
        const s = String(shiftStr || '').trim();
        const init = String(initialsStr || '').trim();
        let meta = '';
        if (s && s !== '-') {
            meta = 'Shift ' + escapeHtml(s) + (init ? ' • ' + escapeHtml(init) : '');
        } else if (init) {
            meta = escapeHtml(init);
        }
        const metaHtml = meta ? ' <span class="text-muted">(' + meta + ')</span>' : '';
        const stageHtml = (Number(totalStages) > 1 && Number(stage) > 0)
            ? ' <span class="font-weight-bold text-gray-700 ml-1">#' + escapeHtml(stage) + '</span>'
            : '';
        return d + metaHtml + stageHtml;
    }

    function renderPlatingList(rows) {
        if (!rows.length) {
            $('#tracePlatingList').html(emptyState('Belum ada data Checksheet Plating yang cocok untuk lot ini.'));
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
                '<span class="font-weight-bold text-gray-700">Akumulasi ' + rows.length + ' Kali ' + ' Proses Check</span>' +
                '<span>Total: <strong>' + escapeHtml(sumQty) + '</strong>' +
                ' <span class="text-muted">/</span> OK: <strong class="text-success">' + escapeHtml(sumOk) + '</strong>' +
                ' <span class="text-muted">/</span> NG: <strong class="text-danger">' + escapeHtml(sumNg) + '</strong></span>' +
                '</div>';
        }

        const html = rows.map(function (row, idx) {
            const qtyHtml =
                '<strong>' + escapeHtml(row.total_qty) + '</strong>' +
                ' <span class="text-muted">/</span> <strong class="text-success">' + escapeHtml(row.total_ok) + '</strong>' +
                ' <span class="text-muted">/</span> <strong class="text-danger">' + escapeHtml(row.total_ng) + '</strong>';

            const pairs = [
                ['Tgl / Shift Check', formatShiftCheck(row.check_date, row.qc_shift, row.operator_initials, row.stage, row.total_stages || rows.length)],
                ['Qty (Total / OK / NG)', qtyHtml],
                ['Judgment', judgmentBadge(row.judgment)]
            ];

            if (Array.isArray(row.defects) && row.defects.length > 0) {
                const defectsHtml = row.defects.map(function (d) {
                    return '<div class="text-danger font-weight-bold">' +
                        escapeHtml(d.type || d.name || '-') + ' ' + escapeHtml(d.qty ?? 0) + ' pcs</div>';
                }).join('');
                pairs.push(['Defects', defectsHtml]);
            }

            const nextProses = String(row.next_proses || '').trim();
            if (nextProses !== '' && nextProses !== '-') {
                pairs.push(['Next Proses', escapeHtml(nextProses)]);
            }

            return recordBlock(idx, kvTable(pairs, row.detail_url));
        }).join('');

        $('#tracePlatingList').html(summaryHtml + html);
    }

    function renderDurabilityList(rows) {
        if (!rows.length) {
            $('#traceDurabilityList').html(emptyState('Belum ada data Performance Test yang cocok untuk lot ini.'));
            return;
        }

        const blocks = [];
        rows.forEach(function (row) {
            const tests = row.tests || [];

            tests.forEach(function (t) {
                const table = kvTable([
                    ['Jenis Uji', '<strong>' + escapeHtml(t.type) + '</strong>'],
                    ['Tgl Cek', escapeHtml(t.check_date)],
                    ['Hasil Uji', escapeHtml(t.detail)],
                    ['Judgment', judgmentBadge(t.judgment)]
                ], t.detail_url);

                blocks.push(recordBlock(blocks.length, table));
            });
        });

        $('#traceDurabilityList').html(blocks.length ? blocks.join('') : emptyState('Belum ada detail pengujian.'));
    }

    function renderCrossCutList(rows) {
        if (!rows.length) {
            $('#traceCrossCutList').html(emptyState('Belum ada data Cross Cut Plating yang cocok untuk lot ini.'));
            return;
        }

        const html = rows.map(function (row, idx) {
            const table = kvTable([
                ['Tgl / Shift Check', formatShiftCheck(row.check_date, row.qc_shift)],
                ['Catalyst / Copper', escapeHtml(row.catalyst) + ' / ' + escapeHtml(row.copper)],
                ['Judgment', judgmentBadge(row.judgment)]
            ], row.detail_url);

            return recordBlock(idx, table);
        }).join('');

        $('#traceCrossCutList').html(html);
    }

    function jumpTraceLink(dateIso, shift, lotNo, label) {
        if (!dateIso || !shift || !lotNo) return '';
        return '<button type="button" class="btn btn-link btn-sm p-0 font-weight-bold text-primary btn-jump-trace-lot ml-2" ' +
            'data-date="' + escapeHtml(dateIso) + '" ' +
            'data-shift="' + escapeHtml(shift) + '" ' +
            'data-lot="' + escapeHtml(lotNo) + '" ' +
            'style="font-size: 0.72rem; text-decoration: underline;">' + escapeHtml(label) + '</button>';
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
            '<span class="font-weight-bold text-gray-700">Total Gabungan dari ' + rows.length + ' Lot Balance</span>' +
            '<strong class="text-dark">+' + escapeHtml(totalUsed) + ' pcs</strong>' +
            '</div>';

        const html = rows.map(function (row, idx) {
            const lotHtml = '<strong>' + escapeHtml(row.source_no_lot) + '</strong>' +
                jumpTraceLink(row.source_plating_date_iso, row.source_plating_shift, row.source_no_lot, 'Trace Lot Asal');

            const pairs = [
                ['No Lot Asal', lotHtml],
                ['Tgl / Shift Plating', escapeHtml(row.source_plating_date) + ' (Shift ' + escapeHtml(row.source_plating_shift) + ')'],
                ['Qty Digabungkan', '<strong class="text-primary">+' + escapeHtml(row.qty_used) + ' pcs</strong>']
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
                '<span>Awal Sisa: <strong>' + escapeHtml(bal.qty_awal_sisa) + ' pcs</strong> &bull; Sisa Aktif: <strong>' + escapeHtml(bal.qty_sisa) + ' pcs</strong></span>' +
                '<span class="badge ' + statusCls + '">' + escapeHtml(bal.status) + '</span>' +
                '</div>';
            blocks.push(summaryHtml);

            const usages = bal.usages || [];
            if (!usages.length) {
                blocks.push(emptyState('Balance Part ini belum digabungkan ke Lot Baru.'));
            } else {
                usages.forEach(function (u, idx) {
                    const targetLotHtml = '<strong>' + escapeHtml(u.target_no_lot) + '</strong>' +
                        jumpTraceLink(u.target_plating_date_iso, u.target_plating_shift, u.target_no_lot, 'Trace Lot Baru');
                    const table = kvTable([
                        ['Lot Baru Pemakai', targetLotHtml],
                        ['Tgl / Shift Plating', escapeHtml(u.target_plating_date) + ' (Shift ' + escapeHtml(u.target_plating_shift) + ')'],
                        ['Qty Terpakai', '<strong class="text-success">' + escapeHtml(u.qty_used) + ' pcs</strong>'],
                        ['Judgment Lot Baru', judgmentBadge(u.judgment)]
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
        const canViewTrial = String($modal.data('can-view-trial')) === '1';
        if (!url) return;

        if (!canViewTrial) {
            state.scope = 'aktual';
        }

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
                renderUpstreamBalances(payload.upstream_balances || []);
                renderDownstreamBalances(payload.downstream_usages || []);
                $('#traceContentContainer').removeClass('d-none');
            })
            .fail(function (xhr, textStatus) {
                if (textStatus === 'abort' || reqXhr !== currentXhr) return;
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Gagal memuat data traceability.';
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
        const canViewTrial = String($modal.data('can-view-trial')) === '1';
        const requestedScope = String($btn.data('scope') || 'aktual').trim();

        state.date = String($btn.data('date') || '').trim();
        state.shift = String($btn.data('shift') || '').trim();
        state.lotNo = String($btn.data('lot') || '').trim();
        state.partName = String($btn.data('part-name') || '').trim();
        state.partNumber = String($btn.data('part-number') || '').trim();
        state.scope = (canViewTrial && requestedScope === 'trial') ? 'trial' : 'aktual';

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
