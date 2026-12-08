$(document).ready(function () {
    const table = window.kakotoraTable;
    const colOffset = typeof window.kakotoraColOffset === 'number' ? window.kakotoraColOffset : 0;
    if (!table) return;

    // Initialize yellow-highlight autocomplete for Process, Problem, Model
    if (typeof initItemSearch === 'function') {
        initItemSearch('filterProcessKakotora', { placeholder: 'Type process...', maxResults: 30, hideSelect: true });
        initItemSearch('filterProblemKakotora', { placeholder: 'Type problem...', maxResults: 30, hideSelect: true });
        initItemSearch('filterModelKakotora', { placeholder: 'Type model...', maxResults: 30, hideSelect: true });
    }

    // 1. Unified Date Range Filter (Entry Date col 2+colOffset OR Issue Date col 4+colOffset)
    function parseDmyToYmd(dmy) {
        const parts = String(dmy || '').trim().split('/');
        if (parts.length !== 3) return '';
        return parts[2] + '-' + parts[1].padStart(2, '0') + '-' + parts[0].padStart(2, '0');
    }

    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (!settings || !settings.nTable || settings.nTable.id !== 'dataTableKakotora') {
            return true;
        }
        const startDate = $('#kakotora_start_date').val();
        const endDate = $('#kakotora_end_date').val();
        if (!startDate && !endDate) {
            return true;
        }

        const rowNode = settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
        if (!rowNode) return false;

        const dateType = $('#filterKakotoraDateType').val() || 'entry';
        if (dateType === 'issue') {
            const issueCell = rowNode.cells[4 + colOffset];
            if (!issueCell) return false;
            const rawLines = (issueCell.innerText || issueCell.textContent || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean);
            const ymdDates = rawLines.map(parseDmyToYmd).filter(Boolean);
            if (ymdDates.length === 0) return false;

            return ymdDates.some(function (d) {
                if (startDate && d < startDate) return false;
                if (endDate && d > endDate) return false;
                return true;
            });
        }

        const dateCell = rowNode.cells[2 + colOffset];
        const rowDate = dateCell ? (dateCell.getAttribute('data-order') || '') : '';
        if (!rowDate) return false;

        if (startDate && rowDate < startDate) return false;
        if (endDate && rowDate > endDate) return false;
        return true;
    });

    $('#kakotora_start_date, #kakotora_end_date, #filterKakotoraDateType').on('change input', function () {
        const startDate = $('#kakotora_start_date').val();
        const endDate = $('#kakotora_end_date').val();

        if (startDate && endDate && startDate > endDate) {
            Swal.fire({
                icon: 'warning',
                title: 'Invalid Date Range',
                text: 'Start date cannot be later than end date!',
                confirmButtonColor: '#4e73df'
            });
            return;
        }

        table.draw();
    });

    // 2. Bind autocomplete <select> + live typing on .ips-input
    function bindAutocompleteFilter(selectId, colIndex) {
        const $sel = $('#' + selectId);
        const $wrapper = $sel.closest('.custom-filter-wrapper');

        $sel.on('change', function () {
            const val = ($(this).val() || '').trim();
            table.column(colIndex).search(val ? '^\\s*' + $.fn.dataTable.util.escapeRegex(val) + '\\s*$' : '', true, false).draw();
        });

        let timer = null;
        $wrapper.on('input keyup', '.ips-input', function (e) {
            if (e.which === 13) return;
            const typed = ($(this).val() || '').trim();
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (typed === '' && $sel.val() !== '') {
                    $sel.val('').trigger('change');
                } else {
                    table.column(colIndex).search(typed, false, true).draw();
                }
            }, 150);
        });

        $wrapper.on('keypress', '.ips-input', function (e) {
            if (e.which === 13) e.preventDefault();
        });
    }

    bindAutocompleteFilter('filterProcessKakotora', 17 + colOffset);
    bindAutocompleteFilter('filterProblemKakotora', 16 + colOffset);
    bindAutocompleteFilter('filterModelKakotora', 9 + colOffset);

    // 3. Reset All Filters
    $('#btnResetKakotora').on('click', function () {
        const $form = $('#filterFormKakotora');
        $form.find('input[name="search"]').val('');
        $('#kakotora_start_date').val('');
        $('#kakotora_end_date').val('');

        ['filterProcessKakotora', 'filterProblemKakotora', 'filterModelKakotora'].forEach(function (id) {
            const $sel = $('#' + id);
            $sel.val('');
            const $wrap = $sel.closest('.custom-filter-wrapper');
            $wrap.find('.ips-input').val('');
            $wrap.find('.ips-clear').hide();
        });

        $form.find('select[name="category_claim"]').val('');
        $form.find('select[name="status"]').val('');

        table.search('').columns().search('').draw();
    });

    // Apply initial query params if present
    const initProcess = ($('#filterProcessKakotora').val() || '').trim();
    const initProblem = ($('#filterProblemKakotora').val() || '').trim();
    const initModel = ($('#filterModelKakotora').val() || '').trim();
    const initStart = $('#kakotora_start_date').val();
    const initEnd = $('#kakotora_end_date').val();

    if (initProcess) table.column(17 + colOffset).search('^\\s*' + $.fn.dataTable.util.escapeRegex(initProcess) + '\\s*$', true, false);
    if (initProblem) table.column(16 + colOffset).search('^\\s*' + $.fn.dataTable.util.escapeRegex(initProblem) + '\\s*$', true, false);
    if (initModel) table.column(9 + colOffset).search('^\\s*' + $.fn.dataTable.util.escapeRegex(initModel) + '\\s*$', true, false);
    if (initProcess || initProblem || initModel || initStart || initEnd) {
        table.draw();
    }
});
