@extends('layouts.admin')

@section('title', 'Plating Checksheet Input')

@section('content')

    @push('styles')
    <style>
        #checksheetTable th { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; background-color: #f8f9fc; }
        #checksheetTable > thead > tr:nth-child(2) > th { min-width: 0 !important; }
        #checksheetTable td { font-size: 0.85rem; }
        .ok-label { background-color: #28a745; color: white; padding: 4px 8px; font-weight: bold; font-size: 0.7rem; border-radius: 4px 0 0 4px; min-width: 35px; text-align: center; display: inline-block; }
        .ng-label { background-color: #dc3545; color: white; padding: 4px 8px; font-weight: bold; font-size: 0.7rem; border-radius: 4px 0 0 4px; min-width: 35px; text-align: center; display: inline-block; }
        .form-control-sm.text-center { font-weight: bold; border-color: #d1d3e2; }
        .form-control-sm.text-center:focus { border-color: #4e73df; box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25); }
        #judgmentBadge { min-width: 80px; min-height: 80px; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .lot-min-btn { display: inline-flex; align-items: center; background: #fff; color: #334155; border: 1px solid #cbd5e1; border-radius: 4px; padding: 3px 9px; font-size: 0.7rem; font-weight: 600; line-height: 1.2; cursor: pointer; transition: background .15s ease, border-color .15s ease, color .15s ease; }
        .lot-min-btn:hover { background: #f1f5f9; border-color: #94a3b8; color: #0f172a; }
        .lot-min-btn:focus { outline: none; border-color: #64748b; }
        .lot-continue-bar { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 12px; margin-bottom: 10px; font-size: 0.76rem; color: #334155; }
    </style>
    @endpush

    @php
        $plant = $plant ?? request('plant') ?? auth()->user()->plant_id;
        $plantCode = (is_string($plant) && strlen($plant) > 30) ? \App\Models\Plant::where('id', $plant)->value('code') : (string) $plant;
        $plantCode = strtolower($plantCode ?: 'karawang');

        $docHeader = \App\Models\GeneralSetting::getDocHeader('plating', $plantCode, [
            'no_dokumen' => 'QC-KRW-F-0202',
            'tgl_terbit' => '01/01/2026',
            'revisi' => '0',
            'halaman' => '- / -'
        ]);
    @endphp

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="mb-3">
                <table style="width:100%; border-collapse:collapse; border: 1px solid #dee2e6;">
                    <tr>
                        <td style="width:75px; border:1px solid #dee2e6; padding:5px; text-align:center; vertical-align:middle;">
                            <img src="{{ asset('master item/ipp.jpg') }}" alt="IPP Logo" style="max-width:58px; max-height:44px; object-fit:contain;">
                        </td>
                        <td style="border:1px solid #dee2e6; border-left:none; padding:5px 8px; text-align:center; vertical-align:middle;">
                            <h1 class="mb-0 font-weight-bold text-uppercase text-gray-800" style="font-size:0.85rem; letter-spacing:0.3px;">
                                CHECK SHEET PLATING
                            </h1>
                        </td>
                        <td style="width:1px; border:1px solid #dee2e6; padding:0 !important; vertical-align:top; white-space:nowrap;">

                            {{-- Wrapper baris — menyamakan tinggi kedua tabel anak --}}
                            <table style="border-collapse:collapse; width:100%; height:100%; border:none; margin:0;">
                                <tr style="height:100%;">

                                    {{-- ===== [3A] Tabel No. Dokumen ===== --}}
                                    <td style="border:none; padding:4px 6px 4px 4px; vertical-align:top; height:100%; white-space:nowrap;">
                                        <table style="border-collapse:collapse; border:1px solid #dee2e6; font-size:0.65rem; background:#fff; height:100%; width:100%;">
                                            <tr>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Document No.</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:700; color:#212529; white-space:nowrap;">
                                                    {{ $docHeader['no_dokumen'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Issue Date</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#212529; white-space:nowrap;">{{ $docHeader['tgl_terbit'] }}</td>
                                            </tr>
                                            <tr>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Revision / Date</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#212529; white-space:nowrap;">{{ $docHeader['revisi'] }}</td>
                                            </tr>
                                            <tr>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Page</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#212529; white-space:nowrap;">{{ $docHeader['halaman'] }}</td>
                                            </tr>
                                        </table>
                                    </td>

                                    {{-- ===== [3B] Tabel Signatures ===== --}}
                                    <td style="border:none; padding:4px 4px 4px 0; vertical-align:top; height:100%;">
                                        <table style="border-collapse:collapse; border:1px solid #dee2e6; text-align:center; font-size:0.65rem; line-height:1.1; background:#fff; height:100%; table-layout:fixed; width:388px;">
                                            <thead>
                                                <tr>
                                                    <th style="border:1px solid #dee2e6; padding:3px 2px; font-weight:600; color:#495057; background:#fff; width:28px;">Date</th>
                                                    <th style="border:1px solid #dee2e6; padding:3px 6px; font-weight:600; color:#495057; background:#fff; width:120px;">Prepared</th>
                                                    <th style="border:1px solid #dee2e6; padding:3px 6px; font-weight:600; color:#495057; background:#fff; width:120px;">Checked</th>
                                                    <th style="border:1px solid #dee2e6; padding:3px 6px; font-weight:600; color:#495057; background:#fff; width:120px;">Approved</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {{-- BARIS 1: Gambar tanda tangan --}}
                                                <tr>
                                                    <td rowspan="3" style="border:1px solid #dee2e6; padding:2px; vertical-align:middle; text-align:center; width:28px;">
                                                        <div style="writing-mode:vertical-rl; transform:rotate(180deg); -webkit-transform:rotate(180deg); white-space:nowrap; font-size:0.58rem; font-weight:400; margin:0 auto; color:#6c757d;">
                                                            06-Jan-26
                                                        </div>
                                                    </td>

                                                    {{-- Tanda tangan Dibuat --}}
                                                    <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                        @if(in_array(strtolower($plantCode ?? 'karawang'), ['jakarta', 'jkt']))
                                                            <img src="{{ asset('signatures/suli.png') }}" alt="Masuli"
                                                                 style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                                        @else
                                                            <img src="{{ asset('signatures/arif.png') }}" alt="Arief H"
                                                                 style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                                        @endif
                                                    </td>

                                                    {{-- Tanda tangan Diperiksa --}}
                                                    <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                        <img src="{{ asset('signatures/iwan.png') }}" alt="Iwan S"
                                                             style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                                    </td>

                                                    {{-- Tanda tangan Diketahui --}}
                                                    <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                        <img src="{{ asset('signatures/desti.png') }}" alt="Desti K"
                                                             style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                                    </td>
                                                </tr>

                                                {{-- BARIS 2: Nama --}}
                                                <tr>
                                                    <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">{{ in_array(strtolower($plantCode ?? 'karawang'), ['jakarta', 'jkt']) ? 'Masuli' : 'Arief H' }}</td>
                                                    <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">Iwan S</td>
                                                    <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">Desti K</td>
                                                </tr>

                                                {{-- BARIS 3: Jabatan --}}
                                                <tr>
                                                    <td style="border:1px solid #dee2e6; padding:2px 6px; font-size:0.63rem; color:#495057; white-space:nowrap;">Spv. QC</td>
                                                    <td style="border:1px solid #dee2e6; padding:2px 6px; font-size:0.63rem; color:#495057; white-space:nowrap;">Asst. Mgr Quality</td>
                                                    <td style="border:1px solid #dee2e6; padding:2px 6px; font-size:0.63rem; color:#495057; white-space:nowrap;">Mgr. Quality</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>

                                </tr>
                            </table>

                        </td>
                    </tr>
                </table>
            </div>
            {{-- Bar minimalis Mode Lanjutan Lot (di luar <form> agar tombol Batal tetap aktif sebelum tombol Start diklik) --}}
            <div id="continueLotBanner" class="lot-continue-bar d-none">
                <div>
                    <strong id="continueBannerTitle">Continuation Mode</strong>
                    <span class="text-muted ml-1" id="continueBannerSummary"></span>
                </div>
                <button type="button" id="btnCancelContinueMode" class="lot-min-btn">Cancel</button>
            </div>

            <form action="{{ route('plating.store') }}" method="POST" id="checksheetForm" class="ajax-form" novalidate>
                @csrf
                <input type="hidden" name="plant" value="karawang">
                <input type="hidden" name="continued_from_id" id="continuedFromIdInput" value="">
                <input type="hidden" name="qrcode" id="qrcodeInput">
                <input type="hidden" name="part_code" id="partCodeInput">
                <input type="hidden" name="supplier_id" id="supplierIdInput">
                <input type="hidden" name="quantity" id="quantityInput">
                <input type="hidden" name="unique_code_id" id="uniqueCodeInput">
                <input type="hidden" name="sap_code" id="sapCodeInputHidden">
                <input type="hidden" name="scan_method" id="scanMethodInput" value="manual">
                <input type="hidden" name="is_scanned" id="isScannedInput" value="0">

                <div class="table-responsive">
                    <table class="table table-bordered" id="checksheetTable" width="100%" cellspacing="0">
                        <thead>
                            <tr class="text-center">
                                <th style="vertical-align: middle;">Item Part</th>
                                <th style="vertical-align: middle;" id="thInjection">Injection<br>(Date / Shift / Initials)</th>
                                <th style="vertical-align: middle;" id="thPlating">Plating<br>(Date / Shift / Lot No)</th>
                                <th style="vertical-align: middle; width: 1%; white-space: nowrap;">Quality<br>(Date / Shift / Line)</th>
                                <th style="vertical-align: middle; width: 1%; white-space: nowrap;">Total Qty (Lot)</th>
                                <th style="vertical-align: middle; width: 100%; min-width: 540px;">Type (OK/NG) &amp; NG Detail</th>
                                <th style="vertical-align: middle;">Total (OK/NG)</th>
                                <th class="judgment-column" style="vertical-align: middle;">Judgment</th>
                                <th style="vertical-align: middle;">QC Initials</th>
                                <th style="vertical-align: middle;">Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <!-- Pilihan Barang -->
                                <td class="align-middle" style="min-width: 450px;">
                                    <div class="form-group mb-2">
                                        <label class="font-weight-bold small font-weight-bold mb-1">
                                            Quality Verification Scan
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control" id="sapCodeInput"
                                                placeholder="Tap here, then scan label barcode" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-primary" id="btnScanQR"
                                                    title="Open QR Scanner">
                                                    <i class="fas fa-qrcode"></i>
                                                    <span class="d-none d-md-inline ml-1"></span>
                                                </button>
                                            </div>
                                        </div>
                                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Focus cursor here before scanning QR</small>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="font-weight-bold small">Item Part</label>
                                        <select class="form-control form-control-sm" name="item_id" id="itemSelect" required
                                            style="min-width: 400px;">
                                            <option value="" disabled selected>Select Item Part</option>
                                            @foreach($items as $item)
                                                <option value="{{ $item->id }}"
                                                    data-image="{{ $item->image_path ? asset($item->image_path) : '' }}"
                                                    data-file="{{ $item->file_path ? route('items.pdf', $item->id) : '' }}"
                                                    data-files="{{ json_encode($item->file_paths ?? ($item->file_path ? [$item->file_path] : [])) }}"
                                                    data-standard="{{ $item->file_path ? route('items.pdf', $item->id) : '' }}"
                                                    data-similar="{{ $item->similar_part_file_path ? route('items.pdf', ['id' => $item->id, 'index' => 'similar']) : '' }}"
                                                    data-name="{{ $item->name }}" data-part-number="{{ $item->part_number ?? '' }}" 
                                                    data-customer="{{ $item->customer ?? '' }}"
                                                    data-description="{{ $item->description }}"
                                                    data-defects="{{ json_encode($item->defects) }}"
                                                    data-sap-code="{{ $item->sap_code ?? '' }}">
                                                    {{ $item->name }} ({{ $item->part_number ?? '-' }})
                                                    {{ $item->sap_code ? '- SAP: ' . $item->sap_code : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>

                                <!-- Injection -->
                                <td class="align-middle" id="tdInjection">
                                    <input type="date" class="form-control form-control-sm mb-1" style="min-width: 120px;"
                                        name="injection_date" id="injectionDateInput" value="{{ $defaultDate }}" data-scan-optional="1">
                                    <select class="form-control form-control-sm mb-1" name="injection_shift" id="injectionShiftInput" data-scan-optional="1">
                                        <option value="1" {{ $defaultShift == 1 ? 'selected' : '' }}>Shift 1</option>
                                        <option value="2" {{ $defaultShift == 2 ? 'selected' : '' }}>Shift 2</option>
                                        <option value="3" {{ $defaultShift == 3 ? 'selected' : '' }}>Shift 3</option>
                                    </select>
                                    <input type="text" class="form-control form-control-sm text-left font-weight-normal" name="injection_initials" id="injectionInitialsInput"
                                        style="min-width: 80px; font-weight: normal !important;" placeholder="Initials" data-scan-optional="1">
                                </td>

                                <!-- Plating -->
                                 <td class="align-middle" id="tdPlating">
                                    <input type="date" class="form-control form-control-sm mb-1" style="min-width: 120px;"
                                        name="plating_date" id="platingDateInput" value="{{ $defaultDate }}" data-scan-optional="1">
                                    <select class="form-control form-control-sm mb-1" name="plating_shift" id="platingShiftInput" data-scan-optional="1">
                                        <option value="1" {{ $defaultShift == 1 ? 'selected' : '' }}>Shift 1</option>
                                        <option value="2" {{ $defaultShift == 2 ? 'selected' : '' }}>Shift 2</option>
                                        <option value="3" {{ $defaultShift == 3 ? 'selected' : '' }}>Shift 3</option>
                                    </select>
                                    <input type="text" class="form-control form-control-sm" name="no_lot" id="noLotInput"
                                        placeholder="Lot No (Numeric)..." inputmode="numeric" pattern="[0-9]*" autocomplete="off"
                                        data-scan-optional="1" data-check-lot-url="{{ route('plating.check_lot_conflict') }}">
                                </td>

                                <!-- Quality (Date / Shift / Line) -->
                                <td class="align-middle" style="width: 1%; white-space: nowrap;">
                                    <input type="date" class="form-control form-control-sm mb-1" style="min-width: 120px;"
                                        name="date" value="{{ $defaultDate }}" required>
                                    <select class="form-control form-control-sm mb-1" name="shift" id="shiftInput" required>
                                        <option value="1" {{ $defaultShift == 1 ? 'selected' : '' }}>Shift 1</option>
                                        <option value="2" {{ $defaultShift == 2 ? 'selected' : '' }}>Shift 2</option>
                                        <option value="3" {{ $defaultShift == 3 ? 'selected' : '' }}>Shift 3</option>
                                    </select>
                                    <select name="line" id="lineSelect" class="form-control form-control-sm" style="min-width: 85px;"
                                        required>
                                        <option value="">Line</option>
                                        @foreach (range(1, 15) as $i)
                                            <option value="{{ $i }}">{{ $i }}</option>
                                        @endforeach
                                    </select>
                                </td>

                                <!-- Total Qty -->
                                <td class="align-middle" style="width: 1%; white-space: nowrap;">
                                    <input type="number" class="form-control text-center" style="width: 100%; min-width: 135px;"
                                        name="total_qty" id="totalQty" placeholder="0" min="0" required>

                                    {{-- Balance Part dari Lot Sebelumnya (Opt-in agar tidak terpotong otomatis tanpa sadar) --}}
                                    <div id="balanceIncomingBox" class="mt-2 mb-2 p-2 rounded border bg-light text-left d-none" style="border-color: #cbd5e1 !important; min-width: 195px;">
                                        <div id="balanceIncomingHint" class="text-dark" style="font-size: 0.70rem; line-height: 1.35;"></div>
                                        <div class="custom-control custom-checkbox mt-1">
                                            <input type="checkbox" class="custom-control-input" id="useBalanceCheckbox" value="1">
                                            <label class="custom-control-label font-weight-bold text-primary" for="useBalanceCheckbox" style="font-size: 0.70rem; cursor: pointer;">
                                                Gabung Balance Part
                                            </label>
                                        </div>
                                        <div id="balanceQtyInputWrapper" class="mt-1 d-none">
                                            <div class="input-group input-group-sm">
                                                <input type="number" class="form-control form-control-sm text-center font-weight-bold"
                                                    id="qtyFromBalanceInput" value="0" min="1" placeholder="0" data-scan-optional="1">
                                                <div class="input-group-append">
                                                    <span class="input-group-text" style="font-size: 0.68rem;">pcs</span>
                                                </div>
                                            </div>
                                            <small id="balanceIncomingError" class="text-danger font-weight-bold d-none d-block mt-1" style="font-size: 0.65rem;"></small>
                                            <small class="text-primary d-block mt-1" style="font-size: 0.62rem; line-height: 1.25; white-space: normal;">
                                                Isi <strong>Total Qty</strong> di atas khusus <strong>Lot Baru</strong> saja (belum termasuk Balance).
                                            </small>
                                        </div>
                                        <div id="balanceHiddenInputs"></div>
                                    </div>

                                    {{-- Balance Part yang Disimpan dari Lot Ini (muncul saat teks diklik) --}}
                                    <div class="mt-2 text-left" id="leftoverSection">
                                        <a href="#" id="btnShowLeftoverInput" class="text-dark font-weight-bold" style="font-size: 0.72rem; text-decoration: underline;">
                                            + Balance Part
                                        </a>
                                        <div id="leftoverInputWrapper" class="d-none">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <label class="mb-0 text-dark font-weight-bold" style="font-size: 0.68rem;" for="qtyLeftoverOutInput">Balance Part (Sisa)</label>
                                                <a href="#" id="btnHideLeftoverInput" class="text-muted" style="font-size: 0.78rem; text-decoration: none; line-height: 1;" title="Cancel">&times;</a>
                                            </div>
                                            <input type="number" class="form-control form-control-sm text-center mt-1" style="width: 100%; min-width: 135px;"
                                                name="qty_leftover_out" id="qtyLeftoverOutInput" placeholder="0" min="0" data-scan-optional="1">
                                            <small class="text-muted d-block mt-1" style="font-size: 0.62rem; line-height: 1.2; white-space: normal;">
                                                Khusus sisa part tdk genap 1 box (maks. Total OK).
                                            </small>
                                            <small id="leftoverErrorHint" class="text-danger font-weight-bold d-none" style="font-size: 0.65rem;"></small>
                                        </div>
                                    </div>
                                </td>

                                <td class="align-middle" style="width: 100%; min-width: 540px;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="font-weight-bold text-dark mb-0">Defect List (NG):</label>
                                        <button type="button" id="resetDefectsBtn" class="btn btn-xs btn-outline-danger" title="Reset All Defects" style="display: none;">
                                            <i class="fas fa-undo"></i> Reset
                                        </button>
                                    </div>
                                    <div id="defectContainer">
                                        <span class="text-muted small">Select Item Part to load defect list</span>
                                    </div>
                                </td>

                                <!-- Total OK / NG -->
                                <td class="align-middle" style="min-width: 150px;">
                                    <div class="d-flex align-items-center mb-2" style="gap:0;">
                                        <span class="ok-label">OK</span>
                                        <input type="number"
                                            class="form-control form-control-sm text-center flex-fill"
                                            style="border-radius:0 4px 4px 0; font-size: 1.1rem; height: 38px;" name="total_ok" value="0" min="0" required readonly>
                                    </div>
                                    <div class="d-flex align-items-center" style="gap:0;">
                                        <span class="ng-label">NG</span>
                                        <input type="number"
                                            class="form-control form-control-sm text-center flex-fill"
                                            style="border-radius:0 4px 4px 0; font-size: 1.1rem; height: 38px;" name="total_ng" id="totalNG" value="0" min="0" required readonly>
                                    </div>
                                </td>

                                <!-- Judgment -->
                                <td class="align-middle text-center judgment-column" style="min-width: 150px;">
                                    <div id="judgmentBadge" class="mb-2 p-3 font-weight-bold h4 rounded d-none shadow-sm"
                                        style="border: 2px solid transparent;">
                                        -
                                    </div>
                                    <select class="form-control font-weight-bold d-none" name="judgment" id="judgmentSelect"
                                        required>
                                        <option value="" disabled selected>-- Result --</option>
                                        <option value="OK" class="text-success">OK</option>
                                        <option value="NG" class="text-danger">NG</option>
                                    </select>
                                </td>

                                <!-- QC Initials -->
                                <td class="align-middle">
                                    <input type="text" class="form-control text-center" id="operatorInitialsInput"
                                        style="min-width: 80px; text-transform: uppercase;"
                                        name="operator_initials" value="{{ auth()->user()->initials ?? '' }}"
                                        oninput="this.value = this.value.toUpperCase()" placeholder="Initials" required>
                                </td>

                                <!-- Description -->
                                <td class="align-middle" style="min-width: 320px;">
                                    <div class="form-group mb-2" id="nextProsesContainer" style="display: none;">
                                        <label for="nextProses" class="font-weight-bold text-danger small">Next
                                            Process:</label>
                                        <select class="form-control form-control-sm" id="nextProses" name="next_proses">
                                            <option value="">-- Select --</option>
                                            @foreach($nextProcesses as $opt)
                                                <option value="{{ $opt->name }}">{{ $opt->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <textarea class="form-control" name="remarks" rows="6"
                                        style="min-height:140px; min-width:300px; width:100%; resize:both;"
                                        placeholder="Remarks..."></textarea>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="row mt-4">
                    <div class="col-md-12 text-right d-flex justify-content-end align-items-center">
                        <h5 class="mr-3 mb-0 font-weight-bold text-gray-800" id="timerDisplay">00:00:00</h5>
                        <input type="hidden" name="cycle_time" id="cycleTimeInput" value="0">

                        <button type="button" class="btn btn-success mr-3" id="startTimerBtn">
                            <i class="fas fa-play"></i> Start
                        </button>
                        <button type="submit" class="btn btn-primary" id="saveBtn" disabled>
                            <i class="fas fa-save fa-sm"></i> Save Data
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Bagian Tampilan PDF Berdampingan -->
    <div class="card shadow mb-4" id="pdfDisplaySection">
        <div class="card-header py-3 bg-light">
            <h6 class="m-0 font-weight-bold text-primary">STANDARD</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 border-right">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-dark mb-0">PCCP</h6>
                        <div class="d-flex align-items-center standard-nav-controls" style="display:none;">
                            <div class="mr-2 border-right pr-2 d-flex align-items-center file-nav" style="display:none;">
                                <button type="button" class="btn btn-xs btn-dark mr-1" id="prevStandardFile"
                                    title="Previous File">
                                    <i class="fas fa-file-pdf"></i> <i class="fas fa-arrow-left fa-xs"></i>
                                </button>
                                <span id="standardFileInfo" class="small font-weight-bold mx-1">1/1</span>
                                <button type="button" class="btn btn-xs btn-dark ml-1" id="nextStandardFile"
                                    title="Next File">
                                    <i class="fas fa-arrow-right fa-xs"></i> <i class="fas fa-file-pdf"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center page-nav">
                                <button type="button" class="btn btn-xs btn-secondary mr-1" id="prevStandardPage"
                                    title="Previous Page">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <span id="standardPageInfo" class="small mx-1">P 1/1</span>
                                <button type="button" class="btn btn-xs btn-secondary ml-1" id="nextStandardPage"
                                    title="Next Page">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <button type="button" class="btn btn-sm btn-outline-primary view-pdf-btn mr-1" id="fullStandardBtn"
                                style="display:none;">
                                <i class="fas fa-expand"></i> Full
                            </button>
                            <a id="downloadStandardBtn" class="btn btn-sm btn-success" href="#" download title="Download PCCP PDF" style="display:none;">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    </div>
                    <div id="standardPdfContainer" class="rounded border"
                        style="height: 800px; position: relative; background-color: #eee; overflow: auto;">
                        <div id="standardPdfPlaceholder"
                            class="h-100 d-flex flex-column align-items-center justify-content-center text-muted p-4 text-center">
                            <i class="fas fa-file-pdf fa-3x mb-3"></i>
                            <p class="mb-0">Select Item to display Standard PDF</p>
                        </div>
                        <canvas id="standardPdfCanvas" class="d-none" style="margin: 0 auto;"></canvas>
                        <div id="standardPdfLoading" class="h-100 d-none align-items-center justify-content-center">
                            <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-dark mb-0">SIMILAR PART</h6>
                        <div class="d-flex align-items-center similar-nav-controls" style="display:none;">
                            <div class="d-flex align-items-center page-nav">
                                <button type="button" class="btn btn-xs btn-secondary mr-1" id="prevSimilarPage"
                                    title="Previous Page">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <span id="similarPageInfo" class="small mx-1">P 1/1</span>
                                <button type="button" class="btn btn-xs btn-secondary ml-1" id="nextSimilarPage"
                                    title="Next Page">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <button type="button" class="btn btn-sm btn-outline-info view-pdf-btn mr-1" id="fullSimilarBtn"
                                style="display:none;">
                                <i class="fas fa-expand"></i> Full
                            </button>
                            <a id="downloadSimilarBtn" class="btn btn-sm btn-info" href="#" download title="Download Similar Part PDF" style="display:none;">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    </div>
                    <div id="similarPdfContainer" class="rounded border"
                        style="height: 800px; position: relative; background-color: #eee; overflow: auto;">
                        <div id="similarPdfPlaceholder"
                            class="h-100 d-flex flex-column align-items-center justify-content-center text-muted p-4 text-center">
                            <i class="fas fa-file-alt fa-3x mb-3"></i>
                            <p class="mb-0">Select Item to display Similar Part</p>
                            <p class="small mt-2" id="similarStatusText"></p>
                        </div>
                        <canvas id="similarPdfCanvas" class="d-none" style="margin: 0 auto;"></canvas>
                        <div id="similarPdfLoading" class="h-100 d-none align-items-center justify-content-center">
                            <i class="fas fa-spinner fa-spin fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal PDF -->
    <div class="modal fade" id="pdfModal" tabindex="-1" role="dialog" aria-labelledby="pdfModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document" style="max-width: 90%;">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="pdfModalLabel">Preview</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-0">
                    <div
                        class="d-flex justify-content-center py-2 bg-light sticky-top border-bottom align-items-center flex-wrap">
                        <div class="mr-3 mb-2">
                            <button type="button" class="btn btn-dark btn-sm" id="prevPdf">
                                <i class="fas fa-file-pdf"></i> <i class="fas fa-arrow-left"></i>
                            </button>
                            <span id="pdfInfo" class="mx-2 font-weight-bold small">File 1 of ?</span>
                            <button type="button" class="btn btn-dark btn-sm" id="nextPdf">
                                <i class="fas fa-arrow-right"></i> <i class="fas fa-file-pdf"></i>
                            </button>
                        </div>
                        <div class="mr-3 mb-2 border-left pl-3">
                            <button type="button" class="btn btn-secondary btn-sm" id="prevPage">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <span id="pageInfo" class="mx-2 small">Page 1 of ?</span>
                            <button type="button" class="btn btn-secondary btn-sm" id="nextPage">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                        <div class="border-left pl-3 mb-2">
                            <button type="button" class="btn btn-primary btn-sm mr-1" id="pdfZoomIn">
                                <i class="fas fa-search-plus"></i>
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm mr-1" id="pdfZoomReset">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                            <button type="button" class="btn btn-primary btn-sm" id="pdfZoomOut">
                                <i class="fas fa-search-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="text-center bg-dark" style="overflow: auto; max-height: 85vh;">
                        <canvas id="modalPdfCanvas"
                            style="border: 1px solid black; direction: ltr; margin: 10px auto;"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pemindai QR -->
    <div class="modal fade" id="qrScannerModal" tabindex="-1" role="dialog" aria-labelledby="qrScannerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="qrScannerModalLabel"><i class="fas fa-qrcode mr-2"></i>QR Code Scanner</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-0 text-center">
                    <div class="position-relative">
                        <video id="qr-video" class="w-100" autoplay muted playsinline style="border-radius: 8px;"></video>
                        <button type="button" id="toggleFlashBtn" class="btn btn-sm btn-dark position-absolute d-none" style="top: 10px; left: 10px; opacity: 0.7; z-index: 10;">
                            <i class="fas fa-bolt text-white"></i> Flash
                        </button>
                        <button type="button" id="toggleMirrorBtn" class="btn btn-sm btn-dark position-absolute" style="top: 10px; right: 10px; opacity: 0.7; z-index: 10;">
                            <i class="fas fa-arrows-alt-h text-white"></i> Flip
                        </button>
                    </div>
                    <style>
                        #qr-video.mirrored { transform: scaleX(-1) !important; }
                        #zoomContainer { background: rgba(0,0,0,0.5); border-radius: 0 0 8px 8px; }
                        #zoomSlider { height: 6px; cursor: pointer; }
                    </style>
                    <div id="zoomContainer" class="p-2 d-none">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-search-minus text-white mr-2"></i>
                            <input type="range" id="zoomSlider" class="custom-range flex-grow-1" min="1" max="1" step="0.1" value="1">
                            <i class="fas fa-search-plus text-white ml-2"></i>
                        </div>
                    </div>
                    <div id="qr-reader-results" class="p-3 d-none">
                         <div class="spinner-border text-primary" role="status"><span class="sr-only">Loading...</span></div>
                         <p class="mt-2 mb-0">Processing QR data...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Gambar -->
    <div class="modal fade" id="imageModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel">STANDARD</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" class="img-fluid mb-3">
                    <h5 id="modalTitle" class="font-weight-bold"></h5>
                    <p id="modalDescription"></p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/pdf.min.js') }}"></script>
    <script src="{{ asset('js/vendor/qr-scanner.min.js') }}"></script>
    <script src="{{ asset('js/vendor/item-search.js') }}"></script>
    <script src="{{ asset('js/checksheet/plating.js') }}?v={{ time() }}"></script>
    <script>
        $(document).ready(function () {
            window.initPlatingCreate({
                pdfWorkerSrc: "{{ asset('js/vendor/pdf.worker.min.js') }}",
                pdfRoute: "{{ route('items.pdf', ['id' => 'ID_PLACEHOLDER', 'index' => 'INDEX_PLACEHOLDER']) }}",
                itemSearchUrl: "{{ route('items.search-by-part') }}",
                qrUniqueUrl: "{{ route('items.check-qr-unique') }}"
            });
            window.initItemSearch('itemSelect');

            // --- Auto-fill Logic ---
            const lastDataUrl = "{{ route('plating.last_data') }}";

            const itemSelect = document.getElementById('itemSelect');
            const initialsInput = document.getElementById('operatorInitialsInput');

            const injectionDateInput = document.getElementById('injectionDateInput');
            const injectionShiftInput = document.getElementById('injectionShiftInput');
            const injectionInitialsInput = document.getElementById('injectionInitialsInput');

            function debounce(func, wait) {
                let timeout;
                return function() {
                    const context = this,
                        args = arguments;
                    clearTimeout(timeout);
                    timeout = setTimeout(function() {
                        func.apply(context, args);
                    }, wait);
                };
            }

            function fetchLastData() {
                // Jangan timpa data Injection yang sudah dikunci saat Mode Lanjutan Lot aktif
                const continuedEl = document.getElementById('continuedFromIdInput');
                if (continuedEl && continuedEl.value) return;

                const itemId = itemSelect ? itemSelect.value : '';
                const initials = initialsInput ? initialsInput.value : '';

                if (!itemId || !initials) return;

                const params = new URLSearchParams({
                    item_id: itemId,
                    operator_initials: initials
                });

                fetch(lastDataUrl + '?' + params.toString())
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            if (data.injection_date) injectionDateInput.value = data.injection_date;
                            if (data.injection_shift) injectionShiftInput.value = data.injection_shift;
                            if (data.injection_initials && injectionInitialsInput) injectionInitialsInput.value = data.injection_initials;
                            // Meja tidak otomatis terpilih
                        }
                    })
                    .catch(e => console.error('Error fetching last data:', e));
            }

            const debouncedFetch = debounce(() => {
                fetchLastData();
            }, 500);

            if (itemSelect) {
                $(itemSelect).on('change', () => {
                    fetchLastData();
                });
            }
            if (initialsInput) initialsInput.addEventListener('input', debouncedFetch);

            // Initial trigger
            setTimeout(() => {
                if (itemSelect && itemSelect.value) {
                    fetchLastData();
                }
            }, 500);
        });
    </script>
    <script>
        window.platingBalanceConfig = {
            openBalancesUrl: "{{ route('plating.balances.open') }}"
        };
    </script>
    <script src="{{ asset('js/checksheet/plating-lot-guard.js') }}?v={{ filemtime(public_path('js/checksheet/plating-lot-guard.js')) }}"></script>
    <script src="{{ asset('js/checksheet/plating-balance.js') }}?v={{ filemtime(public_path('js/checksheet/plating-balance.js')) }}"></script>
@endpush
