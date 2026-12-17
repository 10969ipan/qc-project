/**
 * Modul Checksheet Plating
 */

function escapeHtmlText(str) {
    if (str === null || str === undefined) return "";
    return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

class PlatingIndex {
    constructor(config) {
        this.config = config;
        this.init();
    }

    init() {
        this.initLiveSearch();
        this.initAjaxModals();
        this.initAjaxForms();
        this.initQRDetail();
        this.initQrLotActions();
        if (this.config && this.config.btnScanId) {
            this.initQRScanner();
        }
    }

    initQrLotActions() {
        const csrfToken = this.config?.csrfToken || $('meta[name="csrf-token"]').attr('content') || '';

        $(document).on("input", "#editQrLotNo", function () {
            const cleaned = $(this).val().replace(/\D/g, "");
            if ($(this).val() !== cleaned) {
                $(this).val(cleaned);
            }
        });

        $(document).on("click", ".btn-edit-qr-lot", function () {
            const $btn = $(this);
            $("#editQrLotForm").attr("action", $btn.data("url") || "");
            $("#editQrLotPartLabel").text($btn.data("part") || "-");
            $("#editQrLotUniqueLabel").text($btn.data("unique") || "-");
            $("#editQrLotDate").val($btn.data("date") || "");
            $("#editQrLotShift").val($btn.data("shift") || "");
            $("#editQrLotNo").val($btn.data("lot") || "");
            $("#editQrLotModal").modal("show");
        });

        $(document).on("submit", "#editQrLotForm", function (e) {
            e.preventDefault();
            const $form = $(this);
            const url = $form.attr("action");
            const platingDate = ($("#editQrLotDate").val() || "").trim();
            const platingShift = ($("#editQrLotShift").val() || "").trim();
            const noLot = ($("#editQrLotNo").val() || "").trim();

            if (!url || !platingDate || !platingShift || !/^\d+$/.test(noLot)) {
                Swal.fire({
                    icon: "warning",
                    title: "Data Lot Belum Lengkap",
                    text: "Tanggal Produksi, Shift Produksi, dan No Lot (angka) wajib diisi.",
                });
                return;
            }

            const $btn = $("#btnSaveQrLot");
            const origHtml = $btn.html();
            $btn.prop("disabled", true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving...');

            $.ajax({
                url: url,
                method: "POST",
                data: {
                    _token: csrfToken,
                    _method: "PUT",
                    plating_date: platingDate,
                    plating_shift: platingShift,
                    no_lot: noLot,
                },
                success: (res) => {
                    $("#editQrLotModal").modal("hide");
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: res.message || "No Lot berhasil diperbarui.",
                        timer: 1300,
                        showConfirmButton: false,
                    }).then(() => window.location.reload());
                },
                error: (xhr) => {
                    $btn.prop("disabled", false).html(origHtml);
                    const msg = xhr.responseJSON?.message || "Gagal memperbarui No Lot.";
                    Swal.fire({ icon: "error", title: "Gagal", text: msg });
                },
            });
        });

        $(document).on("click", ".btn-close-qr-queue", function () {
            const $btn = $(this);
            const url = $btn.data("url");
            const itemId = $btn.data("item-id");
            const platingDate = $btn.data("date");
            const platingShift = $btn.data("shift");
            const noLot = $btn.data("lot");
            const partName = $btn.data("part") || "-";

            if (!url || !itemId || !platingDate || !platingShift || !noLot) return;

            Swal.fire({
                icon: "question",
                title: "Tutup Antrean Scan QR?",
                html: `Lot <strong>${escapeHtmlText(noLot)}</strong> (${escapeHtmlText(partName)}) akan dikeluarkan dari antrean scan QR terbuka.<br><small class="text-muted">Data checksheet & qty tidak berubah.</small>`,
                showCancelButton: true,
                confirmButtonColor: "#4e73df",
                cancelButtonColor: "#858796",
                confirmButtonText: "Ya, Tutup Antrean",
                cancelButtonText: "Batal",
            }).then((result) => {
                if (!result.isConfirmed) return;
                $.post(url, {
                    _token: csrfToken,
                    item_id: itemId,
                    plating_date: platingDate,
                    plating_shift: platingShift,
                    no_lot: noLot,
                })
                .done((res) => {
                    Swal.fire({
                        icon: "success",
                        title: "Antrean Ditutup",
                        text: res.message || "Antrean lot berhasil ditutup.",
                        timer: 1300,
                        showConfirmButton: false,
                    }).then(() => window.location.reload());
                })
                .fail((xhr) => {
                    Swal.fire({
                        icon: "error",
                        title: "Gagal",
                        text: xhr.responseJSON?.message || "Gagal menutup antrean QR.",
                    });
                });
            });
        });
    }

    initLiveSearch() {
        const liveSearchInput = document.getElementById("liveSearch");
        if (!liveSearchInput) return;

        let searchTimeout;
        liveSearchInput.addEventListener("input", () => {
            const searchTerm = liveSearchInput.value.trim();
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const startDate = document.getElementById("start_date").value;
                const endDate = document.getElementById("end_date").value;
                const params = new URLSearchParams(window.location.search);
                if (searchTerm) params.set("search", searchTerm);
                else params.delete("search");
                if (startDate) params.set("start_date", startDate);
                if (endDate) params.set("end_date", endDate);
                params.delete("page");
                window.location.href =
                    this.config.indexRoute + "?" + params.toString();
            }, 500);
        });
    }

    initAjaxModals() {
        $(document).on("click", ".btn-edit-modal", (e) => {
            e.preventDefault();
            const url = $(e.currentTarget).attr("href");
            $("#editModal").modal("show");
            $("#editModalBody").html(
                window.renderModalSkeleton ? window.renderModalSkeleton("edit-form") : '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>',
            );
            $.ajax({
                url: url,
                success: (response) => {
                    $("#editModalBody").html(response);
                    if (window.initPlatingEdit) window.initPlatingEdit();
                },
                error: (xhr) => {
                    let message = "Gagal memuat data.";
                    if (xhr.status === 403) message = "Akses ditolak.";
                    $("#editModalBody").html(
                        '<div class="alert alert-danger">' + message + "</div>",
                    );
                },
            });
        });

        $(document).on("click", ".btn-status-modal", (e) => {
            e.preventDefault();
            const url = $(e.currentTarget).attr("href");
            $("#statusModal").modal("show");
            $("#statusModalBody").html(
                window.renderModalSkeleton ? window.renderModalSkeleton("detail") : '<div class="text-center py-5"><div class="spinner-border text-info" role="status"></div></div>',
            );
            $.ajax({
                url: url,
                success: (response) => {
                    $("#statusModalBody").html(response);
                },
                error: () => {
                    $("#statusModalBody").html(
                        '<div class="alert alert-danger">Gagal memuat data.</div>',
                    );
                },
            });
        });
    }

    initAjaxForms() {
        $(document).on("click submit focus", ".ajax-form", function () {
            if (!$(this).attr("novalidate")) {
                $(this).attr("novalidate", "novalidate");
            }
        });

        $(document).on("submit", ".ajax-form", function (e) {
            const $form = $(this);
            e.preventDefault();

            const $submitBtn = $form.find('button[type="submit"]');
            const $modalErrors = $form.find("#modal-errors");
            const originalBtnHtml = $submitBtn.html();

            $modalErrors.hide().empty();
            $form.find(".is-invalid").removeClass("is-invalid");

            // Client-side validation check for required fields
            let emptyRequiredFields = [];
            $form.find("input[required], select[required], textarea[required]").each(function () {
                const val = $(this).val();
                if (!val || (typeof val === "string" && val.trim() === "")) {
                    $(this).addClass("is-invalid");
                    let fieldName = $(this).attr("data-field-name") || $(this).attr("placeholder");
                    if (!fieldName) {
                        const $parentGroup = $(this).closest(".form-group, .col-md-6, .col-6, td");
                        let $label = $parentGroup.find("label").first();
                        if ($label.length) {
                            fieldName = $label.text().replace(/\*/g, "").trim();
                        }
                    }
                    if (!fieldName) {
                        fieldName = $(this).attr("name");
                    }
                    if (fieldName && !emptyRequiredFields.includes(fieldName)) {
                        emptyRequiredFields.push(fieldName);
                    }
                }
            });

            if (emptyRequiredFields.length > 0) {
                let errorList = emptyRequiredFields.map(f => '<li class="mb-1"><strong>' + f + '</strong> wajib diisi.</li>').join('');
                let htmlMessage = '<div class="text-left"><p class="text-muted small mb-2">Mohon lengkapi kolom berikut sebelum menyimpan:</p><ul class="pl-3 mb-0 small text-danger">' + errorList + '</ul></div>';

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data Belum Lengkap!',
                        html: htmlMessage,
                        confirmButtonText: 'Mengerti',
                        confirmButtonColor: '#e74a3b'
                    });
                } else {
                    alert("Mohon lengkapi semua field yang wajib diisi:\n- " + emptyRequiredFields.join("\n- "));
                }
                return false;
            }

            $submitBtn
                .prop("disabled", true)
                .html('<i class="fas fa-spinner fa-spin"></i> Saving...');

            $.ajax({
                url: $form.attr("action"),
                method: $form.attr("method"),
                data: $form.serialize(),
                dataType: "json",
                success: function (response) {
                    if (response.success) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message || 'Data berhasil disimpan.',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            window.location.reload();
                        }
                    } else {
                        const msg = response.message || "Terjadi kesalahan saat menyimpan data.";
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Menyimpan!',
                                text: msg,
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#e74a3b'
                            });
                        } else {
                            alert(msg);
                        }
                        $submitBtn
                            .prop("disabled", false)
                            .html(originalBtnHtml);
                    }
                },
                error: function (xhr) {
                    $submitBtn.prop("disabled", false).html(originalBtnHtml);
                    if (xhr.status === 422) {
                        const errors = xhr.responseJSON.errors;
                        let errorList = [];
                        $.each(errors, function (field, messages) {
                            errorList.push('<li class="mb-1">' + messages[0] + '</li>');
                            $form
                                .find('[name="' + field + '"]')
                                .addClass("is-invalid");
                        });
                        let htmlMessage = '<div class="text-left"><p class="text-muted small mb-2">Terjadi kesalahan validasi:</p><ul class="pl-3 mb-0 small text-danger">' + errorList.join('') + '</ul></div>';
                        
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Validasi Gagal!',
                                html: htmlMessage,
                                confirmButtonText: 'Perbaiki Input',
                                confirmButtonColor: '#e74a3b'
                            });
                        } else {
                            alert("Validasi Gagal:\n- " + Object.values(errors).map(e => e[0]).join("\n- "));
                        }
                    } else {
                        const message = xhr.responseJSON
                            ? xhr.responseJSON.message
                            : "Terjadi kesalahan sistem.";
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Terjadi Kesalahan!',
                                text: message,
                                confirmButtonText: 'Tutup',
                                confirmButtonColor: '#858796'
                            });
                        } else {
                            alert(message);
                        }
                    }
                },
            });
        });
    }

    initQRDetail() {
        // ── QR Parsers ─────────────────────────────────────────────────────────

        // WIP / QC Verifikasi: PartCode|PO|Qty|LotCode|SapCode  (5 segments)
        const parseWipQr = (qr) => {
            if (!qr || qr === '-') return null;
            const p = qr.split('|');
            if (p.length < 5) return null;
            return { part: p[0], po: p[1], qty: p[2], lot: p[3], sap: p[4] };
        };

        // Plating Pasang: PartCode|LotId|UniqueCode|DateOpsShift|Qty|JIG-xxx  (6 segments, last starts with JIG-)
        const parsePasangQr = (qr) => {
            if (!qr || qr === '-') return null;
            const p = qr.split('|');
            if (p.length < 6 || !p[5].startsWith('JIG-')) return null;
            const raw = p[3]; // e.g. "04062026IPKLJK1"
            let dateStr = '-', ops = '-';
            if (raw.length >= 8) {
                const dd = raw.substring(0, 2);
                const mm = raw.substring(2, 4);
                const yy = raw.substring(4, 8);
                dateStr = `${dd}-${mm}-${yy}`;
                const tail = raw.substring(8); // e.g. "IPKLJK1"
                if (tail.length > 0) {
                    const shift = tail.slice(-1);
                    const oper = tail.slice(0, -1) || '-';
                    ops = `${oper} / Shift ${shift}`;
                }
            }
            return { part: p[0], lot: p[1], unique: p[2], date: dateStr, ops: ops, qty: p[4], jig: p[5] };
        };

        // Plating Cabut: PartCode|PO|QtyOrig|LotCabut|QtySplit|CBT-xxx  (6 segments, last starts with CBT-)
        const parseCabutQr = (qr) => {
            if (!qr || qr === '-') return null;
            const p = qr.split('|');
            if (p.length < 6 || !p[5].startsWith('CBT-')) return null;
            const raw = p[3]; // e.g. "04062026AJ2"
            let dateStr = '-', ops = '-';
            if (raw.length >= 8) {
                const dd = raw.substring(0, 2);
                const mm = raw.substring(2, 4);
                const yy = raw.substring(4, 8);
                dateStr = `${dd}-${mm}-${yy}`;
                const tail = raw.substring(8); // e.g. "AJ2"
                if (tail.length > 0) {
                    const shift = tail.slice(-1);
                    const oper = tail.slice(0, -1) || '-';
                    ops = `${oper} / Shift ${shift}`;
                }
            }
            return { part: p[0], po: p[1], qtyOrig: p[2], date: dateStr, ops: ops, qtySplit: p[4], bucket: p[5] };
        };

        // ── Click Handler ──────────────────────────────────────────────────────
        $(document).on("click", ".btn-qr-detail", function () {
            const data = $(this).data();
            const wipQr = data.qrWip || '-';
            const pasangQr = data.qrPasang || '-';
            const cabutQr = data.qrCabut || '-';
            const qcQr = data.qrQc || '-';

            // Populate raw QR strings
            $("#modal-trace-wip").text(wipQr);
            $("#modal-trace-pasang").text(pasangQr);
            $("#modal-trace-cabut").text(cabutQr);
            $("#modal-trace-qc").text(qcQr);

            // ── Stage 1: WIP ──────────────────────────────────────────────────
            const wip = parseWipQr(wipQr);
            if (wip) {
                $("#trace-wip-part").text(wip.part);
                $("#trace-wip-po").text(wip.po);
                $("#trace-wip-qty").text(wip.qty + ' pcs');
                $("#trace-wip-lot").text(wip.lot);
                $("#trace-wip-sap").text(wip.sap);
                $("#trace-detail-wip").removeClass('d-none');
            } else {
                $("#trace-detail-wip").addClass('d-none');
            }

            // ── Stage 2: Plating Pasang ───────────────────────────────────────
            const pasang = parsePasangQr(pasangQr);
            if (pasang) {
                $("#trace-pasang-part").text(pasang.part);
                $("#trace-pasang-lot").text(pasang.lot);
                $("#trace-pasang-unique").text(pasang.unique);
                $("#trace-pasang-date").text(pasang.date);
                $("#trace-pasang-ops").text(pasang.ops);
                $("#trace-pasang-qty").text(pasang.qty + ' pcs');
                $("#trace-pasang-jig").text(pasang.jig);
                $("#trace-detail-pasang").removeClass('d-none');
            } else {
                $("#trace-detail-pasang").addClass('d-none');
            }

            // ── Stage 3: Plating Cabut ────────────────────────────────────────
            const cabut = parseCabutQr(cabutQr);
            if (cabut) {
                $("#trace-cabut-part").text(cabut.part);
                $("#trace-cabut-po").text(cabut.po);
                $("#trace-cabut-qty-orig").text(cabut.qtyOrig + ' pcs');
                $("#trace-cabut-date").text(cabut.date);
                $("#trace-cabut-ops").text(cabut.ops);
                $("#trace-cabut-qty-split").text(cabut.qtySplit + ' pcs');
                $("#trace-cabut-bucket").text(cabut.bucket);
                $("#trace-detail-cabut").removeClass('d-none');
            } else {
                $("#trace-detail-cabut").addClass('d-none');
            }

            // ── Stage 4: QC Verifikasi (same format as WIP) ───────────────────
            const qc = parseWipQr(qcQr);
            if (qc) {
                $("#trace-qc-part").text(qc.part);
                $("#trace-qc-po").text(qc.po);
                $("#trace-qc-qty").text(qc.qty + ' pcs');
                $("#trace-qc-lot").text(qc.lot);
                $("#trace-qc-sap").text(qc.sap);
                $("#trace-detail-qc").removeClass('d-none');
            } else {
                $("#trace-detail-qc").addClass('d-none');
            }

            $("#qrModal").modal("show");
        });
    }

    initQRScanner() {
        const _this = this;
        $(document).on("click", this.config.btnScanId, (e) => {
            e.preventDefault();
            this.unlockAudio();
            $(this.config.qrScannerModalId).modal("show");
        });

        $(this.config.qrScannerModalId).on("shown.bs.modal", function () {
            const videoElem = document.getElementById("qr-video");

            if (_this.qrScanner) {
                _this.qrScanner.destroy();
                _this.qrScanner = null;
            }

            _this.qrScanner = new QrScanner(
                videoElem,
                (result) => _this.handleQRScanned(result.data),
                {
                    highlightScanRegion: true,
                    highlightCodeOutline: true,
                    maxScansPerSecond: 10,
                    preferredCamera: "environment",
                },
            );

            _this.qrScanner._setVideoMirror = function (facingMode) { };

            $("#toggleMirrorBtn")
                .off("click")
                .on("click", function () {
                    $(videoElem).toggleClass("mirrored");
                });

            _this.qrScanner
                .start()
                .then(() => {
                    _this.qrScanner.hasFlash().then((hasFlash) => {
                        if (hasFlash) $("#toggleFlashBtn").removeClass("d-none");
                    });

                    $("#toggleFlashBtn")
                        .off("click")
                        .on("click", function () {
                            _this.qrScanner.toggleFlash();
                        });

                    const track = _this.qrScanner.$video.srcObject.getVideoTracks()[0];
                    const capabilities = track.getCapabilities ? track.getCapabilities() : {};

                    if (capabilities.zoom) {
                        $("#zoomContainer").removeClass("d-none");
                        const $slider = $("#zoomSlider");
                        $slider
                            .attr({
                                min: capabilities.zoom.min,
                                max: capabilities.zoom.max,
                                step: capabilities.zoom.step || 0.1,
                            })
                            .val(track.getSettings().zoom || capabilities.zoom.min);

                        $slider.off("input").on("input", function () {
                            track.applyConstraints({
                                advanced: [{ zoom: parseFloat($(this).val()) }],
                            });
                        });
                    }
                })
                .catch((err) => {
                    console.error("Scanner error", err);
                });
        });

        $("#qr-input-file").on("change", async function (e) {
            if (e.target.files.length == 0) return;
            const imageFile = e.target.files[0];
            $("#qr-video").addClass("d-none");
            $("#qr-reader-results").removeClass("d-none");

            try {
                const result = await QrScanner.scanImage(imageFile, {
                    returnDetailedScanResult: true,
                });
                _this.lastScannedText = null;
                _this.duplicateAlertShownFor = null;
                _this.handleQRScanned(result.data);
            } catch (err) {
                console.error("Error scanning file:", err);
                Swal.fire({
                    icon: "error",
                    title: "Gagal Membaca QR",
                    text: "Sistem tidak menemukan QR Code pada gambar ini.",
                });
            } finally {
                $(this).val("");
                $("#qr-reader-results").addClass("d-none");
                $("#qr-video").removeClass("d-none");
            }
        });

        $(this.config.qrScannerModalId).on("hidden.bs.modal", () => {
            this.stopScanner();
        });
    }

    stopScanner() {
        if (this.qrScanner) {
            this.qrScanner.stop();
        }
    }

    unlockAudio() {
        try {
            if (!this.audioContext) {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                if (AudioContext) this.audioContext = new AudioContext();
            }
            if (this.audioContext && this.audioContext.state === "suspended") {
                this.audioContext.resume();
            }
        } catch (e) {
            console.warn("AudioContext unlock failed", e);
        }
    }

    playSuccessFeedback() {
        try {
            if (navigator.vibrate) navigator.vibrate(100);
            const soundUrl = window.appAudioSuccessUrl || '/audio/QR%20CODE%20BERHASIL%20DI%20SCAN.mp3';
            const audio = new Audio(soundUrl);
            const promise = audio.play();
            if (promise !== undefined) {
                promise.catch(() => this.playBeepFallback());
            }
        } catch (e) {
            this.playBeepFallback();
        }
    }

    playBeepFallback() {
        try {
            this.unlockAudio();
            if (this.audioContext) {
                const oscillator = this.audioContext.createOscillator();
                const gain = this.audioContext.createGain();
                oscillator.type = "sine";
                oscillator.frequency.setValueAtTime(880, this.audioContext.currentTime);
                gain.gain.setValueAtTime(0, this.audioContext.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.2, this.audioContext.currentTime + 0.05);
                gain.gain.exponentialRampToValueAtTime(0.01, this.audioContext.currentTime + 0.3);
                oscillator.connect(gain);
                gain.connect(this.audioContext.destination);
                oscillator.start();
                oscillator.stop(this.audioContext.currentTime + 0.3);
            }
        } catch (e) { }
    }

    handleQRScanned(decodedText) {
        this.playSuccessFeedback();
        this.stopScanner();
        $(this.config.qrScannerModalId).modal("hide");
        if (this.config.inputQrId) {
            $(this.config.inputQrId).val(decodedText);
            // Auto submit form
            $(this.config.inputQrId).closest("form").submit();
        }
    }
}

class PlatingCreate {
    constructor(config) {
        this.config = config;
        this.timer = { running: false, seconds: 0, interval: null };
        this.pdf = {
            standardDoc: null,
            standardPage: 1,
            standardFileIdx: 0,
            standardFiles: [],
            similarDoc: null,
            similarPage: 1,
            modalDoc: null,
            modalPage: 1,
            modalScale: 1.5,
            currentModalType: "",
        };
        this.pdfCache = {};
        this.qrScanner = null;
        this.isProcessingScan = false;
        this.lastSavedQR = null;
        this.savedQrSet = new Set();
        this.lastScannedText = null;
        this.duplicateAlertShownFor = null;
        this.selectedLotByItem = {};
        this.currentScanContext = null;
        this.successAudioEl = null;
        this.init();
    }

    init() {
        if (typeof pdfjsLib !== "undefined") {
            pdfjsLib.GlobalWorkerOptions.workerSrc = this.config.pdfWorkerSrc;
        }
        this.lockInputs(true);
        this.initPdfEvents();
        this.initTimer();
        this.initItemSelection();
        this.initSapSelection();
        this.initDefectManagement();
        this.initJudgmentLogic();
        this.initQRScanner();
        this.initFormSubmit();
        this.initHardwareScanner();
        this.initPersistentFields();
        this.initNoLotNumericInput();
        this.initActiveLotHintEvents();

        // Inisialisasi mode berdasarkan input tersembunyi is_scanned (default: manual mode)
        this.setScanMode(false);

        // Inisialisasi awal untuk logic kalkulasi & judgment
        this.updateJudgment();
    }

    initNoLotNumericInput() {
        $(document).on("input", "#noLotInput", function () {
            const cleaned = $(this).val().replace(/\D/g, "");
            if ($(this).val() !== cleaned) {
                $(this).val(cleaned);
            }
        });
    }

    initActiveLotHintEvents() {
        $(document).on("click", "#btnSwitchActiveQrLot", (e) => {
            e.preventDefault();
            const itemId = String($(e.currentTarget).attr("data-item-id") || "");
            if (itemId) {
                delete this.selectedLotByItem[itemId];
            }
            $("#qrActiveLotHint").addClass("d-none").empty();
            this.syncScanBannerVisibility();
        });
    }

    lotTupleKey(lot) {
        if (!lot) return "";
        return `${lot.plating_date || ""}|${lot.plating_shift || ""}|${lot.no_lot || ""}`;
    }

    hasActiveScanLot() {
        const map = this.selectedLotByItem || {};
        return Object.keys(map).some((key) => {
            const lot = map[key];
            return Boolean(lot && lot.no_lot);
        });
    }

    syncScanBannerVisibility() {
        if (typeof $ !== "function") return;
        const isScanned = $("#isScannedInput").val() === "1";
        const hasQr = ($("#qrcodeInput").val() || "").trim() !== "";
        const shouldShow = isScanned && (this.hasActiveScanLot() || hasQr);

        if (shouldShow) {
            if ($("#scanModeInfo").length === 0) {
                $(
                    '<div id="scanModeInfo" class="alert alert-info py-2 px-3 mt-2 mb-0 small d-flex justify-content-between align-items-center">' +
                        '<span><i class="fas fa-qrcode mr-1"></i> <strong>Mode Scan:</strong> Kolom Injection &amp; Plating tidak diisi otomatis. Data Quality (Tgl/Shift) tetap tersedia untuk diisi.</span>' +
                        '<a href="#" id="btnExitScanMode" class="text-dark font-weight-bold ml-3 text-nowrap" style="text-decoration: underline;">Kembali ke Mode Manual</a>' +
                    "</div>",
                ).insertAfter("#checksheetTable");
                $(document)
                    .off("click.exitScanMode", "#btnExitScanMode")
                    .on("click.exitScanMode", "#btnExitScanMode", (e) => {
                        e.preventDefault();
                        this.resetState(false);
                    });
            } else {
                $("#scanModeInfo").removeClass("d-none").addClass("d-flex").show();
            }
        } else {
            $("#scanModeInfo").removeClass("d-flex").addClass("d-none").hide();
        }
    }

    renderActiveLotHint(itemId) {
        const $hint = $("#qrActiveLotHint");
        if (!$hint.length) return;
        const lot = this.selectedLotByItem[String(itemId || "")];
        if (!lot) {
            $hint.addClass("d-none").empty();
            return;
        }
        const dateDisp = escapeHtmlText(lot.display_plating_date || lot.plating_date || "-");
        const progressText = lot.has_manual_target
            ? ` • <strong>${Number(lot.verified_qty || 0)}/${Number(lot.target_qty || 0)} pcs</strong>`
            : "";
        $hint.removeClass("d-none").html(
            `Lot QR Aktif: <strong>Lot ${escapeHtmlText(lot.no_lot)}</strong> (${dateDisp} Shf ${escapeHtmlText(lot.plating_shift)})${progressText} ` +
            `<a href="#" id="btnSwitchActiveQrLot" data-item-id="${escapeHtmlText(itemId)}" class="text-dark font-weight-bold ml-1" style="text-decoration: underline;">Ganti</a>`
        );
    }

    initPersistentFields() {
        const _this = this;
        $(document).on("change", 'select[name="line"], #lineSelect', function () {
            const val = $(this).val();
            if (val) {
                _this.selectedLine = val;
                try { localStorage.setItem("qc_last_line_plating", val); } catch (e) {}
            }
        });
        this.restorePersistentFields();
    }

    restorePersistentFields() {
        const $line = $('select[name="line"], #lineSelect');
        const savedLine = this.selectedLine || (function() {
            try { return localStorage.getItem("qc_last_line_plating"); } catch (e) { return null; }
        })();
        if (savedLine && $line.length) {
            $line.val(savedLine);
            this.selectedLine = savedLine;
        }
    }

    /**
     * Mengatur mode scan vs manual.
     * Scan mode: kolom Injection dan Plating disembunyikan (dikosongkan, tidak required).
     * Manual mode: semua kolom ditampilkan dan bisa diisi.
     */
    setScanMode(isScanned) {
        const $tdProcess1 = $('#tdInjection');
        const $tdProcess2 = $('#tdPlating');
        const $thProcess1 = $('#thInjection');
        const $thProcess2 = $('#thPlating');

        // Field dengan atribut data-scan-optional akan di-clear dan tidak required saat scan
        const $scanOptionalFields = $('[data-scan-optional="1"]');

        if (isScanned) {
            // SCAN MODE: sembunyikan kolom Injection dan Plating
            $tdProcess1.hide();
            $tdProcess2.hide();
            $thProcess1.hide();
            $thProcess2.hide();

            // Kosongkan nilai dan hapus required pada field-field opsional saat scan
            $scanOptionalFields.each(function() {
                $(this).removeAttr('required');
                if (this.tagName === 'INPUT' || this.tagName === 'SELECT') {
                    $(this).val('');
                }
            });

            // Tandai form dalam mode scan
            const wasScanned = $('#isScannedInput').val() === '1';
            $('#isScannedInput').val('1');
            if (!wasScanned) {
                document.dispatchEvent(new CustomEvent('plating:scanModeChanged', { detail: { isScanned: true } }));
            }

            this.syncScanBannerVisibility();
        } else {
            // MANUAL MODE: tampilkan semua kolom
            $tdProcess1.show();
            $tdProcess2.show();
            $thProcess1.show();
            $thProcess2.show();

            // Tandai form dalam mode manual
            const wasScanned = $('#isScannedInput').val() === '1';
            $('#isScannedInput').val('0');
            if (wasScanned) {
                document.dispatchEvent(new CustomEvent('plating:scanModeChanged', { detail: { isScanned: false } }));
            }

            // Sembunyikan badge info scan mode (hapus d-flex agar tidak mengalahkan .hide()/d-none)
            this.syncScanBannerVisibility();
        }
    }

    lockInputs(lock) {
        const inputs = $(
            '#checksheetForm input:not([type="hidden"]):not(#startTimerBtn), #checksheetForm select, #checksheetForm textarea, #checksheetForm button:not(#startTimerBtn)',
        );
        inputs.prop("disabled", lock);
        if (lock) {
            $("#checksheetForm").addClass("inputs-locked");
        } else {
            $("#checksheetForm").removeClass("inputs-locked");
            $('input[name="total_ok"]').prop("readonly", true);
        }
    }

    initTimer() {
        const updateDisplay = () => {
            const h = Math.floor(this.timer.seconds / 3600);
            const m = Math.floor((this.timer.seconds % 3600) / 60);
            const s = this.timer.seconds % 60;
            const text = [h, m, s].map((v) => (v < 10 ? "0" + v : v)).join(":");
            $("#timerDisplay").text(text);
            $("#cycleTimeInput").val(this.timer.seconds);
        };

        $("#startTimerBtn").click(() => {
            if (!this.timer.running) {
                this.timer.running = true;
                $("#startTimerBtn")
                    .removeClass("btn-success")
                    .addClass("btn-secondary")
                    .prop("disabled", true)
                    .html('<i class="fas fa-clock"></i> Running...');
                $("#saveBtn").prop("disabled", false);
                this.lockInputs(false);
                this.timer.interval = setInterval(() => {
                    this.timer.seconds++;
                    updateDisplay();
                }, 1000);
                $("#itemSelect").focus();
            }
        });
    }

    initQRScanner() {
        const _this = this;
        $("#btnScanQR").on("click", () => {
            if (this.unlockAudio) this.unlockAudio();
            $("#qrScannerModal").modal("show");
        });

        $("#qrScannerModal").on("shown.bs.modal", () => {
            this.lastScannedText = null;
            this.duplicateAlertShownFor = null;
            const videoElem = document.getElementById("qr-video");

            // Bersihkan instance lama jika ada
            if (this.qrScanner) {
                this.qrScanner.destroy();
                this.qrScanner = null;
            }

            this.qrScanner = new QrScanner(
                videoElem,
                (result) => this.handleQRScanned(result.data),
                {
                    highlightScanRegion: true,
                    highlightCodeOutline: true,
                    maxScansPerSecond: 10,
                    preferredCamera: "environment",
                },
            );

            // Override internal mirror logic to prevent auto-mirror
            this.qrScanner._setVideoMirror = function (facingMode) {
                // Do nothing, we handle mirroring manually via CSS
            };

            // Handle manual flip button
            $("#toggleMirrorBtn")
                .off("click")
                .on("click", function () {
                    $(videoElem).toggleClass("mirrored");
                });

            this.qrScanner
                .start()
                .then(() => {
                    // Check if device has flash
                    this.qrScanner.hasFlash().then((hasFlash) => {
                        if (hasFlash) {
                            $("#toggleFlashBtn").removeClass("d-none");
                        }
                    });

                    // Handle flash button
                    $("#toggleFlashBtn")
                        .off("click")
                        .on("click", () => {
                            this.qrScanner.toggleFlash();
                        });

                    // Handle Zoom Control
                    const track =
                        this.qrScanner.$video.srcObject.getVideoTracks()[0];
                    const capabilities = track.getCapabilities
                        ? track.getCapabilities()
                        : {};

                    if (capabilities.zoom) {
                        $("#zoomContainer").removeClass("d-none");
                        const $slider = $("#zoomSlider");
                        $slider
                            .attr({
                                min: capabilities.zoom.min,
                                max: capabilities.zoom.max,
                                step: capabilities.zoom.step || 0.1,
                            })
                            .val(
                                track.getSettings().zoom ||
                                capabilities.zoom.min,
                            );

                        $slider.off("input").on("input", function () {
                            track.applyConstraints({
                                advanced: [{ zoom: parseFloat($(this).val()) }],
                            });
                        });
                    }
                })
                .catch((err) => {
                    console.error("Gagal menjalankan kamera:", err);
                    $("#qr-video").hide();
                    const errorMsg = `<div class="alert alert-warning m-3">
                    <b>Kamera tidak dapat diakses:</b> ${err}<br>
                    <small>Pastikan Anda menggunakan koneksi aman (HTTPS atau localhost).</small>
                </div>`;
                    if ($("#qr-error-msg").length === 0) {
                        $('<div id="qr-error-msg"></div>')
                            .insertAfter("#qr-video")
                            .html(errorMsg);
                    } else {
                        $("#qr-error-msg").html(errorMsg).show();
                    }
                });
        });

        $("#qrScannerModal").on("hidden.bs.modal", () => {
            this.stopScanner();
            $("#qr-video").show();
            if ($("#qr-error-msg").length) $("#qr-error-msg").hide();

            // Saat modal kamera QR ditutup tanpa ada QR aktif yang sedang diproses, kembalikan ke Mode Manual
            if (!($("#qrcodeInput").val() || "").trim()) {
                this.setScanMode(false);
                if (!this.timer.running) {
                    this.lockInputs(true);
                }
                this.updateJudgment();
            }
        });

        // Handler untuk input file
        $("#qr-input-file").on("change", async function (e) {
            if (e.target.files.length === 0) return;
            const imageFile = e.target.files[0];
            $("#qr-video").addClass("d-none");
            $("#qr-reader-results")
                .removeClass("d-none")
                .find("p")
                .text("Processing QR from file...");

            try {
                const result = await QrScanner.scanImage(imageFile, {
                    returnDetailedScanResult: true,
                });
                _this.lastScannedText = null;
                _this.duplicateAlertShownFor = null;
                _this.handleQRScanned(result.data);
            } catch (err) {
                console.error("Error scanning file:", err);
                $("#qr-reader-results").addClass("d-none");
                $("#qr-video").removeClass("d-none");
                Swal.fire({
                    icon: "error",
                    title: "Gagal Membaca QR",
                    text: "Sistem tidak menemukan QR Code pada gambar ini.",
                });
            } finally {
                $(this).val("");
            }
        });
    }

    stopScanner() {
        if (this.qrScanner) {
            this.qrScanner.stop();
        }
    }

    isBlockingSwalOpen() {
        if (typeof Swal === "undefined" || !Swal.isVisible()) {
            return false;
        }
        const popup = typeof Swal.getPopup === "function" ? Swal.getPopup() : null;
        return !(popup && (popup.classList.contains("swal2-toast") || popup.classList.contains("swal2-scan-success")));
    }

    closeScanSuccessSwal() {
        if (typeof Swal !== "undefined" && Swal.isVisible()) {
            const popup = typeof Swal.getPopup === "function" ? Swal.getPopup() : null;
            if (popup && popup.classList.contains("swal2-scan-success") && typeof Swal.close === "function") {
                Swal.close();
            }
        }
    }

    handleQRScanned(decodedText) {
        const cleanText = String(decodedText || "").trim();
        if (!cleanText) return;

        // Abaikan frame kamera saat scan masih diproses atau popup modal (non-toast) masih terbuka
        if (this.isProcessingScan || this.isBlockingSwalOpen()) {
            return;
        }

        // Reset flag supresi hanya jika kamera benar-benar berpindah ke QR yang berbeda
        if (this.lastScannedText !== cleanText) {
            this.lastScannedText = cleanText;
            this.duplicateAlertShownFor = null;
        }

        // Cegah popup muncul berulang kali selama kamera masih mengarah ke QR yang sama
        if (this.duplicateAlertShownFor === cleanText) {
            return;
        }

        this.closeScanSuccessSwal();
        this.isProcessingScan = true;
        this.showScanProgress("Memproses...");

        this.parseAndFillQR(cleanText, (success) => {
            if (success) {
                this.showScanProgress("Memproses...");
                this.lockInputs(false);
                // Aktifkan mode scan: sembunyikan kolom Injection & Plating
                this.setScanMode(true);
                $("#checksheetForm").submit();
            } else {
                this.clearScanProgress();
                this.isProcessingScan = false;
            }
        }, true);
    }

    getSavedQrSet() {
        if (!this.savedQrSet) {
            this.savedQrSet = new Set();
        }
        if (this.lastSavedQR) {
            this.savedQrSet.add(this.lastSavedQR);
        }
        return this.savedQrSet;
    }

    showQrSwal(options) {
        const userDidOpen = options && typeof options.didOpen === "function" ? options.didOpen : null;
        return Swal.fire({
            ...options,
            didOpen: (popup) => {
                if (typeof $ === "function") {
                    $(document).off("focusin.bs.modal");
                }
                if (userDidOpen) userDidOpen(popup);
            },
        });
    }

    showScanProgress(msg = "Memproses...") {
        if (typeof document !== "undefined" && typeof document.getElementById === "function") {
            const modalEl = document.getElementById("qrScannerModal");
            const relWrap = modalEl ? modalEl.querySelector(".modal-body .position-relative") : null;
            if (relWrap && modalEl.classList.contains("show")) {
                let statusEl = document.getElementById("qr-live-status");
                if (!statusEl) {
                    statusEl = document.createElement("div");
                    statusEl.id = "qr-live-status";
                    statusEl.style.cssText = "position:absolute; inset:0; z-index:25; background:rgba(15,23,42,0.55); display:flex; flex-direction:column; align-items:center; justify-content:center; border-radius:8px; pointer-events:none;";
                    statusEl.innerHTML = '<div class="spinner-border text-light" role="status" style="width:2.5rem; height:2.5rem;"><span class="sr-only">Loading...</span></div><div id="qr-live-status-text" class="text-white font-weight-bold mt-2" style="font-size:0.9rem;"></div>';
                    relWrap.appendChild(statusEl);
                }
                const textEl = statusEl.querySelector("#qr-live-status-text");
                if (textEl) {
                    textEl.textContent = msg;
                }
                statusEl.style.display = "flex";
            }
        }
    }

    clearScanProgress() {
        if (typeof document === "undefined" || typeof document.getElementById !== "function") return;
        const statusEl = document.getElementById("qr-live-status");
        if (statusEl) {
            statusEl.style.display = "none";
        }
    }

    unlockAudio() {
        if (!this.audioContext) {
            const AudioContext =
                window.AudioContext || window.webkitAudioContext;
            if (AudioContext) this.audioContext = new AudioContext();
        }
        if (this.audioContext && this.audioContext.state === "suspended") {
            this.audioContext.resume();
        }
        if (!this.successAudioEl && typeof Audio !== "undefined") {
            const soundUrl = window.appAudioSuccessUrl || '/audio/QR%20CODE%20BERHASIL%20DI%20SCAN.mp3';
            this.successAudioEl = new Audio(soundUrl);
            this.successAudioEl.preload = "auto";
        }
    }

    playSuccessFeedback() {
        try {
            if (navigator.vibrate) navigator.vibrate(100);
            const soundUrl = window.appAudioSuccessUrl || '/audio/QR%20CODE%20BERHASIL%20DI%20SCAN.mp3';
            if (!this.successAudioEl) {
                this.successAudioEl = new Audio(soundUrl);
            }
            this.successAudioEl.currentTime = 0;
            const promise = this.successAudioEl.play();
            if (promise !== undefined) {
                promise.catch(() => this.playBeepFallback());
            }
        } catch (e) {
            this.playBeepFallback();
        }
    }

    playBeepFallback() {
        try {
            this.unlockAudio();
            if (this.audioContext) {
                const oscillator = this.audioContext.createOscillator();
                const gain = this.audioContext.createGain();
                oscillator.type = "sine";
                oscillator.frequency.setValueAtTime(
                    880,
                    this.audioContext.currentTime,
                );
                gain.gain.setValueAtTime(0, this.audioContext.currentTime);
                gain.gain.exponentialRampToValueAtTime(
                    0.2,
                    this.audioContext.currentTime + 0.05,
                );
                gain.gain.exponentialRampToValueAtTime(
                    0.01,
                    this.audioContext.currentTime + 0.3,
                );
                oscillator.connect(gain);
                gain.connect(this.audioContext.destination);
                oscillator.start();
                oscillator.stop(this.audioContext.currentTime + 0.3);
            }
        } catch (e) {
            console.warn("Feedback error:", e);
        }
    }

    extractQrSegmentRows(qrText) {
        const segs = qrText ? this.extractQrSegments(qrText) : null;
        if (!segs || segs.error) {
            return [];
        }
        return [
            ["Part No", escapeHtmlText(segs.partCode)],
            ["Kode SAP", escapeHtmlText(segs.sapCode)],
            ["Qty", `${escapeHtmlText(segs.quantity)} pcs`],
            ["Unique ID", `<code>${escapeHtmlText(segs.uniqueCode)}</code>`],
            ["Supplier", escapeHtmlText(segs.supplierId)],
        ];
    }

    buildQrInfoTableHtml(rows, subtitle = "") {
        const thStyle = "width: 34%; background-color: #f8fafc; color: #475569; font-weight: 600; padding: 6px 10px; border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; vertical-align: middle;";
        const tdStyle = "color: #334155; padding: 6px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; word-break: break-word;";
        const rowsHtml = rows.map((r, i) => {
            const bStyle = i === rows.length - 1 ? " border-bottom: none;" : "";
            return `<tr><th style="${thStyle}${bStyle}">${escapeHtmlText(r[0])}</th><td style="${tdStyle}${bStyle}">${r[1]}</td></tr>`;
        }).join("");
        const subHtml = subtitle
            ? `<div class="small text-muted mb-2">${escapeHtmlText(subtitle)}</div>`
            : "";

        return `
            <div style="width: 100%; overflow-x: hidden;">
                ${subHtml}
                <div style="width: 100%; overflow-x: hidden; border: 1px solid #e2e8f0; border-radius: 6px;">
                    <table class="table table-sm mb-0 text-left" style="width: 100%; border-collapse: separate; border-spacing: 0; font-size: 0.78rem;">
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            </div>`;
    }

    formatSavedQrHtml(savedQR) {
        const rows = this.extractQrSegmentRows(savedQR);
        if (rows.length === 0) {
            return savedQR
                ? `Silahkan scan QR berikutnya...<br><small class="text-muted">(${escapeHtmlText(savedQR)})</small>`
                : "Silahkan scan QR berikutnya...";
        }
        return this.buildQrInfoTableHtml(rows, "Silahkan scan QR berikutnya...");
    }

    formatDuplicateQrHtml(rawMessage, fallbackQr = "") {
        const msg = String(rawMessage || "").trim();
        const rows = [];
        const match = msg.match(/^QR ini sudah pernah diinput pada (.+?) di modul (.+?)\.\s*\((.+)\)$/i);

        if (match) {
            rows.push(["Waktu Input", `<strong>${escapeHtmlText(match[1].trim())}</strong>`]);

            const labelMap = {
                Part: "Part No",
                Supplier: "Supplier",
                Qty: "Qty",
                ID: "Unique ID",
                SAP: "Kode SAP",
            };
            const parts = match[3].split("|").map((s) => s.trim()).filter(Boolean);
            parts.forEach((seg) => {
                const colonIdx = seg.indexOf(":");
                if (colonIdx !== -1) {
                    const k = seg.slice(0, colonIdx).trim();
                    const v = seg.slice(colonIdx + 1).trim();
                    const dispVal = k === "Qty" ? `${escapeHtmlText(v)} pcs` : escapeHtmlText(v);
                    rows.push([labelMap[k] || k, k === "ID" ? `<code>${dispVal}</code>` : dispVal]);
                }
            });
        } else {
            if (msg) {
                rows.push(["Keterangan", escapeHtmlText(msg)]);
            }
            rows.push(...this.extractQrSegmentRows(fallbackQr));
        }

        if (rows.length === 0) {
            return escapeHtmlText(msg || "QR Code ini sudah pernah diinput.");
        }

        return this.buildQrInfoTableHtml(rows);
    }

    rejectQrScan(cleanDecoded, isCameraScan, swalOptions, callback, audioKey = null) {
        this.clearScanProgress();
        if (isCameraScan && cleanDecoded) {
            this.duplicateAlertShownFor = cleanDecoded;
        }

        const finishReject = () => {
            this.isProcessingScan = false;
            if (callback) callback(false);
        };

        if (!swalOptions) {
            finishReject();
            return;
        }

        if (audioKey) {
            window.playAppAudio(audioKey);
        }

        this.showQrSwal(swalOptions).then(finishReject);
    }

    parseAndFillQR(decodedText, callback, isCameraScan = false) {
        try {
            const cleanDecoded = String(decodedText || "").trim();
            const parsedQr = this.extractQrSegments(cleanDecoded);
            if (!parsedQr || parsedQr.error) {
                this.rejectQrScan(
                    cleanDecoded,
                    isCameraScan,
                    {
                        icon: "warning",
                        title: "Format QR Salah",
                        text: (parsedQr && parsedQr.error) ? parsedQr.error : ("Data QR tidak sesuai standar (" + cleanDecoded + ")"),
                        confirmButtonText: "Mengerti",
                    },
                    callback,
                    "format_error",
                );
                return;
            }

            if (this.getSavedQrSet().has(cleanDecoded)) {
                const shouldShowDuplicate = !isCameraScan || this.duplicateAlertShownFor !== cleanDecoded;
                this.rejectQrScan(
                    cleanDecoded,
                    isCameraScan,
                    shouldShowDuplicate
                        ? {
                            icon: "error",
                            title: "QR-Code Duplicate",
                            html: this.formatDuplicateQrHtml("QR Code ini sudah pernah diinput (baru saja disimpan dalam sesi ini).", cleanDecoded),
                            confirmButtonText: "Mengerti, Scan QR Lain",
                            width: 480,
                        }
                        : null,
                    callback,
                    shouldShowDuplicate ? "duplicate_saved" : null,
                );
                return;
            }

            const matchResult = this.findMatchingItemOption(parsedQr);
            const $matchedOption = matchResult ? matchResult.option : null;
            if (!$matchedOption || !$matchedOption.val()) {
                if (matchResult && matchResult.reason === "conflict") {
                    this.rejectQrScan(
                        cleanDecoded,
                        isCameraScan,
                        {
                            icon: "error",
                            title: "Konflik Label QR",
                            text: matchResult.error,
                            confirmButtonText: "Mengerti",
                        },
                        callback,
                        "format_error",
                    );
                } else {
                    this.rejectQrScan(
                        cleanDecoded,
                        isCameraScan,
                        {
                            icon: "warning",
                            title: "Info",
                            text: "Data item QR terbaca, tetapi tidak ditemukan di master item. Silahkan konfirmasi kepada admin untuk menambahkan data item QR.",
                        },
                        callback,
                        "item_not_found",
                    );
                }
                return;
            }

            const itemId = String($matchedOption.val());
            const itemLabel = $matchedOption.attr("data-name") || $matchedOption.text().trim();
            const resolveUrl = this.config.resolveQrLotUrl || this.config.qrUniqueUrl;

            const proceedWithLotResolution = (openLots, availableLots) => {
                this.resolveLotSelectionForQr(
                    itemId,
                    itemLabel,
                    parsedQr.quantityNum,
                    openLots,
                    availableLots,
                    (chosenLot) => {
                        if (!chosenLot) {
                            this.rejectQrScan(cleanDecoded, isCameraScan, null, callback);
                            return;
                        }
                        this.selectedLotByItem[itemId] = chosenLot;
                        this.currentScanContext = {
                            itemId,
                            itemLabel,
                            boxQty: parsedQr.quantityNum,
                            cleanDecoded,
                            parsedQr,
                            $matchedOption,
                            isCameraScan,
                            usedFastPath: false,
                            lotConfirmed: Boolean(chosenLot.is_explicit_choice),
                        };
                        const filled = this.applyMatchedQrToForm(cleanDecoded, parsedQr, $matchedOption, chosenLot);
                        if (callback) callback(filled);
                    },
                );
            };

            const cachedLot = this.selectedLotByItem[itemId] || null;
            if (resolveUrl && cachedLot && (cachedLot.status === "open" || cachedLot.is_explicit_choice) && cachedLot.plating_date && cachedLot.plating_shift && cachedLot.no_lot) {
                this.currentScanContext = {
                    itemId,
                    itemLabel,
                    boxQty: parsedQr.quantityNum,
                    cleanDecoded,
                    parsedQr,
                    $matchedOption,
                    isCameraScan,
                    usedFastPath: true,
                    lotConfirmed: Boolean(cachedLot.is_explicit_choice),
                };
                const filled = this.applyMatchedQrToForm(cleanDecoded, parsedQr, $matchedOption, {
                    ...cachedLot,
                    has_manual_target: true,
                });
                if (callback) callback(filled);
                return;
            }

            if (resolveUrl) {
                const resolveParams = {
                    qrcode: cleanDecoded,
                    item_id: itemId,
                    plant: $('input[name="plant"]').val() || "karawang",
                };
                if (cachedLot && cachedLot.plating_date && cachedLot.plating_shift && cachedLot.no_lot) {
                    resolveParams.locked_plating_date = cachedLot.plating_date;
                    resolveParams.locked_plating_shift = cachedLot.plating_shift;
                    resolveParams.locked_no_lot = cachedLot.no_lot;
                }

                $.get(
                    resolveUrl,
                    resolveParams,
                    (res) => {
                        if (res.success && !res.unique) {
                            const shouldShowDuplicate = !isCameraScan || this.duplicateAlertShownFor !== cleanDecoded;
                            this.rejectQrScan(
                                cleanDecoded,
                                isCameraScan,
                                shouldShowDuplicate
                                    ? {
                                        icon: "error",
                                        title: "QR-Code Duplicate",
                                        html: this.formatDuplicateQrHtml(res.message, cleanDecoded),
                                        confirmButtonText: "Mengerti, Scan QR Lain",
                                        width: 480,
                                    }
                                    : null,
                                callback,
                                shouldShowDuplicate ? "duplicate_saved" : null,
                            );
                            return;
                        }
                        const openLots = Array.isArray(res.open_lots) ? res.open_lots : [];
                        const availableLots = Array.isArray(res.available_lots) ? res.available_lots : openLots;
                        proceedWithLotResolution(openLots, availableLots);
                    },
                ).fail((xhr) => {
                    const serverMsg = xhr?.responseJSON?.message;
                    if (serverMsg && xhr.status >= 400 && xhr.status < 500) {
                        this.rejectQrScan(
                            cleanDecoded,
                            isCameraScan,
                            {
                                icon: "error",
                                title: xhr.status === 422 ? "Validasi QR Ditolak" : "Format QR Salah",
                                text: serverMsg,
                                confirmButtonText: "Mengerti",
                            },
                            callback,
                            "format_error",
                        );
                    } else {
                        this.rejectQrScan(
                            cleanDecoded,
                            isCameraScan,
                            {
                                icon: "error",
                                title: "Koneksi Gagal",
                                text: "Gagal memeriksa status QR dan antrean lot di server. Silakan scan ulang.",
                            },
                            callback,
                        );
                    }
                });
            } else {
                proceedWithLotResolution([], []);
            }
        } catch (e) {
            console.error("Parse QR Error:", e);
            this.rejectQrScan(
                String(decodedText || "").trim(),
                isCameraScan,
                {
                    icon: "error",
                    title: "Error",
                    text: "Gagal memproses data QR: " + e.message,
                },
                callback,
            );
        }
    }

    extractQrSegments(decodedText) {
        const raw = String(decodedText || "").trim();
        if (!raw || !raw.includes("|")) {
            return { error: "Format QR tidak valid. Harus berformat: part|supplier|qty|unique_id|sap" };
        }

        const parts = raw.split("|").map((p) => p.trim());
        const count = parts.length;
        let partCode = "";
        let supplierId = "";
        let quantity = "";
        let uniqueCode = "";
        let sapCode = "";
        let isCbt = false;

        if (count === 6 && parts[5].startsWith("CBT-")) {
            partCode = parts[0];
            supplierId = parts[1];
            quantity = parts[4];
            uniqueCode = parts[3] ? `${parts[3]}|${parts[5]}` : "";
            sapCode = partCode;
            isCbt = true;
        } else if (count === 5) {
            partCode = parts[0];
            supplierId = parts[1];
            quantity = parts[2];
            uniqueCode = parts[3];
            sapCode = parts[4];
        } else {
            return {
                error: `Format QR tidak valid: harus tepat 5 segmen (Part|Supplier|Qty|UniqueID|SAP), terdeteksi ${count} segmen.`,
            };
        }

        if (!partCode || !supplierId || !uniqueCode || !sapCode) {
            return {
                error: "Format QR tidak lengkap: Segmen Part, Supplier, Unique ID (Segmen 4), dan Kode SAP wajib terisi.",
            };
        }

        if (!/^\d+$/.test(quantity) || parseInt(quantity, 10) <= 0) {
            return {
                error: `Qty QR pada segmen jumlah ("${quantity || "-"}") tidak valid. Wajib berupa angka bulat lebih dari 0.`,
            };
        }

        return {
            isCbt,
            partCode,
            supplierId,
            quantity,
            quantityNum: parseInt(quantity, 10),
            uniqueCode,
            sapCode,
        };
    }

    findMatchingItemOption(parsedQr) {
        const normalize = (str) => (str || "").replace(/[^A-Za-z0-9]/g, "").toUpperCase();
        const targetPart = normalize(parsedQr.partCode);
        const targetSap = normalize(parsedQr.sapCode);
        const $options = $("#itemSelect").find('option[value!=""]');

        if (parsedQr.isCbt) {
            let $cbtMatch = null;
            $options.each(function () {
                if ($cbtMatch) return;
                const $opt = $(this);
                const sCode = normalize($opt.attr("data-sap-code") || $opt.data("sap-code"));
                const pNum = normalize($opt.attr("data-part-number") || $opt.data("part-number"));
                const name = normalize($opt.attr("data-name") || $opt.data("name"));
                if ((targetSap && sCode === targetSap) || (targetPart && (pNum === targetPart || name === targetPart))) {
                    $cbtMatch = $opt;
                }
            });
            return $cbtMatch
                ? { option: $cbtMatch }
                : { option: null, reason: "not_found" };
        }

        // 1. Prioritas utama: exact match berdasarkan Kode SAP (Segmen 5)
        let $sapMatch = null;
        if (targetSap) {
            $options.each(function () {
                if ($sapMatch) return;
                const $opt = $(this);
                const sCode = normalize($opt.attr("data-sap-code") || $opt.data("sap-code"));
                if (sCode === targetSap) {
                    $sapMatch = $opt;
                }
            });
        }

        // 2. Validasi silang bila SAP cocok: blokir jika Part Code justru tepat milik item Plating lain
        if ($sapMatch) {
            if (targetPart) {
                const sapVal = String($sapMatch.val());
                const sapPNum = normalize($sapMatch.attr("data-part-number") || $sapMatch.data("part-number"));
                const sapName = normalize($sapMatch.attr("data-name") || $sapMatch.data("name"));

                if (targetPart !== sapPNum && targetPart !== sapName) {
                    let $conflictOpt = null;
                    $options.each(function () {
                        if ($conflictOpt) return;
                        const $opt = $(this);
                        if (String($opt.val()) === sapVal) return;
                        const otherPNum = normalize($opt.attr("data-part-number") || $opt.data("part-number"));
                        if (otherPNum && otherPNum === targetPart) {
                            $conflictOpt = $opt;
                        }
                    });

                    if ($conflictOpt) {
                        const conflictLabel = ($conflictOpt.attr("data-name") || $conflictOpt.text().trim()) +
                            ($conflictOpt.attr("data-part-number") ? ` (${$conflictOpt.attr("data-part-number")})` : "");
                        const sapLabel = ($sapMatch.attr("data-name") || $sapMatch.text().trim()) +
                            ($sapMatch.attr("data-part-number") ? ` (${$sapMatch.attr("data-part-number")})` : "");
                        return {
                            option: null,
                            reason: "conflict",
                            error: `Kode Part (${parsedQr.partCode}) milik "${conflictLabel}", sedangkan Kode SAP (${parsedQr.sapCode}) milik "${sapLabel}". Scan dibatalkan.`,
                        };
                    }
                }
            }

            return { option: $sapMatch };
        }

        // 3. Fallback jika Kode SAP berbeda dengan master data: cocokkan exact Part Number atau exact Name
        if (targetPart) {
            let $exactPart = null;
            let $exactName = null;
            $options.each(function () {
                const $opt = $(this);
                const pNum = normalize($opt.attr("data-part-number") || $opt.data("part-number"));
                const name = normalize($opt.attr("data-name") || $opt.data("name"));
                if (!$exactPart && pNum && pNum === targetPart) $exactPart = $opt;
                if (!$exactName && name && name === targetPart) $exactName = $opt;
            });
            const $picked = $exactPart || $exactName;
            if ($picked) {
                return { option: $picked };
            }
        }

        return { option: null, reason: "not_found" };
    }

    applyMatchedQrToForm(decodedText, parsedQr, $matchedOption, chosenLot) {
        try {
            const $select = $("#itemSelect");
            $select.val($matchedOption.val());

            $("#qrcodeInput").val(decodedText);
            $("#sapCodeInput").val(parsedQr.sapCode);
            $("#partCodeInput").val(parsedQr.partCode);
            $("#supplierIdInput").val(parsedQr.supplierId);
            $("#quantityInput").val(parsedQr.quantity);
            $("#uniqueCodeInput").val(parsedQr.uniqueCode);
            $("#sapCodeInputHidden").val(parsedQr.sapCode);
            $("#qrPlatingDateInput").val(chosenLot.plating_date || "");
            $("#qrPlatingShiftInput").val(chosenLot.plating_shift || "");
            $("#qrNoLotInput").val(chosenLot.no_lot || "");
            const wasScanned = $("#isScannedInput").val() === "1";
            $("#isScannedInput").val("1");
            if (!wasScanned) {
                document.dispatchEvent(new CustomEvent('plating:scanModeChanged', { detail: { isScanned: true } }));
            }

            $select.trigger("change");

            if (parsedQr.quantity) {
                $('input[name="total_qty"]').val(parsedQr.quantity).trigger("input");
            }

            return true;
        } catch (e) {
            console.error("Fill QR Error:", e);
            Swal.fire("Error", "Gagal mengisi data QR: " + e.message, "error");
            return false;
        }
    }

    resolveLotSelectionForQr(itemId, itemLabel, boxQty, openLots, availableLots, done) {
        const cached = this.selectedLotByItem[itemId] || null;
        const openByKey = {};
        openLots.forEach((l) => {
            openByKey[this.lotTupleKey(l)] = l;
        });

        if (cached) {
            const cKey = this.lotTupleKey(cached);
            const fresh = openByKey[cKey] || null;
            if (fresh) {
                done({ ...fresh, has_manual_target: true });
                return;
            }
            delete this.selectedLotByItem[itemId];
        }

        if (openLots.length === 1) {
            done({ ...openLots[0], has_manual_target: true });
            return;
        }

        this.promptLotSelectionTable(itemId, itemLabel, boxQty, availableLots, done);
    }

    promptLotSelectionTable(itemId, itemLabel, boxQty, availableLots, done) {
        this.clearScanProgress();
        let handled = false;
        const finish = (val) => {
            if (handled) return;
            handled = true;
            done(val);
        };

        const currentLots = availableLots.map((lot) => ({ ...lot }));
        const hasAnyLots = currentLots.length > 0;
        const hasOpenLots = currentLots.some((l) => l.status === "open");

        const renderStatusBadge = (status) => {
            if (status === "open") return '<span class="badge badge-success">Terbuka</span>';
            if (status === "closed") return '<span class="badge badge-dark">Ditutup</span>';
            return '<span class="badge badge-secondary">Penuh</span>';
        };

        const buildSubtitle = (lots) => {
            const openCnt = lots.filter((l) => l.status === "open").length;
            const head = `<strong>${escapeHtmlText(itemLabel)}</strong> &bull; Packing: <strong>${Number(boxQty)} pcs</strong><br>`;
            if (lots.length === 0) {
                return `${head}<span class="text-danger">Belum ada data Checksheet Manual tersedia untuk part ini (24 jam terakhir). Wajib input Checksheet Manual terlebih dahulu.</span>`;
            }
            if (openCnt > 0) {
                return `${head}<span class="text-muted">Pilih data Tanggal Produksi, Shift, dan No Lot yang tersedia (24 jam terakhir):</span>`;
            }
            return `${head}<span class="text-muted">Lot 24 jam terakhir sudah mencapai target / ditutup. Pilih lot tujuan di bawah untuk melanjutkan scan:</span>`;
        };

        const buildRowsHtml = (lots) => {
            if (lots.length === 0) {
                return `
                    <tr>
                        <td colspan="7" class="text-center text-muted py-3" style="border-bottom: none !important;">
                            Tidak ada data Tanggal Produksi Plating, Shift, dan No Lot yang tersedia.
                        </td>
                    </tr>`;
            }

            return lots.map((lot, idx) => {
                const target = Number(lot.target_qty || 0);
                const verified = Number(lot.verified_qty || 0);
                const diff = target - verified;
                const diffLabel = diff >= 0 ? `Sisa ${diff} pcs` : `Lebih +${Math.abs(diff)} pcs`;
                const qcName = lot.operator_name || lot.operator_initials || "-";
                const qcMeta = `${lot.qc_date || "-"} • Shf ${lot.qc_shift || "-"} (${lot.created_at_time || "-"})`;
                const closeBtnHtml = (lot.status === "open" && this.config.closeQrQueueUrl)
                    ? `<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 ml-1 btn-popup-close-queue" data-idx="${idx}" title="Tutup antrean lot ini">Tutup</button>`
                    : "";
                return `
                    <tr data-lot-row="${escapeHtmlText(this.lotTupleKey(lot))}">
                        <td class="text-center" style="border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; padding: 5px 6px; vertical-align: middle;">${escapeHtmlText(lot.display_plating_date)}</td>
                        <td class="text-center" style="border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; padding: 5px 6px; vertical-align: middle;">Shift ${escapeHtmlText(lot.plating_shift)}</td>
                        <td class="text-center font-weight-bold text-dark" style="border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; padding: 5px 6px; vertical-align: middle;">${escapeHtmlText(lot.no_lot)}</td>
                        <td class="text-left" style="border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; padding: 5px 6px; vertical-align: middle; max-width: 170px; word-break: break-word;">
                            <div class="font-weight-bold text-dark" style="line-height: 1.2;">${escapeHtmlText(qcName)}</div>
                            <div class="text-muted" style="font-size: 0.68rem;">${escapeHtmlText(qcMeta)}</div>
                        </td>
                        <td class="text-center" style="border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; padding: 5px 6px; vertical-align: middle;">
                            <strong>${verified}/${target}</strong> pcs
                            <div class="text-muted" style="font-size: 0.68rem;">${diffLabel}</div>
                        </td>
                        <td class="text-center" style="border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; padding: 5px 6px; vertical-align: middle;">${renderStatusBadge(lot.status)}</td>
                        <td class="text-center" style="border-bottom: 1px solid #f1f5f9; padding: 5px 6px; vertical-align: middle;">
                            <div class="d-inline-flex align-items-center justify-content-center">
                                <button type="button" class="btn btn-primary btn-sm py-0 px-2 btn-select-qr-lot" data-idx="${idx}">Pilih</button>${closeBtnHtml}
                            </div>
                        </td>
                    </tr>`;
            }).join("");
        };

        const tableHtml = `
            <div style="width: 100%; overflow-x: hidden;">
                <div id="swalLotSubtitle" class="text-left small mb-2">${buildSubtitle(currentLots)}</div>
                <div style="width: 100%; max-height: 290px; overflow-y: auto; overflow-x: hidden; border: 1px solid #e2e8f0; border-radius: 6px;">
                    <table class="table table-hover mb-0" style="width: 100%; border-collapse: separate; border-spacing: 0; font-size: 0.76rem; color: #334155;">
                        <thead>
                            <tr>
                                <th class="text-center" style="background-color: #f8fafc !important; color: #475569 !important; font-size: 0.66rem; font-weight: 700; text-transform: uppercase; padding: 6px 6px; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 2;">Tgl Produksi</th>
                                <th class="text-center" style="background-color: #f8fafc !important; color: #475569 !important; font-size: 0.66rem; font-weight: 700; text-transform: uppercase; padding: 6px 6px; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 2;">Shift</th>
                                <th class="text-center" style="background-color: #f8fafc !important; color: #475569 !important; font-size: 0.66rem; font-weight: 700; text-transform: uppercase; padding: 6px 6px; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 2;">No Lot</th>
                                <th class="text-left" style="background-color: #f8fafc !important; color: #475569 !important; font-size: 0.66rem; font-weight: 700; text-transform: uppercase; padding: 6px 6px; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 2;">Input QC</th>
                                <th class="text-center" style="background-color: #f8fafc !important; color: #475569 !important; font-size: 0.66rem; font-weight: 700; text-transform: uppercase; padding: 6px 6px; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 2;">Scan / Target</th>
                                <th class="text-center" style="background-color: #f8fafc !important; color: #475569 !important; font-size: 0.66rem; font-weight: 700; text-transform: uppercase; padding: 6px 6px; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 2;">Status</th>
                                <th class="text-center" style="background-color: #f8fafc !important; color: #475569 !important; font-size: 0.66rem; font-weight: 700; text-transform: uppercase; padding: 6px 6px; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 2;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="swalLotTableBody">${buildRowsHtml(currentLots)}</tbody>
                    </table>
                </div>
            </div>`;

        this.showQrSwal({
            icon: !hasAnyLots ? "warning" : (hasOpenLots ? "question" : "info"),
            title: hasAnyLots ? "Pilih No Lot Verifikasi QR" : "Lot Checksheet Manual Tidak Tersedia",
            html: tableHtml,
            showConfirmButton: !hasAnyLots,
            confirmButtonText: "Mengerti",
            showCancelButton: hasAnyLots,
            cancelButtonText: "Batal",
            width: 780,
            didOpen: () => {
                $(document).off("focusin.bs.modal");
                $(".swal2-html-container").css({ "overflow-x": "hidden", paddingLeft: "4px", paddingRight: "4px" });

                const $tbody = $("#swalLotTableBody");

                $tbody.on("click", ".btn-select-qr-lot", (e) => {
                    const idx = parseInt($(e.currentTarget).attr("data-idx"), 10);
                    const picked = currentLots[idx];
                    if (!picked) return;
                    handled = true;
                    this.confirmSelectedLotFromTable(itemId, itemLabel, boxQty, picked, currentLots, done);
                });

                $tbody.on("click", ".btn-popup-close-queue", (e) => {
                    const idx = parseInt($(e.currentTarget).attr("data-idx"), 10);
                    const targetLot = currentLots[idx];
                    if (!targetLot || !this.config.closeQrQueueUrl) return;
                    const $btn = $(e.currentTarget);
                    $btn.prop("disabled", true).text("...");

                    $.post(this.config.closeQrQueueUrl, {
                        _token: this.config.csrfToken,
                        item_id: itemId,
                        plating_date: targetLot.plating_date,
                        plating_shift: targetLot.plating_shift,
                        no_lot: targetLot.no_lot,
                    })
                    .done(() => {
                        targetLot.status = "closed";
                        targetLot.is_closed = true;
                        $("#swalLotSubtitle").html(buildSubtitle(currentLots));
                        $tbody.html(buildRowsHtml(currentLots));
                    })
                    .fail(() => {
                        $btn.prop("disabled", false).text("Tutup");
                    });
                });
            },
        }).then(() => {
            finish(null);
        });
    }

    confirmSelectedLotFromTable(itemId, itemLabel, boxQty, picked, currentLots, done) {
        const statusText = picked.status === "open"
            ? "Terbuka"
            : (picked.status === "closed" ? "Ditutup" : "Penuh");
        const statusBadgeCls = picked.status === "open"
            ? "success"
            : (picked.status === "closed" ? "dark" : "secondary");
        const qcName = picked.operator_name || picked.operator_initials || "-";

        const rows = [
            ["Part / Packing", `<strong>${escapeHtmlText(itemLabel)}</strong> &bull; <strong>${Number(boxQty)} pcs</strong>`],
            ["Lot Dipilih", `<strong class="text-dark">Lot ${escapeHtmlText(picked.no_lot)}</strong> (${escapeHtmlText(picked.display_plating_date)} &bull; Shift ${escapeHtmlText(picked.plating_shift)})`],
            ["Input QC", `<strong>${escapeHtmlText(qcName)}</strong> (${escapeHtmlText(picked.qc_date || "-")} &bull; Shf ${escapeHtmlText(picked.qc_shift || "-")} &bull; ${escapeHtmlText(picked.created_at_time || "-")})`],
            ["Scan / Target", `<strong>${Number(picked.verified_qty || 0)}/${Number(picked.target_qty || 0)} pcs</strong> <span class="badge badge-${statusBadgeCls} ml-1">${statusText}</span>`],
        ];

        const thStyle = "width: 30%; background-color: #f8fafc; color: #475569; font-weight: 600; padding: 6px 10px; border-bottom: 1px solid #f1f5f9; border-right: 1px solid #f1f5f9; vertical-align: middle;";
        const tdStyle = "color: #334155; padding: 6px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: middle;";
        const rowsHtml = rows.map((r, i) => {
            const isLast = i === rows.length - 1;
            const bStyle = isLast ? " border-bottom: none;" : "";
            return `<tr><th style="${thStyle}${bStyle}">${r[0]}</th><td style="${tdStyle}${bStyle}">${r[1]}</td></tr>`;
        }).join("");

        const html = `
            <div style="width: 100%; overflow-x: hidden;">
                <div style="width: 100%; overflow-x: hidden; border: 1px solid #e2e8f0; border-radius: 6px;">
                    <table class="table table-sm mb-0 text-left" style="width: 100%; border-collapse: separate; border-spacing: 0; font-size: 0.78rem;">
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
                <div class="small text-muted mt-2">Pastikan label fisik pada box sesuai dengan identitas <strong>Lot ${escapeHtmlText(picked.no_lot)}</strong> sebelum mengunci pilihan lot untuk scan beruntun.</div>
            </div>`;

        this.showQrSwal({
            icon: picked.status === "open" ? "question" : "warning",
            title: "Konfirmasi Pilihan No Lot",
            html,
            showCancelButton: true,
            confirmButtonText: `Ya, Gunakan Lot ${escapeHtmlText(picked.no_lot)}`,
            cancelButtonText: "Kembali ke Tabel",
            confirmButtonColor: "#4e73df",
            width: 560,
            didOpen: () => {
                $(document).off("focusin.bs.modal");
                $(".swal2-html-container").css({ "overflow-x": "hidden", paddingLeft: "4px", paddingRight: "4px" });
            },
        }).then((result) => {
            if (result.isConfirmed) {
                done({ ...picked, has_manual_target: true, is_explicit_choice: true });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                this.promptLotSelectionTable(itemId, itemLabel, boxQty, currentLots, done);
            } else {
                done(null);
            }
        });
    }

    initItemSelection() {
        $("#itemSelect").change(() => {
            if ($("#isScannedInput").val() === "1") {
                if (this.defectPicker) this.defectPicker.clear();
                return;
            }
            const selected = $("#itemSelect option:selected");
            if (!$("#itemSelect").val()) {
                if (this.defectPicker) this.defectPicker.clear();
            } else {
                let defectList = selected.data("defects") || selected.attr("data-defects");
                this.updateDefectDropdown(defectList);
            }
            this.updatePdfViews(selected);
        });
    }

    initSapSelection() {
        let sapLookupTimer = null;
        $("#sapCodeInput").on("input", (e) => {
            clearTimeout(sapLookupTimer);
            const sapCode = $(e.target).val().trim();
            if (sapCode.includes("|") || sapCode.length > 24) {
                // Ignore raw QR scans, they will be processed by initHardwareScanner
                return;
            }
            if (sapCode.length >= 1) {
                sapLookupTimer = setTimeout(() => {
                    const currentVal = ($("#sapCodeInput").val() || "").trim();
                    if (!currentVal || currentVal.includes("|") || currentVal.length > 24) {
                        return;
                    }
                    const normalize = (str) =>
                        (str || "").replace(/[^A-Za-z0-9]/g, "").toUpperCase();
                    const targetSap = normalize(currentVal);

                    const matchedOption = $("#itemSelect option").filter(
                        function () {
                            const sCode = normalize(
                                $(this).attr("data-sap-code") ||
                                $(this).data("sap-code"),
                            );
                            return sCode === targetSap;
                        },
                    );

                    if (matchedOption.length > 0) {
                        $("#itemSelect").val(matchedOption.val()).trigger("change");
                        $("#itemSelect")[0].dispatchEvent(
                            new Event("change", { bubbles: true }),
                        );
                        $("#sapCodeInput")
                            .removeClass("is-invalid")
                            .addClass("is-valid");
                    } else {
                        $("#sapCodeInput")
                            .removeClass("is-valid")
                            .addClass("is-invalid");
                    }
                }, 120);
            } else {
                $("#sapCodeInput").removeClass("is-valid is-invalid");
            }
        });
    }

    initPdfEvents() {
        $("#prevStandardPage").click(() => {
            if (this.pdf.standardPage > 1) {
                this.pdf.standardPage--;
                this.renderPdfToCanvas(
                    this.pdf.standardDoc,
                    "standardPdfCanvas",
                    "standardPdfPlaceholder",
                    "standardPdfLoading",
                    this.pdf.standardPage,
                );
            }
        });

        $("#nextStandardPage").click(() => {
            if (
                this.pdf.standardDoc &&
                this.pdf.standardPage < this.pdf.standardDoc.numPages
            ) {
                this.pdf.standardPage++;
                this.renderPdfToCanvas(
                    this.pdf.standardDoc,
                    "standardPdfCanvas",
                    "standardPdfPlaceholder",
                    "standardPdfLoading",
                    this.pdf.standardPage,
                );
            }
        });

        $("#prevStandardFile").click(() => {
            if (this.pdf.standardFileIdx > 0) {
                this.pdf.standardFileIdx--;
                this.pdf.standardPage = 1;
                const url = this.config.pdfRoute
                    .replace("ID_PLACEHOLDER", $("#itemSelect").val())
                    .replace("INDEX_PLACEHOLDER", this.pdf.standardFileIdx);
                this.loadPdf(url, "standard");
                $("#standardFileInfo").text(
                    this.pdf.standardFileIdx +
                    1 +
                    "/" +
                    this.pdf.standardFiles.length,
                );
                $("#downloadStandardBtn").attr("href", url);
            }
        });

        $("#nextStandardFile").click(() => {
            if (this.pdf.standardFileIdx < this.pdf.standardFiles.length - 1) {
                this.pdf.standardFileIdx++;
                this.pdf.standardPage = 1;
                const url = this.config.pdfRoute
                    .replace("ID_PLACEHOLDER", $("#itemSelect").val())
                    .replace("INDEX_PLACEHOLDER", this.pdf.standardFileIdx);
                this.loadPdf(url, "standard");
                $("#standardFileInfo").text(
                    this.pdf.standardFileIdx +
                    1 +
                    "/" +
                    this.pdf.standardFiles.length,
                );
                $("#downloadStandardBtn").attr("href", url);
            }
        });

        $("#prevSimilarPage").click(() => {
            if (this.pdf.similarPage > 1) {
                this.pdf.similarPage--;
                this.renderPdfToCanvas(
                    this.pdf.similarDoc,
                    "similarPdfCanvas",
                    "similarPdfPlaceholder",
                    "similarPdfLoading",
                    this.pdf.similarPage,
                );
            }
        });

        $("#nextSimilarPage").click(() => {
            if (
                this.pdf.similarDoc &&
                this.pdf.similarPage < this.pdf.similarDoc.numPages
            ) {
                this.pdf.similarPage++;
                this.renderPdfToCanvas(
                    this.pdf.similarDoc,
                    "similarPdfCanvas",
                    "similarPdfPlaceholder",
                    "similarPdfLoading",
                    this.pdf.similarPage,
                );
            }
        });

        $(".view-pdf-btn").click((e) => {
            this.pdf.currentModalType =
                $(e.currentTarget).attr("id") === "fullStandardBtn"
                    ? "standard"
                    : "similar";
            this.pdf.modalDoc =
                this.pdf.currentModalType === "standard"
                    ? this.pdf.standardDoc
                    : this.pdf.similarDoc;
            this.pdf.modalPage =
                this.pdf.currentModalType === "standard"
                    ? this.pdf.standardPage
                    : this.pdf.similarPage;
            this.pdf.modalScale = 1.5;

            $("#pdfModal").modal("show");

            if (this.pdf.currentModalType === "standard") {
                if (this.pdf.standardFiles.length > 1) {
                    $("#prevPdf, #nextPdf").show();
                    $("#pdfInfo").text(
                        "File " +
                        (this.pdf.standardFileIdx + 1) +
                        " of " +
                        this.pdf.standardFiles.length,
                    );
                } else {
                    $("#prevPdf, #nextPdf").hide();
                    $("#pdfInfo").text("Standard PDF");
                }
            } else {
                $("#prevPdf, #nextPdf").hide();
                $("#pdfInfo").text("Similar Part PDF");
            }

            setTimeout(() => this.renderModalPage(this.pdf.modalPage), 200);
        });

        $("#prevPage").click(() => {
            if (this.pdf.modalPage > 1) {
                this.pdf.modalPage--;
                this.renderModalPage(this.pdf.modalPage);
            }
        });
        $("#nextPage").click(() => {
            if (
                this.pdf.modalDoc &&
                this.pdf.modalPage < this.pdf.modalDoc.numPages
            ) {
                this.pdf.modalPage++;
                this.renderModalPage(this.pdf.modalPage);
            }
        });
        $("#pdfZoomIn").click(() => {
            this.pdf.modalScale += 0.25;
            this.renderModalPage(this.pdf.modalPage);
        });
        $("#pdfZoomOut").click(() => {
            if (this.pdf.modalScale > 0.5) {
                this.pdf.modalScale -= 0.25;
                this.renderModalPage(this.pdf.modalPage);
            }
        });
        $("#pdfZoomReset").click(() => {
            this.pdf.modalScale = 1.5;
            this.renderModalPage(this.pdf.modalPage);
        });

        $("#prevPdf").click(() => {
            if (
                this.pdf.currentModalType === "standard" &&
                this.pdf.standardFileIdx > 0
            ) {
                $("#prevStandardFile").click();
                setTimeout(() => {
                    this.pdf.modalDoc = this.pdf.standardDoc;
                    this.pdf.modalPage = 1;
                    $("#pdfInfo").text(
                        "File " +
                        (this.pdf.standardFileIdx + 1) +
                        " of " +
                        this.pdf.standardFiles.length,
                    );
                    this.renderModalPage(1);
                }, 500);
            }
        });
        $("#nextPdf").click(() => {
            if (
                this.pdf.currentModalType === "standard" &&
                this.pdf.standardFileIdx < this.pdf.standardFiles.length - 1
            ) {
                $("#nextStandardFile").click();
                setTimeout(() => {
                    this.pdf.modalDoc = this.pdf.standardDoc;
                    this.pdf.modalPage = 1;
                    $("#pdfInfo").text(
                        "File " +
                        (this.pdf.standardFileIdx + 1) +
                        " of " +
                        this.pdf.standardFiles.length,
                    );
                    this.renderModalPage(1);
                }, 500);
            }
        });
    }

    updatePdfViews(selected) {
        let files = selected.data("files");
        this.pdf.standardFiles = [];
        try {
            this.pdf.standardFiles =
                typeof files === "string" ? JSON.parse(files) : files || [];
        } catch (e) { }

        const standardUrl = selected.data("standard");
        const similarUrl = selected.data("similar");

        if (standardUrl && this.pdf.standardFiles.length > 0) {
            this.pdf.standardFileIdx = 0;
            this.pdf.standardPage = 1;
            this.loadPdf(standardUrl, "standard");
            $(".standard-nav-controls").show();
            if (this.pdf.standardFiles.length > 1) {
                $(".standard-nav-controls .file-nav").show();
                $("#standardFileInfo").text(
                    "1/" + this.pdf.standardFiles.length,
                );
            } else {
                $(".standard-nav-controls .file-nav").hide();
            }
            $("#downloadStandardBtn").attr("href", standardUrl).show();
        } else {
            $("#standardPdfCanvas").addClass("d-none").hide();
            $("#standardPdfPlaceholder")
                .removeClass("d-none")
                .addClass("d-flex")
                .show()
                .find("p")
                .text("Standard PDF not available");
            $(".standard-nav-controls").hide();
            $("#fullStandardBtn").hide();
            $("#downloadStandardBtn").hide();
        }

        if (similarUrl) {
            this.pdf.similarPage = 1;
            this.loadPdf(similarUrl, "similar");
            $(".similar-nav-controls").show();
            $("#similarStatusText").text("");
            $("#downloadSimilarBtn").attr("href", similarUrl).show();
        } else {
            $("#similarPdfCanvas").addClass("d-none").hide();
            $("#similarPdfPlaceholder")
                .removeClass("d-none")
                .addClass("d-flex")
                .show()
                .find("p")
                .text("Similar Part not available");
            $(".similar-nav-controls").hide();
            $("#fullSimilarBtn").hide();
            $("#downloadSimilarBtn").hide();
        }
    }

    loadPdf(url, type) {
        const placeholderId =
            type === "standard"
                ? "standardPdfPlaceholder"
                : "similarPdfPlaceholder";
        const loadingId =
            type === "standard" ? "standardPdfLoading" : "similarPdfLoading";
        const canvasId =
            type === "standard" ? "standardPdfCanvas" : "similarPdfCanvas";

        if (this.pdfCache[url]) {
            if (type === "standard") this.pdf.standardDoc = this.pdfCache[url];
            else this.pdf.similarDoc = this.pdfCache[url];
            this.renderPdfToCanvas(
                this.pdfCache[url],
                canvasId,
                placeholderId,
                loadingId,
                1,
            );
        } else {
            const $placeholder = $("#" + placeholderId);
            const $loading = $("#" + loadingId);
            const $canvas = $("#" + canvasId);

            $placeholder.removeClass("d-flex").addClass("d-none");
            $canvas.addClass("d-none").hide();
            $loading.removeClass("d-none").addClass("d-flex");

            pdfjsLib
                .getDocument(url)
                .promise.then((pdf) => {
                    this.pdfCache[url] = pdf;
                    if (type === "standard") this.pdf.standardDoc = pdf;
                    else this.pdf.similarDoc = pdf;
                    this.renderPdfToCanvas(
                        pdf,
                        canvasId,
                        placeholderId,
                        loadingId,
                        1,
                    );
                })
                .catch((err) => {
                    $loading.removeClass("d-flex").addClass("d-none");
                    $placeholder
                        .removeClass("d-none")
                        .addClass("d-flex")
                        .show()
                        .find("p")
                        .text("Failed to load PDF");
                });
        }
    }

    renderPdfToCanvas(pdf, canvasId, placeholderId, loadingId, pageNum) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !pdf) return;
        const ctx = canvas.getContext("2d");
        const $placeholder = $("#" + placeholderId);
        const $loading = $("#" + loadingId);
        const $canvas = $(canvas);

        $placeholder.removeClass("d-flex").addClass("d-none");
        $canvas.addClass("d-none").hide();
        $loading.removeClass("d-none").addClass("d-flex");

        pdf.getPage(pageNum).then((page) => {
            const containerWidth = $canvas.parent().width() || 500;
            const viewport = page.getViewport({ scale: 1.0 });
            const scale = (containerWidth - 40) / viewport.width;
            const scaledViewport = page.getViewport({ scale: scale });

            canvas.height = scaledViewport.height;
            canvas.width = scaledViewport.width;
            $canvas.css("width", "100%");

            page.render({
                canvasContext: ctx,
                viewport: scaledViewport,
            }).promise.then(() => {
                $loading.removeClass("d-flex").addClass("d-none");
                $canvas.removeClass("d-none").show();
                if (canvasId === "standardPdfCanvas") {
                    $("#standardPageInfo").text(
                        "P " + pageNum + "/" + pdf.numPages,
                    );
                    $("#fullStandardBtn").show();
                } else if (canvasId === "similarPdfCanvas") {
                    $("#similarPageInfo").text(
                        "P " + pageNum + "/" + pdf.numPages,
                    );
                    $("#fullSimilarBtn").show();
                }
            });
        });
    }

    renderModalPage(num) {
        const canvas = document.getElementById("modalPdfCanvas");
        if (!canvas || !this.pdf.modalDoc) return;
        const ctx = canvas.getContext("2d");
        this.pdf.modalDoc.getPage(num).then((page) => {
            const viewport = page.getViewport({ scale: this.pdf.modalScale });
            canvas.height = viewport.height;
            canvas.width = viewport.width;
            page.render({
                canvasContext: ctx,
                viewport: viewport,
            }).promise.then(() => {
                $("#pageInfo").text(
                    "Page " + num + " of " + this.pdf.modalDoc.numPages,
                );
            });
        });
    }

    updateDefectDropdown(defects) {
        if (!this.defectPicker) return;
        this.defectPicker.setDefects(defects);
    }

    renderDefectButtons() {
        if (this.defectPicker) this.defectPicker.render();
    }

    resetAllDefects() {
        if (this.defectPicker) this.defectPicker.reset();
    }

    initDefectManagement() {
        this.defectPicker = new window.DefectPicker({
            defaults: ["BARET", "SILVER", "FLOW", "FLASH", "KOTOR", "DENYUT"],
            emptyText: "Select Item Part to load defect list",
            noDefectsText: "No defects configured for this item.",
            noMatchText: "No matching defects found.",
            decreaseTitle: "Decrease by 1",
            onChange: () => this.calculateTotalNG(),
        });
        this.defectItems = this.defectPicker.items;
    }

    calculateTotalNG() {
        const total = this.defectPicker ? this.defectPicker.getTotalNg() : 0;
        $("#totalNG").val(total).trigger("input");
    }

    initJudgmentLogic() {
        $("#totalQty, #totalNG, #qtyFromBalanceInput").on("input", () => this.updateJudgment());

        $("#judgmentSelect").change((e) => {
            const val = $(e.target).val();
            const badge = $("#judgmentBadge");

            if (val === "OK") {
                badge
                    .text("OK")
                    .removeClass("d-none text-danger border-danger")
                    .addClass("text-success border-success")
                    .css("background", "#f0fdf4");
            } else if (val === "NG") {
                badge
                    .text("NG")
                    .removeClass("d-none text-success border-success")
                    .addClass("text-danger border-danger")
                    .css("background", "#fef2f2");
                $("#nextProsesContainer").show();
            } else {
                badge.addClass("d-none").text("-");
                $("#nextProsesContainer").hide();
            }

            if (
                val !== "NG" &&
                parseInt($('input[name="total_ng"]').val()) === 0
            ) {
                $("#nextProsesContainer").hide();
            }
        });
    }

    getSampleSize(lotSize) {
        if (lotSize >= 500001) return 1250;
        if (lotSize >= 150001) return 800;
        if (lotSize >= 35001) return 500;
        if (lotSize >= 10001) return 315;
        if (lotSize >= 3201) return 200;
        if (lotSize >= 1201) return 125;
        if (lotSize >= 501) return 80;
        if (lotSize >= 281) return 50;
        if (lotSize >= 151) return 32;
        if (lotSize >= 20) return 20;
        return lotSize;
    }

    getAqlLimits(sampleSize) {
        if (sampleSize >= 1250) return { acc: 14, rej: 15 };
        if (sampleSize >= 800) return { acc: 10, rej: 11 };
        if (sampleSize >= 500) return { acc: 7, rej: 8 };
        if (sampleSize >= 315) return { acc: 5, rej: 6 };
        if (sampleSize >= 200) return { acc: 3, rej: 4 };
        if (sampleSize >= 125) return { acc: 2, rej: 3 };
        if (sampleSize >= 80) return { acc: 1, rej: 2 };
        if (sampleSize >= 50) return { acc: 1, rej: 2 };
        if (sampleSize >= 32) return { acc: 0, rej: 1 };
        if (sampleSize >= 20) return { acc: 0, rej: 1 };
        return { acc: 0, rej: 1 };
    }

    normalizePartNumber(pn) {
        if (!pn) return "";
        return pn
            .toString()
            .replace(/[\u2012\u2013\u2014\u2212]/g, "-")
            .replace(/\s+/g, "")
            .toUpperCase();
    }

    updateJudgment() {
        const totalQty = parseInt($("#totalQty").val()) || 0;
        const ng = parseInt($("#totalNG").val()) || 0;
        const isPlatingChecked = $("#checkOK").is(":checked");

        // Catatan: Perencanaan menyarankan AQL 0.65.
        // Jika pemeriksaan 100% digunakan, sampleSize = totalQty.
        // Jika AQL 0.65 digunakan, sampleSize dicari.
        // Kode asli menggunakan pemeriksaan 100% (totalQty - ng).

        const sampleSize = this.getSampleSize(totalQty);
        const limits = this.getAqlLimits(sampleSize);

        // Perbarui Info UI jika diperlukan (menambahkan placeholder jika tidak ada)
        if (!$("#aql_info").length) {
            $(".bg-primary.text-white tr:first").after(
                '<tr id="aql_info" class="bg-light text-dark small"><td colspan="12">AQL Standard: 0.65 | Sample: <span id="sample_val">-</span> | Acc: <span id="acc_val">-</span> | Rej: <span id="rej_val">-</span></td></tr>',
            );
        }
        $("#sample_val").text(sampleSize);
        $("#acc_val").text(limits.acc);
        $("#rej_val").text(limits.rej);
        $("#aql_info").toggle(totalQty > 0);

        const isScanned = $("#isScannedInput").val() === "1";
        const balanceIn = isScanned ? 0 : (parseInt($("#qtyFromBalanceInput").val()) || 0);
        const ok = Math.max(0, totalQty + balanceIn - ng);
        $('input[name="total_ok"]').val(ok);

        // Toggle whole column visibility
        $(".judgment-column").toggle(isScanned);

        // Judgment hidden always as per request
        $("#judgmentSelect").addClass("d-none");
        $("#judgmentBadge").toggleClass("d-none", !isScanned);

        if (totalQty > 0) {
            const result = ng > 0 ? "NG" : "OK";
            $("#judgmentSelect").val(result).trigger("change");

            // Update Badge Style (for Scan mode)
            $("#judgmentBadge").text(result).removeClass('badge-success badge-danger text-white text-dark text-success text-danger');
            if (result === "NG") {
                $("#judgmentBadge").addClass("text-danger").css({
                    "background-color": "#fff",
                    "border-color": "#dc3545"
                });
            } else {
                $("#judgmentBadge").addClass("text-success").css({
                    "background-color": "#fff",
                    "border-color": "#28a745"
                });
            }
        } else {
            $("#judgmentSelect").val("");
            $("#judgmentBadge").removeClass("text-white text-dark text-success text-danger").text("-").css({
                "background-color": "#f8f9fc",
                "color": "#5a5c69",
                "border-color": "#dddfeb"
            });
        }

        // Next Proses visibility/validation logic
        if ($("#judgmentSelect").val() === "NG" || ng > 0) {
            $("#nextProsesContainer").show();
        } else {
            $("#nextProsesContainer").hide();
        }
    }

    releaseScanLock(suppressCameraQr = false) {
        this.isProcessingScan = false;
        this.clearScanProgress();
        if (suppressCameraQr && $("#qrScannerModal").is(":visible") && this.lastScannedText) {
            this.duplicateAlertShownFor = this.lastScannedText;
        }
        $("#sapCodeInput").prop("disabled", false).css("background", "");
    }

    initFormSubmit() {
        const _this = this;
        $(document).on("submit", "#checksheetForm", (e) => {
            const $form = $(e.target);
            e.preventDefault();

            console.log("Submitting Plating Form...");
            const judgment = $("#judgmentSelect").val();
            const nextProses = $("#nextProses").val();
            const itemId = $("#itemSelect").val();
            const line = $('select[name="line"]').val();
            const totalQty = $('input[name="total_qty"]').val();
            const operatorInitials = $('input[name="operator_initials"]').val();

            // 1. Validasi: Item harus dipilih
            if (!itemId) {
                _this.releaseScanLock();
                Swal.fire({
                    icon: "warning",
                    title: "Item Belum Dipilih",

                });
                $("#itemSelect").addClass("is-invalid").focus();
                setTimeout(() => $("#itemSelect").removeClass("is-invalid"), 3000);
                return false;
            }

            // 1b. Validasi: Lot ID (Injection) & Plating wajib diisi kecuali benar-benar mode Scan QR (qrcode terisi)
            const hasQrCode = ($("#qrcodeInput").val() || "").trim() !== "";
            const isScanned = $("#isScannedInput").val() === "1" && hasQrCode;
            if (!isScanned) {
                if ($("#isScannedInput").val() === "1") {
                    this.setScanMode(false);
                }
                const injDate = $("#injectionDateInput").val();
                const injShift = $("#injectionShiftInput").val();
                const injInitials = $("#injectionInitialsInput").val();

                if (!injDate || !injShift || !injInitials) {
                    _this.releaseScanLock();
                    Swal.fire({
                        icon: "warning",
                        title: "Lot ID Belum Lengkap",
                        text: "Silahkan isi Tanggal, Shift, dan Inisial Lot ID terlebih dahulu.",
                        confirmButtonText: "Perbaiki Input",
                        confirmButtonColor: "#e74a3b"
                    });
                    if (!injDate) $("#injectionDateInput").addClass("is-invalid").focus();
                    else if (!injShift) $("#injectionShiftInput").addClass("is-invalid").focus();
                    else if (!injInitials) $("#injectionInitialsInput").addClass("is-invalid").focus();
                    setTimeout(() => {
                        $("#injectionDateInput, #injectionShiftInput, #injectionInitialsInput").removeClass("is-invalid");
                    }, 3000);
                    return false;
                }

                // 1c. Validasi: Plating (Tgl / Shift / No Lot) jika tidak dalam mode scan
                const platingDate = $("#platingDateInput").val();
                const platingShift = $("#platingShiftInput").val();
                const noLot = ($("#noLotInput").val() || "").trim();

                if (!platingDate || !platingShift || !noLot) {
                    _this.releaseScanLock();
                    Swal.fire({
                        icon: "warning",
                        title: (!platingDate || !platingShift) ? "Data Plating Belum Lengkap" : "No Lot Wajib Diisi",
                        text: (!platingDate || !platingShift)
                            ? "Silahkan lengkapi Tanggal dan Shift Plating terlebih dahulu."
                            : "Silahkan isi No Lot Plating terlebih dahulu.",
                        confirmButtonText: "Perbaiki Input",
                        confirmButtonColor: "#e74a3b"
                    });
                    if (!platingDate) $("#platingDateInput").addClass("is-invalid").focus();
                    else if (!platingShift) $("#platingShiftInput").addClass("is-invalid").focus();
                    else if (!noLot) $("#noLotInput").addClass("is-invalid").focus();
                    setTimeout(() => {
                        $("#platingDateInput, #platingShiftInput, #noLotInput").removeClass("is-invalid");
                    }, 3000);
                    return false;
                }

                if (!/^\d+$/.test(noLot)) {
                    _this.releaseScanLock();
                    Swal.fire({
                        icon: "warning",
                        title: "No Lot Harus Angka",
                        text: "No Lot wajib diisi dengan angka, bukan huruf.",
                        confirmButtonText: "Perbaiki Input",
                        confirmButtonColor: "#e74a3b"
                    });
                    $("#noLotInput").addClass("is-invalid").focus();
                    setTimeout(() => $("#noLotInput").removeClass("is-invalid"), 3000);
                    return false;
                }
            }

            // 2. Validasi: Meja harus dipilih
            if (!line) {
                _this.releaseScanLock(true);
                Swal.fire({
                    icon: "warning",
                    title: "Meja Belum Dipilih",
                });
                $('select[name="line"]').addClass("is-invalid").focus();
                setTimeout(() => $('select[name="line"]').removeClass("is-invalid"), 3000);
                return false;
            }

            // 3. Validasi: Total Qty
            if (!totalQty || totalQty <= 0) {
                _this.releaseScanLock(true);
                Swal.fire({
                    icon: "warning",
                    title: "Total Qty Belum Diisi",
                });
                $('input[name="total_qty"]').addClass("is-invalid").focus();
                setTimeout(() => $('input[name="total_qty"]').removeClass("is-invalid"), 3000);
                return false;
            }

            // 4. Validasi: Inisial QC
            if (!operatorInitials) {
                _this.releaseScanLock(true);
                Swal.fire({
                    icon: "warning",
                    title: "Inisial QC Wajib Diisi",
                });
                $('input[name="operator_initials"]').addClass("is-invalid").focus();
                setTimeout(() => $('input[name="operator_initials"]').removeClass("is-invalid"), 3000);
                return false;
            }

            // 4. Validasi: Pilihan Defect (NG)
            const ngCount = parseInt($('input[name="total_ng"]').val()) || 0;
            if (_this.defectPicker && !_this.defectPicker.validateBeforeSubmit(judgment, ngCount)) {
                _this.releaseScanLock(true);
                return false;
            }

            // 5. Validasi: NG harus pilih Next Proses
            if (judgment === "NG" && !nextProses) {
                _this.releaseScanLock(true);
                Swal.fire({
                    icon: "warning",
                    title: "Next Proses Wajib Dipilih",
                });
                $("#nextProses").addClass("is-invalid").focus();
                setTimeout(() => $("#nextProses").removeClass("is-invalid"), 3000);
                return false;
            }

            if (_this.timer.running) {
                clearInterval(_this.timer.interval);
                _this.timer.running = false;
            }

            const saveBtn = $("#saveBtn");
            const originalHtml = saveBtn.html();
            saveBtn
                .prop("disabled", true)
                .html('<i class="fas fa-spinner fa-spin"></i> Saving...');

            const formData = new FormData(e.target);
            const activeScanCtx = isScanned ? _this.currentScanContext : null;
            if (isScanned) {
                formData.set("qr_fast_path", activeScanCtx && activeScanCtx.usedFastPath ? "1" : "0");
                formData.set("qr_lot_confirmed", activeScanCtx && activeScanCtx.lotConfirmed ? "1" : "0");
            }

            $.ajax({
                url: $(e.target).attr("action"),
                method: "POST",
                data: formData,
                processData: false,
                contentType: false,
                success: (res) => {
                    saveBtn.prop("disabled", false).html(originalHtml);
                    if (res.success) {
                        const isModalOpen = $("#qrScannerModal").is(":visible");
                        const savedQR = ($("#qrcodeInput").val() || "").trim();
                        const savedItemId = String($("#itemSelect").val() || "");
                        const lp = res.lot_progress || null;
                        const wasExplicitLot = Boolean(activeScanCtx?.lotConfirmed);

                        if (savedQR && savedItemId && lp) {
                            if (lp.has_manual_target && lp.verified_qty >= lp.target_qty && !wasExplicitLot) {
                                delete this.selectedLotByItem[savedItemId];
                            } else {
                                this.selectedLotByItem[savedItemId] = {
                                    ...lp,
                                    is_explicit_choice: wasExplicitLot,
                                };
                            }
                        }

                        if (isModalOpen || savedQR) {
                            _this.lastSavedQR = savedQR;
                            if (savedQR) {
                                _this.getSavedQrSet().add(savedQR);
                            }
                            if (isModalOpen && savedQR) {
                                _this.duplicateAlertShownFor = savedQR;
                            }
                            const keepScanMode = isModalOpen || _this.hasActiveScanLot();
                            _this.resetState(keepScanMode);
                            if (savedItemId && keepScanMode) {
                                _this.renderActiveLotHint(savedItemId);
                            }
                            _this.clearScanProgress();
                            _this.playSuccessFeedback();
                            _this.releaseScanLock();

                            _this.showQrSwal({
                                icon: "success",
                                title: "Data Berhasil Disimpan",
                                html: _this.formatSavedQrHtml(savedQR),
                                confirmButtonText: "OK, Scan QR Lain",
                                width: 480,
                                customClass: {
                                    popup: "swal2-scan-success",
                                },
                                timer: 1800,
                                didClose: () => {
                                    if (!$("#qrScannerModal").is(":visible") && !_this.isProcessingScan) {
                                        $("#sapCodeInput").focus();
                                    }
                                },
                            });

                            if (!isModalOpen) {
                                $("#sapCodeInput").focus();
                            }
                        } else {
                            _this.releaseScanLock();
                            Swal.fire({
                                icon: "success",
                                title: "Berhasil",
                                text: "Data Berhasil Disimpan",
                                showCancelButton: true,
                                confirmButtonText: "Lihat Data",
                            }).then((result) => {
                                if (result.isConfirmed)
                                    window.location.href = res.index_url;
                                else _this.resetState();
                            });
                        }
                    } else {
                        _this.clearScanProgress();
                        _this.releaseScanLock(true);
                    }
                },
                error: (xhr) => {
                    saveBtn.prop("disabled", false).html(originalHtml);
                    _this.clearScanProgress();

                    const errType = xhr.responseJSON?.error_type || "";
                    const currentQr = ($("#qrcodeInput").val() || "").trim();
                    const currentItemId = String($("#itemSelect").val() || "");

                    if ((errType === "lot_closed" || errType === "lot_missing") && currentQr && currentItemId) {
                        delete _this.selectedLotByItem[currentItemId];
                        $("#qrActiveLotHint").addClass("d-none").empty();
                        const resolveUrl = _this.config.resolveQrLotUrl || _this.config.qrUniqueUrl;
                        if (resolveUrl && activeScanCtx) {
                            $.get(resolveUrl, {
                                qrcode: currentQr,
                                item_id: currentItemId,
                                plant: $('input[name="plant"]').val() || "karawang",
                            }, (res) => {
                                const openLots = Array.isArray(res.open_lots) ? res.open_lots : [];
                                const availableLots = Array.isArray(res.available_lots) ? res.available_lots : openLots;
                                _this.resolveLotSelectionForQr(
                                    currentItemId,
                                    activeScanCtx.itemLabel || "",
                                    activeScanCtx.boxQty || 0,
                                    openLots,
                                    availableLots,
                                    (chosenLot) => {
                                        if (!chosenLot) {
                                            _this.releaseScanLock(true);
                                            return;
                                        }
                                        _this.selectedLotByItem[currentItemId] = chosenLot;
                                        _this.currentScanContext = {
                                            ...activeScanCtx,
                                            usedFastPath: false,
                                            lotConfirmed: Boolean(chosenLot.is_explicit_choice),
                                        };
                                        $("#qrPlatingDateInput").val(chosenLot.plating_date || "");
                                        $("#qrPlatingShiftInput").val(chosenLot.plating_shift || "");
                                        $("#qrNoLotInput").val(chosenLot.no_lot || "");
                                        $("#checksheetForm").submit();
                                    },
                                );
                            }).fail(() => {
                                _this.releaseScanLock(true);
                                _this.showQrSwal({
                                    icon: "error",
                                    title: "Koneksi Gagal",
                                    text: "Gagal memuat ulang daftar lot dari server.",
                                });
                            });
                            return;
                        }
                    }

                    if (errType === "duplicate_qr") {
                        if (currentQr) {
                            _this.getSavedQrSet().add(currentQr);
                        }
                        const isModalOpen = $("#qrScannerModal").is(":visible");
                        const shouldShowDup = !isModalOpen || _this.duplicateAlertShownFor !== currentQr;
                        _this.releaseScanLock(true);
                        if (shouldShowDup) {
                            window.playAppAudio("duplicate_saved");
                            _this.showQrSwal({
                                icon: "error",
                                title: "QR-Code Duplicate",
                                html: _this.formatDuplicateQrHtml(xhr.responseJSON?.message || "QR Code ini sudah pernah diinput.", currentQr),
                                confirmButtonText: "Mengerti, Scan QR Lain",
                                width: 480,
                            });
                        }
                        return;
                    }

                    _this.releaseScanLock(true);
                    _this.showQrSwal({
                        icon: "error",
                        title: errType === "item_conflict" ? "Konflik Label QR" : "Error",
                        text:
                            xhr.responseJSON?.message ||
                            "Gagal menyimpan data.",
                    });
                },
            });
        });
    }

    resetState(keepScannerUnlocked = false) {
        if (this.timer.interval) clearInterval(this.timer.interval);
        this.timer = { running: false, seconds: 0, interval: null };
        $("#timerDisplay").text("00:00:00");
        $("#startTimerBtn")
            .removeClass("btn-secondary")
            .addClass("btn-success")
            .prop("disabled", false)
            .html('<i class="fas fa-play"></i> Start');

        const isModalOpen = $("#qrScannerModal").is(":visible");
        const stayUnlocked = Boolean(keepScannerUnlocked || isModalOpen);
        if (!stayUnlocked) {
            this.lockInputs(true);
        } else {
            this.lockInputs(false);
        }
        $("#checksheetForm")[0].reset();
        this.restorePersistentFields();
        if (!stayUnlocked) {
            this.currentScanContext = null;
            this.selectedLotByItem = {};
            this.resetAllDefects();
            $("#imageContainer").html(
                '<div style="width:100px; height:100px; background-color:#f8f9fa; border:1px solid #dee2e6; display:flex; align-items:center; justify-content:center; margin:0 auto;"><i class="fas fa-image fa-2x text-gray-300"></i></div>',
            );
            $("#isScannedInput").val("0");
            $("#itemSelect").val("").trigger("change");
            $("#aql_info").hide();
            $("#nextProsesContainer").hide();
            $("#judgmentBadge").addClass("d-none").text("-");
            $("#judgmentSelect").val("");

            $("#standardPdfCanvas, #similarPdfCanvas").hide();
            $("#standardPdfPlaceholder")
                .show()
                .find("p")
                .text("Select Item to display Standard PDF");
            $("#similarPdfPlaceholder")
                .show()
                .find("p")
                .text("Select Item to display Similar Part");
            $("#fullStandardBtn, #fullSimilarBtn").hide();
            $(".standard-nav-controls, .similar-nav-controls").hide();

            this.pdf = {
                ...this.pdf,
                standardDoc: null,
                standardPage: 1,
                standardFileIdx: 0,
                standardFiles: [],
                similarDoc: null,
                similarPage: 1,
            };
        } else {
            this.currentScanContext = null;
            if (this.defectPicker && this.defectPicker.getTotalNg() > 0) {
                this.resetAllDefects();
            }
            const itemEl = document.getElementById("itemSelect");
            $("#itemSelect").val("");
            if (itemEl && typeof itemEl._ipsReset === "function") {
                itemEl._ipsReset();
            }
            $("#aql_info").hide();
            $("#nextProsesContainer").hide();
            $("#judgmentBadge").addClass("d-none").text("-");
            $("#judgmentSelect").val("");
        }

        // Reset QR fields
        $(
            "#qrcodeInput, #partCodeInput, #supplierIdInput, #quantityInput, #uniqueCodeInput, #sapCodeInputHidden, #qrPlatingDateInput, #qrPlatingShiftInput, #qrNoLotInput",
        ).val("");
        $("#sapCodeInput").removeClass("is-valid is-invalid").val("");
        $("#qrActiveLotHint").addClass("d-none").empty();

        this.setScanMode(stayUnlocked);
    }

    initHardwareScanner() {
        let buffer = "";
        let lastTime = Date.now();
        let scanTimeout;
        let sapInputTimeout;

        const processScan = (raw) => {
            if (this.isProcessingScan || this.isBlockingSwalOpen()) {
                buffer = "";
                return;
            }
            raw = (raw || "").trim();
            console.log("Hardware Scan Triggered (Plating):", raw);

            // Aktifkan lock agar submit form & scan ganda diblokir sementara
            this.closeScanSuccessSwal();
            this.isProcessingScan = true;
            clearTimeout(this.scanLockTimeout);

            if (!raw.includes("|") || raw.split("|").length < 5) {
                window.playAppAudio('format_error');
                buffer = "";
                this.showQrSwal({
                    icon: "warning",
                    title: "Format QR Salah",
                    text: "Format QR tidak valid. Harus berformat: part|supplier|qty|unique_id|sap",
                    confirmButtonText: "Mengerti",
                }).then(() => {
                    this.isProcessingScan = false;
                });
                return;
            }

            // Kunci input agar tidak bisa scan kedua sebelum penyimpanan selesai
            $("#sapCodeInput").val("").prop("disabled", true).css("background", "#f1f5f9");

            this.parseAndFillQR(raw, (success) => {
                if (success) {
                    this.lockInputs(false);
                    this.setScanMode(true);
                    $("#checksheetForm").submit();
                } else {
                    this.clearScanProgress();
                    this.releaseScanLock();
                }
            }, false);
            buffer = "";
        };

        // Cegah tombol Enter pada sapCodeInput melakukan native form submit
        window.addEventListener("keydown", (e) => {
            if ((e.key === "Enter" || e.keyCode === 13) && document.activeElement && document.activeElement.id === "sapCodeInput") {
                e.preventDefault();
            }
        }, true);

        // Tangkap tombol Enter yang dikirim PDA pada akhir scan
        $("#sapCodeInput").on("keydown", function (e) {
            if (e.key === "Enter" || e.keyCode === 13) {
                e.preventDefault();
                e.stopPropagation();

                clearTimeout(sapInputTimeout);
                const val = ($(this).val() || "").trim();
                if (val.length > 10 && val.includes("|") && val.split("|").length >= 5) {
                    $(this).val("");
                    processScan(val);
                }
                return false;
            }
        });

        // Fallback untuk PDA/paste tanpa Enter
        $("#sapCodeInput").on("input", function () {
            const val = ($(this).val() || "").trim();
            if (val.length > 10 && val.includes("|") && val.split("|").length >= 5) {
                clearTimeout(sapInputTimeout);
                sapInputTimeout = setTimeout(() => {
                    const finalVal = ($(this).val() || "").trim();
                    if (finalVal && finalVal === val) {
                        $(this).val("");
                        processScan(finalVal);
                    }
                }, 80);
            }
        });

        // Global keydown buffer (scanner PC ketika fokus tidak di #sapCodeInput)
        window.addEventListener("keydown", (e) => {
            if (e.ctrlKey || e.metaKey || e.altKey) {
                return;
            }
            if (document.activeElement && document.activeElement.id === "sapCodeInput") {
                return;
            }
            if (this.isProcessingScan || this.isBlockingSwalOpen()) {
                buffer = "";
                return;
            }

            const currentTime = Date.now();
            const isTerminator = e.key === "Enter" || e.keyCode === 13 ||
                e.key === "Tab" || e.keyCode === 9;

            if (currentTime - lastTime > 1000) {
                buffer = "";
            }

            if (!isTerminator) {
                const char = e.key;
                if (char && char.length === 1) {
                    buffer += char;
                } else if (e.keyCode >= 32 && e.keyCode <= 126) {
                    buffer += String.fromCharCode(e.keyCode);
                }
            } else if (buffer.length > 10 && buffer.includes("|") && buffer.split("|").length >= 5) {
                e.preventDefault();
                e.stopPropagation();
                clearTimeout(scanTimeout);
                processScan(buffer);
                buffer = "";
            }

            lastTime = currentTime;

            clearTimeout(scanTimeout);
            scanTimeout = setTimeout(() => {
                if (buffer.length > 10 && buffer.includes("|") && buffer.split("|").length >= 5) {
                    processScan(buffer);
                    buffer = "";
                }
            }, 80);
        }, true);
    }
}

class PlatingEdit {
    constructor() {
        this.init();
    }

    init() {
        if ($(".select2").length) {
            $(".select2").select2({
                theme: "bootstrap4",
                dropdownParent: $("#editModal"),
            });
        }
        $(document).on("input", "#editTotalQty", (e) => {
            $("#editSamplingQty").val($(e.target).val()).trigger("input");
        });

        $(document).on("input", "#editTotalNG, #editSamplingQty", () => {
            const total = parseInt($("#editSamplingQty").val()) || 0;
            const ng = parseInt($("#editTotalNG").val()) || 0;
            const ok = Math.max(0, total - ng);
            $('input[name="total_ok"]').val(ok);
            $("#editJudgment")
                .val(ng > 0 ? "NG" : "OK")
                .trigger("change");
        });

        $(document).on("change", "#editJudgment", (e) => {
            if ($(e.target).val() === "NG") $("#editNextProses").slideDown();
            else $("#editNextProses").slideUp();
        });

        $(document).on("input", "#editNoLotInput", function () {
            const cleaned = $(this).val().replace(/\D/g, "");
            if ($(this).val() !== cleaned) {
                $(this).val(cleaned);
            }
        });
    }
}

window.initPlatingIndex = (config) => new PlatingIndex(config);
window.initPlatingCreate = (config) => new PlatingCreate(config);
window.initPlatingEdit = () => new PlatingEdit();
