@extends('layouts.admin')

@section('title', 'Laporan Data In-Process')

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

    /* Forced overrides for compact view */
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

    /* Minimalist Dimension Table Styles */
    #checksheetTable .table-dimension-minimalist,
    #checksheetTable td .table-dimension-minimalist,
    #checksheetTable table.table-dimension-minimalist {
        border-collapse: separate !important;
        border-spacing: 0 !important;
        min-width: 100% !important;
        width: max-content !important;
        margin: 0 !important;
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        overflow: hidden !important;
        table-layout: fixed !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04) !important;
    }

    #checksheetTable .table-dimension-minimalist td,
    #checksheetTable .table-dimension-minimalist th {
        background-color: transparent !important;
        border-right: 1px solid #f1f5f9 !important;
        border-bottom: 1px solid #f1f5f9 !important;
        border-top: none !important;
        border-left: none !important;
        padding: 3px 6px !important;
        text-align: center !important;
        white-space: nowrap !important;
    }

    #checksheetTable .table-dimension-minimalist th:last-child,
    #checksheetTable .table-dimension-minimalist td:last-child {
        border-right: none !important;
    }

    #checksheetTable .table-dimension-minimalist tr:last-child td {
        border-bottom: none !important;
    }

    #checksheetTable .table-dimension-minimalist td:first-child,
    #checksheetTable .table-dimension-minimalist th:first-child {
        width: 36px !important;
        min-width: 36px !important;
        max-width: 36px !important;
    }

    #checksheetTable .table-dimension-minimalist td:not(:first-child),
    #checksheetTable .table-dimension-minimalist th:not(:first-child) {
        width: 36px !important;
        min-width: 36px !important;
        max-width: 36px !important;
    }

    #checksheetTable .table-dimension-minimalist .dim-header {
        background-color: #f8fafc !important;
        color: #475569 !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        font-size: 0.55rem !important;
        border-bottom: 1px solid #e2e8f0 !important;
        line-height: 1 !important;
    }

    #checksheetTable .table-dimension-minimalist .text-std-header {
        font-size: 0.52rem !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.0 !important;
        letter-spacing: -0.2px !important;
        padding: 2px 1px !important;
    }

    #checksheetTable .table-dimension-minimalist .dim-data {
        font-size: 0.60rem !important;
        color: #1e293b !important;
        line-height: 1.1 !important;
    }

    #checksheetTable .text-danger,
    #checksheetTable td.text-danger,
    #checksheetTable small.text-danger,
    #checksheetTable span.text-danger,
    #checksheetTable div.text-danger {
        color: #dc3545 !important;
    }

    #checksheetTable .text-success,
    #checksheetTable td.text-success,
    #checksheetTable small.text-success,
    #checksheetTable span.text-success,
    #checksheetTable div.text-success {
        color: #198754 !important;
    }

    #checksheetTable .table-dimension-minimalist .dim-data.text-danger,
    #checksheetTable .table-dimension-minimalist td.text-danger {
        color: #dc3545 !important;
        font-weight: bold !important;
        background-color: #fef2f2 !important;
    }

</style>
    @php
        $qParams = request()->query();
        $plantContext = $plantCode ?? 'karawang';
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
                                LAPORAN DATA INPROCESS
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
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">No. Dokumen</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:700; color:#212529; white-space:nowrap;">
                                                    {{ $docHeader['no_dokumen'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Tgl. Terbit</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#212529; white-space:nowrap;">{{ $docHeader['tgl_terbit'] }}</td>
                                            </tr>
                                            <tr>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Revisi / Tgl</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#212529; white-space:nowrap;">{{ $docHeader['revisi'] }}</td>
                                            </tr>
                                            <tr>
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Halaman</td>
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
                                                    <th style="border:1px solid #dee2e6; padding:3px 2px; font-weight:600; color:#495057; background:#fff; width:28px;">Tgl.</th>
                                                    <th style="border:1px solid #dee2e6; padding:3px 6px; font-weight:600; color:#495057; background:#fff; width:120px;">Dibuat</th>
                                                    <th style="border:1px solid #dee2e6; padding:3px 6px; font-weight:600; color:#495057; background:#fff; width:120px;">Diperiksa</th>
                                                    <th style="border:1px solid #dee2e6; padding:3px 6px; font-weight:600; color:#495057; background:#fff; width:120px;">Diketahui</th>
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
            <form action="{{ route('in_process.index') }}" method="GET"
                class="d-flex flex-wrap align-items-end bg-white p-2 rounded mb-2 border"
                style="gap: 8px; overflow-x: auto; border-color: #e2e8f0 !important;" id="filterFormInProcess">

                {{-- Preserve Context Parameters --}}
                <input type="hidden" name="plant" value="{{ request('plant') }}">
                @if(request('view_mode'))
                    <input type="hidden" name="view_mode" value="{{ request('view_mode') }}">
                @endif
                @if(request('entry_method'))
                    <input type="hidden" name="entry_method" value="{{ request('entry_method') }}">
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
                            title="Filter berdasarkan Part Name atau Customer">
                            <option value="part" {{ $activePartCustomerType !== 'customer' ? 'selected' : '' }}>Part</option>
                            <option value="customer" {{ $activePartCustomerType === 'customer' ? 'selected' : '' }}>Customer</option>
                        </select>
                        <span style="width: 1px; height: 16px; background: #cbd5e1; flex-shrink: 0;"></span>
                        <div id="filterItemWrap" data-switcher-pane="part" style="width: 195px;" class="custom-filter-wrapper unified-ips-field {{ $activePartCustomerType === 'customer' ? 'd-none' : '' }}">
                            <select name="item_id" id="filterItem" class="form-control form-control-sm border-0 shadow-none d-none">
                                <option value="">Semua Part Name</option>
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
                                <option value="">Semua Customer</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer }}" {{ request('customer') == $customer ? 'selected' : '' }}>{{ $customer }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- 3. Field: Unified Tanggal & Shift -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Tanggal & Shift</label>
                    <div class="d-flex align-items-center rounded bg-white overflow-hidden" style="border: 1px solid #cbd5e1; height: 26px;">
                        <input type="date" name="start_date" id="start_date" class="form-control form-control-sm border-0 shadow-none"
                            style="width: 118px; font-size: 0.68rem; height: 24px; padding: 0 4px;" value="{{ request('start_date') }}" title="Dari Tanggal">
                        <span class="px-1 text-gray-500 font-weight-bold" style="font-size: 0.68rem;">s/d</span>
                        <input type="date" name="end_date" id="end_date" class="form-control form-control-sm border-0 shadow-none"
                            style="width: 118px; font-size: 0.68rem; height: 24px; padding: 0 4px;" value="{{ request('end_date') }}" title="Sampai Tanggal">
                        <span style="width: 1px; height: 16px; background: #cbd5e1; flex-shrink: 0;"></span>
                        <select name="shift" id="filterShift" class="border-0 bg-white text-dark"
                            style="width: 84px; font-size: 0.68rem; height: 24px; padding: 0 4px; outline: none; cursor: pointer;" title="Shift">
                            <option value="">Semua Shift</option>
                            <option value="1" {{ request('shift') == '1' ? 'selected' : '' }}>Shift 1</option>
                            <option value="2" {{ request('shift') == '2' ? 'selected' : '' }}>Shift 2</option>
                            <option value="3" {{ request('shift') == '3' ? 'selected' : '' }}>Shift 3</option>
                        </select>
                    </div>
                </div>

                <!-- 5. Field: Inisial -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Inisial</label>
                    <div style="width: 120px;" class="custom-filter-wrapper">
                        <select name="operator_initials" id="filterInisial" class="form-control form-control-sm border-0 shadow-sm d-none">
                            <option value="">Semua Inisial</option>
                            @foreach($initials as $initial)
                                <option value="{{ $initial }}" {{ request('operator_initials') == $initial ? 'selected' : '' }}>{{ $initial }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 6. Field: WIP / FG -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">WIP / FG</label>
                    <div style="width: 100px;" class="custom-filter-wrapper">
                        <select name="tujuan" id="filterTujuan" class="form-control form-control-sm" style="font-size: 0.68rem; height: 26px;">
                            <option value="">Semua</option>
                            <option value="WIP" {{ request('tujuan') == 'WIP' ? 'selected' : '' }}>WIP</option>
                            <option value="FG" {{ request('tujuan') == 'FG' ? 'selected' : '' }}>FG</option>
                        </select>
                    </div>
                </div>

                @if(auth()->check() && auth()->user()->role === 'admin')
                <!-- 7. Field: Mesin -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Mesin</label>
                    <div style="width: 115px;" class="custom-filter-wrapper">
                        <select name="code_machine" id="filterMachine" class="form-control form-control-sm" style="font-size: 0.68rem; height: 26px;">
                            <option value="">Semua Mesin</option>
                            @foreach($machines as $m)
                                <option value="{{ $m }}" {{ request('code_machine') == $m ? 'selected' : '' }}>
                                    MESIN-{{ $m }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @endif

                <!-- Field: Tipe Approval -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Tipe Approval</label>
                    <div style="width: 125px;" class="custom-filter-wrapper">
                        <select name="approval_method" id="filterApprovalMethod" class="form-control form-control-sm" style="font-size: 0.68rem; height: 26px;">
                            <option value="">Semua Tipe</option>
                            <option value="sampling" {{ request('approval_method') === 'sampling' ? 'selected' : '' }}>Sampling (Biru)</option>
                            <option value="bulk" {{ request('approval_method') === 'bulk' ? 'selected' : '' }}>Bulk (Hijau)</option>
                        </select>
                    </div>
                </div>

                <!-- Tombol Filter & Reset -->
                <div class="d-flex align-items-center" style="gap: 4px; align-self: flex-end; margin-bottom: 8px !important; margin-left: 20px;">
                    <style>
                        .custom-filter-wrapper .ips-wrapper { margin-bottom: 0 !important; }
                        .custom-filter-wrapper .ips-input { padding: 2px 18px 2px 6px !important; font-size: 0.68rem !important; border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; height: 26px !important; }
                        .custom-filter-wrapper .ips-clear { right: 5px; font-size: 10px; }
                        .custom-filter-wrapper { position: relative; top: 0px; }
                        #filterFormInProcess label { white-space: nowrap; }
                        #filterFormInProcess select.form-control-sm { height: 26px !important; font-size: 0.68rem !important; padding: 2px 8px !important; border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; }
                    </style>
                    <button type="submit" class="btn btn-primary btn-sm shadow-sm rounded-pill px-2 py-1 d-flex align-items-center" style="font-size: 0.68rem; height: 26px;" title="Cari Data">
                        <i class="fas fa-search fa-sm mr-1"></i> Filter
                    </button>
                    <a href="{{ route('in_process.index', array_merge(['plant' => request('plant')], request('view_mode') ? ['view_mode' => request('view_mode')] : [])) }}"
                        class="btn btn-secondary btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" style="font-size: 0.68rem; height: 26px;" title="Reset Filter">
                        <i class="fas fa-undo fa-sm mr-1"></i> Reset
                    </a>
                </div>

                <!-- Field: QR Code (Khusus Mode Verifikasi) -->
                @if(request('view_mode') === 'verifikasi')
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">QR Code</label>
                    <div class="input-group input-group-sm rounded overflow-hidden" style="width: 190px; border: 1px solid #cbd5e1; height: 26px;">
                        <input type="text" name="qr_raw" id="filterQrRaw" class="form-control form-control-sm border-0 shadow-none"
                            placeholder="Scan/Ketik QR..." value="{{ request('qr_raw') }}" style="font-size: 0.68rem; height: 24px;">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-primary border-0 d-flex align-items-center justify-content-center" id="btnScanQRIndex" title="Scan QR Code" style="min-width: 32px; height: 24px; padding: 0;">
                                <i class="fas fa-qrcode" style="pointer-events: none; font-size: 0.75rem;"></i>
                            </button>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Tombol Navigasi & Ekspor (Paling Kanan) -->
                <div class="d-flex align-items-center ml-auto" style="gap: 4px; align-self: flex-end; margin-bottom: 8px !important;">
                    @if(request('view_mode') !== 'verifikasi')
                        <a href="{{ route('in_process.index', array_merge(request()->except('view_mode', 'page'), ['view_mode' => 'verifikasi', 'entry_method' => 'verification', 'plant' => request('plant')])) }}"
                            class="btn btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" title="Hasil Verifikasi"
                            style="background-color: #6f42c1; color: white; font-size: 0.68rem; height: 26px;">
                            <i class="fas fa-clipboard-check fa-sm mr-1"></i> Hasil Verifikasi
                        </a>
                    @else
                        <a href="{{ route('in_process.index', ['plant' => request('plant')]) }}"
                            class="btn btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" title="Kembali ke Data Regular"
                            style="background-color: #6c757d; color: white; font-size: 0.68rem; height: 26px;">
                            <i class="fas fa-arrow-left fa-sm mr-1"></i> Kembali
                        </a>
                    @endif
                    <a href="{{ route('in_process.daily_recap', ['start_date' => request('start_date') ?: now()->toDateString(), 'plant' => request('plant')]) }}"
                        class="btn btn-dark btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" title="Rekap Harian Verification" id="btnDailyRecap"
                        style="font-size: 0.68rem; height: 26px;">
                        <i class="fas fa-list-alt fa-sm mr-1"></i> Rekap Harian
                    </a>
                    @if($canExport)
                    <a href="{{ route('in_process.print', request()->query()) }}"
                        class="btn btn-sm shadow-sm rounded-pill px-2 py-1 no-loader btn-print-direct d-flex align-items-center" title="Print"
                        style="background-color: #17a589; color: white; font-size: 0.68rem; height: 26px;">
                        <i class="fas fa-print fa-sm mr-1"></i> Cetak
                    </a>
                    @endif
                    @if(auth()->check() && auth()->user()->role === 'admin')
                    <a href="{{ route('in_process.export_measurements', request()->query()) }}"
                        class="btn btn-warning btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" title="Export Data Dimensi (XLSX)"
                        style="background-color: #d97706; color: white; font-size: 0.68rem; height: 26px;">
                        <i class="fas fa-file-excel fa-sm mr-1"></i> Dimensi
                    </a>
                    <button type="button" 
                        class="btn btn-info btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" style="font-size: 0.68rem; height: 26px;"
                        data-toggle="modal" data-target="#importMeasurementsModal" 
                        title="Import Data Dimensi (CSV/XLSX)">
                        <i class="fas fa-file-import fa-sm mr-1"></i> Import
                    </button>
                    <button type="button" 
                        class="btn btn-sm shadow-sm rounded-pill px-2 py-1 no-loader d-flex align-items-center" 
                        style="background-color: #7c3aed; color: white; font-size: 0.68rem; height: 26px;"
                        data-toggle="modal" data-target="#modalHiddenItems" 
                        title="Kelola Item Tersembunyi">
                        <i class="fas fa-eye-slash fa-sm mr-1"></i> Kelola Item
                    </button>
                    @endif
                </div>

            </form>

            <div class="table-responsive">
                <table class="table table-hover" width="100%" cellspacing="0" id="checksheetTable">
                    <thead>
                        @php
                            $plantContext = $plantCode ?? 'karawang';
                        @endphp
                        <tr class="text-center">
                            @if(auth()->user()->role === 'admin')
                                <th rowspan="2" class="align-middle" style="width: 50px;">
                                    <div class="d-flex flex-column align-items-center justify-content-center">
                                        <span style="font-size: 10px; margin-bottom: 5px; white-space: nowrap;">Semua (<span id="checkedCountDisplay">0</span>)</span>
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="checkAllRows">
                                            <label class="custom-control-label" for="checkAllRows" style="cursor:pointer;"></label>
                                        </div>
                                    </div>
                                </th>
                            @endif
                            <th rowspan="2" class="align-middle">No</th>
                            @if(request('view_mode') === 'verifikasi')
                                <th rowspan="2" class="align-middle">QR-Code</th>
                            @endif
                            <th rowspan="2" class="bg-light align-middle">Checked<br>(Tgl / Shift / Inisial)</th>
                            <th rowspan="2" class="align-middle text-nowrap">Waktu Check<br>(Start - Finish / Cycle Time)</th>
                            <th rowspan="2" class="align-middle d-none">Kode SAP</th>
                            <th rowspan="2" class="align-middle">Item Part / Part No / No. Mesin</th>
                            <th rowspan="2" class="align-middle">Customer</th>
                            @if(request('view_mode') !== 'verifikasi')
                                <th rowspan="2" class="align-middle" style="min-width: 170px;">Check Dimensi</th>
                            @endif
                            @if(in_array(strtolower($plantContext ?? $plantCode ?? 'karawang'), ['jakarta', 'jkt']))
                                <th rowspan="2" class="align-middle text-nowrap">Qty<br>(Total / Sampling)</th>
                            @else
                                <th rowspan="2" class="align-middle text-nowrap">Total Qty</th>
                            @endif
                            <th rowspan="2" class="align-middle">OK</th>
                            <th rowspan="2" class="align-middle">NG</th>
                            <th colspan="2" class="align-middle">Detail NG</th>
                            <th rowspan="2" class="align-middle">Judgment</th>
                            <th rowspan="2" class="align-middle">WIP/FG</th>

                            @if(request('view_mode') !== 'verifikasi')
                                <th colspan="4" class="align-middle">Approval Status</th>
                            @endif
                            <th rowspan="2" class="align-middle">DESCRIPTION</th>
                            @if(request('view_mode') === 'verifikasi' ? auth()->user()->role !== 'inspector' : !in_array(auth()->user()->role, ['inspector']))
                                <th rowspan="2" class="no-export align-middle">Actions</th>
                            @endif
                        </tr>
                        <tr class="text-center">
                            <th style="width: 60px; min-width: 60px;">Pcs</th>
                            <th style="white-space: nowrap;">Jenis NG</th>
                            @if(request('view_mode') !== 'verifikasi')
                                <th style="font-size: 10px;">{{ $plantContext === 'jakarta' ? 'Kepala Regu' : 'Kashift QC' }}</th>
                                <th style="font-size: 10px;">Supervisor QC</th>
                                <th style="font-size: 10px;">Asst Manager QC</th>
                                <th style="font-size: 10px;">Manager QC</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $checkValueNG = function($val, $std) {
                                if ($val === '-' || $val === '' || $val === null) {
                                    return false;
                                }
                                $strVal = strtoupper(trim((string)$val));
                                if ($strVal === 'NG') {
                                    return true;
                                }
                                if ($strVal === 'OK') {
                                    return false;
                                }
                                if (!is_numeric($val) || empty($std)) {
                                    return false;
                                }
                                $fVal = (float)$val;
                                $epsilon = 0.00001;
                                $normStd = function($v) {
                                    if ($v === null || $v === '') return '';
                                    $s = str_replace(',', '.', (string)$v);
                                    $s = str_replace(["\u{2012}", "\u{2013}", "\u{2014}", "\u{2212}"], '-', $s);
                                    $s = str_replace(['Ø', '⌀', 'ø', '±', "\u{00B1}", "\u{00D8}", "\u{00F8}", "\u{2300}"], '', $s);
                                    return trim($s);
                                };

                                // 1. Check Absolute Min/Max
                                if (($std['min'] ?? null) !== null && $std['min'] !== '') {
                                    $minBound = (float)$normStd($std['min']);
                                    if ($fVal < ($minBound - $epsilon)) return true;
                                }
                                if (($std['max'] ?? null) !== null && $std['max'] !== '') {
                                    $maxBound = (float)$normStd($std['max']);
                                    if ($fVal > ($maxBound + $epsilon)) return true;
                                }

                                // 2. Check Size +/- Tolerance
                                if (($std['size'] ?? null) !== null && ($std['tolerance'] ?? null) !== null && $std['size'] !== '' && $std['tolerance'] !== '') {
                                    $szStr = $normStd($std['size']);
                                    if (!str_starts_with($szStr, '+') && !str_starts_with($szStr, '-')) {
                                        $base = (float)$szStr;
                                        $tol = $normStd($std['tolerance']);
                                        $lb = $base; $ub = $base;
                                        if (str_contains($tol, '/')) {
                                            $parts = explode('/', $tol);
                                            foreach ($parts as $p) {
                                                $p = $normStd($p);
                                                $fv = (float)$p;
                                                if (str_starts_with($p, '+') || $fv > 0) $ub = $base + abs($fv);
                                                elseif (str_starts_with($p, '-') || $fv < 0) $lb = $base - abs($fv);
                                            }
                                        } elseif (str_starts_with($tol, '+')) {
                                            $ub = $base + (float)substr($tol, 1);
                                        } elseif (str_starts_with($tol, '-')) {
                                            $lb = $base + (float)$tol;
                                        } else {
                                            $tv = (float)$tol;
                                            $lb = $base - $tv; $ub = $base + $tv;
                                        }
                                        if ($fVal < ($lb - $epsilon) || $fVal > ($ub + $epsilon)) return true;
                                    }
                                }

                                // 3. Check Special Size (prefix)
                                if (($std['size'] ?? null) !== null && $std['size'] !== '') {
                                    $szStr = $normStd($std['size']);
                                    if (str_starts_with($szStr, '+') || str_starts_with($szStr, '-')) {
                                        $op = $szStr[0];
                                        $bound = (float)substr($szStr, 1);
                                        if ($op === '+' && $fVal < ($bound - $epsilon)) return true;
                                        if ($op === '-' && $fVal > ($bound + $epsilon)) return true;
                                    }
                                }

                                return false;
                            };
                        @endphp
                        @foreach($checksheets as $checksheet)
                            @php
                                $isHiddenItem = in_array($checksheet->item_id, $hiddenItemIds ?? []);
                                $isDimensionNgRow = $checksheet->is_dimension_ng ?? app(\App\Services\InProcessChecksheetService::class)->isDimensionNg($checksheet, $partDimensionStandards);
                                $isHiddenNgRow = (($hideNgRows ?? '0') == '1' && $isDimensionNgRow);
                                $isNoDimensionRow = $checksheet->is_no_dimension_row ?? app(\App\Services\InProcessChecksheetService::class)->isNoDimensionRow($checksheet);
                                $isHiddenNoDimensionRow = (($hideNoDimensionRows ?? '0') == '1' && $isNoDimensionRow);
                                $isRowHidden = $isHiddenItem || $isHiddenNgRow || $isHiddenNoDimensionRow;
                            @endphp
                            <tr class="text-center {{ $isRowHidden ? 'bg-light-hidden' : '' }}" style="{{ $isRowHidden ? 'opacity: 0.6; background-color: #fff7ed !important;' : '' }}">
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
                                     @if($canExport || auth()->user()->role === 'inspector')
                                     <button type="button" class="btn btn-sm btn-primary btn-qr-detail" 
                                         data-qr="{{ $checksheet->qrcode }}"
                                         data-part="{{ $checksheet->part_code }}"
                                         data-supplier="{{ $checksheet->supplier_id }}"
                                         data-qty="{{ $checksheet->quantity }}"
                                         data-unique="{{ $checksheet->unique_code_id }}"
                                         data-sap="{{ $checksheet->sap_code ?? '-' }}">
                                         <i class="fas fa-qrcode"></i> View
                                     </button>
                                     @else
                                     <span class="badge badge-light text-muted small"><i class="fas fa-lock mr-1"></i> No Access</span>
                                     @endif
                                 </td>
                                 @endif
                                <td class="align-middle text-nowrap">
                                    {{ \Carbon\Carbon::parse($checksheet->date)->format('d-m-Y') }} / {{ $checksheet->shift }} / {{ strtoupper($checksheet->user->initials ?? $checksheet->operator_initials ?? '-') }}
                                </td>
                                  @php
                                      $sec = $checksheet->computed_cycle_time_sec ?? 0;

                                      // Format Cycle Time text
                                      if ($sec >= 3600) {
                                          $ctStr = floor($sec / 3600) . 'h ' . floor(($sec % 3600) / 60) . 'm';
                                      } elseif ($sec >= 60) {
                                          $m = floor($sec / 60);
                                          $s = $sec % 60;
                                          $ctStr = $m . 'm' . ($s > 0 ? ' ' . $s . 's' : '');
                                      } elseif ($sec > 0) {
                                          $ctStr = $sec . 's';
                                      } else {
                                          $ctStr = '-';
                                      }
                                  @endphp
                                  <td class="align-middle text-nowrap">
                                      @if($sec > 0 && $checksheet->created_at)
                                          {{ $checksheet->created_at->copy()->subSeconds($sec)->format('H:i') }} - {{ $checksheet->created_at->format('H:i') }} <span class="text-muted">({{ $ctStr }})</span>
                                      @elseif($checksheet->created_at)
                                          {{ $checksheet->created_at->format('H:i') }} <span class="text-muted">(-)</span>
                                      @else
                                          -
                                      @endif
                                  </td>
                                <td class="align-middle text-nowrap d-none">{{ $checksheet->item->sap_code ?? '-' }}</td>
                                 <td class="align-middle text-left text-nowrap">
                                     <span class="font-weight-bold text-gray-800">{{ $checksheet->item->name ?? '-' }}</span>
                                     @if($isHiddenItem)
                                         <span class="badge badge-warning text-dark ml-1" style="font-size: 0.52rem; padding: 1px 4px;" title="Item ini disembunyikan dari pengguna non-admin">
                                             <i class="fas fa-eye-slash fa-xs mr-1"></i>HIDDEN ITEM
                                         </span>
                                     @elseif($isHiddenNgRow)
                                         <span class="badge badge-danger ml-1" style="font-size: 0.52rem; padding: 1px 4px;" title="Baris data berstatus NG Dimensi ini disembunyikan dari pengguna non-admin">
                                             <i class="fas fa-eye-slash fa-xs mr-1"></i>BARIS NG HIDDEN
                                         </span>
                                     @elseif($isHiddenNoDimensionRow)
                                         <span class="badge badge-secondary ml-1" style="font-size: 0.52rem; padding: 1px 4px; background-color: #64748b;" title="Baris data tanpa pengukuran dimensi ini disembunyikan dari pengguna non-admin">
                                             <i class="fas fa-eye-slash fa-xs mr-1"></i>BARIS TANPA DIMENSI HIDDEN
                                         </span>
                                     @endif
                                     <br>
                                     <small class="text-muted">{{ $checksheet->item->part_number ?? '-' }}</small><br>
                                     <small class="text-muted" style="font-size: 0.55rem;">No. Mesin : {{ $checksheet->code_machine ?? '-' }}</small>
                                 </td>
                                 <td class="align-middle text-left text-nowrap">{{ $checksheet->item->customer ?? '-' }}</td>
                                @if(request('view_mode') !== 'verifikasi')

                                {{-- Detail Cek Dimensi --}}
                                <td class="align-middle p-0 text-nowrap" style="min-width: 170px; white-space: nowrap;">
                                    @php
                                        $dimensions = is_array($checksheet->dimension_check) ? $checksheet->dimension_check : json_decode($checksheet->dimension_check, true);
                                        $dimensions = $dimensions ?: [];

                                        // Periksa apakah ada input pengguna yang sebenarnya
                                        $hasUserInputs = false;
                                        foreach ($dimensions as $cavPoints) {
                                            if (is_array($cavPoints)) {
                                                foreach ($cavPoints as $val) {
                                                    if (is_array($val)) {
                                                        foreach ($val as $subV) {
                                                            if ($subV !== null && $subV !== '' && $subV !== '-') {
                                                                $hasUserInputs = true;
                                                                break 3;
                                                            }
                                                        }
                                                    } else {
                                                        if ($val !== null && $val !== '' && $val !== '-') {
                                                            $hasUserInputs = true;
                                                            break 2;
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                        $itemStandardsRaw = $checksheet->item->dimension_standards ?? null;
                                        $standards = [];
                                        if (!empty($itemStandardsRaw) && is_array($itemStandardsRaw)) {
                                            foreach ($itemStandardsRaw as $idx => $std) {
                                                if (is_array($std)) {
                                                    $pKey = (string)($std['point'] ?? ($idx + 1));
                                                    $standards[$pKey] = [
                                                        'size' => $std['size'] ?? null,
                                                        'tolerance' => $std['tolerance'] ?? null,
                                                        'min' => $std['min'] ?? null,
                                                        'max' => $std['max'] ?? null,
                                                    ];
                                                }
                                            }
                                        }
                                        if (empty($standards)) {
                                            $itemPartNumber = str_replace([' ', "\xc2\xa0", "\t", "\n", "\r"], '', str_replace(["\xe2\x80\x92", "\xe2\x80\x93", "\xe2\x80\x94", "\xe2\x88\x92"], '-', $checksheet->item->part_number ?? ''));
                                            $itemPartNumber = strtoupper($itemPartNumber);
                                            $standards = $partDimensionStandards[$itemPartNumber] ?? [];
                                        }                                        // Temukan titik aktif (hanya kolom yang memiliki data input pengukuran)
                                        $activePoints = [];
                                        foreach ($dimensions as $cavKey => $points) {
                                            if (is_array($points)) {
                                                foreach ($points as $pKey => $pVal) {
                                                    if (is_array($pVal)) {
                                                        foreach ($pVal as $subV) {
                                                            if ($subV !== null && $subV !== '' && $subV !== '-' && $subV !== 0 && $subV !== '0') {
                                                                $activePoints[$pKey] = true;
                                                                break;
                                                            }
                                                        }
                                                    } else {
                                                        if ($pVal !== null && $pVal !== '' && $pVal !== '-' && $pVal !== 0 && $pVal !== '0') {
                                                            $activePoints[$pKey] = true;
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                        $activePoints = array_keys($activePoints);
                                        usort($activePoints, function($a, $b) {
                                            return (int)$a <=> (int)$b;
                                        });

                                        // Titik default jika tidak ditemukan
                                        if (empty($activePoints)) {
                                            $activePoints = range(1, 5);
                                        }

                                        // Temukan cavity maksimal untuk merender baris
                                        $actualMaxCavity = 0;
                                        foreach ($dimensions as $cavKey => $pointsData) {
                                            $cavNum = (int) filter_var($cavKey, FILTER_SANITIZE_NUMBER_INT);
                                            $actualMaxCavity = max($actualMaxCavity, $cavNum);
                                        }
                                        $displayMaxCavity = max(5, $actualMaxCavity);
                                        $anyNGInRow = false;
                                        
                                        // Helper function for single value NG validation has been moved outside loop

                                        $hasStdData = false;
                                        foreach ($activePoints as $j) {
                                            if (isset($standards[$j]['size']) && $standards[$j]['size'] !== null && $standards[$j]['size'] !== '' && $standards[$j]['size'] !== '-') {
                                                $hasStdData = true;
                                                break;
                                            }
                                        }
                                        $hasMinData = false;
                                        foreach ($activePoints as $j) {
                                            if (isset($standards[$j]['min']) && $standards[$j]['min'] !== null && $standards[$j]['min'] !== '' && $standards[$j]['min'] !== '-') {
                                                $hasMinData = true;
                                                break;
                                            }
                                        }
                                        $hasMaxData = false;
                                        foreach ($activePoints as $j) {
                                            if (isset($standards[$j]['max']) && $standards[$j]['max'] !== null && $standards[$j]['max'] !== '' && $standards[$j]['max'] !== '-') {
                                                $hasMaxData = true;
                                                break;
                                            }
                                        }
                                        $hasTolData = false;
                                        foreach ($activePoints as $j) {
                                            if (isset($standards[$j]['tolerance']) && $standards[$j]['tolerance'] !== null && $standards[$j]['tolerance'] !== '' && $standards[$j]['tolerance'] !== '-') {
                                                $hasTolData = true;
                                                break;
                                            }
                                        }

                                        $hasShoot1Data = false;
                                        for ($i = 1; $i <= $displayMaxCavity; $i++) {
                                            foreach ($activePoints as $j) {
                                                $valCheck = $dimensions[$i][$j] ?? ($dimensions["$i"][$j] ?? ($dimensions['cav'.$i][$j] ?? null));
                                                $v1 = is_array($valCheck) ? ($valCheck['p1'] ?? ($valCheck['s1'] ?? ($valCheck[0] ?? null))) : $valCheck;
                                                if ($v1 !== null && $v1 !== '' && $v1 !== '-' && $v1 !== 0 && $v1 !== '0') {
                                                    $hasShoot1Data = true;
                                                    break 2;
                                                }
                                            }
                                        }

                                        $hasShoot2Data = false;
                                        for ($i = 1; $i <= $displayMaxCavity; $i++) {
                                            foreach ($activePoints as $j) {
                                                $valCheck = $dimensions[$i][$j] ?? ($dimensions["$i"][$j] ?? ($dimensions['cav'.$i][$j] ?? null));
                                                $v2 = is_array($valCheck) ? ($valCheck['p2'] ?? ($valCheck['s2'] ?? ($valCheck[1] ?? null))) : null;
                                                if ($v2 !== null && $v2 !== '' && $v2 !== '-' && $v2 !== 0 && $v2 !== '0') {
                                                    $hasShoot2Data = true;
                                                    break 2;
                                                }
                                            }
                                        }
                                    @endphp
                                     @if($hasUserInputs && ($hasShoot1Data || $hasShoot2Data))
                                         @php
                                             $toolsArray = $checksheet->alat_ukur_array;
                                             $filteredTools = [];
                                             if (!empty($toolsArray)) {
                                                 foreach ($toolsArray as $ptKey => $toolVal) {
                                                     if ($toolVal !== null && trim((string)$toolVal) !== '') {
                                                         $filteredTools[(int)$ptKey] = trim((string)$toolVal);
                                                     }
                                                 }
                                                 ksort($filteredTools);
                                             }
                                             $uniqueTools = array_unique(array_values($filteredTools));
                                             $totalTools = count($filteredTools);
                                         @endphp
                                         <div class="px-2 pt-1 pb-0 text-left">
                                             <span class="text-dark font-weight-bold" style="font-size: 0.65rem;">
                                                 Inspector: {{ $checksheet->user->name ?? $checksheet->operator_initials ?? '-' }}
                                             </span>
                                         </div>
                                         @if($totalTools > 0)
                                             @if(count($uniqueTools) === 1)
                                                 <div class="px-2 pt-1 pb-1 text-left">
                                                     <span class="text-dark font-weight-bold" style="font-size: 0.65rem;">
                                                         Alat Ukur: {{ reset($uniqueTools) }}
                                                     </span>
                                                 </div>
                                             @else
                                                 @php
                                                     $previewParts = [];
                                                     $prevCount = 0;
                                                     foreach ($filteredTools as $pt => $tool) {
                                                         $previewParts[] = "P{$pt}: {$tool}";
                                                         if (++$prevCount >= 2) break;
                                                     }
                                                     $previewText = implode(', ', $previewParts);
                                                 @endphp
                                                 <div class="px-2 pt-1 pb-1 text-left d-flex align-items-center flex-wrap" style="gap: 4px;">
                                                     <span class="text-dark font-weight-bold" style="font-size: 0.65rem;">
                                                         Alat Ukur: {{ $previewText }}{{ $totalTools > 2 ? '...' : '' }}
                                                     </span>
                                                     @if($totalTools > 2)
                                                         <a href="#" 
                                                             class="btn-detail-alat-ukur font-weight-bold text-dark ml-1" 
                                                             data-tools='@json($filteredTools)'
                                                             data-item="{{ $checksheet->item->name ?? '-' }}"
                                                             data-part-number="{{ $checksheet->item->part_number ?? '-' }}"
                                                             title="Lihat seluruh alat ukur per point"
                                                             style="font-size: 0.65rem; color: #1e293b !important; text-decoration: underline; cursor: pointer;">
                                                             (Lihat Selengkapnya)
                                                         </a>
                                                     @endif
                                                 </div>
                                             @endif
                                         @endif
                                         <div>
                                             @if($hasShoot1Data)
                                             <!-- SHOOT 1 TABLE (ATAS) -->
                                             <div class="mb-2">
                                                 <small class="font-weight-bold text-muted d-block mb-1" style="font-size: 0.65rem;">Shoot 1:</small>
                                                 <table class="table-dimension-minimalist">
                                                     <thead class="text-center">
                                                         @if($hasStdData)
                                                             <tr>
                                                                 <td class="dim-header text-std-header">Std</td>
                                                                 @foreach ($activePoints as $j)
                                                                     <td class="dim-header text-std-header">{{ $standards[$j]['size'] ?? '-' }}</td>
                                                                 @endforeach
                                                             </tr>
                                                         @endif
                                                         @if($hasMinData)
                                                             <tr>
                                                                 <td class="dim-header text-std-header">Min</td>
                                                                 @foreach ($activePoints as $j)
                                                                     <td class="dim-header text-std-header">{{ $standards[$j]['min'] ?? '-' }}</td>
                                                                 @endforeach
                                                             </tr>
                                                         @endif
                                                         @if($hasMaxData)
                                                             <tr>
                                                                 <td class="dim-header text-std-header">Max</td>
                                                                 @foreach ($activePoints as $j)
                                                                     <td class="dim-header text-std-header">{{ $standards[$j]['max'] ?? '-' }}</td>
                                                                 @endforeach
                                                             </tr>
                                                         @endif
                                                         @if($hasTolData)
                                                             <tr>
                                                                 <td class="dim-header text-std-header">Tol</td>
                                                                 @foreach ($activePoints as $j)
                                                                     @php
                                                                         $tolVal = isset($standards[$j]['tolerance']) ? trim((string)$standards[$j]['tolerance']) : '';
                                                                         if ($tolVal !== '' && $tolVal !== '-') {
                                                                             $tolVal = str_replace([' / ', ' /', '/ '], '/', $tolVal);
                                                                             if (!preg_match('/^[±+\-\s]/u', $tolVal) && !str_contains($tolVal, '/')) {
                                                                                 $tolVal = '±' . $tolVal;
                                                                             }
                                                                         } else {
                                                                             $tolVal = '-';
                                                                         }
                                                                     @endphp
                                                                     <td class="dim-header text-std-header">{{ $tolVal }}</td>
                                                                 @endforeach
                                                             </tr>
                                                         @endif
                                                         <tr>
                                                             <td class="dim-header">Cav</td>
                                                             @foreach ($activePoints as $j)
                                                                 <td class="dim-header">Ø{{ $j }}</td>
                                                             @endforeach
                                                         </tr>
                                                     </thead>
                                                     <tbody>
                                                         @for ($i = 1; $i <= $displayMaxCavity; $i++)
                                                             @php
                                                                 $rowHasData1 = false;
                                                                 foreach ($activePoints as $j) {
                                                                     $valCheck = $dimensions[$i][$j] ?? ($dimensions["$i"][$j] ?? ($dimensions['cav'.$i][$j] ?? null));
                                                                     $v1 = is_array($valCheck) ? ($valCheck['p1'] ?? ($valCheck['s1'] ?? ($valCheck[0] ?? null))) : $valCheck;
                                                                     if ($v1 !== null && $v1 !== '' && $v1 !== '-' && $v1 !== 0 && $v1 !== '0') {
                                                                         $rowHasData1 = true;
                                                                         break;
                                                                     }
                                                                 }
                                                             @endphp
                                                             @if($rowHasData1)
                                                                 <tr>
                                                                     <td class="dim-data font-weight-bold">{{ $i }}</td>
                                                                     @foreach ($activePoints as $j)
                                                                         @php
                                                                             $valRaw = $dimensions[$i][$j] ?? ($dimensions["$i"][$j] ?? ($dimensions['cav'.$i][$j] ?? '-'));
                                                                             $val1 = is_array($valRaw) ? ($valRaw['p1'] ?? ($valRaw['s1'] ?? ($valRaw[0] ?? '-'))) : $valRaw;
                                                                             $std = $standards[$j] ?? ($standards["$j"] ?? null);
                                                                             $isNG1 = $checkValueNG($val1, $std);
                                                                             if ($isNG1) $anyNGInRow = true;
                                                                         @endphp
                                                                         <td class="dim-data {{ $isNG1 ? 'text-danger font-weight-bold' : '' }}" @if($isNG1) style="color: #dc3545 !important; font-weight: bold !important; background-color: #fef2f2 !important;" @endif>
                                                                             {{ ($val1 !== '' && $val1 !== null) ? $val1 : '-' }}
                                                                         </td>
                                                                     @endforeach
                                                                 </tr>
                                                             @endif
                                                         @endfor
                                                     </tbody>
                                                 </table>
                                             </div>
                                             @endif

                                             @if($hasShoot2Data)
                                             <!-- SHOOT 2 TABLE (BAWAH) -->
                                             <div class="mt-2">
                                                 <small class="font-weight-bold text-muted d-block mb-1" style="font-size: 0.65rem;">Shoot 2:</small>
                                                 <table class="table-dimension-minimalist">
                                                     <thead class="text-center">
                                                         <tr>
                                                             <td class="dim-header">Cav</td>
                                                             @foreach ($activePoints as $j)
                                                                 <td class="dim-header">Ø{{ $j }}</td>
                                                             @endforeach
                                                         </tr>
                                                     </thead>
                                                     <tbody>
                                                         @for ($i = 1; $i <= $displayMaxCavity; $i++)
                                                             @php
                                                                 $rowHasData2 = false;
                                                                 foreach ($activePoints as $j) {
                                                                     $valCheck = $dimensions[$i][$j] ?? ($dimensions["$i"][$j] ?? ($dimensions['cav'.$i][$j] ?? null));
                                                                     $v2 = is_array($valCheck) ? ($valCheck['p2'] ?? ($valCheck['s2'] ?? ($valCheck[1] ?? null))) : null;
                                                                     if ($v2 !== null && $v2 !== '' && $v2 !== '-' && $v2 !== 0 && $v2 !== '0') {
                                                                         $rowHasData2 = true;
                                                                         break;
                                                                     }
                                                                 }
                                                             @endphp
                                                             @if($rowHasData2)
                                                                 <tr>
                                                                     <td class="dim-data font-weight-bold">{{ $i }}</td>
                                                                     @foreach ($activePoints as $j)
                                                                         @php
                                                                             $valRaw = $dimensions[$i][$j] ?? ($dimensions["$i"][$j] ?? ($dimensions['cav'.$i][$j] ?? '-'));
                                                                             $val2 = is_array($valRaw) ? ($valRaw['p2'] ?? ($valRaw['s2'] ?? ($valRaw[1] ?? '-'))) : '-';
                                                                             $std = $standards[$j] ?? ($standards["$j"] ?? null);
                                                                             $isNG2 = $checkValueNG($val2, $std);
                                                                             if ($isNG2) $anyNGInRow = true;
                                                                         @endphp
                                                                         <td class="dim-data {{ $isNG2 ? 'text-danger font-weight-bold' : '' }}" @if($isNG2) style="color: #dc3545 !important; font-weight: bold !important; background-color: #fef2f2 !important;" @endif>
                                                                             {{ ($val2 !== '' && $val2 !== null) ? $val2 : '-' }}
                                                                         </td>
                                                                     @endforeach
                                                                 </tr>
                                                             @endif
                                                         @endfor
                                                     </tbody>
                                                 </table>
                                             </div>
                                             @endif
                                             @php
                                                 $leaderDim = is_array($checksheet->leader_dimension_check) ? $checksheet->leader_dimension_check : json_decode($checksheet->leader_dimension_check, true);
                                             @endphp
                                             @if(!empty($leaderDim))
                                                 <div style="border-top: 1px dashed #cbd5e1; margin: 6px 0 4px 0;"></div>
                                                 <div class="px-2 pt-1 pb-0 text-left d-flex justify-content-between align-items-center">
                                                     <span class="text-dark font-weight-bold" style="font-size: 0.65rem;">
                                                         {{ ($plantContext === 'jakarta') ? 'Kepala Regu' : 'Kashift QC' }}: {{ $checksheet->leaderUser->name ?? $checksheet->kashift_qc ?? '-' }}
                                                     </span>
                                                     @if(auth()->check() && auth()->user()->role !== 'inspector')
                                                         <button type="button" class="btn btn-link btn-xs p-0 ml-2 text-primary font-weight-bold btn-edit-leader-sampling" data-id="{{ $checksheet->id }}" title="Edit Pengukuran Sampling Leader" style="font-size: 0.63rem; text-decoration: none;">
                                                             <i class="fas fa-edit"></i> Edit
                                                         </button>
                                                     @endif
                                                 </div>
                                                 @if(!empty($checksheet->leader_alat_ukur))
                                                     <div class="px-2 pb-1 text-left">
                                                         <span class="text-dark font-weight-bold" style="font-size: 0.63rem;">
                                                             Alat Ukur: {{ $checksheet->leader_alat_ukur }}
                                                         </span>
                                                     </div>
                                                 @endif
                                                 <div class="mt-1">
                                                     <table class="table-dimension-minimalist">
                                                         <thead class="text-center">
                                                             <tr>
                                                                 <td class="dim-header">Cav</td>
                                                                 @foreach ($activePoints as $j)
                                                                     <td class="dim-header">Ø{{ $j }}</td>
                                                                 @endforeach
                                                             </tr>
                                                         </thead>
                                                         <tbody>
                                                             @foreach($leaderDim as $cKey => $cPoints)
                                                                 @php
                                                                     $cNum = is_numeric($cKey) ? $cKey : (int) filter_var($cKey, FILTER_SANITIZE_NUMBER_INT);
                                                                 @endphp
                                                                 <tr>
                                                                     <td class="dim-data font-weight-bold">{{ $cNum ?: $cKey }}</td>
                                                                     @foreach ($activePoints as $j)
                                                                         @php
                                                                             $valL = is_array($cPoints) ? ($cPoints[$j] ?? ($cPoints["$j"] ?? '-')) : '-';
                                                                             $std = $standards[$j] ?? ($standards["$j"] ?? null);
                                                                             $isNGL = $checkValueNG($valL, $std);
                                                                         @endphp
                                                                         <td class="dim-data {{ $isNGL ? 'text-danger font-weight-bold' : '' }}" @if($isNGL) style="color: #dc3545 !important; font-weight: bold !important; background-color: #fef2f2 !important;" @endif>
                                                                             {{ ($valL !== '' && $valL !== null) ? $valL : '-' }}
                                                                         </td>
                                                                     @endforeach
                                                                 </tr>
                                                             @endforeach
                                                         </tbody>
                                                     </table>
                                                 </div>
                                             @endif
                                        </div>           </div>
                                    @else
                                        <div class="px-2 py-1 text-center text-nowrap">
                                            <span class="text-dark font-weight-bold" style="font-size: 0.68rem; white-space: nowrap;">
                                                {{ $checksheet->scan_method === 'hardware' ? 'VERIFIKASI QUALITY IN PROCESS' : 'TIDAK ADA PENGUKURAN DIMENSI HANYA CHECK VISUAL' }}
                                            </span>
                                        </div>
                                    @endif
                                </td>


                                @endif

                                 <td class="align-middle text-nowrap">
                                      @if(in_array(strtolower($plantContext ?? $plantCode ?? 'karawang'), ['jakarta', 'jkt']))
                                          <span class="font-weight-bold">{{ number_format($checksheet->total_qty) }}</span> / <span class="text-muted">{{ number_format($checksheet->sampling_qty) }} Pcs</span>
                                      @else
                                          <span class="font-weight-bold">{{ number_format($checksheet->total_qty) }} Pcs</span>
                                      @endif
                                  </td>
                                 @php
                                    // Hitung effective OK/NG:
                                    $defectsDataEarly = is_array($checksheet->defects) ? $checksheet->defects : json_decode($checksheet->defects, true);
                                    $defectsDataEarly = is_array($defectsDataEarly) ? $defectsDataEarly : [];
                                    $consolidatedEarly = [];
                                    foreach ($defectsDataEarly as $dEarly) {
                                        if (is_array($dEarly) && isset($dEarly['type'])) {
                                            $rType = trim((string)$dEarly['type']);
                                            $rQty = (int)($dEarly['qty'] ?? 1);
                                        } elseif (is_string($dEarly) && trim($dEarly) !== '') {
                                            $rType = trim($dEarly);
                                            $rQty = 1;
                                        } else {
                                            continue;
                                        }
                                        $rKey = strtolower($rType);
                                        if (in_array($rKey, ['dimension', 'dimensi', 'ng dimensi'])) {
                                            if (!($anyNGInRow ?? false)) continue;
                                            $rKey = 'dimensi';
                                        }
                                        if (isset($consolidatedEarly[$rKey])) {
                                            $consolidatedEarly[$rKey] += $rQty;
                                        } else {
                                            $consolidatedEarly[$rKey] = $rQty;
                                        }
                                    }
                                    if (($anyNGInRow ?? false) && !isset($consolidatedEarly['dimensi'])) {
                                        $consolidatedEarly['dimensi'] = 1;
                                    }
                                    $effectiveTotalNg = array_sum($consolidatedEarly);
                                    $effectiveTotalOk = max(0, (int)$checksheet->sampling_qty - $effectiveTotalNg);
                                @endphp
                                 <td class="align-middle text-success font-weight-bold">{{ $effectiveTotalOk }}</td>
                                <td class="align-middle text-danger font-weight-bold">{{ $effectiveTotalNg }}</td>

                                @php
                                    $defectsData = is_array($checksheet->defects) ? $checksheet->defects : json_decode($checksheet->defects, true);
                                    $defectsData = is_array($defectsData) ? $defectsData : [];

                                    $consolidatedDefects = [];
                                    foreach ($defectsData as $d) {
                                        if (is_array($d) && isset($d['type'])) {
                                            $rawType = trim((string)$d['type']);
                                            $qty = (int)($d['qty'] ?? 1);
                                        } elseif (is_string($d) && trim($d) !== '') {
                                            $rawType = trim($d);
                                            $qty = 1;
                                        } else {
                                            continue;
                                        }

                                        $key = strtolower($rawType);
                                        if (in_array($key, ['dimension', 'dimensi', 'ng dimensi'])) {
                                            if (!($anyNGInRow ?? false)) {
                                                continue;
                                            }
                                            $key = 'dimensi';
                                            $displayType = 'Dimensi';
                                        } else {
                                            $displayType = strtoupper($rawType);
                                        }

                                        if (isset($consolidatedDefects[$key])) {
                                            $consolidatedDefects[$key]['qty'] += $qty;
                                        } else {
                                            $consolidatedDefects[$key] = [
                                                'type' => $displayType,
                                                'qty'  => $qty,
                                            ];
                                        }
                                    }

                                    $pcsLines = [];
                                    $nameLines = [];
                                    foreach ($consolidatedDefects as $cd) {
                                        $pcsLines[] = $cd['qty'];
                                        $nameLines[] = $cd['type'];
                                    }

                                    if ($anyNGInRow ?? false) {
                                        $hasDimensi = false;
                                        foreach ($nameLines as $name) {
                                            if (stripos($name, 'dimensi') !== false || stripos($name, 'dimension') !== false) {
                                                $hasDimensi = true;
                                                break;
                                            }
                                        }
                                        if (!$hasDimensi) {
                                            $pcsLines[] = '-';
                                            $nameLines[] = 'NG Dimensi';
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

                                <td class="align-middle">
                                     @php
                                         $effectiveJudgment = ($checksheet->judgment == 'NG' || ($anyNGInRow ?? false)) ? 'NG' : 'OK';
                                     @endphp
                                     <span class="badge badge-{{ $effectiveJudgment == 'OK' ? 'success' : 'danger' }}" 
                                           title="{{ $checksheet->judgment != $effectiveJudgment ? 'Warning: Database judgment differs from dimension check' : '' }}">
                                         {{ $effectiveJudgment }}
                                     </span>
                                </td>
                                <td class="align-middle font-weight-bold text-nowrap" style="font-size: 0.75rem;">{{ in_array($checksheet->tujuan, ['WIP', 'FG']) ? $checksheet->tujuan : '-' }}</td>
                                 @if(request('view_mode') !== 'verifikasi')
                                 {{-- Kashift QC --}}
                                 <td class="align-middle text-center text-nowrap" style="min-width: 120px;">
                                     {!! renderApprovalBadgeHtml($checksheet, 'kashift', $checksheet->kashift_qc, $checksheet->kashift_approved_at, $checksheet->rejection_remarks) !!}
                                 </td>

                                 {{-- Supervisor QC --}}
                                 <td class="align-middle text-center text-nowrap" style="min-width: 120px;">
                                     {!! renderApprovalBadgeHtml($checksheet, 'supervisor', $checksheet->supervisor_qc, $checksheet->supervisor_approved_at, $checksheet->rejection_remarks) !!}
                                 </td>

                                 {{-- Asst Manager QC --}}
                                 <td class="align-middle text-center text-nowrap" style="min-width: 120px;">
                                     {!! renderApprovalBadgeHtml($checksheet, 'asst_manager', $checksheet->asst_manager_qc, $checksheet->asst_manager_approved_at, $checksheet->rejection_remarks) !!}
                                 </td>

                                 {{-- Manager QC --}}
                                 <td class="align-middle text-center text-nowrap" style="min-width: 120px;">
                                     {!! renderApprovalBadgeHtml($checksheet, 'manager', $checksheet->manager_qc, $checksheet->manager_approved_at, $checksheet->rejection_remarks) !!}
                                 </td>
                                 @endif {{-- end view_mode !== verifikasi --}}

                                <td class="align-middle">
                                    @if($checksheet->rejection_remarks)
                                        <div class="text-danger font-weight-bold">
                                            <i class="fas fa-exclamation-triangle"></i> REJECTED
                                        </div>
                                        <small class="text-muted">{{ $checksheet->rejection_remarks }}</small>
                                        @if($checksheet->remarks)
                                            <br><small class="text-secondary font-italic">Ket: {!! str_replace('[SORTIR_CLOSED]', '<span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle"></i> STATUS: CLOSE</span>', e($checksheet->remarks)) !!}</small>
                                        @endif
                                    @else
                                        @php
                                            // defects disimpan sebagai [['type'=>'Dimensi','qty'=>1], ...]
                                            $defectsArr = (array) ($checksheet->defects ?? []);
                                            $hasNonDimensiDefect = false;
                                            $hasAnyQtyDefect = false;
                                            foreach ($defectsArr as $d) {
                                                $dType = is_array($d) ? ($d['type'] ?? '') : (string) $d;
                                                $dQty  = is_array($d) ? (int) ($d['qty'] ?? 1) : 1;
                                                if ($dQty > 0 && !empty($dType)) {
                                                    $hasAnyQtyDefect = true;
                                                    if (!preg_match('/dimensi|dimension/i', trim($dType))) {
                                                        $hasNonDimensiDefect = true;
                                                    }
                                                }
                                            }
                                            $isOnlyDimensiDefect = $hasAnyQtyDefect && !$hasNonDimensiDefect;
                                            $remarksText = trim($checksheet->remarks ?? '');
                                        @endphp
                                        @if($checksheet->next_proses && !$isOnlyDimensiDefect)
                                            <div class="mb-1">
                                                <span class="badge badge-danger px-2 py-1">
                                                    <i class="fas fa-exclamation-circle"></i>
                                                    LABEL MERAH: {{ $checksheet->next_proses }}
                                                </span>
                                                <br>
                                                @if(!str_contains($checksheet->remarks ?? '', '[SORTIR_CLOSED]'))
                                                    <span class="text-danger small font-weight-bold ml-1">
                                                        <i class="fas fa-clock"></i> STATUS: OPEN
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                        @if(!empty($remarksText))
                                            {!! str_replace('[SORTIR_CLOSED]', '<span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle"></i> STATUS: CLOSE</span>', e($checksheet->remarks)) !!}
                                        @elseif(!$checksheet->next_proses || $isOnlyDimensiDefect)
                                            -
                                        @endif
                                    @endif
                                </td>


                                @if(request('view_mode') === 'verifikasi' ? auth()->user()->role !== 'inspector' : !in_array(auth()->user()->role, ['inspector']))
                                    <td class="align-middle text-center text-nowrap no-export" style="{{ auth()->user()->role === 'admin' ? 'width: 50px;' : 'min-width: 170px;' }}">
                                        @php
                                            $user = auth()->user();
                                            $isAdmin = $user->role === 'admin';
                                            $isJakarta = strtolower(optional($user->plant)->code) === 'jakarta';
                                            $isSpvJakarta = $user->role === 'supervisor' && $isJakarta;
                                            $isKaruJakarta = $user->role === 'karu_qc' && $isJakarta;

                                            $kashiftApproved = !empty($checksheet->kashift_qc) && $checksheet->kashift_qc !== 'REJECTED';
                                            $supervisorApproved = !empty($checksheet->supervisor_qc) && $checksheet->supervisor_qc !== 'REJECTED';
                                            $asstApproved = !empty($checksheet->asst_manager_qc) && $checksheet->asst_manager_qc !== 'REJECTED';

                                            $canApproveKashift = ($user->role === 'kashift' || $isAdmin || $isSpvJakarta || $isKaruJakarta) && (!$checksheet->kashift_qc || $checksheet->kashift_qc === 'REJECTED');
                                            $canApproveSupervisor = ($user->role === 'supervisor' || $isAdmin) && (!$checksheet->supervisor_qc || $checksheet->supervisor_qc === 'REJECTED') && $kashiftApproved;
                                            $canApproveAsst = ($user->role === 'asst_manager' || $isAdmin) && (!$checksheet->asst_manager_qc || $checksheet->asst_manager_qc === 'REJECTED') && $supervisorApproved;
                                            $canApproveManager = ($user->role === 'manager' || $isAdmin) && (!$checksheet->manager_qc || $checksheet->manager_qc === 'REJECTED') && $asstApproved;

                                            $plantContext = strtolower(request('plant') ?? optional($user->plant)->code ?? 'karawang');
                                            $kashiftLabel = ($plantContext === 'jakarta') ? 'Kepala Regu' : 'Kashift QC';
                                            $kashiftAcronym = ($plantContext === 'jakarta') ? '' : ' KS';

                                            $showEdit = (request('view_mode') === 'verifikasi' || $canEdit);
                                            $showDel = (request('view_mode') === 'verifikasi' || $canDelete);
                                            $statusUrl = $isAdmin ? route('admin.in_process.edit_approval', array_merge(['id' => $checksheet->id], request()->all())) : null;
                                            $isOpenNextProcess = \App\Helpers\ApprovalHelper::isNextProcessOpen($checksheet);
                                        @endphp

                                        @if(request('view_mode') !== 'verifikasi' && $loop->first)
                                            @include('partials.bulk_approve_button')
                                        @endif

                                        {{-- Non-Admin Roles: Show Inline Approve/Reject Button for User's Own Role --}}
                                        @if(request('view_mode') !== 'verifikasi' && !$isAdmin)
                                            @if(($user->role === 'kashift' || $isSpvJakarta || $isKaruJakarta) && $canApproveKashift)
                                                @if($isOpenNextProcess)
                                                    <button type="button" class="btn btn-warning btn-sm m-1 btn-blocked-next-process" title="Data Tidak Bisa Di-Approve (Next proses masih OPEN)">
                                                        <i class="fas fa-lock"></i> Approve{{ $kashiftAcronym }}
                                                    </button>
                                                @else
                                                    <form action="{{ route('in_process.approve', array_merge(['id' => $checksheet->id, 'type' => 'kashift'], request()->all())) }}" method="POST" class="d-inline ajax-form">
                                                        @csrf
                                                        <input type="hidden" name="page" value="{{ request('page') }}">
                                                        <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                        <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                        <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                        <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                        <input type="hidden" name="search" value="{{ request('search') }}">
                                                        <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                        <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                        <button type="submit" class="btn btn-success btn-sm m-1" title="Approve (Kashift)">
                                                            <i class="fas fa-check"></i> Approve{{ $kashiftAcronym }}
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button" class="btn btn-danger btn-sm m-1 btn-open-reject" title="Reject (Kashift)" data-route="{{ route('in_process.reject', ['id' => $checksheet->id, 'type' => 'kashift'] + $qParams) }}" data-role-label="{{ $kashiftLabel }}">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            @elseif($user->role === 'supervisor' && $canApproveSupervisor)
                                                @if($isOpenNextProcess)
                                                    <button type="button" class="btn btn-warning btn-sm m-1 btn-blocked-next-process" title="Data Tidak Bisa Di-Approve (Next proses masih OPEN)">
                                                        <i class="fas fa-lock"></i> Approve SPV
                                                    </button>
                                                @else
                                                    <form action="{{ route('in_process.approve', ['id' => $checksheet->id, 'type' => 'supervisor'] + $qParams) }}" method="POST" class="d-inline ajax-form">
                                                        @csrf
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
                                                @endif
                                                <button type="button" class="btn btn-danger btn-sm m-1 btn-open-reject" title="Reject (SPV)" data-route="{{ route('in_process.reject', ['id' => $checksheet->id, 'type' => 'supervisor'] + $qParams) }}" data-role-label="Supervisor">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            @elseif($user->role === 'asst_manager' && $canApproveAsst)
                                                @if($isOpenNextProcess)
                                                    <button type="button" class="btn btn-warning btn-sm m-1 btn-blocked-next-process" title="Data Tidak Bisa Di-Approve (Next proses masih OPEN)">
                                                        <i class="fas fa-lock"></i> Approve AM
                                                    </button>
                                                @else
                                                    <form action="{{ route('in_process.approve', ['id' => $checksheet->id, 'type' => 'asst_manager'] + $qParams) }}" method="POST" class="d-inline ajax-form">
                                                        @csrf
                                                        <input type="hidden" name="page" value="{{ request('page') }}">
                                                        <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                        <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                        <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                        <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                        <input type="hidden" name="search" value="{{ request('search') }}">
                                                        <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                        <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                        <button type="submit" class="btn btn-success btn-sm m-1" title="Approve (Asst Manager)">
                                                            <i class="fas fa-check"></i> Approve AM
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button" class="btn btn-danger btn-sm m-1 btn-open-reject" title="Reject (Asst Manager)" data-route="{{ route('in_process.reject', ['id' => $checksheet->id, 'type' => 'asst_manager'] + $qParams) }}" data-role-label="Asst Manager">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            @elseif($user->role === 'manager' && $canApproveManager)
                                                @if($isOpenNextProcess)
                                                    <button type="button" class="btn btn-warning btn-sm m-1 btn-blocked-next-process" title="Data Tidak Bisa Di-Approve (Next proses masih OPEN)">
                                                        <i class="fas fa-lock"></i> Approve MGR
                                                    </button>
                                                @else
                                                    <form action="{{ route('in_process.approve', ['id' => $checksheet->id, 'type' => 'manager'] + $qParams) }}" method="POST" class="d-inline ajax-form">
                                                        @csrf
                                                        <input type="hidden" name="page" value="{{ request('page') }}">
                                                        <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                        <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                        <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                        <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                        <input type="hidden" name="search" value="{{ request('search') }}">
                                                        <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                        <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                        <button type="submit" class="btn btn-success btn-sm m-1" title="Approve (Manager)">
                                                            <i class="fas fa-check"></i> Approve MGR
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button" class="btn btn-danger btn-sm m-1 btn-open-reject" title="Reject (Manager)" data-route="{{ route('in_process.reject', ['id' => $checksheet->id, 'type' => 'manager'] + $qParams) }}" data-role-label="Manager">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            @endif
                                        @endif

                                        {{-- 3-Dots Dropdown Menu --}}
                                        <div class="dropdown d-inline-block">
                                            <button class="btn btn-light btn-sm border shadow-sm" type="button"
                                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                                    style="width:32px;height:32px;border-radius:8px;padding:0;" title="Opsi Aksi">
                                                <i class="fas fa-ellipsis-v text-secondary"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right shadow border-0" style="border-radius:8px;min-width:180px;">
                                                @if(request('view_mode') !== 'verifikasi' && $isAdmin)
                                                    {{-- Approve Kashift (Admin Only in Dropdown) --}}
                                                    @if($canApproveKashift)
                                                        @if($isOpenNextProcess)
                                                            <button type="button" class="dropdown-item text-muted font-weight-bold btn-blocked-next-process">
                                                                <i class="fas fa-lock text-warning fa-fw mr-2"></i> Approve {{ $kashiftLabel }}
                                                            </button>
                                                        @else
                                                            <form action="{{ route('in_process.approve', array_merge(['id' => $checksheet->id, 'type' => 'kashift'], request()->all())) }}" method="POST" class="d-inline w-100 ajax-form">
                                                                @csrf
                                                                <input type="hidden" name="page" value="{{ request('page') }}">
                                                                <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                                                                <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                                                                <input type="hidden" name="item_id" value="{{ request('item_id') }}">
                                                                <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                                                                <input type="hidden" name="search" value="{{ request('search') }}">
                                                                <input type="hidden" name="shift" value="{{ request('shift') }}">
                                                                <input type="hidden" name="plant" value="{{ request('plant') }}">
                                                                <button type="submit" class="dropdown-item text-success font-weight-bold">
                                                                    <i class="fas fa-check-circle text-success fa-fw mr-2"></i> Approve {{ $kashiftLabel }}
                                                                </button>
                                                            </form>
                                                        @endif
                                                        <button type="button" class="dropdown-item text-danger font-weight-bold btn-open-reject" data-route="{{ route('in_process.reject', ['id' => $checksheet->id, 'type' => 'kashift'] + $qParams) }}" data-role-label="{{ $kashiftLabel }}">
                                                            <i class="fas fa-times-circle text-danger fa-fw mr-2"></i> Reject {{ $kashiftLabel }}
                                                        </button>
                                                        <div class="dropdown-divider"></div>
                                                    @endif

                                                    {{-- Approve Supervisor (Admin Only in Dropdown) --}}
                                                    @if($canApproveSupervisor)
                                                        @if($isOpenNextProcess)
                                                             <button type="button" class="dropdown-item text-muted font-weight-bold btn-blocked-next-process">
                                                                <i class="fas fa-lock text-warning fa-fw mr-2"></i> Approve SPV
                                                            </button>
                                                        @else
                                                            <form action="{{ route('in_process.approve', ['id' => $checksheet->id, 'type' => 'supervisor'] + $qParams) }}" method="POST" class="d-inline w-100 ajax-form">
                                                                @csrf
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
                                                        @endif
                                                        <button type="button" class="dropdown-item text-danger font-weight-bold btn-open-reject" data-route="{{ route('in_process.reject', ['id' => $checksheet->id, 'type' => 'supervisor'] + $qParams) }}" data-role-label="Supervisor">
                                                            <i class="fas fa-times-circle text-danger fa-fw mr-2"></i> Reject SPV
                                                        </button>
                                                        <div class="dropdown-divider"></div>
                                                    @endif

                                                    {{-- Approve Asst Manager (Admin Only in Dropdown) --}}
                                                    @if($canApproveAsst)
                                                        @if($isOpenNextProcess)
                                                            <button type="button" class="dropdown-item text-muted font-weight-bold btn-blocked-next-process">
                                                                <i class="fas fa-lock text-warning fa-fw mr-2"></i> Approve AM
                                                            </button>
                                                        @else
                                                            <form action="{{ route('in_process.approve', ['id' => $checksheet->id, 'type' => 'asst_manager'] + $qParams) }}" method="POST" class="d-inline w-100 ajax-form">
                                                                @csrf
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
                                                        @endif
                                                        <button type="button" class="dropdown-item text-danger font-weight-bold btn-open-reject" data-route="{{ route('in_process.reject', ['id' => $checksheet->id, 'type' => 'asst_manager'] + $qParams) }}" data-role-label="Asst Manager">
                                                            <i class="fas fa-times-circle text-danger fa-fw mr-2"></i> Reject AM
                                                        </button>
                                                        <div class="dropdown-divider"></div>
                                                    @endif

                                                    {{-- Approve Manager (Admin Only in Dropdown) --}}
                                                    @if($canApproveManager)
                                                        @if($isOpenNextProcess)
                                                            <button type="button" class="dropdown-item text-muted font-weight-bold btn-blocked-next-process">
                                                                <i class="fas fa-lock text-warning fa-fw mr-2"></i> Approve MGR
                                                            </button>
                                                        @else
                                                            <form action="{{ route('in_process.approve', ['id' => $checksheet->id, 'type' => 'manager'] + $qParams) }}" method="POST" class="d-inline w-100 ajax-form">
                                                                @csrf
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
                                                        @endif
                                                        <button type="button" class="dropdown-item text-danger font-weight-bold btn-open-reject" data-route="{{ route('in_process.reject', ['id' => $checksheet->id, 'type' => 'manager'] + $qParams) }}" data-role-label="Manager">
                                                            <i class="fas fa-times-circle text-danger fa-fw mr-2"></i> Reject MGR
                                                        </button>
                                                        <div class="dropdown-divider"></div>
                                                    @endif

                                                    @if($statusUrl)
                                                        <a href="{{ $statusUrl }}" class="dropdown-item no-loader btn-status-modal">
                                                            <i class="fas fa-user-check text-info fa-fw mr-2"></i> Status Approval
                                                        </a>
                                                        <div class="dropdown-divider"></div>
                                                    @endif
                                                @endif

                                                @if($showEdit)
                                                    <a href="{{ route('in_process.edit', array_merge(['id' => $checksheet->id], request()->all())) }}" class="dropdown-item no-loader btn-edit-modal">
                                                        <i class="fas fa-edit text-warning fa-fw mr-2"></i> Edit
                                                    </a>
                                                @endif

                                                @if($showDel)
                                                    @if($showEdit) <div class="dropdown-divider"></div> @endif
                                                    <form action="{{ route('in_process.destroy', array_merge(request()->query(), ['id' => $checksheet->id])) }}" method="POST" class="d-inline w-100">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger btn-delete w-100 text-left">
                                                            <i class="fas fa-trash fa-fw mr-2"></i> Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $checksheets->withQueryString()->links() }}
            </div>
        </div>
    </div>

    <!-- QR Code Traceability Modal -->
    <div class="modal fade" id="qrModal" tabindex="-1" role="dialog" aria-labelledby="qrModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="qrModalLabel">
                        <i class="fas fa-qrcode mr-2"></i> Traceability QR Code
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <table class="table table-bordered table-striped">
                        <tr>
                            <th style="width: 25%">QR Raw</th>
                            <td id="modal-qr-raw" style="word-break: break-all; font-family: monospace;"></td>
                        </tr>
                        <tr>
                            <th>Part Code</th>
                            <td id="modal-qr-part"></td>
                        </tr>
                        <tr>
                            <th>Supplier ID</th>
                            <td id="modal-qr-supplier"></td>
                        </tr>
                        <tr>
                            <th>Qty</th>
                            <td id="modal-qr-qty"></td>
                        </tr>
                        <tr>
                            <th>Unique ID</th>
                            <td id="modal-qr-unique"></td>
                        </tr>
                        <tr>
                            <th>SAP Code</th>
                            <td id="modal-qr-sap"></td>
                        </tr>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
                <div class="modal-header bg-white" style="border-bottom: 2px solid #e2e8f0; border-radius: 12px 12px 0 0; padding: 1rem 1.5rem;">
                    <h5 class="modal-title text-primary font-weight-bold" id="editModalLabel">
                        <i class="fas fa-edit mr-2"></i>Edit Checksheet In-Process
                    </h5>
                    <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body bg-light px-4 py-4" id="editModalBody">
                    <!-- Loaded via AJAX -->
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <p class="mt-2 text-muted small">Memuat data checksheet...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Modal (Admin) -->
    <div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-labelledby="statusModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="statusModalLabel">
                        <i class="fas fa-tasks mr-2"></i> Update Status Approval Admin
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="statusModalBody">
                    <!-- Loaded via AJAX -->
                    <div class="text-center py-5">
                        <div class="spinner-border text-info" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
     <!-- Single Reusable Rejection Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header bg-danger text-white py-3 px-4">
                    <h5 class="modal-title font-weight-bold" id="rejectModalLabel" style="font-size: 0.95rem;">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Konfirmasi Rejection
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="outline: none;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="rejectForm" method="POST" class="ajax-form">
                    @csrf
                    <div id="modal-errors" class="mx-3 mt-3" style="display: none;"></div>
                    <div class="modal-body p-4" style="background-color: #f8fafc;">
                        <div class="alert alert-warning mb-3">
                            <i class="fas fa-info-circle mr-1"></i> Anda akan menolak checksheet ini sebagai <strong id="rejectRoleLabel">-</strong>
                        </div>
                        <div class="form-group mb-0">
                            <label for="reject_remarks" class="small font-weight-bold text-gray-700">
                                Alasan Rejection <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control form-control-sm border-0 shadow-sm"
                                id="reject_remarks" name="rejection_remarks" rows="4"
                                placeholder="Masukkan alasan rejection (minimal 10 karakter)" required minlength="10"
                                maxlength="500"></textarea>
                            <small class="form-text text-muted text-right">
                                <span id="rejectCharCount">0</span>/500 karakter
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer bg-white py-2 px-4" style="border-top: 1px solid #e2e8f0;">
                        <button type="button" class="btn btn-light btn-sm border px-3" data-dismiss="modal">
                            <i class="fas fa-times mr-1"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-danger btn-sm px-3 shadow-sm btn-confirm-reject">
                            <i class="fas fa-ban mr-1"></i> Tolak Checksheet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection
@push('scripts')
    <script src="{{ asset('js/vendor/item-search.js') }}?v={{ filemtime(public_path('js/vendor/item-search.js')) }}"></script>
    <script src="{{ asset('js/vendor/qr-scanner.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/checksheet/in-process.js') }}?v={{ file_exists(public_path('js/checksheet/in-process.js')) ? filemtime(public_path('js/checksheet/in-process.js')) : '1.0' }}"></script>
    <!-- Modal Import Data Dimensi -->
    <div class="modal fade" id="importMeasurementsModal" tabindex="-1" role="dialog" aria-labelledby="importMeasurementsModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="{{ route('in_process.import_measurements') }}" method="POST" enctype="multipart/form-data" id="importMeasurementsForm" class="no-loader">
                    @csrf
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title" id="importMeasurementsModalLabel">
                            <i class="fas fa-file-import mr-2"></i> Import Data 
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info small">
                            <i class="fas fa-info-circle mr-1"></i>
                            <strong>Petunjuk:</strong><br>
                            1. Gunakan fitur <strong>Export Data Dimensi</strong> untuk mendapatkan file template <strong>.xlsx</strong>.<br>
                            2. Masukkan nilai hasil ukur pada kolom yang sesuai di Excel.<br>
                            3. Simpan file tetap dalam format <strong>.xlsx</strong> (tidak perlu ubah ke CSV).<br>
                            4. Unggah file di bawah ini. Sistem akan menghitung status OK/NG secara otomatis.
                        </div>
                        <div class="form-group">
                            <label for="importFile" class="font-weight-bold">Pilih File XLSX / CSV:</label>
                            <div class="custom-file">
                                <input type="file" name="file" class="custom-file-input" id="importFile" accept=".xlsx,.xls,.csv" required>
                                <label class="custom-file-label" for="importFile">Pilih file...</label>
                            </div>
                            <small class="form-text text-muted">Format didukung: <strong>.xlsx</strong> (disarankan) atau .csv</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary shadow-sm" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary shadow-sm no-loader" id="btnSubmitImport">
                            <i class="fas fa-upload mr-1"></i> Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if(auth()->check() && auth()->user()->role === 'admin')
        <!-- Modal Kelola Item Tersembunyi (Admin Only) -->
        <div class="modal fade" id="modalHiddenItems" tabindex="-1" role="dialog" aria-labelledby="modalHiddenItemsLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                    <style>
                        #tableHiddenItems .custom-control-input:checked ~ .custom-control-label::before {
                            background-color: #7c3aed !important;
                            border-color: #7c3aed !important;
                        }
                        #tableHiddenItems tbody tr:hover {
                            background-color: #f5f3ff !important;
                        }
                    </style>
                    <form action="{{ route('in_process.hidden_items') }}" method="POST" id="formHiddenItems" class="no-loader">
                        @csrf
                        <input type="hidden" name="plant" value="{{ request('plant') }}">
                        
                        <!-- Header Model Edit -->
                        <div class="modal-header bg-white py-3 px-4" style="border-bottom: 2px solid #e2e8f0; border-radius: 12px 12px 0 0;">
                            <h5 class="modal-title font-weight-bold" id="modalHiddenItemsLabel" style="font-size: 1.05rem; color: #7c3aed;">
                                <i class="fas fa-eye-slash mr-2" style="color: #7c3aed;"></i>Kelola Item Tersembunyi In-Process
                            </h5>
                            <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        
                        <!-- Body Model Edit -->
                        <div class="modal-body bg-light px-4 py-4" style="max-height: 70vh; overflow-y: auto;">
                            <!-- Banner Petunjuk -->
                            <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0 !important;">
                                <div class="card-body p-3 bg-white">
                                    <div class="d-flex align-items-center text-gray-700 small">
                                        <i class="fas fa-shield-alt fa-lg mr-3" style="color: #7c3aed;"></i>
                                        <div>
                                            <strong class="text-dark">Keamanan Data:</strong> Fitur ini <u>hanya menyembunyikan (filter tampilan)</u> dari pengguna non-admin dan <strong>SAMA SEKALI TIDAK MENGHAPUS DATA</strong> dari database. Item dapat dimunculkan kembali kapan saja untuk semua pengguna dengan melepas centang.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card Option Sembunyikan Baris NG -->
                            <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #fee2e2 !important; background-color: #fff5f5;">
                                <div class="card-body p-3">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" name="hide_ng_rows" value="1" class="custom-control-input" id="switchHideNgRows" {{ ($hideNgRows ?? '0') == '1' ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold text-danger" for="switchHideNgRows" style="font-size: 0.86rem; cursor: pointer;">
                                            <i class="fas fa-exclamation-triangle mr-1"></i>Sembunyikan Khusus Baris Data yang Berstatus NG Dimensi
                                        </label>
                                    </div>
                                    <small class="form-text text-muted mt-1" style="font-size: 0.76rem; line-height: 1.3;">
                                        Jika diaktifkan, <strong>hanya baris data/transaksi yang berstatus NG Dimensi</strong> yang akan disembunyikan dari pengguna non-admin. Baris data berkategori <strong>OK</strong> pada Part Name tersebut tetap akan ditampilkan secara normal.
                                    </small>
                                </div>
                            </div>

                            <!-- Card Option Sembunyikan Baris Visual Only / Tanpa Pengukuran Dimensi -->
                            <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #fde68a !important; background-color: #fffbeb;">
                                <div class="card-body p-3">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" name="hide_no_dimension_rows" value="1" class="custom-control-input" id="switchHideNoDimensionRows" {{ ($hideNoDimensionRows ?? '0') == '1' ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="switchHideNoDimensionRows" style="font-size: 0.86rem; cursor: pointer; color: #d97706;">
                                            <i class="fas fa-eye mr-1"></i>Sembunyikan Baris Data Visual Only / Tanpa Pengukuran Dimensi
                                        </label>
                                    </div>
                                    <small class="form-text text-muted mt-1" style="font-size: 0.76rem; line-height: 1.3;">
                                        Jika diaktifkan, <strong>baris data/transaksi yang tidak memiliki pengukuran dimensi (Check Visual Only)</strong> akan disembunyikan dari pengguna non-admin.
                                    </small>
                                </div>
                            </div>

                            <!-- Card Tabel & Pencarian -->
                            <div class="card border-0 shadow-sm mb-1" style="border-radius: 10px; border: 1px solid #e2e8f0 !important; overflow: hidden;">
                                <div class="card-header bg-white py-3 px-3 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="border-bottom: 1px solid #e2e8f0 !important; gap: 10px;">
                                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                        <div class="input-group input-group-sm" style="width: 200px;">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text bg-light border-right-0" style="border-color: #cbd5e1;"><i class="fas fa-search text-muted"></i></span>
                                            </div>
                                            <input type="text" id="searchHiddenModalItem" class="form-control border-left-0" style="border-color: #cbd5e1; font-size: 0.8rem;" placeholder="Cari Part Name / No / Cust...">
                                        </div>
                                        <div style="width: 175px;">
                                            <select id="filterDimensionModalItem" class="form-control form-control-sm" style="border-color: #cbd5e1; font-size: 0.78rem;">
                                                <option value="">Semua Tipe Check</option>
                                                <option value="1">Ada Dimensi</option>
                                                <option value="0">Visual Only (Tanpa Dimensi)</option>
                                                <option value="ng">NG Dimensi</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                        <button type="button" class="btn btn-sm rounded-pill px-3 shadow-xs" id="btnSelectNgHidden" style="font-size: 0.75rem; color: #dc2626; border: 1px solid #fca5a5; background-color: #fef2f2;" title="Centang otomatis semua item yang memiliki riwayat Hasil NG Dimensi">
                                            <i class="fas fa-exclamation-circle mr-1"></i>Centang Item NG Dimensi
                                        </button>
                                        <button type="button" class="btn btn-sm rounded-pill px-3 shadow-xs" id="btnSelectNoDimensionHidden" style="font-size: 0.75rem; color: #d97706; border: 1px solid #f59e0b; background-color: #fffbeb;" title="Centang otomatis semua item tanpa standar dimensi">
                                            <i class="fas fa-eye mr-1"></i>Centang Tanpa Dimensi
                                        </button>
                                        <button type="button" class="btn btn-sm rounded-pill px-3 shadow-xs" id="btnSelectAllHidden" style="font-size: 0.75rem; color: #7c3aed; border: 1px solid #7c3aed; background-color: #f5f3ff;">
                                            <i class="fas fa-check-square mr-1"></i>Centang Semua
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-xs" id="btnUnselectAllHidden" style="font-size: 0.75rem;">
                                            <i class="fas fa-square mr-1"></i>Hapus Centang
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body p-0 bg-white">
                                    <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                                        <table class="table table-hover table-striped mb-0" id="tableHiddenItems">
                                            <thead class="bg-light sticky-top" style="z-index: 10; border-bottom: 2px solid #e2e8f0;">
                                                <tr>
                                                    <th style="width: 65px; background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="text-center py-2 font-weight-bold text-uppercase">Hide</th>
                                                    <th style="width: 140px; background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="py-2 font-weight-bold text-uppercase">Tipe Check</th>
                                                    <th style="background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="py-2 font-weight-bold text-uppercase">Part Name</th>
                                                    <th style="background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="py-2 font-weight-bold text-uppercase">Part Number</th>
                                                    <th style="background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="py-2 font-weight-bold text-uppercase">Customer</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbodyHiddenItems">
                                                 <tr>
                                                     <td colspan="5" class="text-center text-muted py-4">
                                                         <i class="fas fa-spinner fa-spin mr-2 text-primary"></i> Memuat data item...
                                                     </td>
                                                 </tr>
                                             </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Model Edit -->
                        <div class="modal-footer bg-white py-3 px-4" style="border-top: 2px solid #e2e8f0; border-radius: 0 0 12px 12px;">
                            <div class="mr-auto d-flex align-items-center">
                                <span class="badge border px-3 py-2 shadow-xs" style="background-color: #fef2f2; border-color: #fecaca !important; color: #dc2626; font-size: 0.78rem;" id="countSelectedHidden">
                                    <i class="fas fa-eye-slash mr-1" style="color: #dc2626;"></i> Total Item Tersembunyi: <strong style="color: #dc2626;">{{ count($hiddenItemIds ?? []) }}</strong>
                                </span>
                            </div>
                            <button type="button" class="btn btn-secondary shadow-sm rounded-pill px-4" data-dismiss="modal">
                                <i class="fas fa-times mr-1"></i>Batal
                            </button>
                            <button type="submit" class="btn shadow-sm rounded-pill px-4 text-white font-weight-bold" style="background-color: #7c3aed; border: none; box-shadow: 0 4px 12px rgba(124, 58, 237, 0.25) !important;">
                                <i class="fas fa-save mr-1"></i>Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Detail Alat Ukur Per Point (Single Reusable Modal) -->
    <div class="modal fade" id="modalDetailAlatUkur" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-sm" style="max-width: 440px;" role="document">
            <div class="modal-content" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border: 0;">
                <div class="modal-header bg-white py-3 px-4" style="border-radius: 12px 12px 0 0; border-bottom: 1px solid #e2e8f0;">
                    <div>
                        <h6 class="modal-title font-weight-bold text-dark mb-0" style="font-size: 0.85rem;">
                            <i class="fas fa-tools mr-2 text-dark"></i>Daftar Alat Ukur Per Point
                        </h6>
                        <small class="text-muted font-weight-bold" id="alatUkurModalSubtitle" style="font-size: 0.68rem;">-</small>
                    </div>
                    <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close" style="outline: none;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-3" style="background-color: #f8fafc; max-height: 60vh; overflow-y: auto;">
                    <div class="table-responsive bg-white rounded shadow-sm" style="border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden;">
                        <table class="table-sm mb-0 text-center" style="width: 100%; border-collapse: separate; border-spacing: 0; background: #ffffff;">
                            <thead style="position: sticky; top: 0; z-index: 5;">
                                <tr>
                                    <th style="width: 35%; background-color: #f8fafc !important; color: #475569 !important; font-weight: 700; text-transform: uppercase; font-size: 0.65rem; padding: 6px 8px; text-align: center; border-bottom: 1px solid #cbd5e1; border-right: 1px solid #cbd5e1;">Point</th>
                                    <th style="width: 65%; background-color: #f8fafc !important; color: #475569 !important; font-weight: 700; text-transform: uppercase; font-size: 0.65rem; padding: 6px 8px; text-align: left; border-bottom: 1px solid #cbd5e1;">Alat Ukur</th>
                                </tr>
                            </thead>
                            <tbody id="alatUkurModalTableBody">
                                <!-- Populated dynamically via JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-white py-2 px-4" style="border-radius: 0 0 12px 12px; border-top: 1px solid #e2e8f0;">
                    <button type="button" class="btn btn-light btn-sm border px-3" data-dismiss="modal" style="font-size: 0.72rem;">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    @include('partials.qr_scanner_modal')

    @php $bulkApproveRoute = route('in_process.bulk_approve'); @endphp
    @include('partials.bulk_approve_script')

    <!-- Float Menu untuk Bulk Delete -->
    @if(auth()->check() && auth()->user()->role === 'admin')
    <div id="bulkActionMenu" class="position-fixed shadow-lg rounded" style="bottom: 80px; left: 50%; transform: translateX(-50%); display: none; z-index: 1050; background: white; padding: 15px; border: 1px solid #e3e6f0;">
        <div class="d-flex align-items-center">
            <span class="mr-3 font-weight-bold text-gray-800"><span id="bulkSelectedCount">0</span> Data Terpilih</span>
            <button class="btn btn-danger btn-sm shadow-sm" id="btnBulkDelete">
                <i class="fas fa-trash-alt mr-1"></i> Hapus Data
            </button>
        </div>
    </div>
    @endif

    <script>
        window.inProcessConfig = {
            routePrint: "{{ route('in_process.print') }}",
            routeExportPdf: "{{ route('in_process.export_pdf') }}",
            routeExportMeasurements: "{{ route('in_process.export_measurements') }}",
            routeDailyRecap: "{{ route('in_process.daily_recap') }}",
            routeHiddenItemsData: "{{ route('in_process.hidden_items_data', ['plant' => request('plant')]) }}",
            routeBulkDestroy: "{{ route('in_process.bulk_destroy') }}",
            csrfToken: "{{ csrf_token() }}"
        };
        window.leaderSamplingConfig = {
            samplingDataUrl: "{{ route('in_process.leader_sampling_data', ['id' => ':id']) }}",
            approveUrl: "{{ route('in_process.approve', ['id' => ':id', 'type' => 'kashift']) }}",
            csrfToken: "{{ csrf_token() }}",
            plant: "{{ $plantContext ?? 'karawang' }}",
            roleLabel: "{{ ($plantContext === 'jakarta') ? 'Kepala Regu' : 'Kashift QC' }}"
        };
    </script>
    <script src="{{ asset('js/checksheet/in-process-index.js') }}?v={{ file_exists(public_path('js/checksheet/in-process-index.js')) ? filemtime(public_path('js/checksheet/in-process-index.js')) : '1.0' }}"></script>
    @include('partials.modal_leader_dimension_sampling')
    <script src="{{ asset('js/checksheet/leader-sampling.js') }}?v={{ file_exists(public_path('js/checksheet/leader-sampling.js')) ? filemtime(public_path('js/checksheet/leader-sampling.js')) : '1.0' }}"></script>
@endpush
