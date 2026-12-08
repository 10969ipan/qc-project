(function () {
    function getModalSelector(prefix) {
        return prefix === 'add' ? '#modalTambahKakotora' : '#modalEditKakotora';
    }

    function clearValidation(prefix) {
        const modal = document.querySelector(getModalSelector(prefix));
        if (!modal) return;

        modal.querySelectorAll('.kakotora-field-invalid').forEach(function (el) {
            el.classList.remove('kakotora-field-invalid');
        });
        modal.querySelectorAll('.kakotora-invalid-msg').forEach(function (el) {
            el.remove();
        });
    }

    function markInvalid(targetEl, message) {
        if (!targetEl) return null;

        targetEl.classList.add('kakotora-field-invalid');
        const next = targetEl.nextElementSibling;
        if (!next || !next.classList.contains('kakotora-invalid-msg')) {
            const msgEl = document.createElement('div');
            msgEl.className = 'kakotora-invalid-msg text-danger font-weight-bold mt-1';
            msgEl.style.fontSize = '0.72rem';
            msgEl.innerHTML = '<i class="fas fa-exclamation-circle mr-1"></i>' + message;
            targetEl.insertAdjacentElement('afterend', msgEl);
        }
        return targetEl;
    }

    function clearSingleInvalid(el) {
        if (!el) return;
        const wrapper = el.closest('.lvl-rte-wrapper') || el;
        wrapper.classList.remove('kakotora-field-invalid');
        const next = wrapper.nextElementSibling;
        if (next && next.classList.contains('kakotora-invalid-msg')) {
            next.remove();
        }
    }

    window.validateKakotoraForm = function (e, prefix) {
        clearValidation(prefix);

        const errors = [];
        let firstInvalidEl = null;
        function recordError(el, msg, label) {
            const marked = markInvalid(el, msg);
            if (!firstInvalidEl && marked) firstInvalidEl = marked;
            if (label && errors.indexOf(label) === -1) errors.push(label);
        }

        // 1. Similar Part
        const similarHidden = document.getElementById(prefix + '_similar_part_hidden');
        const similarInput = document.getElementById(prefix + '_similar_part_input');
        if (!similarHidden || !similarHidden.value.trim()) {
            recordError(similarInput, 'Similar Part harus diisi dan klik tombol (+).', 'Similar Part');
        }

        // 2. Problem
        const problemSelect = document.getElementById(prefix + '_problem_select');
        if (!problemSelect || !problemSelect.value.trim()) {
            recordError(problemSelect, 'Problem wajib dipilih.', 'Problem');
        }

        // 3. Cause
        const cause4m = document.getElementById(prefix + '_cause_4m');
        const causeText = document.getElementById(prefix + '_cause_text');
        const causeEditor = document.getElementById(prefix + '_cause_editor');
        const causeWrapper = causeEditor ? causeEditor.closest('.lvl-rte-wrapper') : null;
        const causeHidden = document.getElementById(prefix + '_cause_hidden');
        const hasCauseText = causeText && causeText.value.trim() !== '';

        if (!causeHidden || !causeHidden.value.trim() || !hasCauseText) {
            if (cause4m && !cause4m.value.trim()) {
                recordError(cause4m, 'Pilih kategori 4M.', 'Cause (4M)');
            }
            if (!hasCauseText) {
                recordError(causeWrapper || causeText, 'Deskripsi Cause wajib diisi.', 'Cause');
            }
        }

        // 4. Countermeasure
        const cmHidden = document.getElementById(prefix + '_cm_hidden');
        const cm4m = document.getElementById(prefix + '_cm_4m');
        const cmCorr = document.getElementById(prefix + '_cm_corrective');
        const cmPrev = document.getElementById(prefix + '_cm_preventive');
        const cmCorrEditor = document.getElementById(prefix + '_cm_corrective_editor');
        const cmPrevEditor = document.getElementById(prefix + '_cm_preventive_editor');
        const cmCorrWrapper = cmCorrEditor ? cmCorrEditor.closest('.lvl-rte-wrapper') : cmCorr;
        const cmPrevWrapper = cmPrevEditor ? cmPrevEditor.closest('.lvl-rte-wrapper') : cmPrev;

        if (!cmHidden || !cmHidden.value.trim()) {
            if (cm4m && !cm4m.value.trim()) {
                recordError(cm4m, 'Pilih 4M lalu klik (+ Tambah).', 'Countermeasure');
            }
            if ((!cmCorr || !cmCorr.value.trim()) && (!cmPrev || !cmPrev.value.trim())) {
                recordError(cmCorrWrapper, 'Isi Corrective atau Preventive lalu klik (+ Tambah).', 'Countermeasure');
            } else {
                recordError(cmCorrWrapper, 'Anda sudah mengetik, silakan klik tombol (+ Tambah).', 'Countermeasure');
            }
        } else if ((cmCorr && cmCorr.value.trim() !== '') || (cmPrev && cmPrev.value.trim() !== '')) {
            if (cmCorr && cmCorr.value.trim() !== '') {
                recordError(cmCorrWrapper, 'Belum ditambahkan! Klik tombol (+ Tambah) dahulu.', 'Countermeasure');
            }
            if (cmPrev && cmPrev.value.trim() !== '') {
                recordError(cmPrevWrapper, 'Belum ditambahkan! Klik tombol (+ Tambah) dahulu.', 'Countermeasure');
            }
        }

        if (errors.length > 0) {
            e.preventDefault();
            if (firstInvalidEl) {
                firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            Swal.fire({
                title: 'Data Belum Lengkap!',
                html: 'Field berikut harus diisi / dilengkapi:<br><strong class="text-danger">' + errors.join(', ') + '</strong>',
                icon: 'warning'
            });
            return false;
        }

        return true;
    };

    $(document).ready(function () {
        // Auto-clear red border/message when user fills or changes field
        $('#modalTambahKakotora, #modalEditKakotora').on('input change', 'input, select, textarea, .lvl-rte-editor', function () {
            clearSingleInvalid(this);
        });

        // Clear validation marks when modals are closed or opened
        $('#modalTambahKakotora').on('hidden.bs.modal show.bs.modal', function () {
            clearValidation('add');
        });
        $('#modalEditKakotora').on('hidden.bs.modal show.bs.modal', function () {
            clearValidation('edit');
        });
    });
})();
