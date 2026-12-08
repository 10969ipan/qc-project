(function () {
    let issueItemCounter = 0;

    function formatDisplayDate(val) {
        if (!val) return '-';
        const parts = String(val).split('-');
        return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : val;
    }

    function extractFileName(url) {
        if (!url) return '';
        const raw = String(url).split('?')[0].split('/').pop() || '';
        try {
            return decodeURIComponent(raw);
        } catch (e) {
            return raw;
        }
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function toggleDefaultEvidenceWrapper(prefix) {
        const evContainer = document.getElementById(prefix + '_issue_evidence_container');
        const defaultWrapper = document.getElementById(prefix + '_default_evidence_wrapper');
        if (!evContainer || !defaultWrapper) return;

        const hasItems = evContainer.querySelectorAll('.issue-evidence-item').length > 0;
        defaultWrapper.style.display = hasItems ? 'none' : '';
    }

    function updateHiddenIssueDate(prefix) {
        const evContainer = document.getElementById(prefix + '_issue_evidence_container');
        const hidden = document.getElementById(prefix + '_issue_date_hidden');
        if (!evContainer || !hidden) return;

        const vals = [];
        evContainer.querySelectorAll('.issue-date-value').forEach(function (inp) {
            const v = inp.value.trim();
            if (v) vals.push(v);
        });
        hidden.value = vals.join(',');
        toggleDefaultEvidenceWrapper(prefix);
    }

    function addIssueDateElement(prefix, val, issueMeta) {
        const dateContainer = document.getElementById(prefix + '_issue_date_container');
        const evContainer = document.getElementById(prefix + '_issue_evidence_container');
        if (!dateContainer || !evContainer) return;

        const idx = issueItemCounter++;
        const meta = issueMeta || {};
        const issueId = meta.id ? String(meta.id) : '';
        const dateVal = val || meta.issue_date || '';
        const displayVal = formatDisplayDate(dateVal);
        const hasFoto = meta.foto_url ? '1' : '0';
        const hasForm = meta.form_analysis_url ? '1' : '0';

        // 1. Compact Issue Date row in Section 1 (matches original layout)
        const dateRow = document.createElement('div');
        dateRow.className = 'd-flex align-items-center mb-1 issue-date-row';
        dateRow.setAttribute('data-issue-idx', String(idx));
        dateRow.innerHTML =
            '<input type="text" class="form-control form-control-sm border-0 shadow-sm bg-light font-weight-bold" value="' + escapeHtml(displayVal) + '" readonly>' +
            '<button type="button" class="btn btn-sm btn-danger shadow-sm ml-1" onclick="window.removeIssueDate(this, \'' + prefix + '\')" title="Hapus"><i class="fas fa-times"></i></button>';
        dateContainer.appendChild(dateRow);

        // 2. Spacious Evidence card in bottom section (matches original Form Analysis & Foto layout)
        let formPreviewHtml = '';
        if (meta.form_analysis_url) {
            const formFileName = extractFileName(meta.form_analysis_url);
            formPreviewHtml =
                '<div class="mt-2 issue-existing-form">' +
                '<div class="d-flex align-items-center justify-content-between p-2 rounded" style="background:#f8fafc; border:1px solid #e2e8f0;">' +
                '<span class="text-truncate small font-weight-bold text-gray-700" title="' + escapeHtml(formFileName) + '"><i class="fas fa-file-pdf text-danger mr-1"></i> ' + escapeHtml(formFileName) + '</span>' +
                '<div class="d-flex align-items-center ml-2" style="gap:4px;">' +
                '<button type="button" class="btn btn-info btn-sm view-pdf-btn-kakotora" data-src="' + escapeHtml(meta.form_analysis_url) + '" style="font-size:0.72rem; padding:2px 8px;">View</button>' +
                '<button type="button" class="btn btn-danger btn-sm btn-mark-delete-issue-file" data-target="form" style="font-size:0.72rem; padding:2px 8px;">Hapus</button>' +
                '</div>' +
                '</div>' +
                '</div>';
        }

        let fotoPreviewHtml = '';
        if (meta.foto_url) {
            const fotoFileName = extractFileName(meta.foto_url);
            fotoPreviewHtml =
                '<div class="mt-2 issue-existing-foto">' +
                '<div class="d-flex align-items-center justify-content-between p-2 rounded" style="background:#f8fafc; border:1px solid #e2e8f0;">' +
                '<span class="text-truncate small font-weight-bold text-gray-700" title="' + escapeHtml(fotoFileName) + '"><i class="fas fa-image text-info mr-1"></i> ' + escapeHtml(fotoFileName) + '</span>' +
                '<div class="d-flex align-items-center ml-2" style="gap:4px;">' +
                '<button type="button" class="btn btn-info btn-sm view-foto-btn-kakotora" data-src="' + escapeHtml(meta.foto_url) + '" style="font-size:0.72rem; padding:2px 8px;">View</button>' +
                '<button type="button" class="btn btn-danger btn-sm btn-mark-delete-issue-file" data-target="foto" style="font-size:0.72rem; padding:2px 8px;">Hapus</button>' +
                '</div>' +
                '</div>' +
                '</div>';
        }

        const evCard = document.createElement('div');
        evCard.className = 'mb-3 bg-white issue-evidence-item';
        evCard.setAttribute('data-issue-idx', String(idx));
        evCard.style.border = '1px solid #e9ecef';
        evCard.style.borderRadius = '6px';

        evCard.innerHTML =
            '<div class="px-3 py-2 bg-light d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #e9ecef; border-radius: 6px 6px 0 0;">' +
            '<span class="font-weight-bold text-dark" style="font-size: 0.8rem;">Evidence Issue Date: ' + escapeHtml(displayVal) + '</span>' +
            '<input type="hidden" name="issue_items[' + idx + '][id]" value="' + escapeHtml(issueId) + '">' +
            '<input type="hidden" class="issue-date-value" name="issue_items[' + idx + '][issue_date]" value="' + escapeHtml(dateVal) + '">' +
            '<input type="hidden" class="issue-delete-foto" name="issue_items[' + idx + '][delete_foto]" value="0">' +
            '<input type="hidden" class="issue-delete-form" name="issue_items[' + idx + '][delete_form_analysis]" value="0">' +
            '</div>' +
            '<div class="p-3">' +
            '<div class="mb-3">' +
            '<label class="font-weight-bold d-block mb-1" style="font-size:0.82rem;">' +
            '<i class="fas fa-file-pdf text-danger mr-1"></i> Report <small class="text-muted">(Issue ' + escapeHtml(displayVal) + ')</small>' +
            '</label>' +
            '<input type="file" name="issue_items[' + idx + '][form_analysis]" class="form-control-file form-control-sm border-0 shadow-sm issue-form-analysis-input" data-has-file="' + hasForm + '" accept=".pptx,.xlsx,.doc,.docx,.pdf" style="background:#fff;">' +
            '<small class="text-muted text-xs d-block mt-1">Upload file report. Max 10MB (pptx, xlsx, doc, pdf).</small>' +
            formPreviewHtml +
            '</div>' +
            '<div>' +
            '<label class="font-weight-bold d-block mb-1" style="font-size:0.82rem;">' +
            '<i class="fas fa-image text-info mr-1"></i> Foto <small class="text-muted">(Issue ' + escapeHtml(displayVal) + ')</small>' +
            '</label>' +
            '<input type="file" name="issue_items[' + idx + '][foto]" class="form-control-file form-control-sm border-0 shadow-sm issue-foto-input" data-has-file="' + hasFoto + '" accept="image/*" style="background:#fff;">' +
            '<small class="text-muted text-xs d-block mt-1">Upload foto. Max 5MB (jpeg, png, jpg, gif).</small>' +
            fotoPreviewHtml +
            '</div>' +
            '</div>';

        evContainer.appendChild(evCard);
        updateHiddenIssueDate(prefix);
    }

    function removeIssueDate(btn, prefix) {
        const dateRow = btn.closest('.issue-date-row');
        const idx = dateRow ? dateRow.getAttribute('data-issue-idx') : null;
        if (dateRow) dateRow.remove();

        if (idx !== null) {
            const evContainer = document.getElementById(prefix + '_issue_evidence_container');
            if (evContainer) {
                const evCard = evContainer.querySelector('.issue-evidence-item[data-issue-idx="' + idx + '"]');
                if (evCard) evCard.remove();
            }
        }
        updateHiddenIssueDate(prefix);
    }

    function appendIssueDate(prefix) {
        const input = document.getElementById(prefix + '_issue_date_input');
        if (!input) return;
        const val = input.value.trim();

        if (val !== '') {
            addIssueDateElement(prefix, val);
            input.value = '';
        } else {
            Swal.fire('Peringatan', 'Pilih tanggal terlebih dahulu!', 'warning');
        }
    }

    // Expose globally immediately so inline ready handlers always use these
    window.updateHiddenIssueDate = updateHiddenIssueDate;
    window.addIssueDateElement = addIssueDateElement;
    window.removeIssueDate = removeIssueDate;
    window.appendIssueDate = appendIssueDate;

    function validateIssueFile(inputEl, maxMB, label, allowedExts) {
        const files = inputEl && inputEl.files ? inputEl.files : [];
        if (files.length === 0) return true;

        const file = files[0];
        if (allowedExts && allowedExts.length > 0 && file.name) {
            const ext = file.name.split('.').pop().toLowerCase();
            if (allowedExts.indexOf(ext) === -1) {
                inputEl.value = '';
                Swal.fire({
                    icon: 'warning',
                    title: 'Format File Tidak Valid',
                    text: 'Format file ' + label + ' tidak sesuai. Format yang diperbolehkan: ' + allowedExts.join(', ') + '.'
                });
                return false;
            }
        }

        const maxBytes = maxMB * 1024 * 1024;
        if (file.size > maxBytes) {
            const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
            inputEl.value = '';
            Swal.fire({
                icon: 'warning',
                title: 'Ukuran File Melebihi Batas',
                text: 'Ukuran file ' + label + ' (' + sizeMB + ' MB) melebihi batas maksimal ' + maxMB + ' MB.'
            });
            return false;
        }
        return true;
    }

    $(document).ready(function () {
        // Delegated validation & compression for per-issue file inputs
        $(document).on('change', '.issue-form-analysis-input', function () {
            validateIssueFile(this, 10, 'Report', ['pptx', 'xlsx', 'doc', 'docx', 'pdf']);
        });

        $(document).on('change', '.issue-foto-input', async function (e) {
            const inputEl = this;
            const file = e.target.files && e.target.files[0];
            if (!file) return;

            if (file.type && file.type.match(/image.*/) && typeof window.compressImage === 'function') {
                try {
                    const compressedFile = await window.compressImage(file);
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(compressedFile);
                    inputEl.files = dataTransfer.files;
                } catch (err) {
                    // Fallback to original file if compression fails
                }
            }
            validateIssueFile(inputEl, 5, 'Foto', ['jpeg', 'jpg', 'png', 'gif']);
        });
        // Clear evidence container when Add/Edit Modal closes
        $('#modalTambahKakotora').on('hidden.bs.modal', function () {
            const evContainer = document.getElementById('add_issue_evidence_container');
            if (evContainer) evContainer.innerHTML = '';
            toggleDefaultEvidenceWrapper('add');
        });
        $('#modalEditKakotora').on('hidden.bs.modal', function () {
            const evContainer = document.getElementById('edit_issue_evidence_container');
            if (evContainer) evContainer.innerHTML = '';
            toggleDefaultEvidenceWrapper('edit');
        });

        // Handle delete existing per-issue file button
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-mark-delete-issue-file');
            if (!btn) return;

            const card = btn.closest('.issue-evidence-item');
            if (!card) return;

            if (btn.dataset.target === 'foto') {
                const delInput = card.querySelector('.issue-delete-foto');
                const fileInput = card.querySelector('.issue-foto-input');
                const preview = card.querySelector('.issue-existing-foto');
                if (delInput) delInput.value = '1';
                if (fileInput) fileInput.setAttribute('data-has-file', '0');
                if (preview) preview.remove();
            } else if (btn.dataset.target === 'form') {
                const delInput = card.querySelector('.issue-delete-form');
                const fileInput = card.querySelector('.issue-form-analysis-input');
                const preview = card.querySelector('.issue-existing-form');
                if (delInput) delInput.value = '1';
                if (fileInput) fileInput.setAttribute('data-has-file', '0');
                if (preview) preview.remove();
            }
        });

        // Populate rich issue-evidence cards after inline edit click handler runs
        $('#dataTableKakotora tbody').on('click', '.btn-edit-kakotora', function () {
            const dateContainer = document.getElementById('edit_issue_date_container');
            const evContainer = document.getElementById('edit_issue_evidence_container');

            const rawIssues = $(this).attr('data-issues');
            let issues = [];
            if (rawIssues) {
                try {
                    issues = JSON.parse(rawIssues);
                } catch (err) {
                    issues = [];
                }
            }

            if (Array.isArray(issues) && issues.length > 0) {
                if (dateContainer) dateContainer.innerHTML = '';
                if (evContainer) evContainer.innerHTML = '';
                issues.forEach(function (iss) {
                    addIssueDateElement('edit', iss.issue_date || '', iss);
                });
                updateHiddenIssueDate('edit');
            } else {
                // Keep whatever inline handler added from data-issue_date, just ensure wrapper visibility
                toggleDefaultEvidenceWrapper('edit');
            }
        });
    });
})();
