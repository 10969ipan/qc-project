@php
    $defectLabel = $label ?? 'Defect List (NG):';
    $defectLabelClass = $labelClass ?? 'font-weight-bold text-dark mb-0 text-nowrap';
    $defectSearchPlaceholder = $searchPlaceholder ?? 'Cari defect...';
    $defectClearTitle = $clearTitle ?? 'Hapus Pencarian';
    $defectResetTitle = $resetTitle ?? 'Reset Semua Defect';
    $defectEmptyText = $emptyText ?? 'Pilih Item Part untuk memuat daftar defect';
    $defectSearchWidth = $searchWidth ?? '210px';
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
    <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
        <label class="{{ $defectLabelClass }}">{{ $defectLabel }}</label>
        <div id="defectSearchWrapper" class="position-relative d-none" style="width: {{ $defectSearchWidth }}; max-width: 100%;">
            <i class="fas fa-search fa-xs text-muted position-absolute"
                style="left: 10px; top: 50%; transform: translateY(-50%); pointer-events: none; z-index: 2;"></i>
            <input type="text" id="defectSearchInput" class="form-control form-control-sm"
                style="padding-left: 30px !important; padding-right: 28px !important; height: 28px;"
                placeholder="{{ $defectSearchPlaceholder }}" autocomplete="off">
            <button type="button" id="clearDefectSearchBtn" class="d-none"
                style="position: absolute; right: 6px; top: 50%; transform: translateY(-50%); border: 0; background: transparent; color: #64748b; font-size: 1rem; line-height: 1; padding: 0 4px; cursor: pointer; z-index: 2;"
                title="{{ $defectClearTitle }}">&times;</button>
        </div>
    </div>
    <button type="button" id="resetDefectsBtn" class="btn btn-xs btn-outline-danger text-nowrap"
        title="{{ $defectResetTitle }}" style="display: none;">
        <i class="fas fa-undo"></i> Reset
    </button>
</div>
<div id="defectContainer">
    <span class="text-muted small">{{ $defectEmptyText }}</span>
</div>

@pushOnce('scripts')
    <script src="{{ asset('js/checksheet/defect-picker.js') }}?v={{ filemtime(public_path('js/checksheet/defect-picker.js')) }}"></script>
@endPushOnce
