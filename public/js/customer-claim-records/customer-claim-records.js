$(document).ready(function () {
    const config = window.__CUSTOMER_CLAIM_RECORDS__ || {};

    if (typeof initItemSearch === 'function') {
        initItemSearch('filterCustomer', { placeholder: 'All Customers', maxResults: 30, hideSelect: true });
    }

    const CLAIM_STOP_WORDS = [
        'tolong', 'keluarkan', 'semua', 'di', 'pada', 'proses', 'nah', 'langsung',
        'nya', 'tampilkan', 'cari', 'carikan', 'yang', 'ada', 'dan', 'atau',
        'buatkan', 'buat', 'data', 'problem', 'masalah', 'part', 'claim',
        'customer', 'database', 'dari', 'ke', 'untuk'
    ];

    function normalizeSmartSearch(raw) {
        const input = String(raw || '').toLowerCase().trim();
        if (!input) return '';
        const keywords = input.split(/[\s,.]+/).filter(w => w && !CLAIM_STOP_WORDS.includes(w));
        return keywords.length ? keywords.join(' ') : input;
    }

    // Custom DataTables date-range filter based on Tanggal Claim (col 1 data-order="YYYY-MM-DD")
    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (!settings || !settings.nTable || settings.nTable.id !== 'dataTable') {
            return true;
        }
        const startDate = $('#start_date').val();
        const endDate = $('#end_date').val();
        if (!startDate && !endDate) {
            return true;
        }

        const rowNode = settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
        const dateCell = rowNode ? rowNode.cells[1] : null;
        const rowDate = dateCell ? (dateCell.getAttribute('data-order') || '') : '';
        if (!rowDate) return false;

        if (startDate && rowDate < startDate) return false;
        if (endDate && rowDate > endDate) return false;
        return true;
    });

    const table = $('#dataTable').DataTable({
        dom: "<'row'<'col-sm-12'<'table-responsive'tr>>>" +
             "<'row px-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        order: [[1, 'desc']],
        autoWidth: false,
        pageLength: 10,
        columnDefs: [
            { orderable: false, targets: [0, 26] }
        ],
        language: {
            emptyTable: 'No claim data available',
            zeroRecords: 'No matching claim records found',
            info: 'Showing _START_ to _END_ of _TOTAL_ entries',
            infoEmpty: 'Showing 0 to 0 of 0 entries',
            infoFiltered: '(filtered from _MAX_ total records)',
            paginate: {
                first: 'First',
                last: 'Last',
                next: 'Next',
                previous: 'Previous'
            }
        },
        initComplete: function () {
            $('#tableLoader').hide();
            $('#tableContainer').show();
            this.api().columns.adjust();
        },
        drawCallback: function () {
            const api = this.api();
            const info = api.page.info();
            const tbody = api.table().body();

            // Re-number visible No column sequentially
            api.rows({ page: 'current' }).nodes().each(function (row, idx) {
                const firstCell = row.cells[0];
                if (firstCell) {
                    firstCell.textContent = info.start + idx + 1;
                }
            });

            // Unmark previous highlights and merge split text nodes
            $(tbody).find('mark.hlt').each(function () {
                $(this).replaceWith(this.childNodes);
            });
            tbody.normalize();

            const searchStr = api.search();
            if (!searchStr) return;

            let keywords = searchStr.split(' ').filter(w => w.trim().length > 1);
            if (keywords.length === 0) return;

            keywords = keywords
                .map(w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
                .sort((a, b) => b.length - a.length);
            const regex = new RegExp('(' + keywords.join('|') + ')', 'gi');

            api.rows({ page: 'current' }).nodes().each(function (row) {
                $(row).find('td:not(:first-child):not(:last-child)').each(function () {
                    const walker = document.createTreeWalker(this, NodeFilter.SHOW_TEXT, null, false);
                    const nodes = [];
                    while (walker.nextNode()) {
                        nodes.push(walker.currentNode);
                    }
                    nodes.forEach(function (node) {
                        const text = node.nodeValue;
                        if (text.trim() && regex.test(text)) {
                            const span = document.createElement('span');
                            span.innerHTML = text.replace(
                                regex,
                                "<mark class='hlt' style='background-color: #fffa90; color: #000000; padding: 0 2px; border-radius: 2px;'>$1</mark>"
                            );
                            const frag = document.createDocumentFragment();
                            while (span.firstChild) {
                                frag.appendChild(span.firstChild);
                            }
                            node.parentNode.replaceChild(frag, node);
                        }
                    });
                });
            });
        }
    });

    function syncExportLinks() {
        const query = $('#filterFormClaim').serialize();
        if (config.exportUrl) {
            $('#btnExportClaim').attr('href', config.exportUrl + (query ? '?' + query : ''));
        }
        if (config.printUrl) {
            $('#btnPrintClaim').attr('href', config.printUrl + (query ? '?' + query : ''));
        }
    }

    // Direct Print Cetak without opening a new tab (same as Kakotora)
    $('#btnPrintClaim').on('click', function (e) {
        e.preventDefault();
        const baseUrl = $(this).data('print-url') || config.printUrl;
        if (!baseUrl) return;

        const query = $('#filterFormClaim').serialize();
        const printUrl = baseUrl + (query ? '?' + query : '');

        const oldIframe = document.getElementById('silentPrintIframe');
        if (oldIframe && oldIframe.parentNode) {
            oldIframe.parentNode.removeChild(oldIframe);
        }

        const iframe = document.createElement('iframe');
        iframe.id = 'silentPrintIframe';
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        iframe.style.opacity = '0';
        iframe.src = printUrl;
        document.body.appendChild(iframe);
    });

    // Prevent Enter key & normal submit on filter form (live client-side filtering)
    $('#filterFormClaim input[name="search"]').on('keypress', function (e) {
        if (e.which === 13) {
            e.preventDefault();
        }
    });
    $('#filterFormClaim').on('submit', function (e) {
        e.preventDefault();
    });

    // 1. Instant Smart Search (same logic as Kakotora)
    $('#filterFormClaim input[name="search"]').on('keyup input', function () {
        table.search(normalizeSmartSearch($(this).val())).draw();
        syncExportLinks();
    });

    // 2. Instant Customer Filter (Column index 2)
    $('#filterCustomer').on('change', function () {
        const val = $(this).val();
        table.column(2).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
        syncExportLinks();
    });

    // Also clear customer filter immediately if user clears the autocomplete input manually
    $('#filterCustomer').closest('.custom-filter-wrapper').on('input', '.ips-input', function () {
        if ($(this).val().trim() === '' && $('#filterCustomer').val() !== '') {
            $('#filterCustomer').val('').trigger('change');
        }
    });

    // 3. Instant Date Range Filter
    $('#start_date, #end_date').on('change input', function () {
        const startDate = $('#start_date').val();
        const endDate = $('#end_date').val();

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
        syncExportLinks();
    });

    // 4. Instant Claim Type Filter (Column index 4)
    $('#filterClaimType').on('change', function () {
        const val = $(this).val();
        table.column(4).search(val ? '^\\s*' + $.fn.dataTable.util.escapeRegex(val) + '\\s*$' : '', true, false).draw();
        syncExportLinks();
    });

    // Run initial filters if URL already contains query params
    const initialSearch = $('#filterFormClaim input[name="search"]').val();
    const initialCustomer = $('#filterCustomer').val();
    const initialType = $('#filterClaimType').val();
    const initialStart = $('#start_date').val();
    const initialEnd = $('#end_date').val();

    if (initialSearch) {
        table.search(normalizeSmartSearch(initialSearch));
    }
    if (initialCustomer) {
        table.column(2).search('^' + $.fn.dataTable.util.escapeRegex(initialCustomer) + '$', true, false);
    }
    if (initialType) {
        table.column(4).search('^\\s*' + $.fn.dataTable.util.escapeRegex(initialType) + '\\s*$', true, false);
    }
    if (initialSearch || initialCustomer || initialType || initialStart || initialEnd) {
        table.draw();
    }
    syncExportLinks();

    function updateEvaluasiDate(inputSelector, targetSelector) {
        const dateVal = $(inputSelector).val();
        if (dateVal) {
            const parts = dateVal.split('-');
            const date = parts.length === 3
                ? new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10))
                : new Date(dateVal);
            date.setMonth(date.getMonth() + 4);
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            $(targetSelector).val(`${day}-${month}-${year}`);

            // Auto-close monitoring_status if today has passed 4 months from Tgl Claim
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const $modal = $(inputSelector).closest('.modal');
            if (today > date) {
                $modal.find('select[name="monitoring_status"]').val('Close');
            }
        }
    }

    $('#tambah_tanggal_claim').on('change', function () {
        updateEvaluasiDate('#tambah_tanggal_claim', '#tambah_evaluasi');
    });

    $('#edit_tanggal_claim').on('change', function () {
        updateEvaluasiDate('#edit_tanggal_claim', '#edit_evaluasi');
    });

    $('.customer-select').on('change', function () {
        const select = $(this);
        const manual = select.siblings('.customer-manual');
        if (select.val() === 'OTHER') {
            manual.removeClass('d-none').val('').focus().attr('required', true);
        } else {
            manual.addClass('d-none').val(select.val()).attr('required', false);
        }
    });

    $(document).on('click', '.btn-preview-file', function () {
        const url = $(this).data('url');
        const filename = $(this).data('name');
        const extension = filename.split('.').pop().toLowerCase();
        const previewBody = $('#file_preview_body');

        $('#previewModalLabel').text('Preview: ' + filename);
        $('#btn-download-full').attr('href', url);
        previewBody.html(window.renderModalSkeleton ? window.renderModalSkeleton('preview') : '<div class="text-center p-5 text-white"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Loading...</div>');

        if (['jpg', 'jpeg', 'png', 'gif'].includes(extension)) {
            previewBody.html(`<img src="${url}" class="img-fluid d-block mx-auto shadow">`);
        } else if (extension === 'pdf') {
            previewBody.html(`<iframe src="${url}" width="100%" height="700px" style="border: none;"></iframe>`);
        } else {
            previewBody.html(`
                <div class="text-center p-5 text-white">
                    <i class="fas fa-file-alt fa-4x mb-3 text-light"></i>
                    <h5>Preview not available</h5>
                    <p>File format <strong>.${extension}</strong> cannot be previewed directly.</p>
                    <a href="${url}" download class="btn btn-primary btn-sm mt-2 px-4">
                        <i class="fas fa-download mr-1"></i> Download to view
                    </a>
                </div>
            `);
        }
        $('#previewModal').modal('show');
    });

    $(document).on('click', '.btn-edit-record', function () {
        const data = $(this).data('json');
        const id = $(this).data('id');
        const form = $('#formEditRecord');
        
        if (config.baseUrl) {
            form.attr('action', config.baseUrl + '/' + id);
        }

        form.find('[name="tanggal_claim"]').val(data.tanggal_claim ? data.tanggal_claim.split('T')[0] : '');

        const customerVal = data.customer || '';
        const selectElement = $('#edit_customer_select');
        const manualElement = $('#edit_customer_manual');
        
        if (selectElement.find('option[value="' + customerVal + '"]').length > 0) {
            selectElement.val(customerVal).trigger('change');
        } else {
            selectElement.val('OTHER').trigger('change');
            manualElement.val(customerVal);
        }
        
        form.find('[name="plant_up_customer"]').val(data.plant_up_customer);
        form.find('[name="claim_type"]').val(data.claim_type);
        form.find('[name="eksternal_internal"]').val(data.eksternal_internal);
        form.find('[name="no_report"]').val(data.no_report);
        form.find('[name="source_type"]').val(data.source_type);
        form.find('[name="project"]').val(data.project);
        form.find('[name="plant_id"]').val(data.plant_id);
        form.find('[name="nama_part"]').val(data.nama_part);
        form.find('[name="problem"]').val(data.problem || '');
        form.find('[name="problem"]').closest('div').find('.lvl-rte-editor').html(data.problem || '');
        form.find('[name="kategori_defect"]').val(data.kategori_defect);
        form.find('[name="kategori_penyimpangan"]').val(data.kategori_penyimpangan);
        form.find('[name="qty"]').val(data.qty);
        form.find('[name="initial_operator"]').val(data.initial_operator);
        form.find('[name="initial_inspektor"]').val(data.initial_inspektor);
        form.find('[name="action_taken"]').val(data.action_taken);
        // Format and set values for edit
        const formatNumber = (num) => {
            if (!num || num == 0) return '';
            return parseInt(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        };

        form.find('[name="total_akomodasi"]').val(formatNumber(data.total_akomodasi));
        form.find('[name="total_overtime"]').val(formatNumber(data.total_overtime));
        form.find('[name="total_irregular"]').val(formatNumber(data.total_irregular));
        form.find('[name="total_cost"]').val(formatNumber(data.total_cost));
        form.find('[name="feedback"]').val(data.feedback || '');
        form.find('[name="feedback"]').closest('div').find('.lvl-rte-editor').html(data.feedback || '');
        form.find('[name="status_feedback"]').val(data.status_feedback);
        form.find('[name="status_cm"]').val(data.status_cm);
        form.find('[name="monitoring"]').val(data.monitoring);
        let evaluasiVal = data.evaluasi || '';
        if (evaluasiVal && evaluasiVal.match(/^\d{4}-\d{2}-\d{2}$/)) {
            const parts = evaluasiVal.split('-');
            evaluasiVal = `${parts[2]}-${parts[1]}-${parts[0]}`;
        }
        form.find('[name="evaluasi"]').val(evaluasiVal);
        form.find('[name="monitoring_status"]').val(data.monitoring_status);

        const attachmentList = $('#edit_attachments_list');
        attachmentList.empty();

        if (data.attachments && Array.isArray(data.attachments) && data.attachments.length > 0) {
            data.attachments.forEach((path, index) => {
                const fileName = path.split('/').pop().replace(/^\d+_/, '');
                attachmentList.append(`
                    <div class="d-flex align-items-center justify-content-between p-2 mb-1 rounded" style="background:#f8fafc; border:1px solid #e2e8f0;">
                        <span class="text-truncate small font-weight-bold text-gray-700" title="${fileName}"><i class="fas fa-file-pdf text-danger mr-1"></i> ${fileName}</span>
                        <div class="d-flex align-items-center ml-2" style="gap:4px;">
                            <button type="button" class="btn btn-info btn-sm btn-preview-file" data-url="/storage/${path}" data-name="${fileName}" style="font-size:0.72rem; padding:2px 8px;">View</button>
                            <button type="button" class="btn btn-danger btn-sm btn-delete-attachment" data-id="${id}" data-index="${index}" style="font-size:0.72rem; padding:2px 8px;">Delete</button>
                        </div>
                    </div>
                `);
            });
        } else {
            attachmentList.append('<div class="text-muted small font-italic">No files uploaded</div>');
        }
    });

    $(document).on('click', '.btn-delete-attachment', function (e) {
        e.preventDefault();
        const btn = $(this);
        const id = btn.data('id');
        const index = btn.data('index');

        Swal.fire({
            title: 'Delete file?',
            text: "This file will be permanently deleted!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, Delete!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                if (config.deleteAttachmentUrl) {
                    let url = config.deleteAttachmentUrl.replace(':id', id).replace(':index', index);
                    
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            plant: config.plant
                        },
                        success: function (response) {
                            if (response.success) {
                                btn.closest('.d-flex').fadeOut(300, function () {
                                    $(this).remove();
                                    if ($('#edit_attachments_list').children().length === 0) {
                                        $('#edit_attachments_list').append('<div class="text-muted small italic">No files uploaded</div>');
                                    }
                                });
                                Swal.fire('Deleted!', 'File has been deleted.', 'success');
                            }
                        },
                        error: function (xhr) {
                            let message = 'An error occurred while deleting the file.';
                            if (xhr.status === 404) message = 'File or record not found.';
                            else if (xhr.status === 403) message = 'You do not have permission to delete this file.';
                            Swal.fire('Failed!', message, 'error');
                        }
                    });
                }
            }
        });
    });

    $(document).on('click', '.btn-delete-record', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        
        Swal.fire({
            title: 'Delete claim data?',
            text: "Deleted data cannot be recovered!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, Delete!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });

    const MAX_EVIDENCE_BYTES = 10 * 1024 * 1024; // 10MB

    function getOversizedFiles(fileInput) {
        const oversized = [];
        if (fileInput && fileInput.files && fileInput.files.length > 0) {
            Array.from(fileInput.files).forEach(function (file) {
                if (file.size > MAX_EVIDENCE_BYTES) {
                    const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
                    oversized.push(`<li><strong>${file.name}</strong> (${sizeMB} MB)</li>`);
                }
            });
        }
        return oversized;
    }

    function showOversizedModal(oversizedList) {
        Swal.fire({
            icon: 'warning',
            title: 'File Size Exceeds 10MB',
            html: `<div style="text-align: left; font-size: 0.9em;">The following evidence files exceed the maximum limit of <strong>10 MB</strong> per file:<ul style="margin-top: 10px; padding-left: 20px;">${oversizedList.join('')}</ul>Please choose files up to 10 MB.</div>`,
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'OK'
        });
    }

    $(document).on('change', 'input[name="attachments[]"]', function () {
        const oversized = getOversizedFiles(this);
        if (oversized.length > 0) {
            $(this).val('');
            showOversizedModal(oversized);
        }
    });

    // Rich Text Editor (Problem & Feedback)
    function isClaimRteEmpty(html) {
        return String(html || '')
            .replace(/<br\s*\/?>/gi, '')
            .replace(/&nbsp;/gi, ' ')
            .replace(/<[^>]+>/g, '')
            .trim() === '';
    }

    function syncClaimRte($editor) {
        if (!$editor || !$editor.length) return;
        const $wrapper = $editor.closest('.lvl-rte-wrapper');
        const $textarea = $wrapper.siblings('textarea');
        if (!$textarea.length) return;

        const rawHtml = $editor.html();
        const val = isClaimRteEmpty(rawHtml) ? '' : rawHtml.replace(/\r?\n/g, '');
        $textarea.val(val).trigger('input');

        if (val !== '') {
            $wrapper.removeClass('claim-field-invalid');
            const $next = $wrapper.next('.claim-invalid-msg');
            if ($next.length) $next.remove();
        }
    }

    $(document).on('mousedown', '.lvl-rte-wrapper .js-rte-cmd', function (e) {
        e.preventDefault();
    });

    $(document).on('click', '.lvl-rte-wrapper .js-rte-cmd', function () {
        const cmd = $(this).data('cmd');
        const $ed = $(this).closest('.lvl-rte-wrapper').find('.lvl-rte-editor');
        if (!cmd || !$ed.length) return;
        $ed.trigger('focus');
        document.execCommand(cmd, false, null);
        syncClaimRte($ed);
    });

    $(document).on('input blur keyup', '.lvl-rte-wrapper .lvl-rte-editor', function () {
        syncClaimRte($(this));
    });

    $('#modalTambahRecord').on('hidden.bs.modal', function () {
        $(this).find('.lvl-rte-editor').html('');
        clearClaimValidation($(this));
    });

    $('#modalEditRecord').on('hidden.bs.modal show.bs.modal', function () {
        clearClaimValidation($(this));
    });

    $('#modalTambahRecord').on('show.bs.modal', function () {
        clearClaimValidation($(this));
    });

    function clearClaimValidation($container) {
        $container.find('.claim-field-invalid').removeClass('claim-field-invalid');
        $container.find('.claim-invalid-msg').remove();
    }

    $(document).on('input change', '#formTambahRecord input, #formTambahRecord select, #formEditRecord input, #formEditRecord select', function () {
        const $el = $(this);
        $el.removeClass('claim-field-invalid');
        const $next = $el.next('.claim-invalid-msg');
        if ($next.length) $next.remove();
    });

    $('#formTambahRecord, #formEditRecord').on('submit', function(e) {
        const $form = $(this);
        clearClaimValidation($form);

        // Ensure all RTE editors are synced before validation
        $form.find('.lvl-rte-editor').each(function () {
            syncClaimRte($(this));
        });

        const fileInput = $form.find('input[name="attachments[]"]')[0];
        const oversized = getOversizedFiles(fileInput);
        if (oversized.length > 0) {
            e.preventDefault();
            showOversizedModal(oversized);
            return;
        }

        let emptyFields = [];
        let firstInvalidEl = null;

        $form.find('input[required], select[required], textarea[required]').each(function() {
            const $field = $(this);
            if ($field.prop('disabled')) return;

            const val = $field.val();
            if (val === '' || val === null || String(val).trim() === '') {
                let label = $field.closest('.form-group').find('label').first().text().replace(/\*/g, '').trim();
                if (!label) {
                    label = $field.attr('name') || 'Field';
                }
                emptyFields.push(label);

                const $target = $field.hasClass('d-none') && $field.siblings('.lvl-rte-wrapper').length
                    ? $field.siblings('.lvl-rte-wrapper')
                    : $field;

                $target.addClass('claim-field-invalid');
                if (!$target.next('.claim-invalid-msg').length) {
                    $target.after('<div class="claim-invalid-msg text-danger font-weight-bold mt-1" style="font-size:0.72rem;"><i class="fas fa-exclamation-circle mr-1"></i>' + label + ' is required.</div>');
                }
                if (!firstInvalidEl) {
                    firstInvalidEl = $target[0];
                }
            }
        });

        if (emptyFields.length > 0) {
            e.preventDefault();
            if (firstInvalidEl) {
                firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            let uniqueFields = [...new Set(emptyFields)];
            let displayList = uniqueFields.slice(0, 5).map(f => `<li>${f}</li>`).join('');
            if (uniqueFields.length > 5) {
                displayList += `<li>... and ${uniqueFields.length - 5} more fields</li>`;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Incomplete Data',
                html: `<div style="text-align: left; font-size: 0.9em;">Please fill in the following required fields before saving:<ul style="margin-top: 10px; padding-left: 20px;">${displayList}</ul></div>`,
                confirmButtonColor: '#3085d6',
                confirmButtonText: 'OK'
            });
        }
    });

    // Format Rupiah Helper
    function formatRupiah(angka) {
        let clean = angka.replace(/[^,\d]/g, '');
        if (!clean) return '';
        
        var number_string = parseInt(clean, 10).toString(),
            split = number_string.split(','),
            sisa = split[0].length % 3,
            rupiah = split[0].substr(0, sisa),
            ribuan = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }
        
        rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
        return rupiah;
    }

    $(document).on('keyup', '.format-rupiah', function(e) {
        $(this).val(formatRupiah($(this).val()));
    });

    $(document).on('input', '.cost-input', function() {
        const modal = $(this).closest('.modal');
        const parseRupiah = (val) => {
            if (!val) return 0;
            return parseFloat(val.toString().replace(/\./g, '').replace(/,/g, '.')) || 0;
        };

        const akomodasi = parseRupiah(modal.find('[name="total_akomodasi"]').val());
        const overtime = parseRupiah(modal.find('[name="total_overtime"]').val());
        const irregular = parseRupiah(modal.find('[name="total_irregular"]').val());
        
        const total = akomodasi + overtime + irregular;
        modal.find('[name="total_cost"]').val(total > 0 ? formatRupiah(total.toString()) : '');
    });
});
