@extends('layouts.admin')

@section('title', 'Plating Checksheet')

@section('content')
<style>
    .table-responsive {
        max-height: none !important;
        overflow-x: auto !important;
        overflow-y: visible !important;
        border: none !important;
        box-shadow: none !important;
    }
    #checksheetTable {
        border-collapse: separate !important;
        border-spacing: 0 !important;
        border: none !important;
        width: 100% !important;
        table-layout: auto !important;
    }
    
    #checksheetTable td, #checksheetTable th {
        border-left: none !important;
        border-right: 1px solid #f1f5f9 !important;
    }

    #checksheetTable tbody td {
        border-bottom: 1px solid #f1f5f9 !important;
        border-top: none !important;
        vertical-align: middle !important;
        color: #334155 !important;
        font-size: 0.60rem !important;
        padding: 2px 4px !important;
        line-height: 1.1 !important;
    }

    /* Global TH sticky setup */
    #checksheetTable > thead > tr > th {
        position: -webkit-sticky !important;
        position: sticky !important;
        background-color: #f8fafc !important;
        background-clip: padding-box !important;
        color: #475569 !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        font-size: 0.58rem !important;
        letter-spacing: 0.1px;
        padding: 3px 5px !important;
        border-left: none !important;
        border-right: 1px solid #e2e8f0 !important;
        border-bottom: 1px solid #e2e8f0 !important;
        vertical-align: middle !important;
        line-height: 1.1 !important;
        white-space: nowrap !important;
        box-shadow: inset 0 -1px 0 #cbd5e1;
    }

    #checksheetTable tbody tr:hover {
        background-color: #f1f5f9 !important;
        transition: background-color 0.2s ease;
    }

    #checksheetTable td.no-export {
        min-width: 0 !important;
        white-space: nowrap !important;
    }
    #checksheetTable .btn {
        min-width: 0 !important;
        padding: 0.1rem 0.3rem !important;
        font-size: 0.58rem !important;
        margin: 0px !important;
    }
    #checksheetTable .badge {
        font-size: 0.58rem !important;
        padding: 0.1rem 0.3rem !important;
    }

    /* Exact sticky heights */
    #checksheetTable > thead > tr:nth-child(1) > th {
        top: 0 !important;
        z-index: 105 !important;
        height: 24px !important;
    }
    #checksheetTable > thead > tr:nth-child(2) > th {
        top: 24px !important; 
        z-index: 104 !important;
        height: 20px !important;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05) !important;
    }
    
    #checksheetTable > thead > tr:nth-child(1) > th[rowspan="2"] {
        top: 0 !important;
        height: 44px !important; /* 24 + 20 */
        z-index: 106 !important;
    }
</style>

    @php
        $currentMenu = \App\Models\AppMenu::where('route', 'plating.index')->first();
        $menuId = $currentMenu ? $currentMenu->id : null;
        $canExport = true; $canEdit = true; $canDelete = true;
        if ($menuId) {
            $canExport = false; $canEdit = false; $canDelete = false;
            if (auth()->user()->role === 'admin') {
                $canExport = true; $canEdit = true; $canDelete = true;
            } else {
                if (auth()->user()->hasPermission($menuId, 'export')) $canExport = true;
                if (auth()->user()->hasPermission($menuId, 'edit')) $canEdit = true;
                if (auth()->user()->hasPermission($menuId, 'delete')) $canDelete = true;
            }
        }
        $plant = request('plant') ?? auth()->user()->plant_id;
        $plantCode = (is_string($plant) && strlen($plant) > 30) ? \App\Models\Plant::where('id', $plant)->value('code') : (string) $plant;
        $plantCode = strtolower($plantCode ?: 'karawang');

        $docHeader = \App\Models\GeneralSetting::getDocHeader('plating', $plantCode, [
            'no_dokumen' => 'QC-KRW-F-0202',
            'tgl_terbit' => '01/01/2026',
            'revisi' => '0',
            'halaman' => '- / -'
        ]);
    @endphp

    <!-- Logo Tersembunyi untuk Ekspor PDF -->
    <img src="{{ asset('master item/ipp.jpg') }}" id="pdf-logo" style="display: none;" alt="Company Logo">

    <div class="card shadow mb-2">
        <div class="card-body p-2">
            <div class="mb-2">
                <table style="width:100%; border-collapse:collapse; border: 1px solid #dee2e6;">
                    <tr>
                        <td style="width:75px; border:1px solid #dee2e6; padding:5px; text-align:center; vertical-align:middle;">
                            <img src="{{ asset('master item/ipp.jpg') }}" alt="IPP Logo" style="max-width:58px; max-height:44px; object-fit:contain;">
                        </td>
                        <td style="border:1px solid #dee2e6; border-left:none; padding:5px 8px; text-align:center; vertical-align:middle;">
                            <h1 class="mb-0 font-weight-bold text-uppercase text-gray-800" style="font-size:0.85rem; letter-spacing:0.3px;">
                                OUTGOING PLATING DATA REPORT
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
                                                    <th style="border:1px solid #dee2e6; padding:3px 2px; font-weight:600; color:#495057; background:#fff; width:28px;">Tgl</th>
                                                    <th style="border:1px solid #dee2e6; padding:3px 6px; font-weight:600; color:#495057; background:#fff; width:120px;">Dibuat</th>
                                                    <th style="border:1px solid #dee2e6; padding:3px 6px; font-weight:600; color:#495057; background:#fff; width:120px;">Diperiksa</th>
                                                    <th style="border:1px solid #dee2e6; padding:3px 6px; font-weight:600; color:#495057; background:#fff; width:120px;">Disetujui</th>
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
            <form action="{{ route('plating.index') }}" method="GET"
                class="d-flex flex-wrap align-items-end bg-white p-2 rounded mb-2 border"
                style="gap: 8px; overflow-x: auto; border-color: #e2e8f0 !important;" id="filterFormPlating">

                {{-- Preserve Context Parameters --}}
                <input type="hidden" name="plant" value="{{ request('plant') }}">
                @if(request('view_mode'))
                    <input type="hidden" name="view_mode" value="{{ request('view_mode') }}">
                @endif

                @php
                    $activePartCustomerType = request('customer') && !request('item_id') ? 'customer' : 'part';
                @endphp
                <!-- 1. Field: Unified Part / Customer -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Part / Customer</label>
                    <div class="d-flex align-items-center rounded bg-white" data-unified-box style="border: 1px solid #cbd5e1; height: 26px;">
                        <select id="filterPartCustomerType" data-unified-switcher class="border-0 font-weight-bold text-dark"
                            style="width: 82px; font-size: 0.68rem; height: 24px; padding: 0 4px; background-color: #f8fafc; border-radius: 3px 0 0 3px; outline: none; cursor: pointer;"
                            title="Filter by Part Name or Customer">
                            <option value="part" {{ $activePartCustomerType !== 'customer' ? 'selected' : '' }}>Part</option>
                            <option value="customer" {{ $activePartCustomerType === 'customer' ? 'selected' : '' }}>Customer</option>
                        </select>
                        <span style="width: 1px; height: 16px; background: #cbd5e1; flex-shrink: 0;"></span>
                        <div id="filterItemWrap" data-switcher-pane="part" style="width: 195px;" class="custom-filter-wrapper unified-ips-field {{ $activePartCustomerType === 'customer' ? 'd-none' : '' }}">
                            <select name="item_id" id="filterItem" class="form-control form-control-sm border-0 shadow-none d-none">
                                <option value="">All Part Names</option>
                                @foreach($items as $item)
                                    <option value="{{ $item->id }}"
                                        data-name="{{ $item->name }}"
                                        data-part-number="{{ $item->part_number }}"
                                        data-customer="{{ $item->customer ?? '' }}"
                                        {{ request('item_id') == $item->id ? 'selected' : '' }}>
                                        {{ $item->name }} {{ $item->part_number ? '- '.$item->part_number : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div id="filterCustomerWrap" data-switcher-pane="customer" style="width: 195px;" class="custom-filter-wrapper unified-ips-field {{ $activePartCustomerType !== 'customer' ? 'd-none' : '' }}">
                            <select name="customer" id="filterCustomer" class="form-control form-control-sm border-0 shadow-none d-none">
                                <option value="">All Customers</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer }}" {{ request('customer') == $customer ? 'selected' : '' }}>{{ $customer }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- 3. Field: Unified Date / Shift / Lot No (QC / Plating / Injection) -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">
                        Date / Shift / Lot No
                    </label>
                    <div class="d-flex align-items-center rounded bg-white overflow-hidden" style="border: 1px solid #cbd5e1; height: 26px;">
                        <select name="date_type" id="filterDateType" class="border-0 font-weight-bold text-dark"
                            style="width: 82px; font-size: 0.68rem; height: 24px; padding: 0 4px; background-color: #f8fafc; outline: none; cursor: pointer;"
                            title="Filter by QC, Plating, or Injection Date & Shift">
                            <option value="qc" {{ !in_array(request('date_type'), ['plating', 'injection'], true) ? 'selected' : '' }}>QC</option>
                            <option value="plating" {{ request('date_type') === 'plating' ? 'selected' : '' }}>Plating</option>
                            @if(request('view_mode') !== 'verifikasi')
                                <option value="injection" {{ request('date_type') === 'injection' ? 'selected' : '' }}>Injection</option>
                            @endif
                        </select>
                        <span style="width: 1px; height: 16px; background: #cbd5e1; flex-shrink: 0;"></span>
                        <input type="date" name="start_date" id="start_date" class="form-control form-control-sm border-0 shadow-none"
                            style="width: 118px; font-size: 0.68rem; height: 24px; padding: 0 4px;" value="{{ request('start_date') }}" title="Start Date">
                        <span class="px-1 text-gray-500 font-weight-bold" style="font-size: 0.68rem;">to</span>
                        <input type="date" name="end_date" id="end_date" class="form-control form-control-sm border-0 shadow-none"
                            style="width: 118px; font-size: 0.68rem; height: 24px; padding: 0 4px;" value="{{ request('end_date') }}" title="End Date">
                        <span style="width: 1px; height: 16px; background: #cbd5e1; flex-shrink: 0;"></span>
                        <select name="shift" id="filterShift" class="border-0 bg-white text-dark"
                            style="width: 74px; font-size: 0.68rem; height: 24px; padding: 0 4px; outline: none; cursor: pointer;" title="Shift">
                            <option value="">All Shift</option>
                            <option value="1" {{ request('shift') == '1' ? 'selected' : '' }}>Shift 1</option>
                            <option value="2" {{ request('shift') == '2' ? 'selected' : '' }}>Shift 2</option>
                            <option value="3" {{ request('shift') == '3' ? 'selected' : '' }}>Shift 3</option>
                        </select>
                        <span style="width: 1px; height: 16px; background: #cbd5e1; flex-shrink: 0;"></span>
                        <input type="text" name="no_lot" id="filterPlatingNoLot" class="form-control form-control-sm border-0 shadow-none text-center text-dark"
                            style="width: 68px; font-size: 0.68rem; height: 24px; padding: 0 6px;" value="{{ request('no_lot') }}"
                            placeholder="Lot No" inputmode="numeric" autocomplete="off" title="Plating Lot No">
                    </div>
                </div>

                <!-- 5. Field: Initials -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Initials</label>
                    <div style="width: 120px;" class="custom-filter-wrapper">
                        <select name="operator_initials" id="filterInisial" class="form-control form-control-sm border-0 shadow-sm d-none">
                            <option value="">All Initials</option>
                            @foreach($initials as $initial)
                                <option value="{{ $initial }}" {{ request('operator_initials') == $initial ? 'selected' : '' }}>{{ $initial }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Field: Approval Type -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Approval Type</label>
                    <div style="width: 125px;" class="custom-filter-wrapper">
                        <select name="approval_method" id="filterApprovalMethod" class="form-control form-control-sm border-0 shadow-sm" style="font-size: 0.70rem; height: 26px;">
                            <option value="">All Types</option>
                            <option value="sampling" {{ request('approval_method') === 'sampling' ? 'selected' : '' }}>Sampling (Blue)</option>
                            <option value="bulk" {{ request('approval_method') === 'bulk' ? 'selected' : '' }}>Bulk (Green)</option>
                        </select>
                    </div>
                </div>

                @if(!empty($isSpvOrAbove) && request('view_mode') !== 'verifikasi')
                <!-- Field: Lot No Traceability (SPV and above only) -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Lot No Traceability</label>
                    <div style="width: 130px;" class="custom-filter-wrapper">
                        <select name="trace_status" id="filterTraceStatus" class="form-control form-control-sm border-0 shadow-sm" style="font-size: 0.70rem; height: 26px;">
                            <option value="">All</option>
                            <option value="connected" {{ request('trace_status') === 'connected' ? 'selected' : '' }}>Connected</option>
                            <option value="unconnected" {{ request('trace_status') === 'unconnected' ? 'selected' : '' }}>Not Connected</option>
                        </select>
                    </div>
                </div>
                @endif

                <!-- Tombol Filter & Reset (Di Samping Inisial dengan 2x Space) -->
                <div class="d-flex align-items-center" style="gap: 4px; align-self: flex-end; margin-bottom: 8px !important; margin-left: 20px;">
                    <style>
                        .custom-filter-wrapper .ips-wrapper { margin-bottom: 0 !important; }
                        .custom-filter-wrapper .ips-input { padding: 2px 18px 2px 6px !important; font-size: 0.68rem !important; border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; height: 26px !important; }
                        .custom-filter-wrapper.unified-ips-field .ips-input { border: 0 !important; border-radius: 0 3px 3px 0 !important; height: 24px !important; }
                        .custom-filter-wrapper .ips-clear { right: 5px; font-size: 10px; }
                        .custom-filter-wrapper { position: relative; top: 0px; }
                        #filterFormPlating label { white-space: nowrap; }
                        #filterFormPlating select.form-control-sm { height: 26px !important; font-size: 0.68rem !important; padding: 2px 8px !important; border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; }
                    </style>
                    <button type="submit" class="btn btn-primary btn-sm shadow-sm rounded-pill px-2 py-1 d-flex align-items-center" style="font-size: 0.68rem; height: 26px;" title="Filter Data">
                        <i class="fas fa-search fa-sm mr-1"></i> Filter
                    </button>
                    <a href="{{ route('plating.index', array_merge(['plant' => request('plant')], request('view_mode') ? ['view_mode' => request('view_mode')] : [])) }}"
                        class="btn btn-secondary btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" style="font-size: 0.68rem; height: 26px;" title="Reset Filter">
                        <i class="fas fa-undo fa-sm mr-1"></i> Reset
                    </a>
                </div>

                @if(request('view_mode') === 'verifikasi')
                <!-- 6. Field: QR Code (Tampilkan HANYA untuk Mode Verifikasi) -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">QR Code</label>
                    <div class="input-group input-group-sm shadow-sm rounded" style="width: 180px;">
                        <input type="text" name="qr_raw" id="filterQrRaw" class="form-control border-0"
                            placeholder="Scan/Type QR..." value="{{ request('qr_raw') }}" style="font-size: 0.70rem; height: 26px;">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-primary border-0" id="btnScanQRIndex" title="Scan QR Code" style="height: 26px; padding: 0 8px;">
                                <i class="fas fa-qrcode"></i>
                            </button>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Tombol Navigasi & Ekspor (Paling Kanan) -->
                <div class="d-flex align-items-center ml-auto" style="gap: 4px; align-self: flex-end; margin-bottom: 8px !important;">
                    @if(request('view_mode') !== 'verifikasi')
                        <button type="button" class="btn btn-sm shadow-sm rounded-pill px-2 py-1 d-flex align-items-center"
                            data-toggle="modal" data-target="#modalPlatingBalances"
                            style="background-color: #2563eb; color: white; font-size: 0.68rem; height: 26px;"
                            title="Manage Balance Part">
                            <i class="fas fa-layer-group mr-1"></i> Balance Part
                        </button>
                        <a href="{{ route('plating.index', array_merge(request()->except('view_mode', 'page'), ['view_mode' => 'verifikasi', 'entry_method' => 'verification', 'plant' => request('plant')])) }}"
                            class="btn btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" title="Verification Results"
                            style="background-color: #6f42c1; color: white; font-size: 0.68rem; height: 26px;">
                            <i class="fas fa-clipboard-check fa-sm mr-1"></i> Verification Results
                        </a>
                    @else
                        <a href="{{ route('plating.index', ['plant' => request('plant')]) }}"
                            class="btn btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" title="Back to Regular Data"
                            style="background-color: #6c757d; color: white; font-size: 0.68rem; height: 26px;">
                            <i class="fas fa-arrow-left fa-sm mr-1"></i> Back
                        </a>
                    @endif
                    <a href="{{ route('plating.daily_recap', ['start_date' => request('start_date') ?: now()->toDateString(), 'plant' => request('plant')]) }}"
                        id="btnDailyRecap"
                        class="btn btn-dark btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" title="Daily Verification Recap"
                        style="font-size: 0.68rem; height: 26px;" target="_blank">
                        <i class="fas fa-list-alt fa-sm mr-1"></i> Recap
                    </a>
                    @if($canExport)
                    <a href="{{ route('plating.print', request()->query()) }}"
                        class="btn btn-sm shadow-sm rounded-pill px-2 py-1 no-loader btn-print-direct d-flex align-items-center" title="Print"
                        style="background-color: #17a589; color: white; font-size: 0.68rem; height: 26px;">
                        <i class="fas fa-print fa-sm mr-1"></i> Print
                    </a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0" id="checksheetTable">
                    <thead>
                        @php
                            $requestPlant = request('plant');
                            $userPlantCode = optional(auth()->user()->plant)->code;
                            if (!empty($requestPlant)) {
                                $plant = \App\Models\Plant::where('code', $requestPlant)->orWhere('id', $requestPlant)->first();
                                $plantContext = strtolower($plant?->code ?? $requestPlant);
                            } else {
                                $plantContext = strtolower(!empty($userPlantCode) ? $userPlantCode : 'karawang');
                            }
                        @endphp
                        <tr class="text-center">
                            @if(auth()->user()->role === 'admin')
                                <th rowspan="2" class="align-middle" style="width: 50px;">
                                    <div class="d-flex flex-column align-items-center justify-content-center">
                                        <span style="font-size: 10px; margin-bottom: 5px; white-space: nowrap;">All (<span id="checkedCountDisplay">0</span>)</span>
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="checkAllRows">
                                            <label class="custom-control-label" for="checkAllRows" style="cursor:pointer;"></label>
                                        </div>
                                    </div>
                                </th>
                            @endif
                            <th rowspan="2" class="align-middle" style="width: 50px;">No</th>
                            @if(request('view_mode') === 'verifikasi')
                                <th rowspan="2" class="align-middle">QR-Code</th>
                                <th rowspan="2" class="bg-light align-middle">Plating<br>(Date / Shift / Lot No)</th>
                                <th rowspan="2" class="bg-light align-middle">Checked<br>(Date / Shift / Initials)</th>
                                <th rowspan="2" class="align-middle">Check Time<br>(Start - Finish / Cycle Time)</th>
                            @else
                                <th rowspan="2" class="bg-light align-middle">Injection<br>(Date / Shift / Initials)</th>
                                <th rowspan="2" class="bg-light align-middle">Plating<br>(Date / Shift / Lot No)</th>
                                <th rowspan="2" class="bg-light align-middle">Checked<br>(Date / Shift / Initials)</th>
                                <th rowspan="2" class="align-middle">Check Time<br>(Start - Finish / Cycle Time)</th>
                            @endif
                            <th rowspan="2" class="align-middle">SAP Code</th>
                            <th rowspan="2" class="align-middle">Item Part / Part No</th>
                            <th rowspan="2" class="align-middle">Customer</th>
                            <th rowspan="2" class="align-middle">Qty<br>(Total / Check)</th>
                            <th rowspan="2" class="align-middle">OK</th>
                            <th rowspan="2" class="align-middle">NG</th>
                            <th colspan="2" class="align-middle">NG Detail</th>
                            <th rowspan="2" class="align-middle d-none">Judgment</th>

                            @if(request('view_mode') !== 'verifikasi')
                                <th colspan="4" class="align-middle">Approval Status</th>
                            @endif
                            <th rowspan="2" class="align-middle">Description</th>
                            @if(request('view_mode') === 'verifikasi' ? auth()->user()->role !== 'inspector' : !in_array(auth()->user()->role, ['inspector']))
                                <th rowspan="2" class="no-export align-middle">Action</th>
                            @endif
                        </tr>
                        <tr class="text-center">
                            <th style="width: 50px; min-width: 40px; white-space: nowrap;">Pcs</th>
                            <th style="white-space: nowrap;">NG Type</th>
                            @if(request('view_mode') !== 'verifikasi')
                                <th style="font-size: 10px; min-width: 120px;">Leader QC</th>
                                <th style="font-size: 10px; min-width: 120px;">Supervisor QC</th>
                                <th style="font-size: 10px; min-width: 120px;">Asst Manager QC</th>
                                <th style="font-size: 10px; min-width: 120px;">Manager QC</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($checksheets as $checksheet)
                            <tr class="text-center">
                                @if(auth()->user()->role === 'admin')
                                    <td class="align-middle text-center">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input row-checkbox" id="checkRow{{ $checksheet->id }}" value="{{ $checksheet->id }}">
                                            <label class="custom-control-label" for="checkRow{{ $checksheet->id }}" style="cursor:pointer;"></label>
                                        </div>
                                    </td>
                                @endif
                                <td class="align-middle">{{ $checksheets->firstItem() + $loop->index }}</td>
                                @if(request('view_mode') === 'verifikasi')
                                    <td class="align-middle">
                                        @if($canExport)
                                        @php
                                            $wipQr    = '-';
                                            $pasangQr = '-';
                                            $cabutQr  = '-';
                                            $qcQr     = $checksheet->qrcode_verifikasi ?: '-';

                                            $rawQr = $checksheet->qrcode;

                                            // Determine if the stored qrcode is CBT format (6 segments, last segment starts with CBT-)
                                            $isCbtFormat = $rawQr && preg_match('/\|CBT-\d+$/', $rawQr);

                                            if ($checksheet->platingCabutSplit && $checksheet->platingCabutSplit->cabutRecord) {
                                                // Found the CBT split record — resolve the full chain
                                                $cabutRec = $checksheet->platingCabutSplit->cabutRecord;
                                                $cabutQr  = $checksheet->platingCabutSplit->generated_qrcode ?: ($isCbtFormat ? $rawQr : '-');
                                                $wipQr    = $cabutRec->pasangRecord ? ($cabutRec->pasangRecord->wip_qrcode ?: '-') : '-';
                                                $pasangQr = $cabutRec->pasangRecord ? ($cabutRec->pasangRecord->generated_qrcode ?: '-') : '-';
                                            } elseif ($isCbtFormat) {
                                                // No split record yet but qrcode looks like CBT — show in Cabut slot
                                                $cabutQr = $rawQr;
                                            } elseif ($rawQr && $qcQr === '-') {
                                                // qrcode is NOT CBT format and no qrcode_verifikasi — treat as QC Verifikasi
                                                $qcQr = $rawQr;
                                            }
                                        @endphp
                                        <button type="button" class="btn btn-sm btn-primary btn-qr-detail" 
                                            data-qr="{{ $checksheet->qrcode }}"
                                            data-part="{{ $checksheet->part_code ?? '-' }}"
                                            data-supplier="{{ $checksheet->supplier_id ?? '-' }}"
                                            data-qty="{{ $checksheet->quantity ?? '-' }}"
                                            data-unique="{{ $checksheet->unique_code_id ?? '-' }}"
                                            data-sap="{{ $checksheet->sap_code ?? '-' }}"
                                            data-qr-wip="{{ $wipQr }}"
                                            data-qr-pasang="{{ $pasangQr }}"
                                            data-qr-cabut="{{ $cabutQr }}"
                                            data-qr-qc="{{ $qcQr }}">
                                            <i class="fas fa-qrcode"></i> View
                                        </button>
                                        @else
                                        <span class="badge badge-light text-muted small"><i class="fas fa-lock mr-1"></i> No Access</span>
                                        @endif
                                    </td>
                                    <td class="align-middle text-nowrap">
                                        @php
                                            $qrHasLot = $checksheet->plating_date && filled($checksheet->plating_shift) && filled($checksheet->no_lot);
                                            $qrLotLabel = ($checksheet->plating_date ? $checksheet->plating_date->format('d-m-Y') : '-')
                                                . ' / ' . ($checksheet->plating_shift ?? '-')
                                                . ' / ' . (filled($checksheet->no_lot) ? $checksheet->no_lot : '-');
                                        @endphp
                                        @if($qrHasLot && ($checksheet->qr_trace_count ?? 0) > 0 && $checksheet->item)
                                            <a href="#"
                                                class="text-dark font-weight-bold btn-trace-lot"
                                                style="text-decoration: underline;"
                                                title="View Production Lot Traceability"
                                                data-date="{{ $checksheet->plating_date->format('Y-m-d') }}"
                                                data-shift="{{ $checksheet->plating_shift }}"
                                                data-lot="{{ $checksheet->no_lot }}"
                                                data-part-name="{{ $checksheet->item->name }}"
                                                data-part-number="{{ $checksheet->item->part_number }}"
                                                data-scope="auto">{{ $qrLotLabel }}</a>
                                        @else
                                            {{ $qrLotLabel }}
                                        @endif
                                    </td>
                                    <td class="align-middle text-nowrap">
                                        {{ \Carbon\Carbon::parse($checksheet->date)->format('d-m-Y') }} / {{ $checksheet->shift }} / {{ strtoupper($checksheet->user->initials ?? $checksheet->operator_initials ?? '-') }}
                                    </td>
                                    @php
                                        $sec = (int) ($checksheet->cycle_time ?? 0);
                                        $ctStr = ($sec > 0) ? (($sec < 60) ? ($sec . 's') : (floor($sec / 60) . 'm' . (($sec % 60 > 0) ? ' ' . ($sec % 60) . 's' : ''))) : '-';
                                    @endphp
                                    <td class="align-middle text-nowrap">
                                        {{ $checksheet->created_at->copy()->subSeconds($sec)->format('H:i') }} - {{ $checksheet->created_at->format('H:i') }} <span class="text-muted">({{ $ctStr }})</span>
                                    </td>
                                @else
                                    <td class="align-middle text-nowrap">
                                        {{ $checksheet->injection_date ? $checksheet->injection_date->format('d-m-Y') : '-' }} / {{ $checksheet->injection_shift ?? '-' }} / {{ strtoupper($checksheet->injection_initials ?? '-') }}
                                    </td>
                                    <td class="align-middle text-nowrap">
                                        @php
                                            $hasBalanceLink = ($checksheet->qty_from_balance ?? 0) > 0 || !empty($checksheet->has_used_leftover);
                                            $canTraceLot = (($checksheet->durability_trace_count ?? 0) > 0 || $hasBalanceLink) && $checksheet->item && $checksheet->plating_date && $checksheet->plating_shift && filled($checksheet->no_lot);
                                        @endphp
                                        @if($canTraceLot)
                                            <a href="#"
                                                class="text-dark font-weight-bold btn-trace-lot"
                                                style="text-decoration: underline;"
                                                title="View Production Lot & Balance Part Traceability"
                                                data-date="{{ $checksheet->plating_date->format('Y-m-d') }}"
                                                data-shift="{{ $checksheet->plating_shift }}"
                                                data-lot="{{ $checksheet->no_lot }}"
                                                data-part-name="{{ $checksheet->item->name }}"
                                                data-part-number="{{ $checksheet->item->part_number }}"
                                                data-scope="auto">{{ $checksheet->plating_date->format('d-m-Y') }} / {{ $checksheet->plating_shift }} / {{ $checksheet->no_lot }}</a>
                                        @else
                                            {{ $checksheet->plating_date ? $checksheet->plating_date->format('d-m-Y') : '-' }} / {{ $checksheet->plating_shift ?? '-' }} / {{ filled($checksheet->no_lot) ? $checksheet->no_lot : '-' }}
                                        @endif
                                    </td>
                                    <td class="align-middle text-nowrap">
                                        {{ \Carbon\Carbon::parse($checksheet->date)->format('d-m-Y') }} / {{ $checksheet->shift }} / {{ strtoupper($checksheet->user->initials ?? $checksheet->operator_initials ?? '-') }}
                                    </td>
                                    @php
                                        $sec = (int) ($checksheet->cycle_time ?? 0);
                                        $ctStr = ($sec > 0) ? (($sec < 60) ? ($sec . 's') : (floor($sec / 60) . 'm' . (($sec % 60 > 0) ? ' ' . ($sec % 60) . 's' : ''))) : '-';
                                    @endphp
                                    <td class="align-middle text-nowrap">
                                        {{ $checksheet->created_at->copy()->subSeconds($sec)->format('H:i') }} - {{ $checksheet->created_at->format('H:i') }} <span class="text-muted">({{ $ctStr }})</span>
                                    </td>
                                @endif
                                <td class="align-middle text-nowrap">{{ $checksheet->item->sap_code ?? '-' }}</td>
                                <td class="align-middle text-left text-nowrap">
                                    <span class="font-weight-bold text-gray-800">{{ $checksheet->item->name ?? '-' }}</span><br>
                                    <small class="text-muted">{{ $checksheet->item->part_number ?? '-' }}</small>
                                </td>
                                <td class="align-middle text-nowrap">{{ $checksheet->item->customer ?? '-' }}</td>
                                <td class="align-middle">{{ $checksheet->total_qty }}</td>
                                <td class="align-middle text-success font-weight-bold">
                                    {{ $checksheet->total_ok }}
                                    @if(($checksheet->qty_from_balance ?? 0) > 0)
                                        <div class="text-dark font-weight-normal text-nowrap" style="font-size: 0.52rem; line-height: 1.05;"
                                            title="Termasuk {{ $checksheet->qty_from_balance }} pcs dari Balance Part lot sebelumnya">
                                            (+{{ $checksheet->qty_from_balance }})
                                        </div>
                                    @endif
                                </td>
                                <td class="align-middle text-danger font-weight-bold">{{ $checksheet->total_ng }}</td>

                                @php
                                    $defectsData = is_array($checksheet->defects) ? $checksheet->defects : json_decode($checksheet->defects, true);
                                    $pcsLines = [];
                                    $nameLines = [];

                                    if (is_array($defectsData)) {
                                        foreach ($defectsData as $d) {
                                            if (is_array($d) && isset($d['type'])) {
                                                $qty = $d['qty'] ?? 1;
                                                $pcsLines[] = $qty;
                                                $nameLines[] = $d['type'];
                                            } elseif (is_string($d)) {
                                                $pcsLines[] = 1;
                                                $nameLines[] = $d;
                                            }
                                        }
                                    }
                                @endphp

                                <td class="align-middle text-center" style="width: 45px; min-width: 45px; padding: 2px 4px !important;">
                                    @if(count($pcsLines) > 0)
                                        <span class="text-danger font-weight-bold" style="font-size: 0.68rem; line-height: 1.1; display: block;">{!! implode('<br>', $pcsLines) !!}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="align-middle text-center text-nowrap" style="min-width: 70px; padding: 2px 4px !important;">
                                    @if(count($nameLines) > 0)
                                        <span class="text-danger font-weight-bold" style="font-size: 0.68rem; line-height: 1.1; display: block;">{!! implode('<br>', $nameLines) !!}</span>
                                    @else
                                        -
                                    @endif
                                </td>

                                <td class="align-middle d-none">
                                    @if($checksheet->qrcode)
                                        <span class="badge badge-pill px-3 py-1 font-weight-bold" 
                                            style="background-color: {{ $checksheet->judgment == 'OK' ? '#1cc88a' : '#e74a3b' }}; color: white; font-size: 0.7rem;">
                                            {{ $checksheet->judgment }}
                                        </span>
                                    @else
                                        <span class="text-muted font-weight-bold">-</span>
                                    @endif
                                </td>

                                @if(request('view_mode') !== 'verifikasi')
                                {{-- Karu QC --}}
                                <td class="align-middle text-center" style="white-space: nowrap; min-width: 120px;">
                                    {!! \App\Helpers\ApprovalHelper::renderApprovalBadgeHtml($checksheet, 'karu_qc', $checksheet->kashift_qc, $checksheet->kashift_approved_at, $checksheet->rejection_remarks) !!}
                                </td>

                                {{-- Supervisor QC --}}
                                <td class="align-middle text-center" style="white-space: nowrap; min-width: 120px;">
                                    {!! \App\Helpers\ApprovalHelper::renderApprovalBadgeHtml($checksheet, 'supervisor', $checksheet->supervisor_qc, $checksheet->supervisor_approved_at, $checksheet->rejection_remarks) !!}
                                </td>

                                {{-- Asst Manager QC --}}
                                <td class="align-middle text-center" style="white-space: nowrap; min-width: 120px;">
                                    {!! \App\Helpers\ApprovalHelper::renderApprovalBadgeHtml($checksheet, 'asst_manager', $checksheet->asst_manager_qc, $checksheet->asst_manager_approved_at, $checksheet->rejection_remarks) !!}
                                </td>

                                {{-- Manager QC --}}
                                <td class="align-middle text-center" style="white-space: nowrap; min-width: 120px;">
                                    {!! \App\Helpers\ApprovalHelper::renderApprovalBadgeHtml($checksheet, 'manager', $checksheet->manager_qc, $checksheet->manager_approved_at, $checksheet->rejection_remarks) !!}
                                </td>
                                @endif {{-- end view_mode !== verifikasi --}}

                                <td class="align-middle">
                                    @if($checksheet->rejection_remarks)
                                        <div class="text-danger font-weight-bold">
                                            <i class="fas fa-exclamation-triangle"></i> REJECTED
                                        </div>
                                        <small class="text-muted">{{ $checksheet->rejection_remarks }}</small>
                                    @else
                                        @if($checksheet->next_proses)
                                            <div class="mb-1">
                                                <span class="badge badge-danger px-2 py-1">
                                                    <i class="fas fa-exclamation-circle"></i>
                                                    RED LABEL: {{ $checksheet->next_proses }}
                                                </span>
                                            </div>
                                        @endif
                                        {!! str_replace('[SORTIR_CLOSED]', '<span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle"></i> STATUS: CLOSE</span>', e($checksheet->remarks)) !!}
                                    @endif
                                </td>

                                @if(request('view_mode') === 'verifikasi' ? auth()->user()->role !== 'inspector' : !in_array(auth()->user()->role, ['inspector']))
                                    <td class="align-middle text-center text-nowrap no-export" style="{{ auth()->user()->role === 'admin' ? 'width: 50px;' : 'min-width: 170px;' }}">
                                        @php
                                            $user = auth()->user();
                                            $isAdmin = $user->role === 'admin';

                                            $kashiftApproved = !empty($checksheet->kashift_qc) && $checksheet->kashift_qc !== 'REJECTED';
                                            $supervisorApproved = !empty($checksheet->supervisor_qc) && $checksheet->supervisor_qc !== 'REJECTED';
                                            $asstApproved = !empty($checksheet->asst_manager_qc) && $checksheet->asst_manager_qc !== 'REJECTED';

                                            $canApproveKaru = ($user->role === 'karu_qc' || $isAdmin) && (!$checksheet->kashift_qc || $checksheet->kashift_qc === 'REJECTED');
                                            $canApproveSupervisor = ($user->role === 'supervisor' || $isAdmin) && (!$checksheet->supervisor_qc || $checksheet->supervisor_qc === 'REJECTED') && $kashiftApproved;
                                            $canApproveAsst = ($user->role === 'asst_manager' || $isAdmin) && (!$checksheet->asst_manager_qc || $checksheet->asst_manager_qc === 'REJECTED') && $supervisorApproved;
                                            $canApproveManager = ($user->role === 'manager' || $isAdmin) && (!$checksheet->manager_qc || $checksheet->manager_qc === 'REJECTED') && $asstApproved;

                                            $showEdit = (request('view_mode') === 'verifikasi' || $canEdit);
                                            $showDel = (request('view_mode') === 'verifikasi' || $canDelete);
                                            $statusUrl = $isAdmin ? route('plating.edit_approval', array_merge(['id' => $checksheet->id], request()->all())) : null;
                                        @endphp

                                        @if(request('view_mode') !== 'verifikasi' && $loop->first)
                                            @include('partials.bulk_approve_button')
                                        @endif

                                        {{-- Non-Admin Roles: Show Inline Approve/Reject Button for User's Own Role --}}
                                        @if(request('view_mode') !== 'verifikasi' && !$isAdmin)
                                            @if($user->role === 'karu_qc' && $canApproveKaru)
                                                <form action="{{ route('plating.approve', array_merge(['id' => $checksheet->id, 'type' => 'karu_qc'], request()->all())) }}" method="POST" class="d-inline ajax-form">
                                                    @csrf
                                                    <input type="hidden" name="approval_method" value="sampling">
                                                    <input type="hidden" name="page" value="{{ request('page') }}">
                                                    <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                    <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                    <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                    <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                    <input type="hidden" name="search" value="{{ request('search') }}">
                                                    <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                    <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                    <button type="submit" class="btn btn-success btn-sm m-1" title="Approve (Leader QC)">
                                                        <i class="fas fa-check"></i> Approve Leader QC
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-danger btn-sm m-1" title="Reject (Leader QC)" data-toggle="modal" data-target="#rejectModal{{ $checksheet->id }}karu_qc">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            @elseif($user->role === 'supervisor' && $canApproveSupervisor)
                                                <form action="{{ route('plating.approve', array_merge(['id' => $checksheet->id, 'type' => 'supervisor'], request()->all())) }}" method="POST" class="d-inline ajax-form">
                                                    @csrf
                                                    <input type="hidden" name="approval_method" value="sampling">
                                                    <input type="hidden" name="page" value="{{ request('page') }}">
                                                    <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                    <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                    <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                    <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                    <input type="hidden" name="search" value="{{ request('search') }}">
                                                    <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                    <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                    <button type="submit" class="btn btn-success btn-sm m-1" title="Approve (SPV)">
                                                        <i class="fas fa-check"></i> Approve SPV
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-danger btn-sm m-1" title="Reject (SPV)" data-toggle="modal" data-target="#rejectModal{{ $checksheet->id }}supervisor">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            @elseif($user->role === 'asst_manager' && $canApproveAsst)
                                                <form action="{{ route('plating.approve', array_merge(['id' => $checksheet->id, 'type' => 'asst_manager'], request()->all())) }}" method="POST" class="d-inline ajax-form">
                                                    @csrf
                                                    <input type="hidden" name="approval_method" value="sampling">
                                                    <input type="hidden" name="page" value="{{ request('page') }}">
                                                    <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                    <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                    <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                    <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                    <input type="hidden" name="search" value="{{ request('search') }}">
                                                    <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                    <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                    <button type="submit" class="btn btn-success btn-sm m-1" title="Approve (AM)">
                                                        <i class="fas fa-check"></i> Approve AM
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-danger btn-sm m-1" title="Reject (AM)" data-toggle="modal" data-target="#rejectModal{{ $checksheet->id }}asst_manager">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            @elseif($user->role === 'manager' && $canApproveManager)
                                                <form action="{{ route('plating.approve', array_merge(['id' => $checksheet->id, 'type' => 'manager'], request()->all())) }}" method="POST" class="d-inline ajax-form">
                                                    @csrf
                                                    <input type="hidden" name="approval_method" value="sampling">
                                                    <input type="hidden" name="page" value="{{ request('page') }}">
                                                    <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                    <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                    <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                    <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                    <input type="hidden" name="search" value="{{ request('search') }}">
                                                    <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                    <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                    <button type="submit" class="btn btn-success btn-sm m-1" title="Approve (MGR)">
                                                        <i class="fas fa-check"></i> Approve MGR
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-danger btn-sm m-1" title="Reject (MGR)" data-toggle="modal" data-target="#rejectModal{{ $checksheet->id }}manager">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            @endif
                                        @endif

                                        {{-- 3-Dots Dropdown Menu --}}
                                        <div class="dropdown d-inline-block">
                                            <button class="btn btn-light btn-sm border shadow-sm" type="button"
                                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                                    style="width:32px;height:32px;border-radius:8px;padding:0;" title="Action Options">
                                                <i class="fas fa-ellipsis-v text-secondary"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right shadow border-0" style="border-radius:8px;min-width:180px;">
                                                @if(request('view_mode') !== 'verifikasi' && $isAdmin)
                                                    {{-- Approve Leader QC (Admin Only in Dropdown) --}}
                                                    @if($canApproveKaru)
                                                        <form action="{{ route('plating.approve', array_merge(['id' => $checksheet->id, 'type' => 'karu_qc'], request()->all())) }}" method="POST" class="d-inline w-100 ajax-form">
                                                            @csrf
                                                            <input type="hidden" name="approval_method" value="sampling">
                                                            <input type="hidden" name="page" value="{{ request('page') }}">
                                                            <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                            <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                            <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                            <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                            <input type="hidden" name="search" value="{{ request('search') }}">
                                                            <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                            <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                            <button type="submit" class="dropdown-item text-success font-weight-bold">
                                                                <i class="fas fa-check-circle text-success fa-fw mr-2"></i> Approve Leader QC
                                                            </button>
                                                        </form>
                                                        <button type="button" class="dropdown-item text-danger font-weight-bold" data-toggle="modal" data-target="#rejectModal{{ $checksheet->id }}karu_qc">
                                                            <i class="fas fa-times-circle text-danger fa-fw mr-2"></i> Reject Leader QC
                                                        </button>
                                                        <div class="dropdown-divider"></div>
                                                    @endif

                                                    {{-- Approve Supervisor (Admin Only in Dropdown) --}}
                                                    @if($canApproveSupervisor)
                                                        <form action="{{ route('plating.approve', array_merge(['id' => $checksheet->id, 'type' => 'supervisor'], request()->all())) }}" method="POST" class="d-inline w-100 ajax-form">
                                                            @csrf
                                                            <input type="hidden" name="approval_method" value="sampling">
                                                            <input type="hidden" name="page" value="{{ request('page') }}">
                                                            <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                            <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                            <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                            <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                            <input type="hidden" name="search" value="{{ request('search') }}">
                                                            <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                            <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                            <button type="submit" class="dropdown-item text-success font-weight-bold">
                                                                <i class="fas fa-check-circle text-success fa-fw mr-2"></i> Approve SPV
                                                            </button>
                                                        </form>
                                                        <button type="button" class="dropdown-item text-danger font-weight-bold" data-toggle="modal" data-target="#rejectModal{{ $checksheet->id }}supervisor">
                                                            <i class="fas fa-times-circle text-danger fa-fw mr-2"></i> Reject SPV
                                                        </button>
                                                        <div class="dropdown-divider"></div>
                                                    @endif

                                                    {{-- Approve Asst Manager (Admin Only in Dropdown) --}}
                                                    @if($canApproveAsst)
                                                        <form action="{{ route('plating.approve', array_merge(['id' => $checksheet->id, 'type' => 'asst_manager'], request()->all())) }}" method="POST" class="d-inline w-100 ajax-form">
                                                            @csrf
                                                            <input type="hidden" name="approval_method" value="sampling">
                                                            <input type="hidden" name="page" value="{{ request('page') }}">
                                                            <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                            <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                            <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                            <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                            <input type="hidden" name="search" value="{{ request('search') }}">
                                                            <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                            <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                            <button type="submit" class="dropdown-item text-success font-weight-bold">
                                                                <i class="fas fa-check-circle text-success fa-fw mr-2"></i> Approve AM
                                                            </button>
                                                        </form>
                                                        <button type="button" class="dropdown-item text-danger font-weight-bold" data-toggle="modal" data-target="#rejectModal{{ $checksheet->id }}asst_manager">
                                                            <i class="fas fa-times-circle text-danger fa-fw mr-2"></i> Reject AM
                                                        </button>
                                                        <div class="dropdown-divider"></div>
                                                    @endif

                                                    {{-- Approve Manager (Admin Only in Dropdown) --}}
                                                    @if($canApproveManager)
                                                        <form action="{{ route('plating.approve', array_merge(['id' => $checksheet->id, 'type' => 'manager'], request()->all())) }}" method="POST" class="d-inline w-100 ajax-form">
                                                            @csrf
                                                            <input type="hidden" name="approval_method" value="sampling">
                                                            <input type="hidden" name="page" value="{{ request('page') }}">
                                                            <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                            <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                            <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                            <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                            <input type="hidden" name="search" value="{{ request('search') }}">
                                                            <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                            <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                            <button type="submit" class="dropdown-item text-success font-weight-bold">
                                                                <i class="fas fa-check-circle text-success fa-fw mr-2"></i> Approve MGR
                                                            </button>
                                                        </form>
                                                        <button type="button" class="dropdown-item text-danger font-weight-bold" data-toggle="modal" data-target="#rejectModal{{ $checksheet->id }}manager">
                                                            <i class="fas fa-times-circle text-danger fa-fw mr-2"></i> Reject MGR
                                                        </button>
                                                        <div class="dropdown-divider"></div>
                                                    @endif

                                                    @if($statusUrl)
                                                        <a href="{{ $statusUrl }}" class="dropdown-item no-loader btn-status-modal">
                                                            <i class="fas fa-user-check text-info fa-fw mr-2"></i> Approval Status
                                                        </a>
                                                        <div class="dropdown-divider"></div>
                                                    @endif
                                                @endif

                                                @if(request('view_mode') === 'verifikasi' && !empty($canManageQrLot))
                                                    <button type="button" class="dropdown-item text-primary font-weight-bold btn-edit-qr-lot"
                                                        data-id="{{ $checksheet->id }}"
                                                        data-url="{{ route('plating.update_qr_lot', $checksheet->id) }}"
                                                        data-part="{{ $checksheet->item->name ?? '-' }}"
                                                        data-unique="{{ $checksheet->unique_code_id ?? '-' }}"
                                                        data-date="{{ $checksheet->plating_date ? $checksheet->plating_date->format('Y-m-d') : '' }}"
                                                        data-shift="{{ $checksheet->plating_shift ?? '' }}"
                                                        data-lot="{{ $checksheet->no_lot ?? '' }}">
                                                        <i class="fas fa-tag fa-fw mr-2"></i> Ubah No Lot
                                                    </button>
                                                    <div class="dropdown-divider"></div>
                                                @endif

                                                @if(request('view_mode') !== 'verifikasi' && !empty($checksheet->is_qr_queue_open))
                                                    <button type="button" class="dropdown-item text-dark font-weight-bold btn-close-qr-queue"
                                                        data-url="{{ route('plating.close_qr_queue') }}"
                                                        data-item-id="{{ $checksheet->item_id }}"
                                                        data-date="{{ $checksheet->plating_date ? $checksheet->plating_date->format('Y-m-d') : '' }}"
                                                        data-shift="{{ $checksheet->plating_shift }}"
                                                        data-lot="{{ $checksheet->no_lot }}"
                                                        data-part="{{ $checksheet->item->name ?? '-' }}">
                                                        <i class="fas fa-check-double text-secondary fa-fw mr-2"></i> Tutup Antrean QR
                                                    </button>
                                                    <div class="dropdown-divider"></div>
                                                @endif

                                                @if($showEdit)
                                                    <a href="{{ route('plating.edit', array_merge(['id' => $checksheet->id], request()->all())) }}" class="dropdown-item no-loader btn-edit-modal">
                                                        <i class="fas fa-edit text-warning fa-fw mr-2"></i> Edit
                                                    </a>
                                                @endif

                                                @if($showDel)
                                                    @if(request('view_mode') === 'verifikasi' && !empty($canManageQrLot))
                                                    <button type="button" class="dropdown-item text-primary font-weight-bold btn-edit-qr-lot"
                                                        data-id="{{ $checksheet->id }}"
                                                        data-url="{{ route('plating.update_qr_lot', $checksheet->id) }}"
                                                        data-part="{{ $checksheet->item->name ?? '-' }}"
                                                        data-unique="{{ $checksheet->unique_code_id ?? '-' }}"
                                                        data-date="{{ $checksheet->plating_date ? $checksheet->plating_date->format('Y-m-d') : '' }}"
                                                        data-shift="{{ $checksheet->plating_shift ?? '' }}"
                                                        data-lot="{{ $checksheet->no_lot ?? '' }}">
                                                        <i class="fas fa-tag fa-fw mr-2"></i> Ubah No Lot
                                                    </button>
                                                    <div class="dropdown-divider"></div>
                                                @endif

                                                @if(request('view_mode') !== 'verifikasi' && !empty($checksheet->is_qr_queue_open))
                                                    <button type="button" class="dropdown-item text-dark font-weight-bold btn-close-qr-queue"
                                                        data-url="{{ route('plating.close_qr_queue') }}"
                                                        data-item-id="{{ $checksheet->item_id }}"
                                                        data-date="{{ $checksheet->plating_date ? $checksheet->plating_date->format('Y-m-d') : '' }}"
                                                        data-shift="{{ $checksheet->plating_shift }}"
                                                        data-lot="{{ $checksheet->no_lot }}"
                                                        data-part="{{ $checksheet->item->name ?? '-' }}">
                                                        <i class="fas fa-check-double text-secondary fa-fw mr-2"></i> Tutup Antrean QR
                                                    </button>
                                                    <div class="dropdown-divider"></div>
                                                @endif

                                                @if($showEdit) <div class="dropdown-divider"></div> @endif
                                                    <form action="{{ route('plating.destroy', array_merge(['id' => $checksheet->id], request()->all())) }}" method="POST" class="d-inline w-100">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger btn-delete w-100 text-left">
                                                            <i class="fas fa-trash fa-fw mr-2"></i> Delete
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                </table>
            </div>
            <div class="mt-4">
                {{ $checksheets->withQueryString()->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Edit -->
    <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Plating Checksheet</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="editModalBody">
                    @include('partials.modal_skeleton', ['type' => 'edit-form'])
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Status -->
    <div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-labelledby="statusModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="statusModalLabel">Edit Approval Status</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="statusModalBody">
                    @include('partials.modal_skeleton', ['type' => 'detail'])
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Penolakan -->
    @foreach($checksheets as $cs)
        @foreach(['karu_qc', 'supervisor', 'asst_manager', 'manager'] as $rejectType)
            <div class="modal fade" id="rejectModal{{ $cs->id }}{{ $rejectType }}" tabindex="-1" role="dialog"
                aria-labelledby="rejectModalLabel{{ $cs->id }}{{ $rejectType }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title" id="rejectModalLabel{{ $cs->id }}{{ $rejectType }}">
                                <i class="fas fa-exclamation-triangle mr-2"></i>Rejection Confirmation
                            </h5>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form action="{{ route('plating.reject', ['id' => $cs->id, 'type' => $rejectType]) }}" method="POST">
                            @csrf
                            <div class="modal-body">
                                <div class="alert alert-warning">
                                    <i class="fas fa-info-circle"></i> Anda akan menolak checksheet ini sebagai
                                    <strong>{{ ucfirst(str_replace('_', ' ', $rejectType)) }}</strong>
                                </div>
                                <div class="form-group">
                                    <label for="rejection_remarks{{ $cs->id }}{{ $rejectType }}" class="font-weight-bold">
                                        Rejection Reason <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control" id="rejection_remarks{{ $cs->id }}{{ $rejectType }}"
                                        name="rejection_remarks" rows="4"
                                        placeholder="Enter rejection reason (minimum 10 characters)" required minlength="10"
                                        maxlength="500"></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger btn-confirm-reject">Reject Checksheet</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @endforeach

    {{-- Modal Traceability QR Code --}}
    <div class="modal fade" id="qrModal" tabindex="-1" role="dialog" aria-labelledby="qrModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light py-2">
                    <h6 class="modal-title font-weight-bold text-dark" id="qrModalLabel">
                        <i class="fas fa-route text-primary mr-2"></i>QR Code Traceability
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <style>
                        .trace-h-item { position: relative; padding: 15px; border-radius: 8px; background: #fff; border: 1px solid #e3e6f0; box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1); height: 100%; display: flex; flex-direction: column; }
                        .trace-h-header { display: flex; align-items: center; margin-bottom: 10px; }
                        .trace-badge { width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: bold; background-color: #858796; color: white; margin-right: 8px; flex-shrink: 0; }
                        .trace-title { font-size: 0.85rem; font-weight: 700; margin: 0; line-height: 1.2; color: #5a5c69; }
                        .qr-code-box { background: #f8f9fc; border: 1px dashed #d1d3e2; padding: 5px; border-radius: 4px; margin-bottom: 12px; }
                        .qr-string { font-size: 0.65rem; color: #6e707e; word-break: break-all; display: block; text-align: center; }
                        .trace-info { font-size: 0.75rem; flex-grow: 1; display: flex; flex-direction: column; gap: 6px; }
                        .trace-row { display: flex; justify-content: space-between; border-bottom: 1px solid #f8f9fc; padding-bottom: 3px; }
                        .trace-row:last-child { border-bottom: none; }
                        .trace-label { color: #858796; font-weight: 600; width: 40%; }
                        .trace-val { color: #3a3b45; font-weight: 700; width: 60%; text-align: right; word-break: break-word; }
                        .arrow-connector { position: absolute; top: 40%; right: -15px; z-index: 10; color: #d1d3e2; font-size: 20px; transform: translateY(-50%); }
                    </style>
                    <div class="row position-relative">
                        {{-- STAGE 1 --}}
                        <div class="col-md-3 px-2 mb-3 mb-md-0 position-relative">
                            <div class="trace-h-item step-1">
                                <div class="trace-h-header">
                                    <div class="trace-badge">1</div>
                                    <h6 class="trace-title">WIP / Injection</h6>
                                </div>
                                <div class="qr-code-box">
                                    <code id="modal-trace-wip" class="qr-string">-</code>
                                </div>
                                <div id="trace-detail-wip" class="trace-info d-none">
                                    <div class="trace-row"><div class="trace-label">Part Code</div><div id="trace-wip-part" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">PO</div><div id="trace-wip-po" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Qty</div><div id="trace-wip-qty" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Lot/Unq</div><div id="trace-wip-lot" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">SAP</div><div id="trace-wip-sap" class="trace-val">-</div></div>
                                </div>
                            </div>
                            <div class="arrow-connector d-none d-md-block"><i class="fas fa-chevron-right"></i></div>
                        </div>

                        {{-- STAGE 2 --}}
                        <div class="col-md-3 px-2 mb-3 mb-md-0 position-relative">
                            <div class="trace-h-item step-2">
                                <div class="trace-h-header">
                                    <div class="trace-badge">2</div>
                                    <h6 class="trace-title">Plating Pasang</h6>
                                </div>
                                <div class="qr-code-box">
                                    <code id="modal-trace-pasang" class="qr-string">-</code>
                                </div>
                                <div id="trace-detail-pasang" class="trace-info d-none">
                                    <div class="trace-row" style="display:none;"><div class="trace-label">Part Code</div><div id="trace-pasang-part" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Lot ID</div><div id="trace-pasang-lot" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Unique</div><div id="trace-pasang-unique" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Date/Shf</div><div class="trace-val"><span id="trace-pasang-date">-</span> <small>(<span id="trace-pasang-ops">-</span>)</small></div></div>
                                    <div class="trace-row"><div class="trace-label">Qty</div><div id="trace-pasang-qty" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">JIG</div><div id="trace-pasang-jig" class="trace-val">-</div></div>
                                </div>
                            </div>
                            <div class="arrow-connector d-none d-md-block"><i class="fas fa-chevron-right"></i></div>
                        </div>

                        {{-- STAGE 3 --}}
                        <div class="col-md-3 px-2 mb-3 mb-md-0 position-relative">
                            <div class="trace-h-item step-3">
                                <div class="trace-h-header">
                                    <div class="trace-badge">3</div>
                                    <h6 class="trace-title">Plating Cabut</h6>
                                </div>
                                <div class="qr-code-box">
                                    <code id="modal-trace-cabut" class="qr-string">-</code>
                                </div>
                                <div id="trace-detail-cabut" class="trace-info d-none">
                                    <div class="trace-row" style="display:none;"><div class="trace-label">Part</div><div id="trace-cabut-part" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">PO</div><div id="trace-cabut-po" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Date/Shf</div><div class="trace-val"><span id="trace-cabut-date">-</span> <small>(<span id="trace-cabut-ops">-</span>)</small></div></div>
                                    <div class="trace-row"><div class="trace-label">Bucket</div><div id="trace-cabut-bucket" class="trace-val text-success">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Qty Orig</div><div id="trace-cabut-qty-orig" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Qty Split</div><div id="trace-cabut-qty-split" class="trace-val text-success">-</div></div>
                                </div>
                            </div>
                            <div class="arrow-connector d-none d-md-block"><i class="fas fa-chevron-right"></i></div>
                        </div>

                        {{-- STAGE 4 --}}
                        <div class="col-md-3 px-2 mb-0">
                            <div class="trace-h-item step-4">
                                <div class="trace-h-header">
                                    <div class="trace-badge">4</div>
                                    <h6 class="trace-title text-dark">QC Verification</h6>
                                </div>
                                <div class="qr-code-box">
                                    <code id="modal-trace-qc" class="qr-string">-</code>
                                </div>
                                <div id="trace-detail-qc" class="trace-info d-none">
                                    <div class="trace-row"><div class="trace-label">Part</div><div id="trace-qc-part" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">PO</div><div id="trace-qc-po" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Qty</div><div id="trace-qc-qty" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">Lot/Unq</div><div id="trace-qc-lot" class="trace-val">-</div></div>
                                    <div class="trace-row"><div class="trace-label">SAP</div><div id="trace-qc-sap" class="trace-val">-</div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@include('components.lot_traceability_modal')

    {{-- Modal Koreksi No Lot Verifikasi QR (Karu / SPV / Admin) --}}
    @if(!empty($canManageQrLot))
    <div class="modal fade" id="editQrLotModal" tabindex="-1" role="dialog" aria-labelledby="editQrLotModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <h5 class="modal-title font-weight-bold text-gray-800 mb-0" id="editQrLotModalLabel" style="font-size: 0.95rem;">
                        Ubah No Lot Verifikasi QR
                    </h5>
                    <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editQrLotForm" novalidate>
                    <div class="modal-body px-4 py-3" style="background-color: #f8fafc;">
                        <div class="bg-white rounded border p-2 mb-3 small text-gray-700">
                            <div><strong>Part:</strong> <span id="editQrLotPartLabel">-</span></div>
                            <div><strong>Unique ID:</strong> <code id="editQrLotUniqueLabel" class="text-dark">-</code></div>
                        </div>
                        <div class="form-group mb-2">
                            <label for="editQrLotDate" class="small font-weight-bold text-gray-700 mb-1">Tanggal Produksi Plating <span class="text-danger">*</span></label>
                            <input type="date" id="editQrLotDate" name="plating_date" class="form-control form-control-sm border-0 shadow-sm" required>
                        </div>
                        <div class="form-row">
                            <div class="col-md-6 form-group mb-0">
                                <label for="editQrLotShift" class="small font-weight-bold text-gray-700 mb-1">Shift Produksi <span class="text-danger">*</span></label>
                                <select id="editQrLotShift" name="plating_shift" class="form-control form-control-sm border-0 shadow-sm" required>
                                    <option value="">Pilih Shift</option>
                                    <option value="1">Shift 1</option>
                                    <option value="2">Shift 2</option>
                                    <option value="3">Shift 3</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group mb-0">
                                <label for="editQrLotNo" class="small font-weight-bold text-gray-700 mb-1">No Lot (Angka) <span class="text-danger">*</span></label>
                                <input type="text" id="editQrLotNo" name="no_lot" class="form-control form-control-sm border-0 shadow-sm" inputmode="numeric" pattern="[0-9]*" maxlength="50" placeholder="Contoh: 27" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white border-top py-2 px-4">
                        <button type="button" class="btn btn-light border btn-sm px-3" data-dismiss="modal">Batal</button>
                        <button type="submit" id="btnSaveQrLot" class="btn btn-primary btn-sm px-3 shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan Lot
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/item-search.js') }}?v={{ filemtime(public_path('js/vendor/item-search.js')) }}"></script>
    <script src="{{ asset('js/vendor/qr-scanner.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/checksheet/plating.js') }}?v={{ filemtime(public_path('js/checksheet/plating.js')) }}"></script>
    <script src="{{ asset('js/checksheet/plating-lot-guard.js') }}?v={{ filemtime(public_path('js/checksheet/plating-lot-guard.js')) }}"></script>
    <script src="{{ asset('js/traceability/lot-trace.js') }}?v={{ filemtime(public_path('js/traceability/lot-trace.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            window.initPlatingIndex({
                indexRoute: "{{ route('plating.index') }}",
                qrScannerModalId: '#qrScannerModal',
                btnScanId: '#btnScanQRIndex',
                inputQrId: '#filterQrRaw',
                csrfToken: "{{ csrf_token() }}"
            });

            // Initialize Custom Search (Standardized across modules)
            if (typeof initItemSearch === 'function') {
                initItemSearch('filterItem', { placeholder: 'Type Name / Part No...', maxResults: 50 });
                initItemSearch('filterInisial', { placeholder: 'Type Initials...', maxResults: 20 });
                initItemSearch('filterCustomer', { placeholder: 'Type Customer...', maxResults: 30 });
                initItemSearch('filterMethod', { placeholder: 'Type Method...', maxResults: 5 });
            }

            var form = document.getElementById('filterFormPlating');
            if (form) {
                // Link Synchronization (Sync Print/Export links with current filter selections)
                function syncExportLinks() {
                    var baseUrlPrint = "{{ route('plating.print') }}";
                    var baseUrlPdf = "{{ route('plating.export_pdf') }}";
                    var baseUrlRecap = "{{ route('plating.daily_recap') }}";
                    
                    var params = new URLSearchParams();
                    var formData = new FormData(form);
                    for (var pair of formData.entries()) {
                        if (pair[1]) params.append(pair[0], pair[1]);
                    }
                    
                    var queryString = params.toString();
                    
                    var printBtn = form.querySelector('a.btn-print-direct');
                    var pdfBtn = form.querySelector('a[title="Export to PDF"]');
                    var recapBtn = document.getElementById('btnDailyRecap');
                    
                    if (printBtn) printBtn.href = baseUrlPrint + '?' + queryString;
                    if (pdfBtn) pdfBtn.href = baseUrlPdf + '?' + queryString;
                    if (recapBtn) {
                        var startDate = form.querySelector('#start_date').value || new Date().toISOString().slice(0,10);
                        var plant = form.querySelector('input[name="plant"]')?.value || 'karawang';
                        recapBtn.href = baseUrlRecap + '?start_date=' + startDate + '&plant=' + plant;
                    }
                }

                $(form).find('input, select').on('change', syncExportLinks);
                // Also sync on initial load
                syncExportLinks();

                $(form).on('submit', function(e) {
                    var startDate = document.getElementById('start_date').value;
                    var endDate = document.getElementById('end_date').value;

                    if (startDate && endDate && startDate > endDate) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Rentang Tanggal Tidak Valid',
                            text: 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.',
                            confirmButtonColor: '#4e73df'
                        });
                    }
                });
            }

            $('.btn-delete').on('click', function(e) {
                e.preventDefault();
                var form = $(this).closest('form');
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data yang dihapus tidak dapat dikembalikan!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.trigger('submit');
                    }
                });
            });
        });
    </script>
    @include('partials.qr_scanner_modal')

    @php $bulkApproveRoute = route('plating.bulk_approve'); @endphp
    @include('partials.bulk_approve_script')

    <!-- Float Menu untuk Bulk Delete -->
    @if(auth()->user()->role === 'admin')
    <div id="bulkActionMenu" class="position-fixed shadow-lg rounded" style="bottom: 80px; left: 50%; transform: translateX(-50%); display: none; z-index: 1050; background: white; padding: 15px; border: 1px solid #e3e6f0;">
        <div class="d-flex align-items-center">
            <span class="mr-3 font-weight-bold text-gray-800"><span id="bulkSelectedCount">0</span> Selected</span>
            <button class="btn btn-danger btn-sm shadow-sm" id="btnBulkDelete">
                <i class="fas fa-trash-alt mr-1"></i> Delete Selected
            </button>
        </div>
    </div>
    @endif

    <script>
        $(document).ready(function() {
            const checkAllBtn = $('#checkAllRows');
            const rowCheckboxes = $('.row-checkbox');
            const countDisplay = $('#checkedCountDisplay');
            const bulkMenu = $('#bulkActionMenu');
            const bulkSelectedCount = $('#bulkSelectedCount');
            const btnBulkDelete = $('#btnBulkDelete');

            function updateCount() {
                const checkedCount = $('.row-checkbox:checked').length;
                countDisplay.text(checkedCount);
                if (bulkSelectedCount.length > 0) {
                    bulkSelectedCount.text(checkedCount);
                }
                
                if(rowCheckboxes.length > 0) {
                    checkAllBtn.prop('checked', checkedCount === rowCheckboxes.length);
                }

                // Show or hide floating menu
                if (checkedCount > 0) {
                    bulkMenu.fadeIn(200);
                } else {
                    bulkMenu.fadeOut(200);
                }

                // Add slight background color to checked rows
                $('.row-checkbox').each(function() {
                    const row = $(this).closest('tr');
                    if ($(this).is(':checked')) {
                        row.css('background-color', 'rgba(78, 115, 223, 0.05)');
                    } else {
                        row.css('background-color', '');
                    }
                });
            }

            checkAllBtn.on('change', function() {
                const isChecked = $(this).prop('checked');
                rowCheckboxes.prop('checked', isChecked);
                updateCount();
            });

            rowCheckboxes.on('change', function() {
                updateCount();
            });

            // Handle Bulk Delete
            if (btnBulkDelete.length > 0) {
                btnBulkDelete.on('click', function() {
                    const selectedIds = $('.row-checkbox:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (selectedIds.length === 0) return;

                    Swal.fire({
                        title: 'Konfirmasi Hapus',
                        text: "Apakah Anda yakin ingin menghapus " + selectedIds.length + " data yang dipilih? Data yang dihapus tidak dapat dikembalikan!",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e74a3b',
                        cancelButtonColor: '#858796',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Swal.fire({
                                title: 'Menghapus Data...',
                                html: 'Mohon tunggu sebentar',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            $.ajax({
                                url: '{{ route("plating.bulk_destroy") }}',
                                type: 'POST',
                                data: {
                                    _token: '{{ csrf_token() }}',
                                    ids: selectedIds
                                },
                                success: function(response) {
                                    if (response.success) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Berhasil!',
                                            text: response.message,
                                            timer: 1500,
                                            showConfirmButton: false
                                        }).then(() => {
                                            if (response.redirect) {
                                                window.location.href = response.redirect;
                                            } else {
                                                location.reload();
                                            }
                                        });
                                    } else {
                                        Swal.fire('Gagal!', response.message, 'error');
                                    }
                                },
                                error: function(xhr) {
                                    Swal.fire('Error!', xhr.responseJSON?.message || 'Terjadi kesalahan sistem.', 'error');
                                }
                            });
                        }
                    });
                });
            }
        });

        // Direct Print (Tanpa Buka Halaman Baru & Tanpa Double Dialog)
        $(document).on('click', '.btn-print-direct', function(e) {
            e.preventDefault();
            var printUrl = $(this).attr('href');
            if (!printUrl || printUrl === '#') return;

            var oldIframe = document.getElementById('silentPrintIframe');
            if (oldIframe) {
                oldIframe.parentNode.removeChild(oldIframe);
            }

            var iframe = document.createElement('iframe');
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
    </script>
    {{-- Modal Kelola Saldo Balance Part Plating --}}
    <div class="modal fade" id="modalPlatingBalances" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content border-0 shadow" style="border-radius: 12px;">
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <h5 class="modal-title font-weight-bold text-dark mb-0" style="font-size: 1rem;">
                        Manage Plating Balance Part
                    </h5>
                    <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3" style="background-color: #f8fafc; max-height: 70vh; overflow-y: auto;">
                    <div class="d-flex justify-content-between align-items-center border-bottom mb-3">
                        <ul class="nav nav-tabs border-bottom-0 mb-0" role="tablist" style="font-size: 0.8rem;">
                            <li class="nav-item">
                                <a class="nav-link active font-weight-bold text-dark" data-toggle="tab" href="#tabBalanceOpen" role="tab">Balance Part</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link font-weight-bold text-dark" data-toggle="tab" href="#tabBalanceLogs" role="tab">Balance Part Logs</a>
                            </li>
                        </ul>
                        <div class="d-flex align-items-center mb-1" style="gap: 6px;">
                            @if(!empty($canManageBalance))
                                <button type="button" id="btnToggleManualBalanceForm" class="btn btn-primary btn-sm px-3 shadow-sm"
                                    style="font-size: 0.72rem;" title="Input Saldo Awal / Sisa Fisik Manual">
                                    <i class="fas fa-plus mr-1"></i> Input Manual
                                </button>
                            @endif
                            <a href="{{ route('plating.balances.print') }}" class="btn btn-sm text-white px-3 shadow-sm no-loader btn-print-direct"
                                style="background-color: #17a589; font-size: 0.72rem;" title="Print Balance Part List">
                                <i class="fas fa-print mr-1"></i> Print
                            </a>
                        </div>
                    </div>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tabBalanceOpen" role="tabpanel">
                            @if(!empty($canManageBalance))
                                <div id="manualBalanceFormPanel" class="bg-white rounded border p-3 mb-3 shadow-sm d-none">
                                    <div class="font-weight-bold text-primary mb-2 pb-1" style="border-bottom: 2px solid #e2e8f0; font-size: 0.82rem;">
                                        <i class="fas fa-plus-circle mr-1"></i> Input Saldo Awal / Sisa Fisik Manual
                                    </div>
                                    <form id="manualBalanceForm" autocomplete="off" novalidate>
                                        <div class="form-row">
                                            <div class="col-md-5 mb-2">
                                                <label for="manualBalanceItemSelect" class="small font-weight-bold text-gray-700 mb-1">Item Part <span class="text-danger">*</span></label>
                                                <div class="w-100">
                                                    <select id="manualBalanceItemSelect" name="item_id" class="form-control form-control-sm">
                                                        <option value="">Pilih Item Part Plating...</option>
                                                        @foreach($balanceMasterItems ?? [] as $mItem)
                                                            <option value="{{ $mItem->id }}"
                                                                data-name="{{ $mItem->name }}"
                                                                data-part-number="{{ $mItem->part_number ?? '' }}"
                                                                data-sap-code="{{ $mItem->sap_code ?? '' }}"
                                                                data-customer="{{ $mItem->customer ?? '' }}">
                                                                {{ $mItem->name }} {{ $mItem->part_number ? '('.$mItem->part_number.')' : '' }} {{ $mItem->sap_code ? '- SAP: '.$mItem->sap_code : '' }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3 mb-2">
                                                <label for="manualBalanceDate" class="small font-weight-bold text-gray-700 mb-1">Plating Date <span class="text-danger">*</span></label>
                                                <input type="date" id="manualBalanceDate" name="plating_date" max="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                                            </div>
                                            <div class="col-md-2 mb-2">
                                                <label for="manualBalanceShift" class="small font-weight-bold text-gray-700 mb-1">Plating Shift <span class="text-danger">*</span></label>
                                                <select id="manualBalanceShift" name="plating_shift" class="form-control form-control-sm" required>
                                                    <option value="1">Shift 1</option>
                                                    <option value="2">Shift 2</option>
                                                    <option value="3">Shift 3</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2 mb-2">
                                                <label for="manualBalanceNoLot" class="small font-weight-bold text-gray-700 mb-1">No Lot <span class="text-danger">*</span></label>
                                                <input type="text" id="manualBalanceNoLot" name="no_lot" class="form-control form-control-sm" maxlength="50" inputmode="numeric" pattern="[0-9]*" placeholder="Lot No (Angka)" required>
                                            </div>
                                        </div>
                                        <div class="form-row align-items-end">
                                            <div class="col-md-2 mb-2 mb-md-0">
                                                <label for="manualBalanceQty" class="small font-weight-bold text-gray-700 mb-1">Qty Sisa (pcs) <span class="text-danger">*</span></label>
                                                <input type="number" id="manualBalanceQty" name="qty_sisa" class="form-control form-control-sm font-weight-bold" min="1" max="1000000" placeholder="0" required>
                                            </div>
                                            <div class="col-md-7 mb-2 mb-md-0">
                                                <label for="manualBalanceRemarks" class="small font-weight-bold text-gray-700 mb-1">Keterangan (Opsional)</label>
                                                <input type="text" id="manualBalanceRemarks" name="remarks" class="form-control form-control-sm" maxlength="255" placeholder="Contoh: Saldo sisa catatan fisik lama">
                                            </div>
                                            <div class="col-md-3 d-flex justify-content-end" style="gap: 6px;">
                                                <button type="button" id="btnCancelManualBalance" class="btn btn-light border btn-sm px-3" style="font-size: 0.75rem;">Batal</button>
                                                <button type="submit" id="btnSaveManualBalance" class="btn btn-primary btn-sm px-3 shadow-sm" style="font-size: 0.75rem;">
                                                    <i class="fas fa-save mr-1"></i> Simpan Saldo
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            @endif
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                                <input type="text" id="filterBalanceOpenSearch" class="form-control form-control-sm" style="width: 240px;" placeholder="Search Part / Customer / Lot No...">
                            </div>
                            <div class="table-responsive bg-white rounded border">
                                <table class="table table-hover table-sm mb-0 text-center" style="font-size: 0.75rem;">
                                    <thead>
                                        <tr>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">No</th>
                                            <th class="text-left" style="background-color:#f8fafc !important; color:#475569 !important;">Item Part / Part No</th>
                                            <th class="text-left" style="background-color:#f8fafc !important; color:#475569 !important;">Customer</th>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">Prod. Date / Shift / Lot No</th>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">Balance Qty</th>
                                            <th class="text-left" style="background-color:#f8fafc !important; color:#475569 !important;">Remarks</th>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">Updated At</th>
                                        </tr>
                                    </thead>
                                    <tbody id="platingBalanceOpenTbody">
                                        <tr><td colspan="7" class="text-center py-3 text-muted">Loading data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div id="balanceOpenPagination" class="d-flex justify-content-between align-items-center mt-2"></div>
                        </div>

                        <div class="tab-pane fade" id="tabBalanceLogs" role="tabpanel">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                                <input type="text" id="filterBalanceLogSearch" class="form-control form-control-sm" style="width: 240px;" placeholder="Search Part / Lot No / User...">
                                <select id="filterBalanceLogAction" class="form-control form-control-sm" style="width: 210px;">
                                    <option value="">All Update Types</option>
                                    <option value="IN_CHECK">From Checksheet</option>
                                    <option value="IN_MANUAL">Manual Input</option>
                                    <option value="OUT_USED">Merged to New Lot</option>
                                    <option value="RESTORE_DELETE">Restored (Lot Deleted)</option>
                                    <option value="ADJUST_MANUAL">Balance Adjustment</option>
                                    <option value="SUPERSEDED">Replaced by Newer</option>
                                    <option value="VOID">Deleted</option>
                                </select>
                            </div>
                            <div class="table-responsive bg-white rounded border">
                                <table class="table table-hover table-sm mb-0 text-center" style="font-size: 0.72rem;">
                                    <thead>
                                        <tr>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">Time</th>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">User</th>
                                            <th class="text-left" style="background-color:#f8fafc !important; color:#475569 !important;">Item Part / Part No</th>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">Prod. Date / Shift / Lot No</th>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">Status</th>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">Before</th>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">Change</th>
                                            <th style="background-color:#f8fafc !important; color:#475569 !important;">Balance</th>
                                            <th class="text-left" style="background-color:#f8fafc !important; color:#475569 !important;">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody id="platingBalanceLogsTbody">
                                        <tr><td colspan="9" class="text-center py-3 text-muted">Loading history...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div id="balanceLogsPagination" class="d-flex justify-content-between align-items-center mt-2"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-2 px-4">
                    <button type="button" class="btn btn-light border btn-sm px-4" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.platingBalanceIndexConfig = {
            listUrl: "{{ route('plating.balances.index') }}",
            storeUrl: "{{ route('plating.balances.store') }}",
            updateUrlPattern: "{{ route('plating.balances.update', ['id' => 'BALANCE_ID']) }}",
            logsUrl: "{{ route('plating.balances.logs') }}",
            csrfToken: "{{ csrf_token() }}"
        };
    </script>
    <script src="{{ asset('js/checksheet/plating-balance.js') }}?v={{ filemtime(public_path('js/checksheet/plating-balance.js')) }}"></script>
@endpush
