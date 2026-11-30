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

    function updateScopeButtons(activeScope) {
        $('.btn-trace-scope').each(function () {
            const btnScope = $(this).data('scope');
            const isActive = btnScope === activeScope;
            $(this)
                .toggleClass('active btn-primary', isActive)
                .toggleClass('btn-outline-primary', !isActive);
        });
    }

    function renderPlatingList(rows) {
        if (!rows.length) {
            $('#tracePlatingList').html('<div class="text-muted small text-center py-4">Belum ada data Checksheet Plating yang cocok untuk lot ini.</div>');
            return;
        }

        const html = rows.map(function (row, idx) {
            let defectsHtml = '<span class="text-muted">Tidak ada defect</span>';
            if (Array.isArray(row.defects) && row.defects.length > 0) {
                defectsHtml = row.defects.map(function (d) {
                    const type = escapeHtml(d.type || d.name || '-');
                    const qty = escapeHtml(d.qty ?? 0);
                    return '<span class="text-danger font-weight-bold mr-2">' + type + ': ' + qty + '</span>';
                }).join('');
            }

            const linkBtn = row.detail_url
                ? '<a href="' + escapeHtml(row.detail_url) + '" target="_blank" class="btn btn-outline-primary btn-xs py-0 px-2" style="font-size: 0.72rem;">Buka Data</a>'
                : '';

            const borderTopClass = idx > 0 ? ' mt-3 pt-3 border-top' : '';

            return (
                '<div class="' + borderTopClass + '">' +
                    '<div class="d-flex justify-content-between align-items-center mb-2">' +
                        '<div class="small text-gray-800">' +
                            '<span class="font-weight-bold">Tgl Check: ' + escapeHtml(row.check_date) + '</span>' +
                            '<span class="text-muted mx-1">&bull;</span>' +
                            '<span>Shift QC: <strong>' + escapeHtml(row.qc_shift) + '</strong></span>' +
                            '<span class="text-muted mx-1">&bull;</span>' +
                            '<span>Meja: <strong>' + escapeHtml(row.line) + '</strong></span>' +
                        '</div>' +
                        '<div>' + judgmentBadge(row.judgment) + '</div>' +
                    '</div>' +

                    '<div class="row text-center mb-2 no-gutters rounded py-2" style="background-color: #f8fafc; font-size: 0.76rem;">' +
                        '<div class="col-4 border-right"><div class="text-muted" style="font-size:0.65rem;">TOTAL QTY</div><strong class="text-gray-800">' + escapeHtml(row.total_qty) + '</strong></div>' +
                        '<div class="col-4 border-right"><div class="text-muted" style="font-size:0.65rem;">OK</div><strong class="text-success">' + escapeHtml(row.total_ok) + '</strong></div>' +
                        '<div class="col-4"><div class="text-muted" style="font-size:0.65rem;">NG</div><strong class="text-danger">' + escapeHtml(row.total_ng) + '</strong></div>' +
                    '</div>' +

                    '<div class="small mb-2" style="font-size: 0.75rem; line-height: 1.5;">' +
                        '<span class="text-muted font-weight-bold mr-2">Defects:</span>' + defectsHtml +
                    '</div>' +

                    '<div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top" style="font-size: 0.73rem;">' +
                        '<div class="text-muted">' +
                            'Operator: <strong class="text-gray-800">' + escapeHtml(row.operator_name) + '</strong>' +
                            ' <span class="mx-1">&bull;</span> Next: <strong class="text-gray-800">' + escapeHtml(row.next_proses) + '</strong>' +
                        '</div>' +
                        '<div class="mt-1 mt-sm-0">' + linkBtn + '</div>' +
                    '</div>' +
                '</div>'
            );
        }).join('');

        $('#tracePlatingList').html(html);
    }

    function renderDurabilityList(rows) {
        if (!rows.length) {
            $('#traceDurabilityList').html('<div class="text-muted small text-center py-4">Belum ada data Uji Durability yang cocok pada scope ini.</div>');
            return;
        }

        const html = rows.map(function (row, idx) {
            const labelText = row.is_trial ? 'UJI COBA' : 'AKTUAL';
            const borderTopClass = idx > 0 ? ' mt-3 pt-3 border-top' : '';

            const testsHtml = (row.tests || []).length
                ? row.tests.map(function (t) {
                    const linkBtn = t.detail_url
                        ? '<a href="' + escapeHtml(t.detail_url) + '" target="_blank" class="btn btn-outline-primary btn-xs py-0 px-2" style="font-size: 0.72rem;">Buka Laporan</a>'
                        : '';

                    return (
                        '<div class="rounded p-2 mb-2" style="background-color: #f8fafc;">' +
                            '<div class="d-flex justify-content-between align-items-center mb-1">' +
                                '<div>' +
                                    '<strong class="text-gray-800" style="font-size: 0.8rem;">' + escapeHtml(t.type) + '</strong>' +
                                    '<span class="text-muted ml-2" style="font-size: 0.72rem;">Tgl Cek: ' + escapeHtml(t.check_date) + '</span>' +
                                '</div>' +
                                '<div>' + judgmentBadge(t.judgment) + '</div>' +
                            '</div>' +
                            '<div class="text-gray-700 mb-2" style="font-size: 0.75rem;">' + escapeHtml(t.detail) + '</div>' +
                            '<div class="d-flex justify-content-between align-items-center pt-1 border-top" style="font-size: 0.72rem;">' +
                                '<span class="text-muted">PIC: <strong class="text-gray-800">' + escapeHtml(t.pic) + '</strong></span>' +
                                '<div>' + linkBtn + '</div>' +
                            '</div>' +
                        '</div>'
                    );
                }).join('')
                : '<div class="text-muted small mt-1">Belum ada detail pengujian.</div>';

            return (
                '<div class="' + borderTopClass + '">' +
                    '<div class="d-flex justify-content-between align-items-center mb-2">' +
                        '<span class="text-muted font-weight-bold" style="font-size: 0.72rem; letter-spacing: 0.03em;">' + labelText + '</span>' +
                        '<span class="small text-muted">Shift QC: <strong class="text-gray-800">' + escapeHtml(row.shift_qc) + '</strong></span>' +
                    '</div>' +
                    testsHtml +
                '</div>'
            );
        }).join('');

        $('#traceDurabilityList').html(html);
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
        updateScopeButtons(state.scope);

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

        state.date = String($btn.data('date') || '').trim();
        state.shift = String($btn.data('shift') || '').trim();
        state.lotNo = String($btn.data('lot') || '').trim();
        state.partName = String($btn.data('part-name') || '').trim();
        state.partNumber = String($btn.data('part-number') || '').trim();
        state.scope = canViewTrial ? String($btn.data('scope') || 'aktual').trim() : 'aktual';

        $('#tracePartName').text(state.partName || '-');
        $('#tracePartNumber').text(state.partNumber ? '(' + state.partNumber + ')' : '');
        $('#traceProdDate').text(formatDisplayDate(state.date));
        $('#traceProdShift').text(state.shift ? ('Shift ' + state.shift) : '-');
        $('#traceLotNo').text(state.lotNo || '-');
        $('#traceMetaSubtitle').text(state.partName + ' (' + state.partNumber + ') — Lot ' + state.lotNo);

        $modal.modal('show');
        fetchTraceability();
    });

    $(document).on('click', '.btn-trace-scope', function () {
        const $modal = $('#modalLotTraceability');
        if (String($modal.data('can-view-trial')) !== '1') return;

        const nextScope = $(this).data('scope');
        if (!nextScope || nextScope === state.scope) return;
        state.scope = nextScope;
        fetchTraceability();
    });

    $('#modalLotTraceability').on('hidden.bs.modal', function () {
        if (currentXhr && currentXhr.readyState !== 4) {
            currentXhr.abort();
            currentXhr = null;
        }
    });
})(jQuery);
