/**
 * Komponen DefectPicker bersama untuk seluruh halaman Create Checksheet.
 * Fitur: button chips + badge counter, sorting (count DESC, lalu abjad A-Z),
 * pencarian live dengan tombol clear (x) di dalam field, serta sinkronisasi hidden inputs.
 */
(function (window, $) {
    "use strict";

    class DefectPicker {
        constructor(options) {
            const opts = options || {};
            this.containerSelector = opts.containerSelector || "#defectContainer";
            this.searchWrapperSelector = opts.searchWrapperSelector || "#defectSearchWrapper";
            this.searchInputSelector = opts.searchInputSelector || "#defectSearchInput";
            this.clearSearchBtnSelector = opts.clearSearchBtnSelector || "#clearDefectSearchBtn";
            this.resetBtnSelector = opts.resetBtnSelector || "#resetDefectsBtn";
            this.hiddenInputsId = opts.hiddenInputsId || "defectHiddenInputs";
            this.formSelector = opts.formSelector || "#checksheetForm";

            this.defaults = Array.isArray(opts.defaults) ? opts.defaults : [];
            this.includeDimensi = Boolean(opts.includeDimensi);
            this.uppercaseKey = Boolean(opts.uppercaseKey);
            this.emptyText = opts.emptyText || "Pilih Item Part untuk memuat daftar defect";
            this.noDefectsText = opts.noDefectsText || "Belum ada daftar defect untuk item ini.";
            this.noMatchText = opts.noMatchText || "Defect tidak ditemukan.";
            this.decreaseTitle = opts.decreaseTitle || "Kurangi 1";
            this.onChange = typeof opts.onChange === "function" ? opts.onChange : null;

            // Referensi array dipertahankan tetap (mutasi in-place) agar properti
            // this.defectItems pada kelas pemanggil selalu sinkron secara otomatis.
            this.items = [];
            this.searchQuery = "";
            this.hasLoadedItem = false;
            this.eventNamespace = opts.eventNamespace || ".defectPicker";

            this.bindEvents();
        }

        escapeHtml(value) {
            return String(value ?? "")
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        parseDefects(raw) {
            if (!raw) return [];
            if (Array.isArray(raw)) return raw;
            if (typeof raw === "string") {
                const trimmed = raw.trim();
                if (!trimmed) return [];
                try {
                    const parsed = JSON.parse(trimmed);
                    return Array.isArray(parsed) ? parsed : [];
                } catch (e) {
                    return trimmed
                        .split(/\r?\n/)
                        .map((line) => line.trim())
                        .filter((line) => line.length > 0);
                }
            }
            return [];
        }

        isExactDimensionItem(item) {
            if (!item) return false;
            const key = String(item.key || "").toLowerCase();
            const name = String(item.name || "").toLowerCase();
            return (
                key === "dimensi" ||
                key === "dimension" ||
                name === "dimensi" ||
                name === "ng dimensi"
            );
        }

        isDimensionItem(item) {
            if (!item) return false;
            return (
                this.isExactDimensionItem(item) ||
                String(item.name || "").toLowerCase().includes("dimens")
            );
        }

        setDefects(rawDefects, options) {
            const opts = options || {};
            const triggerChange = opts.triggerChange !== false;
            const parsed = this.parseDefects(rawDefects);

            this.items.length = 0;
            this.hasLoadedItem = true;
            this.clearSearchInput();

            if (parsed.length > 0) {
                parsed.forEach((entry) => {
                    let name =
                        entry && typeof entry === "object"
                            ? entry.name || entry.t || entry.v || entry.type
                            : entry;
                    let key =
                        entry && typeof entry === "object"
                            ? entry.v || entry.key || entry.name || entry.type
                            : entry;

                    name = String(name ?? "").trim();
                    key = String(key ?? "").trim();
                    if (!name) return;

                    if (
                        this.includeDimensi &&
                        (name.toUpperCase() === "DIMENSI" ||
                            name.toLowerCase() === "dimension")
                    ) {
                        name = "Dimensi";
                        key = "DIMENSI";
                    } else if (this.uppercaseKey) {
                        key = key.toUpperCase();
                    }

                    const exists = this.items.some(
                        (item) =>
                            String(item.key).toLowerCase() === key.toLowerCase() ||
                            String(item.name).toLowerCase() === name.toLowerCase(),
                    );
                    if (!exists) {
                        this.items.push({ key: key, name: name, count: 0 });
                    }
                });
            } else if (this.defaults.length > 0) {
                this.defaults.forEach((entry) => {
                    const name =
                        entry && typeof entry === "object"
                            ? entry.t || entry.name || entry.v
                            : String(entry);
                    const key =
                        entry && typeof entry === "object"
                            ? entry.v || entry.key || entry.t || entry.name
                            : String(entry);
                    this.items.push({
                        key: this.uppercaseKey ? String(key).toUpperCase() : String(key),
                        name: String(name),
                        count: 0,
                    });
                });
            }

            if (this.includeDimensi && !this.findDimensionItem()) {
                this.items.push({ key: "DIMENSI", name: "Dimensi", count: 0 });
            }

            this.render();
            if (triggerChange && this.onChange) {
                this.onChange();
            }
        }

        clear(options) {
            const opts = options || {};
            const triggerChange = opts.triggerChange !== false;

            this.items.length = 0;
            this.hasLoadedItem = false;
            this.clearSearchInput();
            this.render();

            if (triggerChange && this.onChange) {
                this.onChange();
            }
        }

        reset(options) {
            const opts = options || {};
            const triggerChange = opts.triggerChange !== false;

            this.items.forEach((item) => {
                item.count = 0;
            });
            this.clearSearchInput();
            this.render();

            if (triggerChange && this.onChange) {
                this.onChange();
            }
        }

        clearSearchInput() {
            this.searchQuery = "";
            $(this.searchInputSelector).val("");
            $(this.clearSearchBtnSelector).addClass("d-none");
        }

        getSortedItems() {
            return [...this.items].sort((a, b) => {
                if (b.count !== a.count) return b.count - a.count;
                return String(a.name || "").localeCompare(
                    String(b.name || ""),
                    undefined,
                    { sensitivity: "base" },
                );
            });
        }

        render() {
            const $container = $(this.containerSelector);
            if ($container.length === 0) return;

            const sorted = this.getSortedItems();
            $container.empty();

            if (sorted.length === 0) {
                $(this.searchWrapperSelector).addClass("d-none");
                $(this.resetBtnSelector).hide();
                const msg = this.hasLoadedItem ? this.noDefectsText : this.emptyText;
                $container.html(
                    `<span class="text-muted small">${this.escapeHtml(msg)}</span>`,
                );
                return;
            }

            $(this.searchWrapperSelector).removeClass("d-none");

            const query = String(this.searchQuery || "").trim().toLowerCase();
            const visibleItems = query
                ? sorted.filter((item) =>
                      String(item.name || "").toLowerCase().includes(query),
                  )
                : sorted;

            let totalNgCount = 0;
            sorted.forEach((item) => {
                totalNgCount += parseInt(item.count, 10) || 0;
            });

            let html = "";
            if (visibleItems.length === 0) {
                html = `<span class="text-muted small font-italic">${this.escapeHtml(this.noMatchText)}</span>`;
            } else {
                html = '<div class="d-flex flex-wrap align-items-center" style="gap: 6px;">';
                visibleItems.forEach((item) => {
                    const hasCount = item.count > 0;
                    const btnClass = hasCount ? "btn-danger shadow-sm" : "btn-outline-secondary";
                    const badgeClass = hasCount
                        ? "badge-light text-danger font-weight-bold"
                        : "badge-secondary";
                    const safeKey = this.escapeHtml(item.key);
                    const safeName = this.escapeHtml(item.name);
                    const safeDecrease = this.escapeHtml(this.decreaseTitle);

                    html += `
                        <div class="defect-btn-wrapper d-inline-flex align-items-center mb-1">
                            <button type="button" class="btn btn-sm ${btnClass} defect-btn-click py-1 px-2" data-key="${safeKey}">
                                <span>${safeName}</span>
                                <span class="badge ${badgeClass} ml-1" style="font-size: 0.85rem;">${item.count}</span>
                            </button>
                            ${
                                hasCount
                                    ? `<button type="button" class="btn btn-sm btn-outline-danger defect-btn-minus py-1 px-2 ml-1" data-key="${safeKey}" title="${safeDecrease}"><i class="fas fa-minus"></i></button>`
                                    : ""
                            }
                        </div>
                    `;
                });
                html += "</div>";
            }

            html += `<div id="${this.escapeHtml(this.hiddenInputsId)}"></div>`;
            $container.html(html);

            if (totalNgCount > 0) {
                $(this.resetBtnSelector).show();
            } else {
                $(this.resetBtnSelector).hide();
            }

            this.syncHiddenInputs(sorted);
        }

        syncHiddenInputs(sortedItems) {
            const $hiddenContainer = $(`#${this.hiddenInputsId}`);
            $hiddenContainer.empty();

            sortedItems.forEach((item) => {
                if (item.count > 0) {
                    const safeName = this.escapeHtml(item.name);
                    $hiddenContainer.append(
                        `<input type="hidden" name="defect_types[]" value="${safeName}">` +
                            `<input type="hidden" name="defect_quantities[]" value="${item.count}">`,
                    );
                }
            });
        }

        findByKey(key) {
            const target = String(key ?? "");
            return (
                this.items.find(
                    (d) => String(d.key) === target || String(d.name) === target,
                ) || null
            );
        }

        increment(key) {
            const item = this.findByKey(key);
            if (!item) return;
            item.count++;
            this.render();
            if (this.onChange) this.onChange();
        }

        decrement(key) {
            const item = this.findByKey(key);
            if (!item || item.count <= 0) return;
            item.count--;
            this.render();
            if (this.onChange) this.onChange();
        }

        getTotalNg() {
            return this.items.reduce(
                (sum, item) => sum + (parseInt(item.count, 10) || 0),
                0,
            );
        }

        getSelected() {
            return this.items.filter((item) => (parseInt(item.count, 10) || 0) > 0);
        }

        hasSelected() {
            return this.items.some((item) => (parseInt(item.count, 10) || 0) > 0);
        }

        validateBeforeSubmit(judgment, ngCount) {
            const normJudgment = String(judgment || "").trim().toUpperCase();
            const totalNg = parseInt(ngCount, 10) || 0;

            if ((normJudgment === "NG" || totalNg > 0) && !this.hasSelected()) {
                if (typeof window.Swal !== "undefined") {
                    window.Swal.fire({
                        icon: "warning",
                        title: "Defect Belum Dipilih",
                        text: "Silahkan klik tombol jenis defect yang terjadi.",
                    });
                }
                return false;
            }

            return true;
        }

        findDimensionItem() {
            return (
                this.items.find((item) => this.isExactDimensionItem(item)) ||
                this.items.find((item) => this.isDimensionItem(item)) ||
                null
            );
        }

        hasDimensionDefect() {
            const item = this.findDimensionItem();
            return Boolean(item && item.count > 0);
        }

        ensureDimensionDefect(options) {
            const opts = options || {};
            const triggerChange = opts.triggerChange !== false;
            let item = this.findDimensionItem();
            if (!item) {
                item = { key: "DIMENSI", name: "Dimensi", count: 0 };
                this.items.push(item);
            }
            if (item.count <= 0) {
                item.count = 1;
                this.render();
                if (triggerChange && this.onChange) {
                    this.onChange();
                }
                return true;
            }
            return false;
        }

        clearDimensionDefect(options) {
            const opts = options || {};
            const triggerChange = opts.triggerChange !== false;
            const item = this.findDimensionItem();
            if (item && item.count > 0) {
                item.count = 0;
                this.render();
                if (triggerChange && this.onChange) {
                    this.onChange();
                }
                return true;
            }
            return false;
        }

        bindEvents() {
            const ns = this.eventNamespace;
            $(document).off(ns);

            $(document).on(
                `click${ns}`,
                `${this.containerSelector} .defect-btn-click`,
                (e) => {
                    e.preventDefault();
                    if ($(this.formSelector).hasClass("inputs-locked")) return;
                    const key = $(e.currentTarget).attr("data-key");
                    this.increment(key);
                },
            );

            $(document).on(
                `click${ns}`,
                `${this.containerSelector} .defect-btn-minus`,
                (e) => {
                    e.preventDefault();
                    if ($(this.formSelector).hasClass("inputs-locked")) return;
                    const key = $(e.currentTarget).attr("data-key");
                    this.decrement(key);
                },
            );

            $(document).on(`click${ns}`, this.resetBtnSelector, (e) => {
                e.preventDefault();
                if ($(this.formSelector).hasClass("inputs-locked")) return;
                this.reset();
            });

            $(document).on(`input${ns}`, this.searchInputSelector, (e) => {
                const val = $(e.currentTarget).val() || "";
                this.searchQuery = val;
                $(this.clearSearchBtnSelector).toggleClass(
                    "d-none",
                    val.trim().length === 0,
                );
                this.render();
            });

            $(document).on(`keydown${ns}`, this.searchInputSelector, (e) => {
                if (e.key === "Enter" || e.keyCode === 13) {
                    e.preventDefault();
                }
            });

            $(document).on(`click${ns}`, this.clearSearchBtnSelector, (e) => {
                e.preventDefault();
                this.clearSearchInput();
                $(this.searchInputSelector).focus();
                this.render();
            });
        }
    }

    window.DefectPicker = DefectPicker;
})(window, window.jQuery);
