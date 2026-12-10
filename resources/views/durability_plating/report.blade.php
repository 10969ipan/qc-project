@extends('layouts.admin')

@section('title', 'Laporan ' . ucwords(str_replace('_', ' ', $testType)) . ' Test')

@section('content')
<style>
    .table-responsive {
        max-height: calc(100vh - 220px) !important;
        min-height: 300px !important;
        overflow: auto !important;
        border: none !important;
        box-shadow: inset 0 0 5px rgba(0,0,0,0.02);
    }
    body > .dropdown-menu {
        width: 200px !important;
        min-width: 200px !important;
        max-width: 200px !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.18) !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 10px !important;
        z-index: 1095 !important;
    }

    @media (max-width: 992px) {
        .table-responsive {
            max-height: 60vh !important;
        }
    }
    #dataTable, table.dataTable {
        border-collapse: collapse !important;
        border-spacing: 0 !important;
        border: none !important;
        width: 100% !important;
        table-layout: auto !important;
    }
    /* All cells: full uniform grid */
    #dataTable td, #dataTable th {
        border: 1px solid #e2e8f0 !important;
    }
    #dataTable tbody td {
        border: 1px solid #e2e8f0 !important;
        vertical-align: middle !important;
        color: #334155 !important;
        font-size: 0.6rem !important;
        padding: 4px 4px !important;
    }

    /* Global TH sticky setup */
    /* Use box-shadow instead of border to ensure grid lines show on sticky elements */
    #dataTable > thead > tr > th {
        position: sticky !important;
        background-color: #f8fafc !important;
        background-clip: padding-box !important;
        color: #475569 !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        font-size: 0.58rem !important;
        letter-spacing: 0.2px !important;
        padding: 6px 4px !important;
        /* Remove normal border, use box-shadow for grid that works with sticky */
        border: none !important;
        box-shadow: inset 1px 0 0 #e2e8f0, inset 0 1px 0 #e2e8f0, inset -1px 0 0 #e2e8f0, 0 1px 0 #e2e8f0 !important;
        vertical-align: middle !important;
        text-align: center !important;
    }
    
    /* Sticky top offsets (fallback before JS refinement) */
    #dataTable > thead > tr:nth-child(1) > th { top: 0 !important; z-index: 10 !important; }
    #dataTable > thead > tr:nth-child(2) > th { top: 28px; z-index: 9 !important; }
    #dataTable > thead > tr:nth-child(3) > th { top: 54px; z-index: 8 !important; }

    /* Fix column layout via table-layout auto */
    #dataTable {
        table-layout: auto !important;
    }
    #dataTable th, #dataTable td {
        white-space: nowrap;
        padding-left: 10px !important;
        padding-right: 10px !important;
    }

    /* Sticky left columns logic */
    #dataTable th.sticky-col,
    #dataTable td.sticky-col {
        position: sticky !important;
        background-color: #fff !important;
        z-index: 5 !important;
        border-right: 1px solid #e2e8f0 !important;
    }
    
    #dataTable thead th.sticky-col {
        background-color: #f8fafc !important;
        z-index: 11 !important;
    }

    /* Sticky left columns hover highlight */
    #dataTable tbody tr:hover td.sticky-col {
        background-color: #f1f5f9 !important;
    }

    /* STANDAR section - darker background */
    #dataTable > thead > tr > th.th-standar {
        background-color: #cbd5e1 !important;
        color: #1e293b !important;
    }
    #dataTable tbody td.td-standar {
        background-color: #e2e8f0 !important; /* Lighter version of the header's #cbd5e1 */
        color: #334155 !important;
        border-color: #d6dee8 !important; /* Make border slightly lighter so grid isn't too thick */
    }
    
    /* Hover highlight for STANDARD columns */
    #dataTable tbody tr:hover td.td-standar {
        background-color: #cbd5e1 !important; /* Match header color on hover for visual feedback */
        border-color: #aab7c5 !important; /* Softer border so it doesn't look thick */
    }

    /* AKTUAL section - lighter gray/slate to match STANDARD style but distinct */
    #dataTable > thead > tr > th.th-aktual {
        background-color: #e2e8f0 !important; /* slate-200 */
        color: #1e293b !important; /* slate-800 */
        box-shadow: inset 1px 0 0 #cbd5e1, inset 0 1px 0 #cbd5e1, inset -1px 0 0 #cbd5e1, 0 1px 0 #cbd5e1 !important;
    }
    #dataTable tbody td.td-aktual {
        background-color: #f1f5f9 !important; /* slate-100 */
        color: #334155 !important; /* slate-700 */
        border-color: #e2e8f0 !important;
    }
    #dataTable tbody tr:hover td.td-aktual {
        background-color: #e2e8f0 !important;
        border-color: #cbd5e1 !important; /* Darker border so it remains visible */
    }

    /* Selected row override */
    #dataTable tbody tr.table-primary td,
    #dataTable tbody tr.table-primary td.sticky-col,
    #dataTable tbody tr.table-primary td.td-standar,
    #dataTable tbody tr.table-primary td.td-aktual {
        background-color: #cce5ff !important;
        border-color: #b8daff !important;
    }
    
    #dataTable tbody tr.table-primary:hover td,
    #dataTable tbody tr.table-primary:hover td.sticky-col,
    #dataTable tbody tr.table-primary:hover td.td-standar,
    #dataTable tbody tr.table-primary:hover td.td-aktual {
        background-color: #b8daff !important;
    }

    /* Result/Judgment badge size */
    #dataTable td .badge {
        font-size: 0.75rem !important;
        padding: 4px 8px !important;
        font-weight: 700 !important;
        letter-spacing: 0.5px;
    }

    /* Fix text colors overriding by td !important */
    #dataTable tbody td.text-danger, #dataTable tbody td .text-danger {
        color: #e74a3b !important;
    }
    #dataTable tbody td.text-primary, #dataTable tbody td .text-primary {
        color: #000000ff !important;
    }
    #dataTable tbody td.text-success, #dataTable tbody td .text-success {
        color: #1cc88a !important;
    }
</style>

@php
    $plant = request('plant') ?? (auth()->check() && auth()->user()->plant ? auth()->user()->plant->name : 'karawang');
    $plantCode = (is_string($plant) && strlen($plant) > 30) ? \App\Models\Plant::where('id', $plant)->value('code') : (string) $plant;
    $plantCode = strtolower($plantCode ?: 'karawang');

    $docHeader = \App\Models\GeneralSetting::getDocHeader($testType, $plantCode, [
        'no_dokumen' => '-',
        'tgl_terbit' => '-',
        'revisi' => '- / -',
        'halaman' => '1 / 1'
    ]);

    if (empty($docHeader['no_dokumen']) || $docHeader['no_dokumen'] === '-') {
        $fallbackHeader = \App\Models\GeneralSetting::getDocHeader('durability_test', $plantCode);
        if (!empty($fallbackHeader) && !empty($fallbackHeader['no_dokumen']) && $fallbackHeader['no_dokumen'] !== '-') {
            $docHeader = array_merge($docHeader, $fallbackHeader);
        }
    }
@endphp

<!-- Logo Tersembunyi untuk Ekspor PDF -->
<img src="{{ asset('master item/ipp.jpg') }}" id="pdf-logo" style="display: none;" alt="Company Logo">

<div class="card shadow mb-2">
    <div class="card-body p-2">
        <div class="mb-2">
            <table style="width:100%; border-collapse:collapse; border: 1px solid #dee2e6;">
                <tr>
                    {{-- ===== [1] KOLOM LOGO ===== --}}
                    <td style="width:75px; border:1px solid #dee2e6; padding:5px; text-align:center; vertical-align:middle;">
                        <img src="{{ asset('master item/ipp.jpg') }}" alt="IPP Logo" style="max-width:58px; max-height:44px; object-fit:contain;">
                    </td>

                    {{-- ===== [2] KOLOM JUDUL ===== --}}
                    <td style="border:1px solid #dee2e6; border-left:none; padding:5px 8px; text-align:center; vertical-align:middle;">
                        <h1 class="mb-0 font-weight-bold text-uppercase text-gray-800" style="font-size:0.85rem; letter-spacing:0.3px;">
                            LAPORAN {{ strtoupper(str_replace('_', ' ', $testType)) }} TEST
                        </h1>
                    </td>

                    {{-- ===== [3] KOLOM KANAN: No. Dokumen + Signatures ===== --}}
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
                                                {{ $docHeader['no_dokumen'] ?? '-' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Tgl. Terbit</td>
                                            <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#212529; white-space:nowrap;">{{ $docHeader['tgl_terbit'] ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Revisi / Tgl</td>
                                            <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#212529; white-space:nowrap;">{{ $docHeader['revisi'] ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#495057; white-space:nowrap;">Halaman</td>
                                            <td style="border:1px solid #dee2e6; padding:2px 4px; text-align:center; color:#495057;">:</td>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; color:#212529; white-space:nowrap;">{{ $docHeader['halaman'] ?? '-' }}</td>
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
                                                        {{ date('d-M-y') }}
                                                    </div>
                                                </td>

                                                {{-- Tanda tangan Dibuat --}}
                                                <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                    <img src="{{ asset('signatures/mida.png') }}" alt="Mida"
                                                         style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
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
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">Mida</td>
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
    <div class="card-body">
        <form action="{{ url()->current() }}" method="GET"
            class="d-flex flex-wrap align-items-end bg-white p-2 rounded mb-3 border"
            style="gap: 8px; overflow-x: auto; border-color: #e2e8f0 !important;" id="filterFormDurabilityReport">

            @php
                $activePartCustomerType = request('customer_name') && !request('item_id') ? 'customer' : 'part';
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
                            <option value="">Semua Part / Customer...</option>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}" data-name="{{ $item->part_name }}" data-part-number="{{ $item->part_number }}" data-customer="{{ $item->customer_name }}" data-detail="{{ $item->customer_standard }}" {{ (request('item_id') == $item->id || request('search') == $item->part_name) ? 'selected' : '' }}>
                                    {{ $item->part_name }} - {{ $item->customer_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div id="filterCustomerWrap" data-switcher-pane="customer" style="width: 195px;" class="custom-filter-wrapper unified-ips-field {{ $activePartCustomerType !== 'customer' ? 'd-none' : '' }}">
                        <select name="customer_name" id="filterCustomerName" class="form-control form-control-sm border-0 shadow-none d-none">
                            <option value="">Semua Customer</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer }}" {{ request('customer_name') == $customer ? 'selected' : '' }}>{{ $customer }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- 2. Field: Unified Tanggal / Shift / No Lot (QC / Produksi) -->
            <div class="d-flex flex-column align-items-start">
                <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Tanggal / Shift / No Lot</label>
                <div class="d-flex align-items-center rounded bg-white overflow-hidden" style="border: 1px solid #cbd5e1; height: 26px;">
                    <select name="date_type" id="filterDateType" class="border-0 font-weight-bold text-dark"
                        style="width: 82px; font-size: 0.68rem; height: 24px; padding: 0 4px; background-color: #f8fafc; outline: none; cursor: pointer;"
                        title="Filter berdasarkan Tanggal & Shift QC atau Produksi">
                        <option value="qc" {{ request('date_type') !== 'production' ? 'selected' : '' }}>QC</option>
                        <option value="production" {{ request('date_type') === 'production' ? 'selected' : '' }}>Produksi</option>
                    </select>
                    <span style="width: 1px; height: 16px; background: #cbd5e1; flex-shrink: 0;"></span>
                    <input type="date" name="start_date" id="start_date" class="form-control form-control-sm border-0 shadow-none"
                        style="width: 118px; font-size: 0.68rem; height: 24px; padding: 0 4px;" value="{{ request('start_date') }}" title="Dari Tanggal">
                    <span class="px-1 text-gray-500 font-weight-bold" style="font-size: 0.68rem;">s/d</span>
                    <input type="date" name="end_date" id="end_date" class="form-control form-control-sm border-0 shadow-none"
                        style="width: 118px; font-size: 0.68rem; height: 24px; padding: 0 4px;" value="{{ request('end_date') }}" title="Sampai Tanggal">
                    <span style="width: 1px; height: 16px; background: #cbd5e1; flex-shrink: 0;"></span>
                    <select name="shift_qc" id="filterShift" class="border-0 bg-white text-dark"
                        style="width: 84px; font-size: 0.68rem; height: 24px; padding: 0 4px; outline: none; cursor: pointer;" title="Shift">
                        <option value="">Semua Shift</option>
                        <option value="1" {{ request('shift_qc') == '1' ? 'selected' : '' }}>Shift 1</option>
                        <option value="2" {{ request('shift_qc') == '2' ? 'selected' : '' }}>Shift 2</option>
                        <option value="3" {{ request('shift_qc') == '3' ? 'selected' : '' }}>Shift 3</option>
                    </select>
                    <span style="width: 1px; height: 16px; background: #cbd5e1; flex-shrink: 0;"></span>
                    <input type="text" name="lot_no" id="filterDurabilityLotNo" class="form-control form-control-sm border-0 shadow-none text-center text-dark"
                        style="width: 68px; font-size: 0.68rem; height: 24px; padding: 0 6px;" value="{{ request('lot_no') }}"
                        placeholder="No Lot" inputmode="numeric" autocomplete="off" title="No Lot Produksi">
                </div>
            </div>

            <!-- 3. Field: Kategori -->
            <div class="d-flex flex-column align-items-start">
                <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Kategori</label>
                <div style="width: 130px;" class="custom-filter-wrapper">
                    <select name="category" id="filterCategory" class="form-control form-control-sm border-0 shadow-sm" style="font-size: 0.68rem; height: 26px;">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>
                                {{ $cat }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- 4. Field: Result -->
            <div class="d-flex flex-column align-items-start">
                <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Result</label>
                <div style="width: 90px;" class="custom-filter-wrapper">
                    <select name="result_judgment" id="filterResultJudgment" class="form-control form-control-sm border-0 shadow-sm" style="font-size: 0.68rem; height: 26px;">
                        <option value="">Semua</option>
                        <option value="OK" {{ strtoupper(request('result_judgment')) == 'OK' ? 'selected' : '' }}>OK</option>
                        <option value="NG" {{ strtoupper(request('result_judgment')) == 'NG' ? 'selected' : '' }}>NG</option>
                    </select>
                </div>
            </div>

            @if(!empty($isSpvOrAbove))
            <!-- 7. Field: Traceability No Lot (Khusus SPV ke atas) -->
            <div class="d-flex flex-column align-items-start">
                <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Traceability No Lot</label>
                <div style="width: 130px;" class="custom-filter-wrapper">
                    <select name="trace_status" id="filterTraceStatus" class="form-control form-control-sm border-0 shadow-sm" style="font-size: 0.72rem; height: 28px;">
                        <option value="">Semua</option>
                        <option value="connected" {{ request('trace_status') === 'connected' ? 'selected' : '' }}>Terhubung</option>
                        <option value="unconnected" {{ request('trace_status') === 'unconnected' ? 'selected' : '' }}>Belum Terhubung</option>
                    </select>
                </div>
            </div>
            @endif

            <!-- Tombol Filter & Reset -->
            <div class="d-flex align-items-center" style="gap: 4px; align-self: flex-end;">
                <button type="submit" class="btn btn-primary btn-sm shadow-sm rounded-pill px-3 py-1 d-flex align-items-center" style="font-size: 0.68rem; height: 28px;" title="Filter">
                    <i class="fas fa-search fa-sm mr-1"></i> Filter
                </button>
                <a href="{{ route(!empty($isTrial) ? 'standard-performance-tests-trial.report' : 'standard-performance-tests.report') }}"
                    class="btn btn-secondary btn-sm shadow-sm rounded-pill px-3 py-1 d-flex align-items-center" style="font-size: 0.68rem; height: 28px;" title="Reset Filter">
                    <i class="fas fa-undo fa-sm mr-1"></i> Reset
                </a>
            </div>

            <!-- Field: Rata-Rata Thickness (Plain Text Centered in Middle Space) -->
            @if($testType == 'thickness' && isset($averages))
            <div class="d-flex align-items-center mx-2 font-weight-bold" style="font-size: 0.75rem; color: #000000; align-self: flex-end; height: 28px;">
                <span class="mr-2" style="color: #7d7d7dff;">Avg :</span>
                @if(!$isTrial)
                    <span style="color: #7d7d7dff;">Cr {{ $averages['cr1'] }} | Ni {{ $averages['ni1'] }} | Cu {{ $averages['cu1'] }}</span>
                @else
                    <span style="color: #7d7d7dff;">Cr {{ $averages['cr2'] }} | Ni {{ $averages['ni2'] }} | Cu {{ $averages['cu2'] }}</span>
                @endif
            </div>
            @endif

            <!-- Field: Rata-Rata Corrodkote (Plain Text Centered in Middle Space) -->
            @if($testType == 'corrodkote' && isset($averages))
            <div class="d-flex align-items-center mx-2 font-weight-bold" style="font-size: 0.75rem; color: #000000; align-self: flex-end; height: 28px;">
                <span class="mr-2" style="color: #7d7d7dff;">Avg :</span>
                @if(!$isTrial)
                    <span style="color: #7d7d7dff;">Aktual % Corrosion {{ $averages['corrosion1'] !== '-' ? $averages['corrosion1'] . '%' : '-' }}</span>
                @else
                    <span style="color: #7d7d7dff;">Aktual % Corrosion {{ $averages['corrosion2'] !== '-' ? $averages['corrosion2'] . '%' : '-' }}</span>
                @endif
            </div>
            @endif

            <!-- Field: Rata-Rata Cass Test (Plain Text Centered in Middle Space) -->
            @if($testType == 'cass' && isset($averages))
            <div class="d-flex align-items-center mx-2 font-weight-bold" style="font-size: 0.75rem; color: #000000; align-self: flex-end; height: 28px;">
                <span class="mr-2" style="color: #7d7d7dff;">Avg :</span>
                @if(!$isTrial)
                    <span style="color: #7d7d7dff;">Aktual RN {{ $averages['rn1'] ?? '-' }}</span>
                @else
                    <span style="color: #7d7d7dff;">Aktual RN {{ $averages['rn2'] ?? '-' }}</span>
                @endif
            </div>
            @endif

            <div class="ml-auto d-flex flex-nowrap align-items-center" style="gap: 5px; align-self: flex-end;">
                <style>
                    .custom-filter-wrapper .ips-wrapper { margin-bottom: 0 !important; }
                    .custom-filter-wrapper .ips-input { padding: 2px 18px 2px 6px !important; font-size: 0.68rem !important; border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; height: 26px !important; text-transform: none !important; }
                    .custom-filter-wrapper .ips-clear { right: 5px; font-size: 10px; }
                    .custom-filter-wrapper { position: relative; top: 0px; }
                    #filterFormDurabilityReport label { white-space: nowrap; }
                    #filterFormDurabilityReport select.form-control-sm { height: 26px !important; font-size: 0.68rem !important; padding: 2px 8px !important; border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; }
                </style>
                <button type="button" class="btn btn-info btn-sm shadow-sm rounded-pill px-3 font-weight-bold d-flex align-items-center" data-toggle="modal" data-target="#modalRekapData" title="Rekap Data Part" style="font-size: 0.68rem; height: 28px;">
                    <i class="fas fa-list-alt fa-sm mr-1"></i> Rekap
                </button>
                <button type="submit" name="print" value="true" formtarget="_blank" class="btn btn-primary btn-sm shadow-sm rounded-pill px-3 d-flex align-items-center" title="Print Laporan" style="font-size: 0.68rem; height: 28px;">
                    <i class="fas fa-print fa-sm mr-1"></i> Print
                </button>
                <div class="dropdown">
                    <button class="btn btn-warning btn-sm shadow-sm rounded-pill px-3 dropdown-toggle" type="button" id="dropdownMenuLaporan" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Menu Laporan" data-boundary="window">
                        <i class="fas fa-file-alt fa-sm"></i> Laporan
                    </button>
                    <div class="dropdown-menu dropdown-menu-right shadow-sm border-0 animated--fade-in" aria-labelledby="dropdownMenuLaporan" style="font-size:0.85rem; border-radius:8px; min-width: 200px; z-index: 1050;">
                        <div class="dropdown-header font-weight-bold text-primary text-uppercase" style="font-size:0.7rem; letter-spacing:1px; padding: 0.5rem 1.5rem;">Pilih Laporan</div>
                        <a class="dropdown-item py-2 font-weight-bold" href="{{ route(!empty($isTrial) ? 'standard-performance-tests-trial.report' : 'standard-performance-tests.report') }}">
                            <i class="fas fa-layer-group fa-fw mr-2 text-success"></i> Thickness
                        </a>
                        <a class="dropdown-item py-2 font-weight-bold" href="{{ route(!empty($isTrial) ? 'standard-performance-tests-trial.report.corrodkote' : 'standard-performance-tests.report.corrodkote') }}">
                            <i class="fas fa-vial fa-fw mr-2 text-info"></i> Corrodkote
                        </a>
                        <a class="dropdown-item py-2 font-weight-bold" href="{{ route(!empty($isTrial) ? 'standard-performance-tests-trial.report.cass' : 'standard-performance-tests.report.cass') }}">
                            <i class="fas fa-flask fa-fw mr-2 text-primary"></i> Cass Test
                        </a>
                        <a class="dropdown-item py-2 font-weight-bold" href="{{ route(!empty($isTrial) ? 'standard-performance-tests-trial.report.salt_spray' : 'standard-performance-tests.report.salt_spray') }}">
                            <i class="fas fa-spray-can fa-fw mr-2 text-warning"></i> Salt Spray Test
                        </a>
                        <a class="dropdown-item py-2 font-weight-bold" href="{{ route(!empty($isTrial) ? 'standard-performance-tests-trial.report.porecount' : 'standard-performance-tests.report.porecount') }}">
                            <i class="fas fa-search-plus fa-fw mr-2 text-danger"></i> Porecount Test
                        </a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item py-2 font-weight-bold text-secondary" href="{{ route(!empty($isTrial) ? 'standard-performance-tests-trial.index' : 'standard-performance-tests.index') }}">
                            <i class="fas fa-table fa-fw mr-2"></i> Master Standar
                        </a>
                    </div>
                </div>
                @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray' || $testType == 'porecount')
                <button type="button" class="btn btn-success btn-sm shadow-sm rounded-pill px-3" data-toggle="modal" data-target="#modalAddData" title="Tambah Data Baru">
                    <i class="fas fa-plus fa-sm"></i> Tambah Data
                </button>
                @endif
            </div>
        </form>



        <!-- Table Container (Rendered immediately without double-loader flicker) -->
        <div id="tableContainer">
            <div class="table-responsive mb-0" style="min-height: 280px;">
                <table class="table table-bordered table-hover" id="dataTable">
                    {{-- ponytail: Hapus colgroup fixed-width, biarkan table-layout:auto menentukan lebar kolom otomatis --}}
                                                <thead>
                                        <tr>
                        <th rowspan="2" class="align-middle text-center">
                            <div class="d-flex flex-column align-items-center justify-content-center">
                                <span style="font-size: 10px; font-weight: bold; margin-bottom: 5px; text-transform: uppercase; line-height: 1.2;">SEMUA<br>(<span id="checkedCountDisplay">0</span>)</span>
                                <div class="custom-control custom-checkbox d-inline-block" style="min-height: 1.2rem; padding-left: 1.2rem; margin: 0 auto;">
                                    <input type="checkbox" class="custom-control-input" id="checkAllRows">
                                    <label class="custom-control-label" for="checkAllRows" style="cursor:pointer;"></label>
                                </div>
                            </div>
                        </th>
                        <th rowspan="2" class="align-middle text-center">No.</th>
                        <th rowspan="2" class="align-middle sticky-col">Nama Part</th>
                        <th rowspan="2" class="align-middle text-center">Part No</th>
                        <th rowspan="2" class="align-middle">Customer</th>
                        <th rowspan="2" class="align-middle">Standard<br>Customer</th>
                        <th rowspan="2" class="align-middle text-center">Kategori</th>
                        
                        @if($testType == 'thickness')
                            <th colspan="3" class="text-center th-standar">STANDARD</th>
                            <th colspan="3" class="text-center th-aktual">ACTUAL</th>
                        @elseif($testType == 'corrodkote')
                            <th colspan="2" class="text-center th-standar">STANDARD</th>
                            <th colspan="2" class="text-center th-aktual">ACTUAL</th>
                        @elseif($testType == 'cass')
                            <th colspan="2" class="text-center th-standar">STANDARD</th>
                            <th colspan="2" class="text-center th-aktual">ACTUAL</th>
                        @elseif($testType == 'salt_spray')
                            <th colspan="2" class="text-center th-standar">STANDARD</th>
                            <th colspan="2" class="text-center th-aktual">ACTUAL</th>
                        @elseif($testType == 'porecount')
                            <th class="text-center th-standar">STANDARD</th>
                            <th class="text-center th-aktual">ACTUAL</th>
                        @endif

                        <th rowspan="2" class="align-middle text-center">Tgl<br>Produksi</th>
                        <th rowspan="2" class="align-middle text-center">Shift<br>Produksi</th>
                        <th rowspan="2" class="align-middle text-center">No Lot</th>
                        @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray')
                            <th rowspan="2" class="align-middle text-center" style="min-width: 130px;">Tgl &amp; Jam<br>Masuk Chamber</th>
                            <th rowspan="2" class="align-middle text-center" style="min-width: 130px;">Tgl &amp; Jam<br>Keluar Chamber</th>
                        @else
                            <th rowspan="2" class="align-middle text-center">Tgl Check</th>
                        @endif
                        @if($testType == 'corrodkote')
                            <th rowspan="2" class="align-middle text-center">Aktual<br>% Corrosion</th>
                        @elseif($testType == 'cass')
                            <th rowspan="2" class="align-middle text-center">Aktual<br>RN</th>
                        @endif
                        <th rowspan="2" class="align-middle text-center">Shift<br>QC</th>
                        <th rowspan="2" class="align-middle text-center">Result</th>
                        @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray' || $testType == 'porecount')
                            <th rowspan="2" class="align-middle text-center">Evidence</th>
                        @endif
                        <th rowspan="2" class="align-middle text-center">PIC</th>
                        <th rowspan="2" class="align-middle text-center">Description</th>
                        @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray' || $testType == 'porecount')
                            <th rowspan="2" class="align-middle text-center">Thickness</th>
                        @endif
                        @if($testType == 'cass')
                            <th rowspan="2" class="align-middle text-center">Porecount</th>
                        @endif
                        <th colspan="4" class="align-middle text-center" style="color: #4e73df; font-weight: 700; font-size: 0.65rem; letter-spacing: 0.5px;">APPROVAL STATUS</th>
                        <th rowspan="2" class="align-middle text-center" style="min-width: 200px;">Keterangan / Rejection</th>
                        <th rowspan="2" class="text-center align-middle">Actions</th>
                    </tr>
                    <tr>
                        @if($testType == 'thickness')
                            <!-- STANDAR THICKNESS -->
                            <th class="text-center th-standar" style="width: 60px; min-width: 60px; max-width: 60px;"><span style="text-transform: none !important; font-weight: bold !important;">Cr</span></th>
                            <th class="text-center th-standar" style="width: 60px; min-width: 60px; max-width: 60px;"><span style="text-transform: none !important; font-weight: bold !important;">Ni</span></th>
                            <th class="text-center th-standar" style="width: 60px; min-width: 60px; max-width: 60px;"><span style="text-transform: none !important; font-weight: bold !important;">Cu</span></th>
                            <!-- AKTUAL THICKNESS -->
                            <th class="text-center th-aktual" style="width: 60px; min-width: 60px; max-width: 60px;"><span style="text-transform: none !important; font-weight: bold !important;">Cr</span></th>
                            <th class="text-center th-aktual" style="width: 60px; min-width: 60px; max-width: 60px;"><span style="text-transform: none !important; font-weight: bold !important;">Ni</span></th>
                            <th class="text-center th-aktual" style="width: 60px; min-width: 60px; max-width: 60px;"><span style="text-transform: none !important; font-weight: bold !important;">Cu</span></th>
                        @elseif($testType == 'corrodkote')
                            <!-- STANDAR CORRODKOTE -->
                            <th class="text-center th-standar" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Time (hours)</span></th>
                            <th class="text-center th-standar" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Standard</span></th>
                            <!-- AKTUAL CORRODKOTE -->
                            <th class="text-center th-aktual" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Time (hours)</span></th>
                            <th class="text-center th-aktual" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Actual</span></th>
                        @elseif($testType == 'cass')
                            <!-- STANDAR CASS -->
                            <th class="text-center th-standar" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Time (hours)</span></th>
                            <th class="text-center th-standar" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">STD. Min RN</span></th>
                            <!-- AKTUAL CASS -->
                            <th class="text-center th-aktual" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Time (hours)</span></th>
                            <th class="text-center th-aktual" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Actual</span></th>
                        @elseif($testType == 'salt_spray')
                            <!-- STANDAR SALT SPRAY -->
                            <th class="text-center th-standar" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Time (hours)</span></th>
                            <th class="text-center th-standar" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">STD. Rusting</span></th>
                            <!-- AKTUAL SALT SPRAY -->
                            <th class="text-center th-aktual" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Time (hours)</span></th>
                            <th class="text-center th-aktual" style="width: 80px;"><span style="text-transform: none !important; font-weight: bold !important;">Actual</span></th>
                        @elseif($testType == 'porecount')
                            <th class="text-center th-standar" style="width: 100px;"><span style="text-transform: none !important; font-weight: bold !important;">Min Pores</span></th>
                            <th class="text-center th-aktual" style="width: 100px;"><span style="text-transform: none !important; font-weight: bold !important;">Actual Pores</span></th>
                        @endif
                        <th class="text-center align-middle" style="min-width: 120px; font-size: 0.6rem; font-weight: 700; color: #475569;">SUPERVISOR QC</th>
                        <th class="text-center align-middle" style="min-width: 120px; font-size: 0.6rem; font-weight: 700; color: #475569;">SUPERVISOR PLATING</th>
                        <th class="text-center align-middle" style="min-width: 130px; font-size: 0.6rem; font-weight: 700; color: #475569;">ASST. MANAGER QC</th>
                        <th class="text-center align-middle" style="min-width: 120px; font-size: 0.6rem; font-weight: 700; color: #475569;">ASST. MANAGER PLATING</th>
                    </tr>
                </thead>
                                                <tbody>
                    @php $reportItemsMap = []; @endphp
                    @foreach($reports as $index => $report)
                        @php
                            $std = $report->standard;
                            
                            // Map evidence based on testType
                            $sfx = in_array($testType, ['corrodkote', 'thickness']) ? '' : '_' . $testType;
                            $evBefore = 'evidence_before' . $sfx;
                            $evAfter = 'evidence_after' . $sfx;
                            $evAfterTrial = 'evidence_after_trial' . $sfx;
                            $evBeforeTime = $evBefore . '_uploaded_at';
                            $evAfterTime = $evAfter . '_uploaded_at';
                            $evAfterTrialTime = $evAfterTrial . '_uploaded_at';
                            
                            $reportData = $report->getAttributes();
                            $reportData['aktual_rn_trial'] = $report->aktual_rn_trial ?? null;
                            $reportData['actual_cr_trial'] = $report->actual_cr_trial ?? null;
                            $reportData['actual_ni_trial'] = $report->actual_ni_trial ?? null;
                            $reportData['actual_cu_trial'] = $report->actual_cu_trial ?? null;
                            $reportData['actual_corrodkote_waktu_trial'] = $report->actual_corrodkote_waktu_trial ?? null;
                            $reportData['standar_jam_corrodkote_trial'] = $report->standar_jam_corrodkote_trial ?? null;
                            $reportData['aktual_corrosion_trial'] = $report->aktual_corrosion_trial ?? null;
                            $reportData['actual_cass_waktu_trial'] = $report->actual_cass_waktu_trial ?? null;
                            $reportData['standar_jam_cass_trial'] = $report->standar_jam_cass_trial ?? null;
                            $reportData['actual_salt_spray_waktu_trial'] = $report->actual_salt_spray_waktu_trial ?? null;
                            $reportData['standar_jam_salt_spray_trial'] = $report->standar_jam_salt_spray_trial ?? null;
                            $reportData['actual_porecount_trial'] = $report->actual_porecount_trial ?? null;
                            $reportData['result_judgment_trial'] = $report->result_judgment_trial ?? null;
                            $reportData['result_judgment_corrodkote_trial'] = $report->result_judgment_corrodkote_trial ?? null;
                            $reportData['result_judgment_cass_trial'] = $report->result_judgment_cass_trial ?? null;
                            $reportData['result_judgment_salt_spray_trial'] = $report->result_judgment_salt_spray_trial ?? null;
                            $reportData['result_judgment_porecount_trial'] = $report->result_judgment_porecount_trial ?? null;
                            $reportData['description_trial'] = $report->description_trial ?? null;
                            $reportData['description_corrodkote_trial'] = $report->description_corrodkote_trial ?? null;
                            $reportData['description_cass_trial'] = $report->description_cass_trial ?? null;
                            $reportData['description_salt_spray_trial'] = $report->description_salt_spray_trial ?? null;
                            $reportData['description_porecount_trial'] = $report->description_porecount_trial ?? null;
                            $reportData['evidence_before'] = $report->$evBefore;
                            $reportData['evidence_after'] = $report->$evAfter;
                            $reportData['evidence_after_trial'] = $report->$evAfterTrial;
                            $reportData['evidence_before_uploaded_at'] = $report->$evBeforeTime;
                            $reportData['evidence_after_uploaded_at'] = $report->$evAfterTime;
                            $reportData['evidence_after_trial_uploaded_at'] = $report->$evAfterTrialTime;
                            foreach (['updatedBy' => 'updated_by', 'analis' => 'analis', 'analisCorrodkote' => 'analis_corrodkote', 'analisCass' => 'analis_cass', 'analisSaltSpray' => 'analis_salt_spray', 'analisPorecount' => 'analis_porecount'] as $rel => $key) {
                                $relObj = $report->$rel;
                                $reportData[$key] = $relObj ? ['name' => $relObj->name] : null;
                            }
                            $reportItemsMap[$report->id] = $reportData;
                        @endphp
                        <tr>
                            <td class="align-middle text-center">
                                <div class="custom-control custom-checkbox d-inline-block" style="min-height: 1.2rem; padding-left: 1.2rem; margin: 0 auto;">
                                    <input type="checkbox" class="custom-control-input row-checkbox" id="checkRow{{ $report->id }}" value="{{ $report->id }}">
                                    <label class="custom-control-label" for="checkRow{{ $report->id }}" style="cursor:pointer;"></label>
                                </div>
                            </td>
                            <td class="text-center">{{ $reports->firstItem() + $index }}</td>
                            <td class="text-center font-weight-bold sticky-col">{{ $std->part_name ?? '-' }}</td>
                            <td class="text-center font-mono">{{ $std->part_number ?? '-' }}</td>
                            <td class="text-center">{{ $std->customer_name ?? '-' }}</td>
                            <td class="text-center">{{ $std->customer_standard ?? '-' }}</td>
                            <td class="text-center">{{ $std->category ?? '-' }}</td>
                            
                                                        <!-- STANDAR -->
                            @if($testType == 'thickness')
                                <td class="text-center td-standar">{{ $std->thickness_cr ?? '-' }}</td>
                                <td class="text-center td-standar">{{ $std->thickness_ni ?? '-' }}</td>
                                <td class="text-center td-standar">{{ $std->thickness_cu ?? '-' }}</td>
                                @php
                                    $is_cr_ng = (is_numeric($report->actual_cr) && is_numeric($std?->thickness_cr)) ? ((float)$report->actual_cr < (float)$std->thickness_cr) : false;
                                    $is_ni_ng = (is_numeric($report->actual_ni) && is_numeric($std?->thickness_ni)) ? ((float)$report->actual_ni < (float)$std->thickness_ni) : false;
                                    $is_cu_ng = (is_numeric($report->actual_cu) && is_numeric($std?->thickness_cu)) ? ((float)$report->actual_cu < (float)$std->thickness_cu) : false;
                                @endphp
                                <td class="text-center font-weight-bold {{ $is_cr_ng ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->actual_cr ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ $is_ni_ng ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->actual_ni ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ $is_cu_ng ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->actual_cu ?? '-' }}</td>
                            @elseif($testType == 'corrodkote')
                                <td class="text-center td-standar">{{ $std->corrodkote_time ?? '-' }}</td>
                                <td class="text-center td-standar">{{ $std->corrodkote_std_max_corrosion ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ strtolower(trim($report->result_judgment_corrodkote ?? '')) === 'ng' ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->actual_corrodkote_waktu ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ strtolower(trim($report->result_judgment_corrodkote ?? '')) === 'ng' ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->standar_jam_corrodkote ?? '-' }}</td>
                            @elseif($testType == 'cass')
                                <td class="text-center td-standar">{{ $std->cass_time ?? '-' }}</td>
                                <td class="text-center td-standar">{{ $std->cass_std_min_rn ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ strtolower(trim($report->result_judgment_cass ?? '')) === 'ng' ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->actual_cass_waktu ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ strtolower(trim($report->result_judgment_cass ?? '')) === 'ng' ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->standar_jam_cass ?? '-' }}</td>
                            @elseif($testType == 'salt_spray')
                                <td class="text-center td-standar">{{ $std->salt_spray_time ?? '-' }}</td>
                                <td class="text-center td-standar">{{ $std->salt_spray_std_rusting ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ strtolower(trim($report->result_judgment_salt_spray ?? '')) === 'ng' ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->actual_salt_spray_waktu ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ strtolower(trim($report->result_judgment_salt_spray ?? '')) === 'ng' ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->standar_jam_salt_spray ?? '-' }}</td>
                            @elseif($testType == 'porecount')
                                <td class="text-center td-standar">{{ $std->porecount_std_min ?? '-' }}</td>
                                <td class="text-center font-weight-bold {{ strtolower(trim($report->result_judgment_porecount ?? '')) === 'ng' ? 'text-danger' : 'text-primary' }} td-aktual">{{ $report->actual_porecount ?? '-' }}</td>
                            @endif

                            <td class="text-center text-nowrap">{{ $report->production_date ? \Carbon\Carbon::parse($report->production_date)->format('d/m/Y') : '-' }}</td>
                            <td class="text-center">{{ $report->shift ? 'Shift ' . $report->shift : '-' }}</td>
                            <td class="text-center">
                                @if(($report->plating_trace_count ?? 0) > 0 && $std && $report->production_date && $report->shift && $report->lot_no)
                                    <a href="#"
                                        class="text-dark font-weight-bold btn-trace-lot"
                                        style="text-decoration: underline;"
                                        title="Lihat Traceability Checksheet Plating"
                                        data-date="{{ \Carbon\Carbon::parse($report->production_date)->format('Y-m-d') }}"
                                        data-shift="{{ $report->shift }}"
                                        data-lot="{{ $report->lot_no }}"
                                        data-part-name="{{ $std->part_name }}"
                                        data-part-number="{{ $std->part_number }}"
                                        data-scope="{{ $isTrial ? 'trial' : 'aktual' }}">{{ $report->lot_no }}</a>
                                @else
                                    {{ $report->lot_no ?? '-' }}
                                @endif
                            </td>
                            @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray')
                                <td class="text-center text-nowrap">
                                    @php
                                        $tglM = $report->tgl_masuk ? \Carbon\Carbon::parse($report->tgl_masuk)->format('d/m/Y') : '-';
                                        $jamM = $report->jam_masuk ? \Carbon\Carbon::parse($report->jam_masuk)->format('H:i') : '';
                                    @endphp
                                    {{ $tglM }}
                                    @if($jamM) <br><small class="text-muted">{{ $jamM }}</small> @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    @php
                                        $tglK = $report->tgl_keluar ? \Carbon\Carbon::parse($report->tgl_keluar)->format('d/m/Y') : '-';
                                        $jamK = $report->jam_keluar ? \Carbon\Carbon::parse($report->jam_keluar)->format('H:i') : '';
                                    @endphp
                                    {{ $tglK }}
                                    @if($jamK) <br><small class="text-muted">{{ $jamK }}</small> @endif
                                </td>
                            @else
                                <td class="text-center text-nowrap">
                                    @if($testType === 'porecount')
                                        @php
                                            $pDate = $report->tanggal_cek_porecount ?? $report->tanggal_cek;
                                        @endphp
                                        {{ $pDate ? \Carbon\Carbon::parse($pDate)->format('d/m/Y') : '-' }}
                                    @else
                                        {{ $report->tanggal_cek ? \Carbon\Carbon::parse($report->tanggal_cek)->format('d/m/Y') : '-' }}
                                    @endif
                                </td>
                            @endif
                            @if($testType == 'corrodkote')
                                <td class="text-center font-weight-bold">
                                    {{ (isset($report->aktual_corrosion) && $report->aktual_corrosion !== '' && $report->aktual_corrosion !== '-') ? $report->aktual_corrosion . '%' : '-' }}
                                </td>
                            @elseif($testType == 'cass')
                                <td class="text-center font-weight-bold">
                                    {{ (isset($report->aktual_rn) && $report->aktual_rn !== '' && $report->aktual_rn !== '-') ? $report->aktual_rn : '-' }}
                                </td>
                            @endif
                            <td class="text-center">{{ $report->shift_qc ? 'Shift ' . $report->shift_qc : '-' }}</td>
                            <td class="text-center">
                                @php
                                    $rjRaw = match($testType) {
                                        'corrodkote' => (!empty($report->result_judgment_corrodkote) && $report->result_judgment_corrodkote !== '-') ? $report->result_judgment_corrodkote : ($report->result_judgment ?? '-'),
                                        'cass' => (!empty($report->result_judgment_cass) && $report->result_judgment_cass !== '-') ? $report->result_judgment_cass : ($report->result_judgment ?? '-'),
                                        'salt_spray' => (!empty($report->result_judgment_salt_spray) && $report->result_judgment_salt_spray !== '-') ? $report->result_judgment_salt_spray : ($report->result_judgment ?? '-'),
                                        'porecount' => (!empty($report->result_judgment_porecount) && $report->result_judgment_porecount !== '-') ? $report->result_judgment_porecount : ($report->result_judgment ?? '-'),
                                        default => $report->result_judgment ?? '-'
                                    };
                                @endphp
                                @if($testType == 'salt_spray')
                                    @php
                                        $rjLower = strtolower(trim($rjRaw));
                                        $isNg = str_contains($rjLower, 'ng') || str_contains($rjLower, 'white') || str_contains($rjLower, 'red');
                                        $isOk = str_contains($rjLower, 'ok') || str_contains($rjLower, 'no rust');
                                        
                                        $subLabel = '';
                                        if (str_contains($rjLower, 'white')) {
                                            $subLabel = 'White Rust';
                                        } elseif (str_contains($rjLower, 'red')) {
                                            $subLabel = 'Red Rust';
                                        } elseif ($isOk) {
                                            $subLabel = 'No Rust';
                                        }
                                    @endphp
                                    @if($isOk)
                                        <span class="text-success font-weight-bold">OK</span>
                                        <br><small class="text-muted" style="font-size: 0.68rem;">No Rust</small>
                                    @elseif($isNg)
                                        <span class="text-danger font-weight-bold">NG</span>
                                        @if($subLabel)
                                            <br><small class="text-danger font-weight-bold" style="font-size: 0.68rem;">{{ $subLabel }}</small>
                                        @endif
                                    @else
                                        <span class="text-muted">{{ $rjRaw }}</span>
                                    @endif
                                @else
                                    @php
                                        $rjClass = match(strtolower(trim($rjRaw))) {
                                            'ok' => 'text-success font-weight-bold',
                                            'ng' => 'text-danger font-weight-bold',
                                            default => 'text-muted'
                                        };
                                    @endphp
                                    <span class="{{ $rjClass }}">{{ $rjRaw }}</span>
                                @endif
                            </td>
                            @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray' || $testType == 'porecount')
                                @php
                                    $sfx = in_array($testType, ['corrodkote', 'thickness']) ? '' : '_' . $testType;
                                    $evBefore = 'evidence_before' . $sfx;
                                    $evAfter = 'evidence_after' . $sfx;
                                    $evAfterTrial = 'evidence_after_trial' . $sfx;
                                    $evBeforeTime = $evBefore . '_uploaded_at';
                                    $evAfterTime = $evAfter . '_uploaded_at';
                                    $evAfterTrialTime = $evAfterTrial . '_uploaded_at';
                                @endphp
                                <td class="text-center">
                                    @if($report->$evBefore || $report->$evAfter || $report->$evAfterTrial)
                                        <a href="javascript:void(0)" class="text-primary btn-view-evidence" style="font-size: 0.8rem; text-decoration: underline;"
                                                data-before="{{ $report->$evBefore ? asset($report->$evBefore) : '' }}" 
                                                data-after="{{ $report->$evAfter ? asset($report->$evAfter) : '' }}"
                                                data-after-trial="{{ $report->$evAfterTrial ? asset($report->$evAfterTrial) : '' }}"
                                                data-before-time="{{ $report->$evBeforeTime ? \Carbon\Carbon::parse($report->$evBeforeTime)->format('d-m-Y H:i') : '' }}"
                                                data-after-time="{{ $report->$evAfterTime ? \Carbon\Carbon::parse($report->$evAfterTime)->format('d-m-Y H:i') : '' }}"
                                                data-after-trial-time="{{ $report->$evAfterTrialTime ? \Carbon\Carbon::parse($report->$evAfterTrialTime)->format('d-m-Y H:i') : '' }}">
                                            <i class="fas fa-images"></i> View
                                        </a>
                                    @else
                                        <span class="text-muted" style="font-size: 0.75rem; font-style: italic;">Tidak ada foto</span>
                                    @endif
                                </td>
                            @endif
                            <td class="text-center">
                                @php
                                    $pic = match($testType) {
                                        'corrodkote' => $report->analisCorrodkote ?? $report->analis,
                                        'cass'       => $report->analisCass ?? $report->analis,
                                        'salt_spray' => $report->analisSaltSpray ?? $report->analis,
                                        'porecount'  => $report->analisPorecount ?? $report->analis,
                                        default      => $report->analis,
                                    };
                                @endphp
                                {{ $pic ? $pic->name : '-' }}
                            </td>
                            <td class="text-center">
                                @if($testType == 'corrodkote')
                                    {{ $report->description_corrodkote ?? '-' }}
                                @elseif($testType == 'cass')
                                    {{ $report->description_cass ?? '-' }}
                                @elseif($testType == 'salt_spray')
                                    {{ $report->description_salt_spray ?? '-' }}
                                @elseif($testType == 'porecount')
                                    {{ $report->description_porecount ?? '-' }}
                                @else
                                    {{ $report->description ?? '-' }}
                                @endif
                            </td>
                             @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray' || $testType == 'porecount')
                                 <td class="text-center">
                                     @php
                                         $targetRoute = $isTrial ? 'standard-performance-tests-trial.report' : 'standard-performance-tests.report';
                                         $validVal = fn($v) => !is_null($v) && trim((string)$v) !== '' && trim((string)$v) !== '-';
                                         $hasThicknessData = $validVal($report->actual_cu) || $validVal($report->actual_ni) || $validVal($report->actual_cr);
                                         $targetReportId = $report->id;
                                     @endphp
                                     @if($hasThicknessData)
                                         <a href="{{ route($targetRoute, ['report_id' => $targetReportId]) }}" class="text-primary" style="font-size: 0.8rem; text-decoration: underline;" title="Lihat Data Thickness">
                                             <i class="fas fa-external-link-alt"></i> Data
                                         </a>
                                     @else
                                         <span class="text-muted" style="font-size: 0.75rem; font-style: italic;">tidak ada data</span>
                                     @endif
                                 </td>
                             @endif
                             @if($testType == 'cass')
                                 <td class="text-center">
                                     @php
                                         $targetPoreRoute = $isTrial ? 'standard-performance-tests-trial.report.porecount' : 'standard-performance-tests.report.porecount';
                                         $validVal = fn($v) => !is_null($v) && trim((string)$v) !== '' && trim((string)$v) !== '-';
                                         $hasPoreData = $validVal($report->actual_porecount) || $validVal($report->actual_porecount_trial);
                                         $targetPoreReportId = $report->id;
                                     @endphp
                                     @if($hasPoreData)
                                         <a href="{{ route($targetPoreRoute, ['report_id' => $targetPoreReportId]) }}" class="text-primary" style="font-size: 0.8rem; text-decoration: underline;" title="Lihat Data Porecount">
                                             <i class="fas fa-external-link-alt"></i> Data
                                         </a>
                                     @else
                                         <span class="text-muted" style="font-size: 0.75rem; font-style: italic;">tidak ada data</span>
                                     @endif
                                 </td>
                             @endif

                             {{-- Level 1: SPV Quality --}}
                             <td class="align-middle text-center">
                                 {!! \App\Helpers\ApprovalHelper::renderApprovalBadgeHtml($report, 'supervisor', $report->supervisor_qc, $report->supervisor_approved_at, $report->rejection_remarks) !!}
                             </td>

                             {{-- Level 2: SPV Plating --}}
                             <td class="align-middle text-center">
                                 {!! \App\Helpers\ApprovalHelper::renderApprovalBadgeHtml($report, 'supervisor_plating', $report->supervisor_plating, $report->supervisor_plating_approved_at, $report->rejection_remarks) !!}
                             </td>

                             {{-- Level 3: Asst Manager Quality --}}
                             <td class="align-middle text-center">
                                 {!! \App\Helpers\ApprovalHelper::renderApprovalBadgeHtml($report, 'asst_manager', $report->asst_manager_qc, $report->asst_manager_approved_at, $report->rejection_remarks) !!}
                             </td>

                             {{-- Level 4: Asst Manager Plating --}}
                             <td class="align-middle text-center">
                                 {!! \App\Helpers\ApprovalHelper::renderApprovalBadgeHtml($report, 'asst_manager_plating', $report->asst_manager_plating, $report->asst_manager_plating_approved_at, $report->rejection_remarks) !!}
                             </td>

                             {{-- Rejection Remarks --}}
                             <td class="align-middle text-left" style="min-width: 200px; word-wrap: break-word;">
                                 @if($report->rejection_remarks)
                                     <div class="text-danger font-weight-bold" style="font-size: 0.75rem;">
                                         <i class="fas fa-exclamation-triangle"></i> REJECTED
                                     </div>
                                     <small class="text-muted" style="font-size: 0.68rem;">{{ $report->rejection_remarks }}</small>
                                 @else
                                     <span class="text-muted" style="font-size: 0.75rem;">-</span>
                                 @endif
                             </td>

                            <td class="align-middle text-center text-nowrap no-export" style="min-width: 180px;">
                                <div class="d-flex align-items-center justify-content-center flex-nowrap" style="gap: 4px;">
                                    {{-- Bulk Approve Button (Only on 1st row) --}}
                                    @if($loop->first)
                                        @include('partials.bulk_approve_button')
                                    @endif

                                    {{-- Row Approval Buttons --}}
                                    @if(!in_array(auth()->user()->role, ['inspector']))
                                        @php
                                            $isAdmin = auth()->user()->role === 'admin';
                                            $currentRole = auth()->user()->role;

                                            $approvalLevels = [
                                                'supervisor' => ['field' => 'supervisor_qc', 'label' => 'SPV Q'],
                                                'supervisor_plating' => ['field' => 'supervisor_plating', 'label' => 'SPV P'],
                                                'asst_manager' => ['field' => 'asst_manager_qc', 'label' => 'Asst MGR Q'],
                                                'asst_manager_plating' => ['field' => 'asst_manager_plating', 'label' => 'Asst MGR P'],
                                            ];
                                            $approvalKeys = array_keys($approvalLevels);
                                        @endphp

                                        @foreach($approvalLevels as $approvalRole => $config)
                                            @php
                                                $f = $config['field'];
                                                $lbl = $config['label'];

                                                $idx = array_search($approvalRole, $approvalKeys);
                                                $prevApproved = true;
                                                if ($idx > 0) {
                                                    for ($i = $idx - 1; $i >= 0; $i--) {
                                                        $prevF = $approvalLevels[$approvalKeys[$i]]['field'];
                                                        if (empty($report->$prevF) || $report->$prevF === 'REJECTED') {
                                                            $prevApproved = false;
                                                            break;
                                                        }
                                                    }
                                                }

                                                $userCanApproveThisRole = ($currentRole === $approvalRole) 
                                                    || ($approvalRole === 'supervisor' && $currentRole === 'supervisor_qc')
                                                    || ($approvalRole === 'asst_manager' && $currentRole === 'asst_manager_qc');

                                                $canApprove = ($isAdmin || $userCanApproveThisRole)
                                                              && (empty($report->$f) || $report->$f === 'REJECTED')
                                                              && $prevApproved;
                                            @endphp
                                            @if($canApprove)
                                                <form action="{{ route('standard-performance-tests.approve', ['id' => $report->id, 'type' => $approvalRole]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-success btn-sm shadow-sm" style="font-size: 0.72rem; padding: 3px 8px;" title="Approve ({{ $lbl }})">
                                                        <i class="fas fa-check mr-1"></i> Approve{{ $isAdmin ? ' ' . $lbl : '' }}
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-danger btn-sm shadow-sm btn-reject-modal"
                                                    data-toggle="modal"
                                                    data-target="#rejectModal"
                                                    data-action="{{ route('standard-performance-tests.reject', ['id' => $report->id, 'type' => $approvalRole]) }}"
                                                    style="font-size: 0.72rem; padding: 3px 8px;" title="Reject">
                                                    <i class="fas fa-times mr-1"></i> Reject
                                                </button>
                                            @endif
                                        @endforeach
                                    @endif

                                    {{-- 3 Dots Dropdown Menu --}}
                                    @php
                                        $routeName = Route::currentRouteName();
                                        $canEditReport = \App\Helpers\AppMenu::checkPermission($routeName, 'edit');
                                        $canEditApproval = \App\Helpers\AppMenu::checkPermission($routeName, 'edit_approval');
                                        $canCreateReport = \App\Helpers\AppMenu::checkPermission($routeName, 'create');
                                        $canDeleteReport = \App\Helpers\AppMenu::checkPermission($routeName, 'delete');
                                        $hasDropdownActions = $canEditReport || $canEditApproval || $canCreateReport || $canDeleteReport;
                                    @endphp

                                    @if($hasDropdownActions)
                                        <div class="dropdown no-arrow d-inline-block">
                                            <button class="btn btn-sm btn-light border dropdown-toggle shadow-sm" data-display="static" type="button" id="dropdownMenuButton-{{ $report->id }}" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="width:32px; height:32px; padding:0; display:inline-flex; align-items:center; justify-content:center; border-radius:50%;">
                                                <i class="fas fa-ellipsis-v text-muted" style="font-size:12px;"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right shadow-sm border-0 animated--fade-in" aria-labelledby="dropdownMenuButton-{{ $report->id }}" style="min-width:180px; font-size:0.85rem; border-radius:8px;">
                                                <div class="dropdown-header font-weight-bold text-primary text-uppercase" style="font-size:0.7rem; letter-spacing:1px; padding: 0.5rem 1.5rem;">Aksi Laporan</div>
                                                
                                                @if($canEditReport)
                                                    <button type="button" class="dropdown-item btn-edit-thickness" 
                                                        data-id="{{ $report->id }}" 
                                                        data-part="{{ $std->part_name ?? '-' }}"
                                                        data-stdcu="{{ $std->thickness_cu ?? '' }}"
                                                        data-stdni="{{ $std->thickness_ni ?? '' }}"
                                                        data-stdcr="{{ $std->thickness_cr ?? '' }}">
                                                        <i class="fas fa-edit text-info fa-fw mr-2"></i> Edit Laporan
                                                    </button>
                                                @endif

                                                @if($canEditApproval)
                                                    <button type="button" class="dropdown-item btn-edit-approval"
                                                        data-id="{{ $report->id }}"
                                                        data-supervisor-qc="{{ $report->supervisor_qc }}"
                                                        data-supervisor-plating="{{ $report->supervisor_plating }}"
                                                        data-asst-manager-qc="{{ $report->asst_manager_qc }}"
                                                        data-asst-manager-plating="{{ $report->asst_manager_plating }}"
                                                        data-part="{{ $std->part_name ?? '-' }}"
                                                        data-lot="{{ $report->lot_no }}">
                                                        <i class="fas fa-user-check text-warning fa-fw mr-2"></i> Edit Status Approval
                                                    </button>
                                                @endif

                                                @if(($canCreateReport || $canEditReport))
                                                    @if($testType == 'thickness')
                                                        <button type="button" class="dropdown-item btn-input-corrodkote" data-id="{{ $report->id }}" data-part="{{ $std->part_name ?? '-' }}" data-customer="{{ $std->customer_name ?? '-' }}" data-std="{{ $std->customer_standard ?? '-' }}" data-time="{{ $std->corrodkote_time ?? '' }}">
                                                            <i class="fas fa-plus text-primary fa-fw mr-2"></i> Input Corrodkote
                                                        </button>
                                                        <button type="button" class="dropdown-item btn-input-cass" data-id="{{ $report->id }}" data-part="{{ $std->part_name ?? '-' }}" data-customer="{{ $std->customer_name ?? '-' }}" data-std="{{ $std->customer_standard ?? '-' }}" data-time="{{ $std->cass_time ?? '' }}">
                                                            <i class="fas fa-plus text-primary fa-fw mr-2"></i> Input Cass Test
                                                        </button>
                                                        <button type="button" class="dropdown-item btn-input-salt-spray" data-id="{{ $report->id }}" data-part="{{ $std->part_name ?? '-' }}" data-customer="{{ $std->customer_name ?? '-' }}" data-std="{{ $std->customer_standard ?? '-' }}" data-time="{{ $std->salt_spray_time ?? '' }}">
                                                            <i class="fas fa-plus text-primary fa-fw mr-2"></i> Input Salt Spray
                                                        </button>
                                                        <button type="button" class="dropdown-item btn-input-porecount" data-id="{{ $report->id }}" data-part="{{ $std->part_name ?? '-' }}" data-customer="{{ $std->customer_name ?? '-' }}" data-std="{{ $std->customer_standard ?? '-' }}" data-stdmin="{{ $std->porecount_std_min ?? '' }}">
                                                            <i class="fas fa-plus text-primary fa-fw mr-2"></i> Input Porecount
                                                        </button>
                                                    @elseif($testType == 'porecount')
                                                        <button type="button" class="dropdown-item btn-input-cass" data-id="{{ $report->id }}" data-part="{{ $std->part_name ?? '-' }}" data-customer="{{ $std->customer_name ?? '-' }}" data-std="{{ $std->customer_standard ?? '-' }}" data-time="{{ $std->cass_time ?? '' }}">
                                                            <i class="fas fa-plus text-primary fa-fw mr-2"></i> Input Cass Test
                                                        </button>
                                                    @elseif($testType == 'cass')
                                                        <button type="button" class="dropdown-item btn-input-porecount" data-id="{{ $report->id }}" data-part="{{ $std->part_name ?? '-' }}" data-customer="{{ $std->customer_name ?? '-' }}" data-std="{{ $std->customer_standard ?? '-' }}" data-stdmin="{{ $std->porecount_std_min ?? '' }}">
                                                            <i class="fas fa-plus text-primary fa-fw mr-2"></i> Input Porecount
                                                        </button>
                                                    @endif
                                                @endif
                                                
                                                @if($canDeleteReport)
                                                    <div class="dropdown-divider"></div>
                                                    <form action="{{ route('standard-performance-tests.thickness.destroy', ['id' => $report->id, 'type' => $testType]) }}" method="POST" class="d-inline delete-form w-100">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger btn-delete w-100 text-left">
                                                            <i class="fas fa-trash fa-fw mr-2"></i> Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($reports->hasPages())
        <div class="pagination-container pt-2 mt-2 w-100">
            {{ $reports->links() }}
        </div>
        @endif
        </div>
    </div>
</div>

<!-- Floating Action Bar for Selected Rows (Bottom Center - Minimalist White Blue Theme) -->
<div id="bulkActionMenu" style="display: none; position: fixed; bottom: 25px; left: 50%; transform: translateX(-50%); z-index: 1080;">
    <div class="bg-white rounded-pill px-4 py-2 shadow-lg d-flex align-items-center border" style="border-color: #e2e8f0 !important; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12) !important;">
        <div class="d-flex align-items-center mr-3">
            <span class="badge rounded-circle px-2 py-1 mr-2 text-white" style="font-size: 0.85rem; background-color: #2563eb;" id="bulkSelectedCount">0</span>
            <span class="font-weight-bold text-dark small" style="color: #1e293b !important;">Baris Dipilih</span>
        </div>
        <div style="height: 20px; width: 1px; background: #cbd5e1;" class="mx-2"></div>
        <div class="d-flex align-items-center">
            <button type="button" class="btn btn-primary btn-sm rounded-pill font-weight-bold px-3 shadow-sm mr-2" id="btnBulkCopy" style="background-color: #2563eb; border-color: #2563eb;">
                <i class="fas fa-copy mr-1"></i> Salin Data
            </button>
            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill font-weight-bold px-3 shadow-sm mr-2" id="btnBulkDelete">
                <i class="fas fa-trash mr-1"></i> Hapus Data
            </button>
            <button type="button" class="btn btn-link text-muted p-0 ml-1" id="btnBulkCancel" title="Batal Pilih" style="font-size: 0.9rem;">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</div>

<!-- Modal Edit Thickness -->
<div class="modal fade" id="modalEditThickness" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog {{ !$isTrial ? 'modal-xl' : 'modal-lg' }}" role="document">
        <div class="modal-content border-0" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;">
                    <i class="fas fa-edit mr-2 text-info"></i> Edit Laporan {{ ucwords(str_replace('_', ' ', $testType)) }} Test
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="" method="POST" id="formEditThickness" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="test_type" value="{{ $testType }}">
                <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 70vh; overflow-y: auto;">
                    
                    <!-- Metadata Header Card -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
                        <div class="card-body p-3">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold text-gray-700">Nama Part</label>
                                <input type="text" id="edit_thickness_part_name" class="form-control form-control-sm border-0 bg-light" readonly>
                            </div>
                            <div class="row">
                                <div class="col-md-3 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Tanggal Test</label>
                                    <input type="date" name="{{ $testType === 'porecount' ? 'tanggal_cek_porecount' : 'tanggal_cek' }}" id="edit_tanggal_cek" class="form-control form-control-sm border-0 shadow-sm">
                                </div>
                                <div class="col-md-3 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Tgl Produksi</label>
                                    <input type="date" name="production_date" id="edit_production_date" class="form-control form-control-sm border-0 shadow-sm">
                                </div>
                                <div class="col-md-3 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift Produksi</label>
                                    <select name="shift" id="edit_shift" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift QC</label>
                                    <select name="shift_qc" id="edit_shift_qc" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">- Pilih -</option>
                                        <option value="1">Shift 1</option>
                                        <option value="2">Shift 2</option>
                                        <option value="3">Shift 3</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">No Lot</label>
                                    <input type="text" name="lot_no" id="edit_lot_no" class="form-control form-control-sm border-0 shadow-sm" placeholder="No Lot">
                                </div>
                            </div>

                            @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray')
                            <div class="row mt-1">
                                <div class="col-md-6 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Waktu Masuk Chamber</label>
                                    <div class="d-flex align-items-center">
                                        <input type="date" name="tgl_masuk" id="edit_tgl_masuk" class="form-control form-control-sm border-0 shadow-sm mr-2 auto-calc-trigger" data-target="edit">
                                        <input type="time" name="jam_masuk" id="edit_jam_masuk" class="form-control form-control-sm border-0 shadow-sm auto-calc-trigger" data-target="edit">
                                    </div>
                                </div>
                                <div class="col-md-6 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Waktu Keluar Chamber</label>
                                    <div class="d-flex align-items-center">
                                        <input type="date" name="tgl_keluar" id="edit_tgl_keluar" class="form-control form-control-sm border-0 shadow-sm mr-2">
                                        <input type="time" name="jam_keluar" id="edit_jam_keluar" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    @if(!$isTrial)
                    <!-- Horizontal 2-Column Split: DATA 1 & DATA 2 -->
                    <div class="row">
                        <!-- DATA 1 Column (Left) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold d-flex align-items-center justify-content-between" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    <div class="font-weight-bold">DATA 1 (AKTUAL)</div>
                                    @if($testType == 'thickness')
                                    <div class="d-flex align-items-center">
                                        <div class="badge badge-light border text-dark font-weight-bold shadow-sm" style="font-size: 0.75rem; padding: 4px 8px;">
                                            STD: Cr <span id="edit_std_cr_display">-</span> | Ni <span id="edit_std_ni_display">-</span> | Cu <span id="edit_std_cu_display">-</span>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                                <div class="card-body p-3">
                                    @if($testType == 'thickness')
                                    <div class="row mb-3">
                                        <div class="col-md-4 form-group mb-0">
                                            <label class="small font-weight-bold text-gray-700">Cr</label>
                                            <input type="text" name="actual_cr" id="edit_actual_cr" class="form-control form-control-sm border-0 shadow-sm edit-actual-thickness-input" required>
                                        </div>
                                        <div class="col-md-4 form-group mb-0">
                                            <label class="small font-weight-bold text-gray-700">Ni</label>
                                            <input type="text" name="actual_ni" id="edit_actual_ni" class="form-control form-control-sm border-0 shadow-sm edit-actual-thickness-input" required>
                                        </div>
                                        <div class="col-md-4 form-group mb-0">
                                            <label class="small font-weight-bold text-gray-700">Cu</label>
                                            <input type="text" name="actual_cu" id="edit_actual_cu" class="form-control form-control-sm border-0 shadow-sm edit-actual-thickness-input" required>
                                        </div>
                                    </div>
                                    @elseif($testType == 'corrodkote')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_corrodkote_waktu" id="edit_actual_corrodkote_waktu" class="form-control form-control-sm border-0 shadow-sm" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_corrodkote" id="edit_standar_jam_corrodkote" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" data-target="edit" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual % Corrosion</label>
                                        <input type="text" name="aktual_corrosion" id="edit_aktual_corrosion" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @elseif($testType == 'cass')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_cass_waktu" id="edit_actual_cass_waktu" class="form-control form-control-sm border-0 shadow-sm" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_cass" id="edit_standar_jam_cass" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" data-target="edit" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual RN</label>
                                        <input type="text" name="aktual_rn" id="edit_aktual_rn" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @elseif($testType == 'salt_spray')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_salt_spray_waktu" id="edit_actual_salt_spray_waktu" class="form-control form-control-sm border-0 shadow-sm" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_salt_spray" id="edit_standar_jam_salt_spray" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" data-target="edit" required>
                                    </div>
                                    @elseif($testType == 'porecount')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual</label>
                                        <input type="text" name="actual_porecount" id="edit_actual_porecount" class="form-control form-control-sm border-0 shadow-sm" required>
                                    </div>
                                    @endif

                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="{{ $testType == 'corrodkote' ? 'result_judgment_corrodkote' : ($testType == 'cass' ? 'result_judgment_cass' : ($testType == 'salt_spray' ? 'result_judgment_salt_spray' : ($testType == 'porecount' ? 'result_judgment_porecount' : 'result_judgment'))) }}" id="edit_result_judgment" class="form-control form-control-sm border-0 shadow-sm">
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            @if($testType == 'salt_spray')
                                                <option value="NG - White Rust">NG - White Rust</option>
                                                <option value="NG - Red Rust">NG - Red Rust</option>
                                            @else
                                                <option value="NG">NG</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="{{ $testType == 'corrodkote' ? 'description_corrodkote' : ($testType == 'cass' ? 'description_cass' : ($testType == 'salt_spray' ? 'description_salt_spray' : ($testType == 'porecount' ? 'description_porecount' : 'description'))) }}" id="edit_description" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 1..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- DATA 2 Column (Right) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold d-flex align-items-center justify-content-between" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    <div class="font-weight-bold">DATA 2</div>
                                    @if($testType == 'thickness')
                                    <div class="d-flex align-items-center">
                                        <div class="badge badge-light border text-dark font-weight-bold shadow-sm" style="font-size: 0.75rem; padding: 4px 8px;">
                                            STD: Cr <span id="edit_std_cr_display_2">-</span> | Ni <span id="edit_std_ni_display_2">-</span> | Cu <span id="edit_std_cu_display_2">-</span>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                                <div class="card-body p-3">
                                    @if($testType == 'thickness')
                                    <div class="row mb-3">
                                        <div class="col-md-4 form-group mb-0">
                                            <label class="small font-weight-bold text-gray-700">Cr</label>
                                            <input type="text" name="actual_cr_trial" id="edit_actual_cr_trial" class="form-control form-control-sm border-0 shadow-sm edit-actual-thickness-input">
                                        </div>
                                        <div class="col-md-4 form-group mb-0">
                                            <label class="small font-weight-bold text-gray-700">Ni</label>
                                            <input type="text" name="actual_ni_trial" id="edit_actual_ni_trial" class="form-control form-control-sm border-0 shadow-sm edit-actual-thickness-input">
                                        </div>
                                        <div class="col-md-4 form-group mb-0">
                                            <label class="small font-weight-bold text-gray-700">Cu</label>
                                            <input type="text" name="actual_cu_trial" id="edit_actual_cu_trial" class="form-control form-control-sm border-0 shadow-sm edit-actual-thickness-input">
                                        </div>
                                    </div>
                                    @elseif($testType == 'corrodkote')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Time (hrs) Aktual</label>
                                        <input type="text" name="actual_corrodkote_waktu_trial" id="edit_actual_corrodkote_waktu_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_corrodkote_trial" id="edit_standar_jam_corrodkote_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual % Corrosion</label>
                                        <input type="text" name="aktual_corrosion_trial" id="edit_aktual_corrosion_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @elseif($testType == 'cass')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_cass_waktu_trial" id="edit_actual_cass_waktu_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_cass_trial" id="edit_standar_jam_cass_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual RN</label>
                                        <input type="text" name="aktual_rn_trial" id="edit_aktual_rn_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @elseif($testType == 'salt_spray')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_salt_spray_waktu_trial" id="edit_actual_salt_spray_waktu_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_salt_spray_trial" id="edit_standar_jam_salt_spray_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @elseif($testType == 'porecount')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual</label>
                                        <input type="text" name="actual_porecount_trial" id="edit_actual_porecount_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @endif

                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="{{ $testType == 'corrodkote' ? 'result_judgment_corrodkote_trial' : ($testType == 'cass' ? 'result_judgment_cass_trial' : ($testType == 'salt_spray' ? 'result_judgment_salt_spray_trial' : ($testType == 'porecount' ? 'result_judgment_porecount_trial' : 'result_judgment_trial'))) }}" id="edit_result_judgment_trial" class="form-control form-control-sm border-0 shadow-sm">
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            @if($testType == 'salt_spray')
                                                <option value="NG - White Rust">NG - White Rust</option>
                                                <option value="NG - Red Rust">NG - Red Rust</option>
                                            @else
                                                <option value="NG">NG</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="{{ $testType == 'corrodkote' ? 'description_corrodkote_trial' : ($testType == 'cass' ? 'description_cass_trial' : ($testType == 'salt_spray' ? 'description_salt_spray_trial' : ($testType == 'porecount' ? 'description_porecount_trial' : 'description_trial'))) }}" id="edit_description_trial" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 2..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <!-- Single Column: DATA 2 ONLY -->
                    <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                        <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold d-flex align-items-center justify-content-between" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                            <div class="font-weight-bold">HASIL PENGUJIAN
                            </div>
                            @if($testType == 'thickness')
                            <div class="badge badge-light border text-dark font-weight-bold shadow-sm" style="font-size: 0.75rem; padding: 4px 8px;">
                                STD: Cr <span id="edit_std_cr_display_single">-</span> | Ni <span id="edit_std_ni_display_single">-</span> | Cu <span id="edit_std_cu_display_single">-</span>
                            </div>
                            @endif
                        </div>
                        <div class="card-body p-3">
                            @if($testType == 'thickness')
                            <div class="row mb-3">
                                <div class="col-md-4 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Cr</label>
                                    <input type="text" name="actual_cr" id="edit_actual_cr" class="form-control form-control-sm border-0 shadow-sm edit-actual-thickness-input">
                                </div>
                                <div class="col-md-4 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Ni</label>
                                    <input type="text" name="actual_ni" id="edit_actual_ni" class="form-control form-control-sm border-0 shadow-sm edit-actual-thickness-input">
                                </div>
                                <div class="col-md-4 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Cu</label>
                                    <input type="text" name="actual_cu" id="edit_actual_cu" class="form-control form-control-sm border-0 shadow-sm edit-actual-thickness-input">
                                </div>
                            </div>
                            @elseif($testType == 'corrodkote')
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                <input type="text" name="actual_corrodkote_waktu" id="edit_actual_corrodkote_waktu" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                <input type="text" name="standar_jam_corrodkote" id="edit_standar_jam_corrodkote" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" data-target="edit">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Aktual % Corrosion</label>
                                <input type="text" name="aktual_corrosion" id="edit_aktual_corrosion" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            @elseif($testType == 'cass')
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                <input type="text" name="actual_cass_waktu" id="edit_actual_cass_waktu" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                <input type="text" name="standar_jam_cass" id="edit_standar_jam_cass" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" data-target="edit">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Aktual RN</label>
                                <input type="text" name="aktual_rn" id="edit_aktual_rn" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            @elseif($testType == 'salt_spray')
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                <input type="text" name="actual_salt_spray_waktu" id="edit_actual_salt_spray_waktu" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                <input type="text" name="standar_jam_salt_spray" id="edit_standar_jam_salt_spray" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" data-target="edit">
                            </div>
                            @elseif($testType == 'porecount')
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Aktual</label>
                                <input type="text" name="actual_porecount" id="edit_actual_porecount" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            @endif

                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                <select name="{{ $testType == 'corrodkote' ? 'result_judgment_corrodkote' : ($testType == 'cass' ? 'result_judgment_cass' : ($testType == 'salt_spray' ? 'result_judgment_salt_spray' : ($testType == 'porecount' ? 'result_judgment_porecount' : 'result_judgment'))) }}" id="edit_result_judgment" class="form-control form-control-sm border-0 shadow-sm">
                                    <option value="-">-</option>
                                    <option value="OK">OK</option>
                                    @if($testType == 'salt_spray')
                                        <option value="NG - White Rust">NG - White Rust</option>
                                        <option value="NG - Red Rust">NG - Red Rust</option>
                                    @else
                                        <option value="NG">NG</option>
                                    @endif
                                </select>
                            </div>
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                <textarea name="{{ $testType == 'corrodkote' ? 'description_corrodkote' : ($testType == 'cass' ? 'description_cass' : ($testType == 'salt_spray' ? 'description_salt_spray' : ($testType == 'porecount' ? 'description_porecount' : 'description'))) }}" id="edit_description" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan..."></textarea>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray' || $testType == 'porecount')
                    <input type="hidden" name="delete_evidence_before" id="delete_evidence_before" value="0">
                    <input type="hidden" name="delete_evidence_after"  id="delete_evidence_after"  value="0">
                    <input type="hidden" name="delete_evidence_after_trial" id="delete_evidence_after_trial" value="0">

                    <div class="mb-3">
                        <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                            Evidence Foto {{ !$isTrial ? '(3 Bagian)' : '' }}
                        </label>
                        <div class="row">
                            {{-- BEFORE --}}
                            <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }}">
                                <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                    <div class="card-header bg-white py-2 px-2 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                        <span class="small font-weight-bold text-dark" style="font-size: 0.72rem;">
                                            1. BEFORE TEST
                                        </span>
                                        <button type="button" id="btn_delete_evidence_before"
                                            class="btn btn-danger btn-sm d-none align-items-center justify-content-center"
                                            style="width:20px;height:20px;padding:0;border-radius:50%;font-size:10px;"
                                            title="Hapus foto Before">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <div id="edit_evidence_before_preview_wrap" style="display:none; background:#f0f4f8;">
                                        <img id="edit_evidence_before_preview" src="" alt="Before"
                                            class="d-block w-100"
                                            style="height:150px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                    </div>
                                    <div id="edit_evidence_before_empty"
                                        style="display:none; height:150px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                        <i class="fas fa-image fa-2x mb-2"></i>
                                        <small style="font-size:0.72rem;">Belum ada foto</small>
                                    </div>
                                    <div class="card-footer py-2 px-2 bg-white" style="border-top:1px solid #e2e8f0;">
                                        <small class="text-info d-block mb-1" id="edit_evidence_before_time" style="font-size:0.6rem;"></small>
                                        <input type="file" name="evidence_before" id="input_evidence_before"
                                            class="form-control-file" style="font-size:0.68rem;" accept="image/*">
                                    </div>
                                </div>
                            </div>
                            {{-- AFTER (DATA 1) --}}
                            <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }}">
                                <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                    <div class="card-header bg-white py-2 px-2 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                        <span class="small font-weight-bold text-dark" style="font-size: 0.72rem;">
                                            2. AFTER TEST {{ !$isTrial ? '(DATA 1)' : '' }}
                                        </span>
                                        <button type="button" id="btn_delete_evidence_after"
                                            class="btn btn-danger btn-sm d-none align-items-center justify-content-center"
                                            style="width:20px;height:20px;padding:0;border-radius:50%;font-size:10px;"
                                            title="Hapus foto After">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <div id="edit_evidence_after_preview_wrap" style="display:none; background:#f0f4f8;">
                                        <img id="edit_evidence_after_preview" src="" alt="After"
                                            class="d-block w-100"
                                            style="height:150px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                    </div>
                                    <div id="edit_evidence_after_empty"
                                        style="display:none; height:150px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                        <i class="fas fa-image fa-2x mb-2"></i>
                                        <small style="font-size:0.72rem;">Belum ada foto</small>
                                    </div>
                                    <div class="card-footer py-2 px-2 bg-white" style="border-top:1px solid #e2e8f0;">
                                        <small class="text-info d-block mb-1" id="edit_evidence_after_time" style="font-size:0.6rem;"></small>
                                        <input type="file" name="evidence_after" id="input_evidence_after"
                                            class="form-control-file" style="font-size:0.68rem;" accept="image/*">
                                    </div>
                                </div>
                            </div>
                            @if(!$isTrial)
                            {{-- AFTER DATA 2 --}}
                            <div class="col-md-4">
                                <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                    <div class="card-header bg-white py-2 px-2 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                        <span class="small font-weight-bold text-dark" style="font-size: 0.72rem;">
                                            3. AFTER TEST (DATA 2)
                                        </span>
                                        <button type="button" id="btn_delete_evidence_after_trial"
                                            class="btn btn-danger btn-sm d-none align-items-center justify-content-center"
                                            style="width:20px;height:20px;padding:0;border-radius:50%;font-size:10px;"
                                            title="Hapus foto After Data 2">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <div id="edit_evidence_after_trial_preview_wrap" style="display:none; background:#f0f4f8;">
                                        <img id="edit_evidence_after_trial_preview" src="" alt="After Data 2"
                                            class="d-block w-100"
                                            style="height:150px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                    </div>
                                    <div id="edit_evidence_after_trial_empty"
                                        style="display:none; height:150px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                        <i class="fas fa-image fa-2x mb-2"></i>
                                        <small style="font-size:0.72rem;">Belum ada foto</small>
                                    </div>
                                    <div class="card-footer py-2 px-2 bg-white" style="border-top:1px solid #e2e8f0;">
                                        <small class="text-info d-block mb-1" id="edit_evidence_after_trial_time" style="font-size:0.6rem;"></small>
                                        <input type="file" name="evidence_after_trial" id="input_evidence_after_trial"
                                            class="form-control-file" style="font-size:0.68rem;" accept="image/*">
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4 d-flex justify-content-between align-items-center" style="border-radius: 0 0 12px 12px;">
                    <div id="thickness_last_updated_info" class="small text-muted font-italic" style="font-size: 0.72rem;"></div>
                    <div>
                        <button type="button" class="btn btn-light border btn-sm px-4 font-weight-bold" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info btn-sm px-4 font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Update
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- Modal Input Corrodkote -->
<div class="modal fade" id="modalInputCorrodkote" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog {{ !$isTrial ? 'modal-xl' : 'modal-lg' }}" role="document">
        <div class="modal-content border-0" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;">
                    <i class="fas fa-plus mr-2 text-primary"></i> Input Corrodkote Test
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="#" method="POST" id="formInputCorrodkote" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="test_type" value="corrodkote">
                <input type="hidden" name="report_id" id="corrodkote_report_id">
                <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 70vh; overflow-y: auto;">
                    
                    <!-- Metadata Card -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Nama Part</label>
                                    <input type="text" id="corrodkote_part_name" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Customer</label>
                                    <input type="text" id="corrodkote_customer" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Std. Customer / Time STD</label>
                                    <input type="text" id="corrodkote_std" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Tanggal Produksi</label>
                                    <input type="date" name="production_date" id="corrodkote_produksi" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift Produksi</label>
                                    <select name="shift" id="corrodkote_shift" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift QC</label>
                                    <select name="shift_qc" id="corrodkote_shift_qc" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">- Pilih -</option>
                                        <option value="1">Shift 1</option>
                                        <option value="2">Shift 2</option>
                                        <option value="3">Shift 3</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">No Lot</label>
                                    <input type="text" name="lot_no" id="corrodkote_lot" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Tgl Masuk Chamber</label>
                                    <input type="date" name="tgl_masuk" id="corrodkote_tgl_masuk" class="form-control form-control-sm border-0 shadow-sm auto-calc-trigger" data-target="corrodkote" required>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Jam Masuk</label>
                                    <input type="time" name="jam_masuk" id="corrodkote_jam_masuk" class="form-control form-control-sm border-0 shadow-sm auto-calc-trigger" data-target="corrodkote" required>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Tgl Keluar Chamber</label>
                                    <input type="date" name="tgl_keluar" id="corrodkote_tgl_keluar" class="form-control form-control-sm border-0 shadow-sm">
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Jam Keluar</label>
                                    <input type="time" name="jam_keluar" id="corrodkote_jam_keluar" class="form-control form-control-sm border-0 shadow-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    @if(!$isTrial)
                    <!-- Horizontal 2-Column Split: DATA 1 & DATA 2 -->
                    <div class="row">
                        <!-- DATA 1 Column (Left) -->
                        <!-- DATA 1 Column (Left) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 1 (AKTUAL)
                                </div>
                                <div class="card-body p-3">
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Time (hrs) Aktual <span class="text-danger">*</span></label>
                                        <input type="text" name="actual_corrodkote_waktu" class="form-control form-control-sm border-0 shadow-sm" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam <span class="text-danger">*</span></label>
                                        <input type="text" name="standar_jam_corrodkote" id="corrodkote_standar_jam" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual % Corrosion</label>
                                        <input type="text" name="aktual_corrosion" id="corrodkote_aktual_corrosion" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment_corrodkote" class="form-control form-control-sm border-0 shadow-sm" required>
                                            <option value="">Pilih...</option>
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            <option value="NG">NG</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description_corrodkote" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 1..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- DATA 2 Column (Right) -->
                        <!-- DATA 2 Column (Right) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 2
                                </div>
                                <div class="card-body p-3">
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Time (hrs) Aktual</label>
                                        <input type="text" name="actual_corrodkote_waktu_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_corrodkote_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual % Corrosion</label>
                                        <input type="text" name="aktual_corrosion_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment_corrodkote_trial" class="form-control form-control-sm border-0 shadow-sm">
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            <option value="NG">NG</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description_corrodkote_trial" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 2..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <!-- Single Column: DATA 2 ONLY -->
                    <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                        <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                            HASIL PENGUJIAN
                        </div>
                        <div class="card-body p-3">
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Time (hrs) Aktual <span class="text-danger">*</span></label>
                                <input type="text" name="actual_corrodkote_waktu" class="form-control form-control-sm border-0 shadow-sm" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Standar Jam <span class="text-danger">*</span></label>
                                <input type="text" name="standar_jam_corrodkote" id="corrodkote_standar_jam" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Aktual % Corrosion</label>
                                <input type="text" name="aktual_corrosion" id="corrodkote_aktual_corrosion" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                <select name="result_judgment" class="form-control form-control-sm border-0 shadow-sm" required>
                                    <option value="">Pilih...</option>
                                    <option value="OK">OK</option>
                                    <option value="NG">NG</option>
                                </select>
                            </div>
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                <textarea name="description_corrodkote" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan..."></textarea>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="row">
                        <!-- Evidence Before -->
                        <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence Before
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        BEFORE TEST
                                    </span>
                                    <button type="button" id="btn_delete_corrodkote_evidence_before" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto Before"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="corrodkote_evidence_before_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="corrodkote_evidence_before_preview" src="" alt="Before" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="corrodkote_evidence_before_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_before" id="input_corrodkote_evidence_before" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>

                        @if(!$isTrial)
                        <!-- Evidence After (DATA 1) -->
                        <div class="col-md-4 form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence After (DATA 1)
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        AFTER TEST (DATA 1)
                                    </span>
                                    <button type="button" id="btn_delete_corrodkote_evidence_after" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto After"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="corrodkote_evidence_after_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="corrodkote_evidence_after_preview" src="" alt="After Data 1" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="corrodkote_evidence_after_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_after" id="input_corrodkote_evidence_after" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Evidence After (DATA 2) -->
                        <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence After {{ !$isTrial ? '(DATA 2)' : '' }}
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        AFTER TEST {{ !$isTrial ? '(DATA 2)' : '' }}
                                    </span>
                                    <button type="button" id="btn_delete_corrodkote_evidence_after_trial" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto After Data 2"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="corrodkote_evidence_after_trial_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="corrodkote_evidence_after_trial_preview" src="" alt="After Data 2" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="corrodkote_evidence_after_trial_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_after_trial" id="input_corrodkote_evidence_after_trial" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4 d-flex justify-content-between align-items-center" style="border-radius: 0 0 12px 12px;">
                    <div id="corrodkote_last_updated_info" class="small text-muted font-italic" style="font-size: 0.72rem;"></div>
                    <div>
                        <button type="button" class="btn btn-light border btn-sm px-4 font-weight-bold" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Input Cass -->
<div class="modal fade" id="modalInputCass" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog {{ !$isTrial ? 'modal-xl' : 'modal-lg' }}" role="document">
        <div class="modal-content border-0" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;">
                    <i class="fas fa-plus mr-2 text-primary"></i> Input Cass Test
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="#" method="POST" id="formInputCass" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="test_type" value="cass">
                <input type="hidden" name="report_id" id="cass_report_id">
                <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 70vh; overflow-y: auto;">
                    
                    <!-- Metadata Card -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Nama Part</label>
                                    <input type="text" id="cass_part_name" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Customer</label>
                                    <input type="text" id="cass_customer" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Std. Customer / Time STD</label>
                                    <input type="text" id="cass_std" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Tanggal Produksi</label>
                                    <input type="date" name="production_date" id="cass_produksi" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift Produksi</label>
                                    <select name="shift" id="cass_shift" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift QC</label>
                                    <select name="shift_qc" id="cass_shift_qc" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">- Pilih -</option>
                                        <option value="1">Shift 1</option>
                                        <option value="2">Shift 2</option>
                                        <option value="3">Shift 3</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">No Lot</label>
                                    <input type="text" name="lot_no" id="cass_lot" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Tgl Masuk Chamber</label>
                                    <input type="date" name="tgl_masuk" id="cass_tgl_masuk" class="form-control form-control-sm border-0 shadow-sm auto-calc-trigger" data-target="cass" required>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Jam Masuk</label>
                                    <input type="time" name="jam_masuk" id="cass_jam_masuk" class="form-control form-control-sm border-0 shadow-sm auto-calc-trigger" data-target="cass" required>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Tgl Keluar Chamber</label>
                                    <input type="date" name="tgl_keluar" id="cass_tgl_keluar" class="form-control form-control-sm border-0 shadow-sm">
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Jam Keluar</label>
                                    <input type="time" name="jam_keluar" id="cass_jam_keluar" class="form-control form-control-sm border-0 shadow-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    @if(!$isTrial)
                    <!-- Horizontal 2-Column Split: DATA 1 & DATA 2 -->
                    <div class="row">
                        <!-- DATA 1 Column (Left) -->
                        <!-- DATA 1 Column (Left) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 1 (AKTUAL)
                                </div>
                                <div class="card-body p-3">
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours) <span class="text-danger">*</span></label>
                                        <input type="text" name="actual_cass_waktu" class="form-control form-control-sm border-0 shadow-sm" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam <span class="text-danger">*</span></label>
                                        <input type="text" name="standar_jam_cass" id="cass_standar_jam" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual RN</label>
                                        <input type="text" name="aktual_rn" id="cass_aktual_rn" class="form-control form-control-sm border-0 shadow-sm" placeholder="Aktual RN">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment_cass" class="form-control form-control-sm border-0 shadow-sm" required>
                                            <option value="">Pilih...</option>
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            <option value="NG">NG</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description_cass" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 1..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- DATA 2 Column (Right) -->
                        <!-- DATA 2 Column (Right) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 2
                                </div>
                                <div class="card-body p-3">
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_cass_waktu_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_cass_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual RN</label>
                                        <input type="text" name="aktual_rn_trial" id="cass_aktual_rn_trial" class="form-control form-control-sm border-0 shadow-sm" placeholder="Aktual RN">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment_cass_trial" class="form-control form-control-sm border-0 shadow-sm">
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            <option value="NG">NG</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description_cass_trial" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 2..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <!-- Single Column: DATA 2 ONLY -->
                    <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                        <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                            HASIL PENGUJIAN
                        </div>
                        <div class="card-body p-3">
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours) <span class="text-danger">*</span></label>
                                <input type="text" name="actual_cass_waktu" class="form-control form-control-sm border-0 shadow-sm" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Standar Jam <span class="text-danger">*</span></label>
                                <input type="text" name="standar_jam_cass" id="cass_standar_jam" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Aktual RN</label>
                                <input type="text" name="aktual_rn" id="cass_aktual_rn" class="form-control form-control-sm border-0 shadow-sm" placeholder="Aktual RN">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                <select name="result_judgment" class="form-control form-control-sm border-0 shadow-sm" required>
                                    <option value="">Pilih...</option>
                                    <option value="OK">OK</option>
                                    <option value="NG">NG</option>
                                </select>
                            </div>
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                <textarea name="description_cass" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan..."></textarea>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="row">
                        <!-- Evidence Before -->
                        <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence Before
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        BEFORE TEST
                                    </span>
                                    <button type="button" id="btn_delete_cass_evidence_before" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto Before"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="cass_evidence_before_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="cass_evidence_before_preview" src="" alt="Before" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="cass_evidence_before_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_before" id="input_cass_evidence_before" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>

                        @if(!$isTrial)
                        <!-- Evidence After (DATA 1) -->
                        <div class="col-md-4 form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence After (DATA 1)
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        AFTER TEST (DATA 1)
                                    </span>
                                    <button type="button" id="btn_delete_cass_evidence_after" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto After"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="cass_evidence_after_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="cass_evidence_after_preview" src="" alt="After Data 1" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="cass_evidence_after_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_after" id="input_cass_evidence_after" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Evidence After (DATA 2) -->
                        <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence After {{ !$isTrial ? '(DATA 2)' : '' }}
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        AFTER TEST {{ !$isTrial ? '(DATA 2)' : '' }}
                                    </span>
                                    <button type="button" id="btn_delete_cass_evidence_after_trial" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto After Data 2"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="cass_evidence_after_trial_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="cass_evidence_after_trial_preview" src="" alt="After Data 2" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="cass_evidence_after_trial_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_after_trial" id="input_cass_evidence_after_trial" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4 d-flex justify-content-between align-items-center" style="border-radius: 0 0 12px 12px;">
                    <div id="cass_last_updated_info" class="small text-muted font-italic" style="font-size: 0.72rem;"></div>
                    <div>
                        <button type="button" class="btn btn-light border btn-sm px-4 font-weight-bold" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Input Salt Spray -->
<div class="modal fade" id="modalInputSaltSpray" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog {{ !$isTrial ? 'modal-xl' : 'modal-lg' }}" role="document">
        <div class="modal-content border-0" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;">
                    <i class="fas fa-plus mr-2 text-primary"></i> Input Salt Spray Test
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="#" method="POST" id="formInputSaltSpray" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="test_type" value="salt_spray">
                <input type="hidden" name="report_id" id="salt_report_id">
                <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 70vh; overflow-y: auto;">
                    
                    <!-- Metadata Card -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Nama Part</label>
                                    <input type="text" id="salt_part_name" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Customer</label>
                                    <input type="text" id="salt_customer" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Std. Customer / Time STD</label>
                                    <input type="text" id="salt_std" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Tanggal Produksi</label>
                                    <input type="date" name="production_date" id="salt_produksi" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift Produksi</label>
                                    <select name="shift" id="salt_shift" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift QC</label>
                                    <select name="shift_qc" id="salt_shift_qc" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">- Pilih -</option>
                                        <option value="1">Shift 1</option>
                                        <option value="2">Shift 2</option>
                                        <option value="3">Shift 3</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">No Lot</label>
                                    <input type="text" name="lot_no" id="salt_lot" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Tgl Masuk Chamber</label>
                                    <input type="date" name="tgl_masuk" id="salt_tgl_masuk" class="form-control form-control-sm border-0 shadow-sm auto-calc-trigger" data-target="salt" required>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Jam Masuk</label>
                                    <input type="time" name="jam_masuk" id="salt_jam_masuk" class="form-control form-control-sm border-0 shadow-sm auto-calc-trigger" data-target="salt" required>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Tgl Keluar Chamber</label>
                                    <input type="date" name="tgl_keluar" id="salt_tgl_keluar" class="form-control form-control-sm border-0 shadow-sm">
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Jam Keluar</label>
                                    <input type="time" name="jam_keluar" id="salt_jam_keluar" class="form-control form-control-sm border-0 shadow-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    @if(!$isTrial)
                    <!-- Horizontal 2-Column Split: DATA 1 & DATA 2 -->
                    <div class="row">
                        <!-- DATA 1 Column (Left) -->
                        <!-- DATA 1 Column (Left) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 1 (AKTUAL)
                                </div>
                                <div class="card-body p-3">
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours) <span class="text-danger">*</span></label>
                                        <input type="text" name="actual_salt_spray_waktu" class="form-control form-control-sm border-0 shadow-sm" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam <span class="text-danger">*</span></label>
                                        <input type="text" name="standar_jam_salt_spray" id="salt_standar_jam" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment_salt_spray" class="form-control form-control-sm border-0 shadow-sm" required>
                                            <option value="">Pilih...</option>
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            <option value="NG - White Rust">NG - White Rust</option>
                                            <option value="NG - Red Rust">NG - Red Rust</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description_salt_spray" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 1..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- DATA 2 Column (Right) -->
                        <!-- DATA 2 Column (Right) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 2
                                </div>
                                <div class="card-body p-3">
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_salt_spray_waktu_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_salt_spray_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment_salt_spray_trial" class="form-control form-control-sm border-0 shadow-sm">
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            <option value="NG - White Rust">NG - White Rust</option>
                                            <option value="NG - Red Rust">NG - Red Rust</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description_salt_spray_trial" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 2..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <!-- Single Column: DATA 2 ONLY -->
                    <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                        <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                            HASIL PENGUJIAN
                        </div>
                        <div class="card-body p-3">
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours) <span class="text-danger">*</span></label>
                                <input type="text" name="actual_salt_spray_waktu" class="form-control form-control-sm border-0 shadow-sm" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Standar Jam <span class="text-danger">*</span></label>
                                <input type="text" name="standar_jam_salt_spray" id="salt_standar_jam" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                <select name="result_judgment" class="form-control form-control-sm border-0 shadow-sm" required>
                                    <option value="">Pilih...</option>
                                    <option value="OK">OK</option>
                                    <option value="NG - White Rust">NG - White Rust</option>
                                    <option value="NG - Red Rust">NG - Red Rust</option>
                                </select>
                            </div>
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                <textarea name="description_salt_spray" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan..."></textarea>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="row">
                        <!-- Evidence Before -->
                        <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence Before
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        BEFORE TEST
                                    </span>
                                    <button type="button" id="btn_delete_salt_spray_evidence_before" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto Before"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="salt_spray_evidence_before_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="salt_spray_evidence_before_preview" src="" alt="Before" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="salt_spray_evidence_before_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_before" id="input_salt_spray_evidence_before" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>

                        @if(!$isTrial)
                        <!-- Evidence After (DATA 1) -->
                        <div class="col-md-4 form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence After (DATA 1)
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        AFTER TEST (DATA 1)
                                    </span>
                                    <button type="button" id="btn_delete_salt_spray_evidence_after" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto After"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="salt_spray_evidence_after_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="salt_spray_evidence_after_preview" src="" alt="After Data 1" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="salt_spray_evidence_after_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_after" id="input_salt_spray_evidence_after" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Evidence After (DATA 2) -->
                        <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence After {{ !$isTrial ? '(DATA 2)' : '' }}
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        AFTER TEST {{ !$isTrial ? '(DATA 2)' : '' }}
                                    </span>
                                    <button type="button" id="btn_delete_salt_spray_evidence_after_trial" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto After Data 2"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="salt_spray_evidence_after_trial_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="salt_spray_evidence_after_trial_preview" src="" alt="After Data 2" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="salt_spray_evidence_after_trial_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_after_trial" id="input_salt_spray_evidence_after_trial" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4 d-flex justify-content-between align-items-center" style="border-radius: 0 0 12px 12px;">
                    <div id="salt_spray_last_updated_info" class="small text-muted font-italic" style="font-size: 0.72rem;"></div>
                    <div>
                        <button type="button" class="btn btn-light border btn-sm px-4 font-weight-bold" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Input Porecount -->
<div class="modal fade" id="modalInputPorecount" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog {{ !$isTrial ? 'modal-xl' : 'modal-lg' }}" role="document">
        <div class="modal-content border-0" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;">
                    <i class="fas fa-plus mr-2 text-primary"></i> Input Porecount Test
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="#" method="POST" id="formInputPorecount" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="test_type" value="porecount">
                <input type="hidden" name="report_id" id="porecount_report_id">
                <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 70vh; overflow-y: auto;">
                    
                    <!-- Metadata Card -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Nama Part</label>
                                    <input type="text" id="porecount_part_name" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Customer</label>
                                    <input type="text" id="porecount_customer" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Std. Customer / Std. Min</label>
                                    <input type="text" id="porecount_std" class="form-control form-control-sm border-0 bg-light" readonly>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Tanggal Test</label>
                                    <input type="date" name="tanggal_test" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Tanggal Produksi</label>
                                    <input type="date" name="production_date" id="porecount_produksi" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Shift Produksi</label>
                                    <select name="shift" id="porecount_shift" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Shift QC</label>
                                    <select name="shift_qc" id="porecount_shift_qc" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">- Pilih -</option>
                                        <option value="1">Shift 1</option>
                                        <option value="2">Shift 2</option>
                                        <option value="3">Shift 3</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">No Lot</label>
                                    <input type="text" name="lot_no" id="porecount_lot" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if(!$isTrial)
                    <!-- Horizontal 2-Column Split: DATA 1 & DATA 2 -->
                    <div class="row">
                        <!-- DATA 1 Column (Left) -->
                        <!-- DATA 1 Column (Left) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 1 (AKTUAL)
                                </div>
                                <div class="card-body p-3">
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual <span class="text-danger">*</span></label>
                                        <input type="text" name="actual_porecount" class="form-control form-control-sm border-0 shadow-sm" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment_porecount" class="form-control form-control-sm border-0 shadow-sm" required>
                                            <option value="">Pilih...</option>
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            <option value="NG">NG</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description_porecount" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 1..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- DATA 2 Column (Right) -->
                        <!-- DATA 2 Column (Right) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 2
                                </div>
                                <div class="card-body p-3">
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual</label>
                                        <input type="text" name="actual_porecount_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment_porecount_trial" class="form-control form-control-sm border-0 shadow-sm">
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            <option value="NG">NG</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description_porecount_trial" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 2..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <!-- Single Column: DATA 2 ONLY -->
                    <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                        <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                            HASIL PENGUJIAN
                        </div>
                        <div class="card-body p-3">
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Aktual <span class="text-danger">*</span></label>
                                <input type="text" name="actual_porecount" class="form-control form-control-sm border-0 shadow-sm" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                <select name="result_judgment" class="form-control form-control-sm border-0 shadow-sm" required>
                                    <option value="">Pilih...</option>
                                    <option value="OK">OK</option>
                                    <option value="NG">NG</option>
                                </select>
                            </div>
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                <textarea name="description_porecount" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan..."></textarea>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="row">
                        <!-- Evidence Before -->
                        <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence Before
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        BEFORE TEST
                                    </span>
                                    <button type="button" id="btn_delete_porecount_evidence_before" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto Before"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="porecount_evidence_before_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="porecount_evidence_before_preview" src="" alt="Before" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="porecount_evidence_before_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_before" id="input_porecount_evidence_before" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>

                        @if(!$isTrial)
                        <!-- Evidence After (DATA 1) -->
                        <div class="col-md-4 form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence After (DATA 1)
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        AFTER TEST (DATA 1)
                                    </span>
                                    <button type="button" id="btn_delete_porecount_evidence_after" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto After"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="porecount_evidence_after_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="porecount_evidence_after_preview" src="" alt="After Data 1" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="porecount_evidence_after_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_after" id="input_porecount_evidence_after" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Evidence After (DATA 2) -->
                        <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} form-group mb-3">
                            <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                                <i class="fas fa-image mr-1 text-info"></i> Evidence After {{ !$isTrial ? '(DATA 2)' : '' }}
                            </label>
                            <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                    <span class="small font-weight-bold text-dark">
                                        AFTER TEST {{ !$isTrial ? '(DATA 2)' : '' }}
                                    </span>
                                    <button type="button" id="btn_delete_porecount_evidence_after_trial" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:22px;height:22px;padding:0;border-radius:50%;font-size:11px;" title="Hapus foto After Data 2"><i class="fas fa-times"></i></button>
                                </div>
                                <div id="porecount_evidence_after_trial_preview_wrap" style="display:none; background:#f0f4f8;">
                                    <img id="porecount_evidence_after_trial_preview" src="" alt="After Data 2" class="d-block w-100" style="height:160px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                </div>
                                <div id="porecount_evidence_after_trial_empty" style="display:flex; height:160px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                    <i class="fas fa-image fa-2x mb-2"></i>
                                    <small style="font-size:0.72rem;">Belum ada foto</small>
                                </div>
                                <div class="card-footer py-2 px-3 bg-white" style="border-top:1px solid #e2e8f0;">
                                    <input type="file" name="evidence_after_trial" id="input_porecount_evidence_after_trial" class="form-control-file" style="font-size:0.72rem;" accept="image/*">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4 d-flex justify-content-between align-items-center" style="border-radius: 0 0 12px 12px;">
                    <div id="porecount_last_updated_info" class="small text-muted font-italic" style="font-size: 0.72rem;"></div>
                    <div>
                        <button type="button" class="btn btn-light border btn-sm px-4 font-weight-bold" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal View Evidence -->
<div class="modal fade" id="modalViewEvidence" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;">
                    <i class="fas fa-images mr-2 text-info"></i> Evidence Photo {{ !$isTrial ? '(Before-After)' : '' }}
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" style="background-color: #f8fafc; border-radius: 0 0 12px 12px;">
                <div class="row text-center">
                    <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} mb-3 mb-md-0">
                        <h6 class="font-weight-bold text-gray-700 mb-2">1. Before Test</h6>
                        <div class="border rounded bg-white p-2 d-flex flex-column align-items-center justify-content-center position-relative" style="min-height: 250px;">
                            <style>
                                .img-zoom { transition: transform 0.3s ease; cursor: zoom-in; }
                                .img-zoom:hover { transform: scale(1.8); z-index: 1055; position: relative; box-shadow: 0 10px 30px rgba(0,0,0,0.3) !important; }
                            </style>
                            <img id="evidenceBeforeImg" src="" alt="Evidence Before" class="img-fluid rounded shadow-sm img-zoom mb-2" style="max-height: 220px; display: none;">
                            <span id="evidenceBeforeEmpty" class="text-muted">Tidak ada foto</span>
                            <small id="evidenceBeforeTimeText" class="text-dark font-weight-bold" style="font-size: 0.7rem; display: none;"></small>
                            <a href="#" download id="btnDownloadBefore" class="btn btn-sm btn-success position-absolute" style="bottom: 10px; right: 10px; display: none;" title="Download Before"><i class="fas fa-download"></i></a>
                        </div>
                    </div>
                    <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} mb-3 mb-md-0">
                        <h6 class="font-weight-bold text-gray-700 mb-2">2. After Test {{ !$isTrial ? '(DATA 1)' : '' }}</h6>
                        <div class="border rounded bg-white p-2 d-flex flex-column align-items-center justify-content-center position-relative" style="min-height: 250px;">
                            <img id="evidenceAfterImg" src="" alt="Evidence After" class="img-fluid rounded shadow-sm img-zoom mb-2" style="max-height: 220px; display: none;">
                            <span id="evidenceAfterEmpty" class="text-muted">Tidak ada foto</span>
                            <small id="evidenceAfterTimeText" class="text-dark font-weight-bold" style="font-size: 0.7rem; display: none;"></small>
                            <a href="#" download id="btnDownloadAfter" class="btn btn-sm btn-success position-absolute" style="bottom: 10px; right: 10px; display: none;" title="Download After"><i class="fas fa-download"></i></a>
                        </div>
                    </div>
                    @if(!$isTrial)
                    <div class="col-md-4">
                        <h6 class="font-weight-bold text-gray-700 mb-2">3. After Test (DATA 2)</h6>
                        <div class="border rounded bg-white p-2 d-flex flex-column align-items-center justify-content-center position-relative" style="min-height: 250px;">
                            <img id="evidenceAfterTrialImg" src="" alt="Evidence After Data 2" class="img-fluid rounded shadow-sm img-zoom mb-2" style="max-height: 220px; display: none;">
                            <span id="evidenceAfterTrialEmpty" class="text-muted">Tidak ada foto</span>
                            <small id="evidenceAfterTrialTimeText" class="text-dark font-weight-bold" style="font-size: 0.7rem; display: none;"></small>
                            <a href="#" download id="btnDownloadAfterTrial" class="btn btn-sm btn-success position-absolute" style="bottom: 10px; right: 10px; display: none;" title="Download After Data 2"><i class="fas fa-download"></i></a>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Float Menu untuk Bulk Delete -->
    <div id="bulkActionMenu" class="position-fixed shadow-lg rounded" style="bottom: 80px; left: 50%; transform: translateX(-50%); display: none; z-index: 1050; background: white; padding: 15px; border: 1px solid #e3e6f0;">
        <div class="d-flex align-items-center">
            <span class="mr-3 font-weight-bold text-gray-800"><span id="bulkSelectedCount">0</span> Data Terpilih</span>
            <button class="btn btn-danger btn-sm shadow-sm" id="btnBulkDelete">
                <i class="fas fa-trash-alt mr-1"></i> Hapus Data
            </button>
        </div>
    </div>

    @include('components.lot_traceability_modal')

@push('scripts')
<script src="{{ asset('js/vendor/item-search.js') }}?v={{ filemtime(public_path('js/vendor/item-search.js')) }}"></script>
<script src="{{ asset('js/traceability/lot-trace.js') }}?v={{ filemtime(public_path('js/traceability/lot-trace.js')) }}"></script>
<script>
    window.__DURABILITY_REPORT_ITEMS__ = @json($reportItemsMap ?? []);
    window.__DURABILITY_PLATING_REPORT__ = {
        updateUrl: "{{ route('standard-performance-tests.thickness.update', ':id') }}",
        updateApprovalUrl: "{{ route('standard-performance-tests.update_approval', ':id') }}",
        bulkDestroyUrl: "{{ route('standard-performance-tests.thickness.bulk_destroy') }}",
        bulkCopyUrl: "{{ route('standard-performance-tests.thickness.bulk_copy') }}",
        csrfToken: "{{ csrf_token() }}",
        testType: "{{ $testType }}",
        baseUrl: "{{ rtrim(asset(''), '/') }}/"
    };
</script>
<script src="{{ asset('js/durability_plating/report.js') }}?v={{ filemtime(public_path('js/durability_plating/report.js')) }}"></script>
<script>
    $(document).ready(function() {
        $('.btn-view-evidence').on('click', function() {
            var beforeUrl = $(this).data('before');
            var afterUrl = $(this).data('after');
            var afterTrialUrl = $(this).data('after-trial');
            var beforeTime = $(this).data('before-time');
            var afterTime = $(this).data('after-time');
            var afterTrialTime = $(this).data('after-trial-time');

            if (beforeUrl) {
                $('#evidenceBeforeImg').attr('src', beforeUrl).show();
                $('#btnDownloadBefore').attr('href', beforeUrl).show();
                $('#evidenceBeforeEmpty').hide();
                if (beforeTime) {
                    $('#evidenceBeforeTimeText').text('Diunggah: ' + beforeTime).show();
                } else {
                    $('#evidenceBeforeTimeText').hide();
                }
            } else {
                $('#evidenceBeforeImg').hide();
                $('#btnDownloadBefore').hide();
                $('#evidenceBeforeEmpty').show();
                $('#evidenceBeforeTimeText').hide();
            }

            var isTrialPage = {{ $isTrial ? 'true' : 'false' }};
            
            if (isTrialPage) {
                var targetAfterUrl = afterTrialUrl || afterUrl;
                var targetAfterTime = afterTrialTime || afterTime;
                if (targetAfterUrl) {
                    $('#evidenceAfterImg').attr('src', targetAfterUrl).show();
                    $('#btnDownloadAfter').attr('href', targetAfterUrl).show();
                    $('#evidenceAfterEmpty').hide();
                    if (targetAfterTime) {
                        $('#evidenceAfterTimeText').text('Diunggah: ' + targetAfterTime).show();
                    } else {
                        $('#evidenceAfterTimeText').hide();
                    }
                } else {
                    $('#evidenceAfterImg').hide();
                    $('#btnDownloadAfter').hide();
                    $('#evidenceAfterEmpty').show();
                    $('#evidenceAfterTimeText').hide();
                }
            } else {
                if (afterUrl) {
                    $('#evidenceAfterImg').attr('src', afterUrl).show();
                    $('#btnDownloadAfter').attr('href', afterUrl).show();
                    $('#evidenceAfterEmpty').hide();
                    if (afterTime) {
                        $('#evidenceAfterTimeText').text('Diunggah: ' + afterTime).show();
                    } else {
                        $('#evidenceAfterTimeText').hide();
                    }
                } else {
                    $('#evidenceAfterImg').hide();
                    $('#btnDownloadAfter').hide();
                    $('#evidenceAfterEmpty').show();
                    $('#evidenceAfterTimeText').hide();
                }

                if (afterTrialUrl) {
                    $('#evidenceAfterTrialImg').attr('src', afterTrialUrl).show();
                    $('#btnDownloadAfterTrial').attr('href', afterTrialUrl).show();
                    $('#evidenceAfterTrialEmpty').hide();
                    if (afterTrialTime) {
                        $('#evidenceAfterTrialTimeText').text('Diunggah: ' + afterTrialTime).show();
                    } else {
                        $('#evidenceAfterTrialTimeText').hide();
                    }
                } else {
                    $('#evidenceAfterTrialImg').hide();
                    $('#btnDownloadAfterTrial').hide();
                    $('#evidenceAfterTrialEmpty').show();
                    $('#evidenceAfterTrialTimeText').hide();
                }
            }

            $('#modalViewEvidence').modal('show');
        });

        // Handle datalist selection for Tambah Data
        $('#add_part_search').on('input change', function() {
            var val = $(this).val().trim().toLowerCase();
            var id = '';
            $('#masterPartList option').each(function() {
                var optionVal = ($(this).attr('value') || '').trim().toLowerCase();
                if (optionVal === val) {
                    id = $(this).attr('data-id');
                    return false; // break loop
                }
            });
            $('#hidden_standard_performance_test_id').val(id);
        });

        $('#formAddData').on('submit', function(e) {
            var val = $('#add_part_search').val().trim().toLowerCase();
            var id = $('#hidden_standard_performance_test_id').val();
            if(!id) {
                $('#masterPartList option').each(function() {
                    var optionVal = ($(this).attr('value') || '').trim().toLowerCase();
                    if (optionVal === val) {
                        id = $(this).attr('data-id');
                        $('#hidden_standard_performance_test_id').val(id);
                        return false; 
                    }
                });
            }
            if(!id) {
                e.preventDefault();
                alert('Part / Customer tidak valid. Silakan pilih dari daftar yang tersedia.');
                $('#add_part_search').focus();
                return false;
            }
        });
        
        function validateForm(formId) {
            var form = document.getElementById(formId);
            if (!form) return;
            
            form.addEventListener('submit', function(e) {
                var emptyFields = [];
                var inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
                
                inputs.forEach(function(input) {
                    if (input.value.trim() === '') {
                        var formGroup = input.closest('.form-group');
                        var label = formGroup ? formGroup.querySelector('label') : null;
                        var labelText = label ? label.innerText.replace('*', '').trim() : input.name;
                        
                        var section = formGroup ? formGroup.closest('.row').previousElementSibling : null;
                        if (section && section.tagName === 'H6') {
                            var sectionName = section.innerText.trim();
                            labelText = sectionName + ' - ' + labelText;
                        }
                        
                        emptyFields.push(labelText);
                    }
                });
                
                if (emptyFields.length > 0) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data Belum Lengkap!',
                        html: '<div class="text-center mb-3">Mohon isi semua kolom berikut:<br><small>(Isi dengan tanda strip "-" jika data tidak ada)</small></div><div class="text-left" style="max-height: 200px; overflow-y: auto; background: #f8fafc; padding: 10px; border-radius: 8px;"><ul><li class="text-danger">' + emptyFields.join('</li><li class="text-danger">') + '</li></ul></div>',
                        confirmButtonColor: '#3085d6',
                        confirmButtonText: 'Baik, Mengerti'
                    });
                }
            });
        }
        
        validateForm('formEditThickness');
        validateForm('formInputCorrodkote');
        validateForm('formInputCass');
        validateForm('formInputSaltSpray');
        validateForm('formInputPorecount');
        validateForm('formAddData');
    });
</script>
@endpush

@if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray' || $testType == 'porecount')
<!-- Modal Input Data Baru -->
<div class="modal fade" id="modalAddData" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog {{ !$isTrial ? 'modal-xl' : 'modal-lg' }}" role="document">
        <div class="modal-content border-0" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;">
                    <i class="fas fa-plus mr-2 text-success"></i> Tambah Data Laporan {{ ucwords(str_replace('_', ' ', $testType)) }} Test
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formAddData" action="{{ route('standard-performance-tests.thickness.store') }}" method="POST" enctype="multipart/form-data" novalidate>
                @csrf
                @if(!empty($isTrial))
                    <input type="hidden" name="is_trial" value="1">
                @endif
                <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 70vh; overflow-y: auto;">
                    
                    <!-- Batch Metadata Header Card -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
                        <div class="card-body p-3">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold text-gray-700">Pilih Part / Customer <span class="text-danger">*</span></label>
                                <input type="text" id="add_part_search" list="masterPartList" class="form-control form-control-sm border-0 shadow-sm" placeholder="Ketik / Pilih Part..." autocomplete="off" required>
                                <input type="hidden" name="standard_performance_test_id" id="hidden_standard_performance_test_id">
                                <datalist id="masterPartList">
                                    @foreach($masterItems as $item)
                                        <option data-id="{{ $item->id }}"
                                                data-salt-spray="{{ $item->salt_spray_time }}"
                                                data-cass="{{ $item->cass_time }}"
                                                data-corrodkote="{{ $item->corrodkote_time }}"
                                                data-porecount="{{ $item->porecount_std_min }}"
                                                data-cr="{{ $item->thickness_cr }}"
                                                data-ni="{{ $item->thickness_ni }}"
                                                data-cu="{{ $item->thickness_cu }}"
                                                value="{{ $item->part_name }} - {{ $item->customer_name }}"></option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Tgl Produksi</label>
                                    <input type="date" name="production_date" class="form-control form-control-sm border-0 shadow-sm">
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift Produksi</label>
                                    <select name="shift" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">Shift QC</label>
                                    <select name="shift_qc" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">- Pilih -</option>
                                        <option value="1">Shift 1</option>
                                        <option value="2">Shift 2</option>
                                        <option value="3">Shift 3</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-gray-700">No Lot</label>
                                    <input type="text" name="lot_no" class="form-control form-control-sm border-0 shadow-sm" placeholder="No Lot">
                                </div>
                            </div>

                            @if($testType == 'corrodkote' || $testType == 'cass' || $testType == 'salt_spray')
                            <div class="row mt-1">
                                <div class="col-md-6 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Waktu Masuk Chamber</label>
                                    <div class="d-flex align-items-center">
                                        <input type="date" name="tgl_masuk" id="new_tgl_masuk" class="form-control form-control-sm border-0 shadow-sm mr-2 auto-calc-trigger" data-target="new">
                                        <input type="time" name="jam_masuk" id="new_jam_masuk" class="form-control form-control-sm border-0 shadow-sm auto-calc-trigger" data-target="new">
                                    </div>
                                </div>
                                <div class="col-md-6 form-group mb-0">
                                    <label class="small font-weight-bold text-gray-700">Waktu Keluar Chamber</label>
                                    <div class="d-flex align-items-center">
                                        <input type="date" name="tgl_keluar" id="new_tgl_keluar" class="form-control form-control-sm border-0 shadow-sm mr-2">
                                        <input type="time" name="jam_keluar" id="new_jam_keluar" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    @if(!$isTrial)
                    <!-- Horizontal 2-Column Split: DATA 1 & DATA 2 -->
                    <div class="row">
                        <!-- DATA 1 Column (Left) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 1 (AKTUAL)
                                </div>
                                <div class="card-body p-3">
                                    @if($testType == 'corrodkote')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Time (hrs) Aktual</label>
                                        <input type="text" name="actual_corrodkote_waktu" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_corrodkote" id="new_standar_jam_corrodkote" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual % Corrosion</label>
                                        <input type="text" name="aktual_corrosion" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @elseif($testType == 'cass')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_cass_waktu" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_cass" id="new_standar_jam_cass" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual RN</label>
                                        <input type="text" name="aktual_rn" class="form-control form-control-sm border-0 shadow-sm" placeholder="Aktual RN">
                                    </div>
                                    @elseif($testType == 'salt_spray')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_salt_spray_waktu" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_salt_spray" id="new_standar_jam_salt" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam">
                                    </div>
                                    @elseif($testType == 'porecount')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual</label>
                                        <input type="text" name="actual_porecount" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @endif

                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment" class="form-control form-control-sm border-0 shadow-sm">
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            @if($testType == 'salt_spray')
                                                <option value="NG - White Rust">NG - White Rust</option>
                                                <option value="NG - Red Rust">NG - Red Rust</option>
                                            @else
                                                <option value="NG">NG</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 1..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- DATA 2 Column (Right) -->
                        <div class="col-md-6">
                            <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                                <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                                    DATA 2
                                </div>
                                <div class="card-body p-3">
                                    @if($testType == 'corrodkote')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Time (hrs) Aktual</label>
                                        <input type="text" name="actual_corrodkote_waktu_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_corrodkote_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual % Corrosion</label>
                                        <input type="text" name="aktual_corrosion_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @elseif($testType == 'cass')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_cass_waktu_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_cass_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual RN</label>
                                        <input type="text" name="aktual_rn_trial" class="form-control form-control-sm border-0 shadow-sm" placeholder="Aktual RN">
                                    </div>
                                    @elseif($testType == 'salt_spray')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                        <input type="text" name="actual_salt_spray_waktu_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                        <input type="text" name="standar_jam_salt_spray_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @elseif($testType == 'porecount')
                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Aktual</label>
                                        <input type="text" name="actual_porecount_trial" class="form-control form-control-sm border-0 shadow-sm">
                                    </div>
                                    @endif

                                    <div class="form-group mb-3">
                                        <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                        <select name="result_judgment_trial" class="form-control form-control-sm border-0 shadow-sm">
                                            <option value="-">-</option>
                                            <option value="OK">OK</option>
                                            @if($testType == 'salt_spray')
                                                <option value="NG - White Rust">NG - White Rust</option>
                                                <option value="NG - Red Rust">NG - Red Rust</option>
                                            @else
                                                <option value="NG">NG</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                        <textarea name="description_trial" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 2..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <!-- Single Column: DATA 2 ONLY -->
                    <div class="card border shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                        <div class="card-header bg-white text-dark py-2 px-3 font-weight-bold" style="font-size:0.85rem; border-radius: 9px 9px 0 0; border-bottom: 1px solid #e2e8f0;">
                            HASIL PENGUJIAN
                        </div>
                        <div class="card-body p-3">
                            @if($testType == 'corrodkote')
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Time (hrs) Aktual</label>
                                <input type="text" name="actual_corrodkote_waktu" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                <input type="text" name="standar_jam_corrodkote" id="new_standar_jam_corrodkote" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Aktual % Corrosion</label>
                                <input type="text" name="aktual_corrosion" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            @elseif($testType == 'cass')
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                <input type="text" name="actual_cass_waktu" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                <input type="text" name="standar_jam_cass" id="new_standar_jam_cass" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Aktual RN</label>
                                <input type="text" name="aktual_rn" class="form-control form-control-sm border-0 shadow-sm" placeholder="Aktual RN">
                            </div>
                            @elseif($testType == 'salt_spray')
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Waktu Test Aktual (Hours)</label>
                                <input type="text" name="actual_salt_spray_waktu" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Standar Jam</label>
                                <input type="text" name="standar_jam_salt_spray" id="new_standar_jam_salt" class="form-control form-control-sm border-0 shadow-sm auto-calc-jam">
                            </div>
                            @elseif($testType == 'porecount')
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Aktual</label>
                                <input type="text" name="actual_porecount" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                            @endif

                            <div class="form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Result / Judgment</label>
                                <select name="result_judgment" class="form-control form-control-sm border-0 shadow-sm">
                                    <option value="-">-</option>
                                    <option value="OK">OK</option>
                                    @if($testType == 'salt_spray')
                                        <option value="NG - White Rust">NG - White Rust</option>
                                        <option value="NG - Red Rust">NG - Red Rust</option>
                                    @else
                                        <option value="NG">NG</option>
                                    @endif
                                </select>
                            </div>
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold text-gray-700">Description / Keterangan</label>
                                <textarea name="description" class="form-control form-control-sm border-0 shadow-sm" rows="2" placeholder="Keterangan Data 2..."></textarea>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Evidence Upload (3 Slots: Before, After Data 1, After Data 2) -->
                    <div class="mb-3">
                        <label class="small font-weight-bold text-gray-700 mb-2 d-block">
                            <i class="fas fa-camera mr-1 text-primary"></i> Evidence Foto (Before / After Test)
                        </label>
                        <div class="row">
                            {{-- BEFORE --}}
                            <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} mb-2">
                                <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                    <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                        <span class="small font-weight-bold text-dark" style="font-size: 0.72rem;">
                                            1. BEFORE TEST
                                        </span>
                                        <button type="button" id="btn_delete_new_evidence_before" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:20px;height:20px;padding:0;border-radius:50%;font-size:10px;" title="Hapus foto Before"><i class="fas fa-times"></i></button>
                                    </div>
                                    <div id="new_evidence_before_preview_wrap" style="display:none; background:#f0f4f8;">
                                        <img id="new_evidence_before_preview" src="" alt="Before" class="d-block w-100" style="height:150px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                    </div>
                                    <div id="new_evidence_before_empty" style="display:flex; height:150px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                        <i class="fas fa-image fa-2x mb-2"></i>
                                        <small style="font-size:0.72rem;">Belum ada foto</small>
                                    </div>
                                    <div class="card-footer py-2 px-2 bg-white" style="border-top:1px solid #e2e8f0;">
                                        <input type="file" name="evidence_before" id="input_new_evidence_before" class="form-control-file" style="font-size:0.68rem;" accept="image/*">
                                    </div>
                                </div>
                            </div>

                            @if(!$isTrial)
                            {{-- AFTER (DATA 1) --}}
                            <div class="col-md-4 mb-2">
                                <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                    <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                        <span class="small font-weight-bold text-dark" style="font-size: 0.72rem;">
                                            2. AFTER TEST (DATA 1)
                                        </span>
                                        <button type="button" id="btn_delete_new_evidence_after" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:20px;height:20px;padding:0;border-radius:50%;font-size:10px;" title="Hapus foto After Data 1"><i class="fas fa-times"></i></button>
                                    </div>
                                    <div id="new_evidence_after_preview_wrap" style="display:none; background:#f0f4f8;">
                                        <img id="new_evidence_after_preview" src="" alt="After Data 1" class="d-block w-100" style="height:150px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                    </div>
                                    <div id="new_evidence_after_empty" style="display:flex; height:150px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                        <i class="fas fa-image fa-2x mb-2"></i>
                                        <small style="font-size:0.72rem;">Belum ada foto</small>
                                    </div>
                                    <div class="card-footer py-2 px-2 bg-white" style="border-top:1px solid #e2e8f0;">
                                        <input type="file" name="evidence_after" id="input_new_evidence_after" class="form-control-file" style="font-size:0.68rem;" accept="image/*">
                                    </div>
                                </div>
                            </div>
                            @endif

                            {{-- AFTER (DATA 2) --}}
                            <div class="{{ !$isTrial ? 'col-md-4' : 'col-md-6' }} mb-2">
                                <div class="card border shadow-sm" style="border-radius:10px; overflow:hidden; border: 1px solid #e2e8f0;">
                                    <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between" style="border-bottom:1px solid #e2e8f0;">
                                        <span class="small font-weight-bold text-dark" style="font-size: 0.72rem;">
                                            3. AFTER TEST {{ !$isTrial ? '(DATA 2)' : '' }}
                                        </span>
                                        <button type="button" id="btn_delete_new_evidence_after_trial" class="btn btn-danger btn-sm d-none align-items-center justify-content-center" style="width:20px;height:20px;padding:0;border-radius:50%;font-size:10px;" title="Hapus foto After Data 2"><i class="fas fa-times"></i></button>
                                    </div>
                                    <div id="new_evidence_after_trial_preview_wrap" style="display:none; background:#f0f4f8;">
                                        <img id="new_evidence_after_trial_preview" src="" alt="After Data 2" class="d-block w-100" style="height:150px; object-fit:contain; background:#f0f4f8; cursor:zoom-in;">
                                    </div>
                                    <div id="new_evidence_after_trial_empty" style="display:flex; height:150px; background:#f0f4f8; color:#adb5bd; flex-direction:column; align-items:center; justify-content:center;">
                                        <i class="fas fa-image fa-2x mb-2"></i>
                                        <small style="font-size:0.72rem;">Belum ada foto</small>
                                    </div>
                                    <div class="card-footer py-2 px-2 bg-white" style="border-top:1px solid #e2e8f0;">
                                        <input type="file" name="{{ !$isTrial ? 'evidence_after_trial' : 'evidence_after' }}" id="input_new_evidence_after_trial" class="form-control-file" style="font-size:0.68rem;" accept="image/*">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4" style="border-radius: 0 0 12px 12px;">
                    <button type="button" class="btn btn-light border btn-sm px-4 font-weight-bold" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm px-4 font-weight-bold shadow-sm">
                        <i class="fas fa-save mr-1"></i> {{ !$isTrial ? 'Simpan Data 1 & 2' : 'Simpan Data 2' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Reusable Rejection Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-2 px-3" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold" id="rejectModalLabel" style="font-size: 0.95rem;">
                    <i class="fas fa-exclamation-circle mr-1"></i> Alasan Penolakan Laporan
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="reusableRejectForm" action="" method="POST" class="reject-form">
                @csrf
                <div class="modal-body p-3">
                    <div class="form-group mb-2">
                        <label for="reusable_rejection_remarks" class="small font-weight-bold text-gray-700">Keterangan / Alasan Reject:</label>
                        <textarea name="rejection_remarks" id="reusable_rejection_remarks" class="form-control form-control-sm border-0 shadow-sm" rows="3" required placeholder="Masukkan alasan penolakan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light" style="border-radius: 0 0 12px 12px;">
                    <button type="button" class="btn btn-light btn-sm border" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm shadow-sm">
                        <i class="fas fa-paper-plane mr-1"></i> Kirim Penolakan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Status Approval -->
<div class="modal fade" id="modalEditApproval" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 500px;">
        <div class="modal-content border-0" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;">
                    <i class="fas fa-user-check mr-2 text-warning"></i> Edit Status Approval
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="" method="POST" id="formEditApproval">
                @csrf
                @method('PUT')
                <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 70vh; overflow-y: auto;">
                    <div class="font-weight-bold text-primary mb-3 pb-2" style="border-bottom: 2px solid #e2e8f0; font-size: 0.9rem;">
                        <i class="fas fa-info-circle mr-1"></i> METADATA LAPORAN
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="small font-weight-bold text-gray-700">Nama Part</label>
                            <input type="text" id="edit_approval_part_name" class="form-control form-control-sm border-0 bg-light" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="small font-weight-bold text-gray-700">No Lot</label>
                            <input type="text" id="edit_approval_lot_no" class="form-control form-control-sm border-0 bg-light" readonly>
                        </div>
                    </div>

                    <div class="font-weight-bold text-primary mb-3 pb-2" style="border-bottom: 2px solid #e2e8f0; font-size: 0.9rem;">
                        <i class="fas fa-tasks mr-1"></i> STATUS APPROVAL
                    </div>

                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-gray-700">Status Supervisor QC</label>
                        <select name="supervisor_qc" id="edit_status_supervisor_qc" class="form-control form-control-sm border-0 shadow-sm">
                            <option value="">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="REJECTED">Rejected</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-gray-700">Status Supervisor Plating</label>
                        <select name="supervisor_plating" id="edit_status_supervisor_plating" class="form-control form-control-sm border-0 shadow-sm">
                            <option value="">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="REJECTED">Rejected</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-gray-700">Status Asst. Manager QC</label>
                        <select name="asst_manager_qc" id="edit_status_asst_manager_qc" class="form-control form-control-sm border-0 shadow-sm">
                            <option value="">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="REJECTED">Rejected</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-gray-700">Status Asst. Manager Plating</label>
                        <select name="asst_manager_plating" id="edit_status_asst_manager_plating" class="form-control form-control-sm border-0 shadow-sm">
                            <option value="">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="REJECTED">Rejected</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4" style="border-radius: 0 0 12px 12px;">
                    <button type="button" class="btn btn-light btn-sm border" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm shadow-sm">
                        <i class="fas fa-save mr-1"></i> Simpan Status Approval
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Rekap Data Part -->
@php $isThickRekap = $testType === 'thickness' && isset($rekapSummary); @endphp
<div class="modal fade" id="modalRekapData" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document" style="max-width: 950px;">
        <div class="modal-content border-0" style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;">
                    Rekap Data Pengujian Part {{ ucwords(str_replace('_', ' ', $testType)) }} Test
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 75vh; overflow-y: auto;">
                
                <!-- Metadata Header Card -->
                <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-3 pb-2" style="border-bottom: 1px solid #f1f5f9;">
                            <span class="small font-weight-bold text-gray-700 text-uppercase" style="letter-spacing: 0.5px;">Periode</span>
                            <span class="font-weight-bold text-gray-800 ml-2" style="font-size: 0.85rem;">
                                @if(request('start_date') || request('end_date'))
                                    {{ request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') : 'Awal' }}
                                    s/d
                                    {{ request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') : 'Akhir' }}
                                @else
                                    Semua Periode Tanggal
                                @endif
                            </span>
                        </div>
                        @php
                            $summaryTiles = [
                                ['id' => 'rekapPartCount', 'label' => 'Part', 'value' => count($rekapSummary ?? []), 'color' => '#1e293b', 'bg' => '#f8fafc', 'border' => '#e2e8f0'],
                                ['id' => 'rekapTestCount', 'label' => 'Pengujian', 'value' => $rekapSummary ? $rekapSummary->sum('total') : 0, 'color' => '#1e293b', 'bg' => '#f8fafc', 'border' => '#e2e8f0'],
                            ];
                            if ($isThickRekap) {
                                $summaryTiles[] = ['id' => 'rekapSumOk', 'label' => 'OK', 'value' => $rekapSummary->sum('ok'), 'color' => '#15803d', 'bg' => '#f0fdf4', 'border' => '#bbf7d0'];
                                $summaryTiles[] = ['id' => 'rekapSumNg', 'label' => 'Total NG', 'value' => $rekapSummary->sum('ng'), 'color' => '#991b1b', 'bg' => '#fee2e2', 'border' => '#fca5a5'];
                                $summaryTiles[] = ['id' => 'rekapSumNgCr', 'label' => 'NG Cr', 'value' => $rekapSummary->sum('ng_cr'), 'color' => '#b91c1c', 'bg' => '#fef2f2', 'border' => '#fecaca'];
                                $summaryTiles[] = ['id' => 'rekapSumNgNi', 'label' => 'NG Ni', 'value' => $rekapSummary->sum('ng_ni'), 'color' => '#b91c1c', 'bg' => '#fef2f2', 'border' => '#fecaca'];
                                $summaryTiles[] = ['id' => 'rekapSumNgCu', 'label' => 'NG Cu', 'value' => $rekapSummary->sum('ng_cu'), 'color' => '#b91c1c', 'bg' => '#fef2f2', 'border' => '#fecaca'];
                            }
                        @endphp
                        <div style="display: grid; grid-template-columns: repeat({{ count($summaryTiles) }}, minmax(0, 1fr)); gap: 10px;">
                            @foreach($summaryTiles as $tile)
                                <div class="text-center" style="background: {{ $tile['bg'] }}; border: 1px solid {{ $tile['border'] }}; border-radius: 8px; padding: 8px 6px;">
                                    <div id="{{ $tile['id'] }}" class="font-weight-bold" style="font-size: 1.25rem; line-height: 1.2; color: {{ $tile['color'] }};">{{ $tile['value'] }}</div>
                                    <div class="text-uppercase font-weight-bold" style="font-size: 0.62rem; letter-spacing: 0.4px; color: {{ $tile['color'] }}; opacity: 0.8;">{{ $tile['label'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Search & Table Card -->
                <div class="card border-0 shadow-sm" style="border-radius: 10px;">
                    <div class="card-body p-3">
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-gray-700">Cari Data Rekap</label>
                            <input type="text" id="searchRekapInput" class="form-control form-control-sm border-0 shadow-sm bg-light" placeholder="Ketik Nama Part / Part No / Customer..." style="padding-left: 12px;">
                        </div>

                        <div class="table-responsive" style="max-height: 380px; overflow-y: auto; border: 1px solid #e2e8f0 !important; border-radius: 8px;">
                            <table class="table table-bordered table-hover mb-0" id="tableRekapData" style="font-size: 0.78rem;">
                                <thead>
                                    <tr style="background-color: #f8fafc !important;">
                                        <th class="text-center align-middle py-2" style="background-color: #f8fafc !important; color: #475569 !important; font-weight: 700 !important; text-transform: uppercase !important; font-size: 0.65rem !important; letter-spacing: 0.2px !important; border-bottom: 2px solid #e2e8f0 !important; width: 50px;">No.</th>
                                        <th class="align-middle py-2" style="background-color: #f8fafc !important; color: #475569 !important; font-weight: 700 !important; text-transform: uppercase !important; font-size: 0.65rem !important; letter-spacing: 0.2px !important; border-bottom: 2px solid #e2e8f0 !important;">Nama Part</th>
                                        <th class="text-center align-middle py-2" style="background-color: #f8fafc !important; color: #475569 !important; font-weight: 700 !important; text-transform: uppercase !important; font-size: 0.65rem !important; letter-spacing: 0.2px !important; border-bottom: 2px solid #e2e8f0 !important;">Part No</th>
                                        <th class="align-middle py-2" style="background-color: #f8fafc !important; color: #475569 !important; font-weight: 700 !important; text-transform: uppercase !important; font-size: 0.65rem !important; letter-spacing: 0.2px !important; border-bottom: 2px solid #e2e8f0 !important;">Customer</th>
                                        <th class="align-middle py-2" style="background-color: #f8fafc !important; color: #475569 !important; font-weight: 700 !important; text-transform: uppercase !important; font-size: 0.65rem !important; letter-spacing: 0.2px !important; border-bottom: 2px solid #e2e8f0 !important;">Standard Customer</th>
                                        <th class="text-center align-middle py-2" style="background-color: #f8fafc !important; color: #475569 !important; font-weight: 700 !important; text-transform: uppercase !important; font-size: 0.65rem !important; letter-spacing: 0.2px !important; border-bottom: 2px solid #e2e8f0 !important; width: 90px;">Total</th>
                                        @if($isThickRekap)
                                            @foreach(['OK' => '#15803d', 'Total NG' => '#991b1b', 'NG Cr' => '#b91c1c', 'NG Ni' => '#b91c1c', 'NG Cu' => '#b91c1c'] as $thLabel => $thColor)
                                                <th class="text-center align-middle py-2" style="background-color: #f8fafc !important; color: {{ $thColor }} !important; font-weight: 700 !important; text-transform: uppercase !important; font-size: 0.65rem !important; letter-spacing: 0.2px !important; border-bottom: 2px solid #e2e8f0 !important; width: 70px;">{{ $thLabel }}</th>
                                            @endforeach
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($rekapSummary ?? [] as $idx => $r)
                                        <tr>
                                            <td class="text-center align-middle font-weight-bold text-muted">{{ $idx + 1 }}</td>
                                            <td class="align-middle font-weight-bold text-gray-800">{{ $r->part_name }}</td>
                                            <td class="text-center align-middle font-mono">{{ $r->part_number }}</td>
                                            <td class="align-middle">{{ $r->customer_name }}</td>
                                            <td class="align-middle">{{ $r->customer_standard }}</td>
                                            <td class="rekap-total text-center align-middle font-weight-bold text-gray-800" style="font-size: 0.82rem;">
                                                {{ $r->total }}
                                            </td>
                                            @if($isThickRekap)
                                                <td class="rekap-ok text-center align-middle font-weight-bold {{ $r->ok > 0 ? 'text-success' : 'text-muted' }}">{{ $r->ok }}</td>
                                                <td class="rekap-ng text-center align-middle font-weight-bold {{ $r->ng > 0 ? 'text-danger' : 'text-muted' }}">{{ $r->ng }}</td>
                                                <td class="rekap-ng-cr text-center align-middle font-weight-bold {{ $r->ng_cr > 0 ? 'text-danger' : 'text-muted' }}">{{ $r->ng_cr }}</td>
                                                <td class="rekap-ng-ni text-center align-middle font-weight-bold {{ $r->ng_ni > 0 ? 'text-danger' : 'text-muted' }}">{{ $r->ng_ni }}</td>
                                                <td class="rekap-ng-cu text-center align-middle font-weight-bold {{ $r->ng_cu > 0 ? 'text-danger' : 'text-muted' }}">{{ $r->ng_cu }}</td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ $isThickRekap ? 11 : 6 }}" class="text-center py-4 text-muted italic">
                                                <i class="fas fa-info-circle mr-1"></i> Tidak ada data pengujian part pada periode/filter ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if(($rekapSummary ?? collect())->count() > 0)
                                    <tfoot class="bg-light font-weight-bold text-gray-800" style="position: sticky; bottom: 0; z-index: 10; border-top: 2px solid #cbd5e1;">
                                        <tr>
                                            <td colspan="5" class="text-right py-2 pr-3">Total Keseluruhan Pengujian:</td>
                                            <td class="text-center py-2 text-gray-800 font-weight-bold" id="rekapGrandTotal" style="font-size: 0.85rem;">
                                                {{ $rekapSummary ? $rekapSummary->sum('total') : 0 }}
                                            </td>
                                            @if($isThickRekap)
                                                <td class="text-center py-2 text-success font-weight-bold" id="rekapGrandOk">{{ $rekapSummary->sum('ok') }}</td>
                                                <td class="text-center py-2 text-danger font-weight-bold" id="rekapGrandNg">{{ $rekapSummary->sum('ng') }}</td>
                                                <td class="text-center py-2 text-danger font-weight-bold" id="rekapGrandNgCr">{{ $rekapSummary->sum('ng_cr') }}</td>
                                                <td class="text-center py-2 text-danger font-weight-bold" id="rekapGrandNgNi">{{ $rekapSummary->sum('ng_ni') }}</td>
                                                <td class="text-center py-2 text-danger font-weight-bold" id="rekapGrandNgCu">{{ $rekapSummary->sum('ng_cu') }}</td>
                                            @endif
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>

            </div>
            <div class="modal-footer bg-white border-top py-3 px-4 d-flex justify-content-between align-items-center" style="border-radius: 0 0 12px 12px;">
                <button type="button" class="btn btn-primary btn-sm px-3 font-weight-bold shadow-sm" id="btnPrintRekapData">
                    <i class="fas fa-print fa-sm mr-1"></i> Cetak Rekap
                </button>
                <button type="button" class="btn btn-light btn-sm border px-4 font-weight-bold" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
    @php $bulkApproveRoute = route('standard-performance-tests.bulk_approve'); @endphp
    @include('partials.bulk_approve_script')
    <script>
        $(document).ready(function() {
            var rekapIsThickness = {{ $isThickRekap ? 'true' : 'false' }};
            var rekapSumCols = { total: '.rekap-total', ok: '.rekap-ok', ng: '.rekap-ng', ngCr: '.rekap-ng-cr', ngNi: '.rekap-ng-ni', ngCu: '.rekap-ng-cu' };

            $('#searchRekapInput').on('keyup input', function() {
                var value = $(this).val().toLowerCase().trim();
                var visibleCount = 0;
                var sums = { total: 0, ok: 0, ng: 0, ngCr: 0, ngNi: 0, ngCu: 0 };

                $('#tableRekapData tbody tr').each(function() {
                    var isNoData = $(this).find('td[colspan]').length > 0;
                    if (isNoData) return;

                    var text = $(this).text().toLowerCase();
                    var match = text.indexOf(value) > -1;
                    $(this).toggle(match);

                    if (match) {
                        visibleCount++;
                        $(this).find('td:first').text(visibleCount);
                        Object.keys(sums).forEach(function(k) {
                            sums[k] += parseInt($(this).find(rekapSumCols[k]).text().trim(), 10) || 0;
                        }, this);
                    }
                });

                $('#rekapPartCount').text(visibleCount);
                $('#rekapTestCount').text(sums.total);
                $('#rekapGrandTotal').text(sums.total);
                if (rekapIsThickness) {
                    $('#rekapSumOk, #rekapGrandOk').text(sums.ok);
                    $('#rekapSumNg, #rekapGrandNg').text(sums.ng);
                    $('#rekapSumNgCr, #rekapGrandNgCr').text(sums.ngCr);
                    $('#rekapSumNgNi, #rekapGrandNgNi').text(sums.ngNi);
                    $('#rekapSumNgCu, #rekapGrandNgCu').text(sums.ngCu);
                }
            });

            $('#btnPrintRekapData').on('click', function() {
                var title = "REKAP DATA PENGUJIAN PART " + "{{ strtoupper(ucwords(str_replace('_', ' ', $testType))) }} TEST";
                var periode = "@if(request('start_date') || request('end_date')){{ request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') : 'Awal' }} s/d {{ request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') : 'Akhir' }}@else Semua Periode Tanggal @endif";
                var totalPart = $('#rekapPartCount').text().trim() + ' Part';
                var totalPengujian = $('#rekapTestCount').text().trim() + ' Pengujian';
                var logoUrl = "{{ asset('master item/ipp.jpg') }}";

                var rowsHtml = '';
                var idx = 1;
                $('#tableRekapData tbody tr').each(function() {
                    if ($(this).is(':visible') && $(this).find('td[colspan]').length === 0) {
                        var partName = $(this).find('td:nth-child(2)').text().trim();
                        var partNo = $(this).find('td:nth-child(3)').text().trim();
                        var customer = $(this).find('td:nth-child(4)').text().trim();
                        var total = $(this).find('td:nth-child(6)').text().trim();
                        var thickCells = '';
                        if (rekapIsThickness) {
                            ['.rekap-ok', '.rekap-ng', '.rekap-ng-cr', '.rekap-ng-ni', '.rekap-ng-cu'].forEach(function(sel) {
                                thickCells += '<td style="text-align: center; padding: 5px;">' + $(this).find(sel).text().trim() + '</td>';
                            }, this);
                        }

                        rowsHtml += '<tr>' +
                            '<td style="text-align: center; padding: 5px;">' + (idx++) + '</td>' +
                            '<td style="text-align: left; padding: 5px; font-weight: bold;">' + partName + '</td>' +
                            '<td style="text-align: center; padding: 5px;">' + partNo + '</td>' +
                            '<td style="text-align: left; padding: 5px;">' + customer + '</td>' +
                            '<td style="text-align: center; padding: 5px; font-weight: bold;">' + total + '</td>' +
                            thickCells +
                        '</tr>';
                    }
                });

                var grandTotal = $('#rekapGrandTotal').text().trim();
                var thickHeadHtml = rekapIsThickness
                    ? '<th style="width: 42px;">OK</th><th style="width: 50px;">TOTAL NG</th><th style="width: 42px;">NG CR</th><th style="width: 42px;">NG NI</th><th style="width: 42px;">NG CU</th>'
                    : '';
                var thickFootHtml = rekapIsThickness
                    ? ['#rekapGrandOk', '#rekapGrandNg', '#rekapGrandNgCr', '#rekapGrandNgNi', '#rekapGrandNgCu'].map(function(id) {
                        return '<td style="text-align: center;">' + $(id).text().trim() + '</td>';
                    }).join('')
                    : '';
                var thickMeta = rekapIsThickness
                    ? '<div>OK: ' + $('#rekapSumOk').text() + ' | TOTAL NG: ' + $('#rekapSumNg').text() + ' | NG CR: ' + $('#rekapSumNgCr').text() + ' | NG NI: ' + $('#rekapSumNgNi').text() + ' | NG CU: ' + $('#rekapSumNgCu').text() + '</div>'
                    : '';
                var emptyColspan = rekapIsThickness ? 10 : 5;

                var printContent = '<!DOCTYPE html>' +
                '<html>' +
                '<head>' +
                    '<title>' + title + '</title>' +
                    '<style>' +
                        '@page { size: A4 portrait; margin: 10mm; }' +
                        'body { font-family: Arial, sans-serif; font-size: 9px; color: #333; margin: 0; padding: 10px; }' +
                        '.header-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }' +
                        '.header-table td { border: 1px solid #000; padding: 5px; vertical-align: middle; }' +
                        '.logo { width: 70px; text-align: center; }' +
                        '.title { text-align: center; font-size: 13px; font-weight: bold; }' +
                        '.meta-info { margin-bottom: 10px; font-size: 9px; display: flex; justify-content: space-between; font-weight: bold; border-bottom: 1px solid #000; padding-bottom: 4px; }' +
                        '.table { width: 100%; border-collapse: collapse; margin-top: 5px; }' +
                        '.table th { background-color: #f2f2f2; border: 1px solid #000; padding: 5px; text-align: center; font-weight: bold; font-size: 9px; }' +
                        '.table td { border: 1px solid #000; padding: 4px 5px; font-size: 9px; }' +
                        '.table tfoot td { border: 1px solid #000; padding: 5px; font-weight: bold; background-color: #f9f9f9; }' +
                        '@media print { body { padding: 0; } }' +
                    '</style>' +
                '</head>' +
                '<body>' +
                    '<table class="header-table">' +
                        '<tr>' +
                            '<td class="logo"><img src="' + logoUrl + '" style="max-width: 60px; max-height: 40px;"></td>' +
                            '<td class="title">' + title + '</td>' +
                            '<td style="width: 140px; font-size: 8px;">' +
                                '<div>Tgl. Cetak: ' + new Date().toLocaleDateString('id-ID') + '</div>' +
                                '<div>Jam: ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB</div>' +
                            '</td>' +
                        '</tr>' +
                    '</table>' +
                    '<div class="meta-info">' +
                        '<div>PERIODE: ' + periode + '</div>' +
                        '<div>TOTAL: ' + totalPart + ' | ' + totalPengujian + '</div>' +
                        thickMeta +
                    '</div>' +
                    '<table class="table">' +
                        '<thead>' +
                            '<tr>' +
                                '<th style="width: 30px;">NO.</th>' +
                                '<th>NAMA PART</th>' +
                                '<th style="width: 110px;">PART NO</th>' +
                                '<th>CUSTOMER</th>' +
                                '<th style="width: 70px;">TOTAL</th>' +
                                thickHeadHtml +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>' +
                            (rowsHtml || '<tr><td colspan="' + emptyColspan + '" style="text-align:center; padding:10px;">Tidak ada data</td></tr>') +
                        '</tbody>' +
                        '<tfoot>' +
                            '<tr>' +
                                '<td colspan="4" style="text-align: right;">Total Keseluruhan Pengujian:</td>' +
                                '<td style="text-align: center;">' + grandTotal + '</td>' +
                                thickFootHtml +
                            '</tr>' +
                        '</tfoot>' +
                    '</table>' +
                '</body>' +
                '</html>';

                var printWindow = window.open('', '_blank', 'width=900,height=650');
                printWindow.document.write(printContent);
                printWindow.document.close();
                printWindow.focus();
                setTimeout(function() {
                    printWindow.print();
                    printWindow.close();
                }, 400);
            });

            $(document).on('change', 'input[type="file"]', function() {
                var maxMB = 50;
                var maxBytes = maxMB * 1024 * 1024;
                if (this.files && this.files[0]) {
                    var file = this.files[0];
                    if (file.size > maxBytes) {
                        var fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Ukuran Berkas Terlalu Besar!',
                                text: 'Ukuran berkas ' + file.name + ' (' + fileSizeMB + ' MB) melebihi batas maksimal ' + maxMB + ' MB.',
                                confirmButtonColor: '#e74a3b'
                            });
                        } else {
                            alert('Ukuran berkas ' + file.name + ' (' + fileSizeMB + ' MB) melebihi batas maksimal ' + maxMB + ' MB.');
                        }
                        $(this).val('');
                    }
                }
            });
        });
    </script>
@endpush







