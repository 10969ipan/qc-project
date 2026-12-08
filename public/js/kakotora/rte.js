(function () {
    function isEditorEmptyHtml(html) {
        const cleaned = String(html || '')
            .replace(/<br\s*\/?>/gi, '')
            .replace(/&nbsp;/gi, ' ')
            .replace(/<[^>]+>/g, '')
            .trim();
        return cleaned === '';
    }

    function syncEditor($editor) {
        if (!$editor || !$editor.length) return;
        const targetSel = $editor.data('sync-target');
        if (!targetSel) return;

        const $target = $(targetSel);
        if (!$target.length) return;

        const rawHtml = $editor.html();
        const val = isEditorEmptyHtml(rawHtml) ? '' : rawHtml.replace(/\r?\n/g, '');
        $target.val(val).trigger('input');
    }

    window.syncKakotoraRte = syncEditor;

    $(document).ready(function () {
        // Prevent editor selection loss when clicking toolbar buttons
        $(document).on('mousedown', '.lvl-rte-wrapper .js-rte-cmd', function (e) {
            e.preventDefault();
        });

        $(document).on('click', '.lvl-rte-wrapper .js-rte-cmd', function () {
            const cmd = $(this).data('cmd');
            const $ed = $(this).closest('.lvl-rte-wrapper').find('.lvl-rte-editor');
            if (!cmd || !$ed.length) return;

            $ed.trigger('focus');
            document.execCommand(cmd, false, null);
            syncEditor($ed);
        });

        $(document).on('input blur keyup', '.lvl-rte-wrapper .lvl-rte-editor', function () {
            syncEditor($(this));
        });

        // Clear RTE editors after appendCountermeasure adds an item
        if (typeof window.appendCountermeasure === 'function') {
            const origAppendCm = window.appendCountermeasure;
            window.appendCountermeasure = function (prefix) {
                // Ensure latest editor content is synced before append
                syncEditor($('#' + prefix + '_cm_corrective_editor'));
                syncEditor($('#' + prefix + '_cm_preventive_editor'));

                origAppendCm(prefix);

                const corrEl = document.getElementById(prefix + '_cm_corrective');
                const prevEl = document.getElementById(prefix + '_cm_preventive');
                if (corrEl && corrEl.value === '') {
                    $('#' + prefix + '_cm_corrective_editor').html('');
                }
                if (prevEl && prevEl.value === '') {
                    $('#' + prefix + '_cm_preventive_editor').html('');
                }
            };
        }

        // Normalize newlines inside addCmElement so HTML never splits across lines
        if (typeof window.addCmElement === 'function') {
            const origAddCm = window.addCmElement;
            window.addCmElement = function (prefix, m, corr, prev) {
                const cleanCorr = String(corr || '').replace(/\r?\n/g, '');
                const cleanPrev = String(prev || '').replace(/\r?\n/g, '');
                origAddCm(prefix, m, cleanCorr, cleanPrev);
            };
        }

        // Populate Edit Cause RTE editor after inline edit handler sets #edit_cause_text
        $('#dataTableKakotora tbody').on('click', '.btn-edit-kakotora', function () {
            const causeHtml = $('#edit_cause_text').val() || '';
            $('#edit_cause_editor').html(causeHtml);
            $('#edit_cm_corrective_editor').html('');
            $('#edit_cm_preventive_editor').html('');
        });

        // Reset Add Modal RTE editors on close
        $('#modalTambahKakotora').on('hidden.bs.modal', function () {
            $('#add_cause_editor').html('');
            $('#add_cm_corrective_editor').html('');
            $('#add_cm_preventive_editor').html('');
        });
    });
})();
