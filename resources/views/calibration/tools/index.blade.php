@extends('layouts.admin')

@section('title', 'Master Data Alat Ukur')

@section('content')
<style>
    .table-responsive {
        max-height: calc(100vh - 220px) !important;
        min-height: 320px !important;
        overflow: auto !important;
        border: none !important;
        box-shadow: inset 0 0 5px rgba(0,0,0,0.02);
    }

    @media (max-width: 992px) {
        .table-responsive {
            max-height: 60vh !important;
        }
    }
    #dataTable, table.dataTable {
        border-collapse: separate !important;
        border-spacing: 0 !important;
        border: none !important;
        width: 100% !important;
        table-layout: auto !important;
    }
    #dataTable td, #dataTable th {
        border-left: none !important;
        border-right: 1px solid #f1f5f9 !important;
    }
    #dataTable tbody td {
        border-bottom: 1px solid #f1f5f9 !important;
        border-top: none !important;
        vertical-align: middle !important;
        color: #334155 !important;
        font-size: 0.68rem !important;
        padding: 4px 6px !important;
    }

    /* Global TH sticky setup - Forced override for admin.blade.php blue headers */
    #dataTable > thead > tr > th,
    #dataTable thead th,
    .table#dataTable thead th {
        position: -webkit-sticky !important;
        position: sticky !important;
        background-color: #f8fafc !important;
        background-clip: padding-box !important;
        color: #475569 !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        font-size: 0.62rem !important;
        letter-spacing: 0.2px !important;
        padding: 6px 12px !important;
        border-left: none !important;
        border-right: 1px solid #e2e8f0 !important;
        border-bottom: 1px solid #e2e8f0 !important;
        border-top: 1px solid #e2e8f0 !important;
        vertical-align: middle !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
        box-shadow: inset 0 -1px 0 #e2e8f0 !important;
        top: 0 !important;
        z-index: 105 !important;
    }

    /* Forced overrides for DataTables elements */
    #dataTable.dataTable thead .sorting:before,
    #dataTable.dataTable thead .sorting:after,
    #dataTable.dataTable thead .sorting_asc:before,
    #dataTable.dataTable thead .sorting_asc:after,
    #dataTable.dataTable thead .sorting_desc:before,
    #dataTable.dataTable thead .sorting_desc:after {
        display: none !important;
    }
    #dataTable.dataTable thead th,
    #dataTable.dataTable thead .sorting,
    #dataTable.dataTable thead .sorting_asc,
    #dataTable.dataTable thead .sorting_desc {
        background-image: none !important;
        background-color: #f8fafc !important;
        color: #475569 !important;
    }
    #dataTable .btn {
        min-width: 0 !important;
        padding: 0.2rem 0.4rem !important;
        font-size: 0.6rem !important;
        margin: 1px !important;
    }
    #dataTable .badge {
        font-size: 0.6rem !important;
        padding: 0.2rem 0.4rem !important;
    }

    .custom-filter-wrapper .ips-wrapper { margin-bottom: 0 !important; }
    .custom-filter-wrapper .ips-input { padding: 4px 20px 4px 8px; font-size: 0.75rem; border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; height: calc(1.5em + 0.5rem + 2px); }
    .custom-filter-wrapper .ips-clear { right: 5px; font-size: 11px; }
    .custom-filter-wrapper { position: relative; top: -1px; }
    #filterForm input.form-control-sm, #filterForm select.form-control-sm { border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; }

    /* Force hide DataTables default elements (failsafe for caching) */
    .dataTables_length, 
    .dataTables_filter, 
    .year-filter-container {
        display: none !important;
    }

    /* Fixed Pagination at the bottom of card */
    .dataTables_wrapper > .row:last-child {
        position: sticky !important;
        bottom: 0 !important; 
        background-color: #ffffff !important;
        z-index: 106 !important;
        padding: 10px 0 !important;
        margin: 0 !important;
        border-top: 1px solid #e2e8f0 !important;
        border-bottom-left-radius: 0.35rem !important;
        border-bottom-right-radius: 0.35rem !important;
    }
    
    /* Ensure info and pagination look clean */
    .dataTables_info {
        font-size: 0.7rem !important;
        color: #475569 !important;
        font-weight: 600 !important;
        padding-top: 5px !important;
    }
    .dataTables_paginate .pagination {
        margin: 0 !important;
    }
    .page-link {
        padding: 0.3rem 0.6rem !important;
        font-size: 0.7rem !important;
    }
</style>

@php
    $plantCode = strtolower($plantCode ?: 'jakarta');
    $isJkt = in_array($plantCode, ['jakarta', 'jkt']);
    $docHeader = \App\Models\GeneralSetting::getDocHeader('master_alat_ukur', $plantCode, [
        'no_dokumen' => $plantCode === 'jakarta' ? 'QC-JKT-F-0215' : 'QC-KRW-F-0215',
        'tgl_terbit' => '28/11/2019',
        'revisi' => '- / -',
        'halaman' => '1 / 1'
    ]);
@endphp

<div class="card shadow mb-2">
    <div class="card-body p-0">
        <table style="width:100%; border-collapse:collapse; border:1px solid #dee2e6;">
            <tr>
                <td style="width:75px; border:1px solid #dee2e6; padding:5px; text-align:center; vertical-align:middle;">
                    <img src="{{ asset('master item/ipp.jpg') }}" alt="IPP Logo"
                         style="max-width:58px; max-height:44px; object-fit:contain;">
                </td>
                <td style="border:1px solid #dee2e6; padding:5px 8px; text-align:center; vertical-align:middle;">
                    <h1 class="mb-0 font-weight-bold text-uppercase text-gray-800"
                        style="font-size:0.85rem; letter-spacing:0.3px;">
                        MASTER DATA ALAT UKUR - {{ strtoupper($plantCode) }}
                    </h1>
                </td>
                <td style="width:1px; border:1px solid #dee2e6; padding:0 !important; vertical-align:top; white-space:nowrap;">
                    <table style="border-collapse:collapse; width:100%; height:100%; border:none; margin:0;">
                        <tr style="height:100%;">
                            <td style="border:none; padding:4px 6px 4px 4px; vertical-align:top; height:100%; white-space:nowrap;">
                                <!-- No. Dokumen Table -->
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
                            <td style="border:none; padding:4px 4px 4px 0; vertical-align:top; height:100%;">
                                <!-- Signature Table -->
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
                                        <tr>
                                            <td rowspan="3" style="border:1px solid #dee2e6; padding:2px; vertical-align:middle; text-align:center; width:28px;">
                                                <div style="writing-mode: vertical-rl; transform: rotate(180deg); -webkit-transform: rotate(180deg); white-space:nowrap; font-size:0.58rem; font-weight:400; margin:0 auto; color:#6c757d;">
                                                    06-Jan-26
                                                </div>
                                            </td>
                                            <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                <img src="{{ asset($isJkt ? 'signatures/suli.png' : 'signatures/mida.png') }}" alt="{{ $isJkt ? 'Masuli' : 'Mida H' }}" style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                            </td>
                                            <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                <img src="{{ asset('signatures/iwan.png') }}" alt="Iwan S" style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                            </td>
                                            <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                <img src="{{ asset('signatures/desti.png') }}" alt="Desti K" style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">{{ $isJkt ? 'Masuli' : 'Mida H' }}</td>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">Iwan S</td>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">Desti K</td>
                                        </tr>
                                        <tr>
                                            <td style="border:1px solid #dee2e6; padding:2px 6px; font-size:0.63rem; color:#495057; white-space:nowrap;">{{ $isJkt ? 'Spv. QC' : 'Spv. QS' }}</td>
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
</div>

<div class="card shadow mb-4">
    <div class="card-body">
        <!-- Filter Bar Minimalis (Style In-Process) -->
        <form action="{{ route('calibration.tools.index') }}" method="GET"
            class="d-flex flex-wrap align-items-end bg-white p-2 rounded mb-3 border"
            style="gap: 8px; overflow-x: auto; border-color: #e2e8f0 !important;" id="filterForm">

            <input type="hidden" name="plant" value="{{ $plantCode }}">

            <!-- Cari Cepat -->
            <div class="d-flex flex-column align-items-start">
                <label class="mb-1 small font-weight-bold text-gray-700">Cari</label>
                <input type="text" name="search" class="form-control form-control-sm border-0 shadow-sm" 
                    placeholder="Ketik untuk mencari..." value="{{ request('search') }}" style="width: 250px; font-size: 0.75rem;">
            </div>

            <!-- Tahun -->
            <div class="d-flex flex-column align-items-start">
                <label class="mb-1 small font-weight-bold text-gray-700">Tahun</label>
                <div style="width: 100px;">
                    <select name="year" class="form-control form-control-sm border-0 shadow-sm" onchange="this.form.submit()">
                        <option value="all" {{ $year == 'all' ? 'selected' : '' }}>Semua</option>
                        @foreach($availableYears as $y)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Status -->
            <div class="d-flex flex-column align-items-start">
                <label class="mb-1 small font-weight-bold text-gray-700">Status</label>
                <div style="width: 140px;">
                    <select name="status_kalibrasi" class="form-control form-control-sm border-0 shadow-sm">
                        <option value="">Semua Status</option>
                        <option value="calibrated" {{ request('status_kalibrasi') == 'calibrated' ? 'selected' : '' }}>Terkalibrasi (OK)</option>
                        <option value="overdue" {{ request('status_kalibrasi') == 'overdue' ? 'selected' : '' }}>Overdue (Telat)</option>
                        <option value="broken" {{ request('status_kalibrasi') == 'broken' ? 'selected' : '' }}>Rusak (Broken)</option>
                    </select>
                </div>
            </div>

            <!-- Tombol Filter & Reset -->
            <div class="d-flex align-items-center" style="gap: 4px;">
                <button type="submit" class="btn btn-primary btn-sm shadow-sm rounded-pill px-3 py-1 d-flex align-items-center" style="font-size: 0.72rem; height: 31px;" title="Cari Data">
                    <i class="fas fa-search fa-sm mr-1"></i> Filter
                </button>
                <a href="{{ route('calibration.tools.index', ['plant' => $plantCode]) }}"
                    class="btn btn-secondary btn-sm shadow-sm rounded-pill px-3 py-1 no-loader d-flex align-items-center" style="font-size: 0.72rem; height: 31px;" title="Reset Filter">
                    <i class="fas fa-undo fa-sm mr-1"></i> Reset
                </a>
            </div>

            <!-- Tombol Aksi Kanan -->
            <div class="ml-auto d-flex align-items-center" style="gap: 5px;">
                <button type="submit" formaction="{{ route('calibration.tools.print') }}" formtarget="_blank" class="btn btn-secondary btn-sm shadow-sm rounded-pill px-3 py-1 d-flex align-items-center" title="Print" style="background-color: #17a589; border-color: #17a589; color: white; font-size: 0.72rem; height: 31px;">
                    <i class="fas fa-print fa-sm mr-1"></i> Cetak
                </button>
                <a href="{{ route('calibration.tools.problem-logs', ['plant' => $plantCode]) }}"
                    class="btn btn-warning btn-sm shadow-sm rounded-pill px-3 py-1 d-flex align-items-center" title="Problem Log" style="font-size: 0.72rem; height: 31px;">
                    <i class="fas fa-exclamation-triangle fa-sm mr-1"></i> Problem Log
                </a>
                <button type="button" class="btn btn-primary btn-sm shadow-sm rounded-pill px-3 py-1 d-flex align-items-center" data-toggle="modal" data-target="#modalTambahAlat" title="Tambah Alat" style="font-size: 0.72rem; height: 31px;">
                    <i class="fas fa-plus fa-sm mr-1"></i> Tambah Alat
                </button>
                @if(auth()->check() && auth()->user()->role === 'admin')
                <button type="button" 
                    class="btn btn-sm shadow-sm rounded-pill px-3 py-1 no-loader d-flex align-items-center" 
                    style="background-color: #7c3aed; color: white; font-size: 0.72rem; height: 31px;"
                    data-toggle="modal" data-target="#modalHiddenTools" 
                    title="Kelola Item Tersembunyi">
                    <i class="fas fa-eye-slash fa-sm mr-1"></i> Kelola Item
                </button>
                @endif
            </div>
        </form>

        <!-- Loading Skeleton -->
        @include('partials.table_skeleton', ['loaderId' => 'tableLoader', 'rows' => 6])

        <!-- Table Container -->
        <div id="tableContainer" style="display: none;">
            <table class="table table-hover text-center align-middle" id="dataTable" width="100%" cellspacing="0">
                <thead class="bg-light">
                    <tr>
                        <th>NO.</th>
                        <th>BAGIAN</th>
                        <th>NAMA ALAT</th>
                        <th>MERK</th>
                        <th>NO. SERI</th>
                        <th>RENTANG UKUR</th>
                        <th>RESOLUSI</th>
                        <th>TGL. BELI</th>
                        <th>FREKUENSI KALIBRASI</th>
                        <th>RIWAYAT KALIBRASI</th>
                        <th>JENIS KALIBRASI</th>
                        <th>PR NUMBER</th>
                        <th>STATUS</th>
                        <th class="no-export">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tools as $index => $tool)
                        @php
                            $isHiddenTool = in_array($tool->id, $hiddenToolIds ?? []);
                            $isOverdueHiddenTool = (($hideOverdueTools ?? '0') == '1' && $tool->status_kalibrasi === 'overdue');
                            $isRowHidden = $isHiddenTool || $isOverdueHiddenTool;
                        @endphp
                        <tr class="{{ $isRowHidden ? 'bg-light-hidden' : '' }}" style="{{ $isRowHidden ? 'opacity: 0.65; background-color: #fff7ed !important;' : '' }}">
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $tool->bagian }}</td>
                            <td class="text-left font-weight-bold">
                                {{ $tool->name_alat }}
                                @if($isHiddenTool)
                                    <span class="badge badge-warning text-dark ml-1" style="font-size: 0.52rem; padding: 1px 4px;" title="Alat ini disembunyikan dari pengguna non-admin">
                                        <i class="fas fa-eye-slash fa-xs mr-1"></i>HIDDEN ITEM
                                    </span>
                                @elseif($isOverdueHiddenTool)
                                    <span class="badge badge-danger ml-1" style="font-size: 0.52rem; padding: 1px 4px;" title="Alat berstatus Overdue ini disembunyikan dari pengguna non-admin">
                                        <i class="fas fa-eye-slash fa-xs mr-1"></i>OVERDUE HIDDEN
                                    </span>
                                @endif
                            </td>
                            <td>{{ $tool->merk ?? '-' }}</td>
                            <td>{{ $tool->serial_number }}</td>
                            <td>{{ $tool->range }}</td>
                            <td>{{ $tool->resolusi }}</td>
                            <td>{{ $tool->tanggal_beli ? $tool->tanggal_beli->format('d/m/Y') : '-' }}</td>
                            <td>{{ $tool->frekuensi_kalibrasi }}</td>
                            <td>{{ $tool->riwayat_kalibrasi }}</td>
                            <td>{{ Str::title($tool->jenis_kalibrasi) }}</td>
                            <td>
                                @if(strtoupper($tool->jenis_kalibrasi) === 'EKSTERNAL')
                                    @php
                                        // Cari PR yang sesuai dengan jadwal berikutnya (next_calibration_date)
                                        $nextDate = $tool->next_calibration_date;
                                        $targetSch = $tool->schedules->first(function($s) use ($nextDate) {
                                            return $nextDate && $s->schedule_date && $s->schedule_date->format('Y-m-d') === $nextDate->format('Y-m-d');
                                        });
                                        
                                        // Jika tidak ketemu yang pas tanggalnya, ambil PR pertama yang tersedia di tahun ini (fallback)
                                        $existingPr = $targetSch ? $targetSch->pr_number : null;
                                        if (!$existingPr) {
                                            foreach ($tool->schedules as $sch) {
                                                if ($sch->pr_number && $sch->schedule_date && $sch->schedule_date->format('Y') == date('Y')) { 
                                                    $existingPr = $sch->pr_number; 
                                                    break; 
                                                }
                                            }
                                        }
                                    @endphp
                                    <input type="text" class="form-control form-control-sm pr-input text-center no-autoupper"
                                        data-tool-id="{{ $tool->id }}" placeholder="PR..." value="{{ $existingPr }}"
                                        style="width: 70px; font-size: 0.65rem; padding: 2px;">
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                 @php
                                    $status = $tool->status_kalibrasi;
                                    $icon = '';
                                    if ($status === 'calibrated') $icon = '<i class="fas fa-check-circle text-success" style="font-size: 1rem;" title="Sudah Verifikasi"></i>';
                                    elseif ($status === 'pr_out') $icon = '<i class="fas fa-hourglass-half text-primary" style="font-size: 1rem;" title="PR Out - Menunggu Verifikasi"></i>';
                                    elseif ($status === 'waiting_internal') $icon = '<i class="fas fa-calendar-check text-info" style="font-size: 1rem;" title="Alat Internal - Menunggu Verifikasi"></i>';
                                    elseif ($status === 'no_pr') $icon = '<i class="fas fa-calendar-times text-secondary" style="font-size: 1rem;" title="Alat Eksternal - Belum Ada PR"></i>';
                                    elseif ($status === 'overdue') $icon = '<i class="fas fa-exclamation-circle text-danger" style="font-size: 1rem;" title="Melewati Jadwal Planning"></i>';
                                    elseif ($status === 'due_soon') $icon = '<i class="fas fa-calendar-alt text-warning" style="font-size: 1rem;" title="Mendekati Jadwal Verifikasi"></i>';
                                    elseif ($status === 'problem') $icon = '<i class="fas fa-wrench text-warning" style="font-size: 1rem;" title="Bermasalah"></i>';
                                    elseif ($status === 'broken') $icon = '<i class="fas fa-times-circle text-secondary" style="font-size: 1rem;" title="Rusak"></i>';
                                    else $icon = '<i class="fas fa-question-circle text-muted" style="font-size: 1rem;" title="Unknown"></i>';
                                    
                                    $lastVerif = $tool->latestVerification;
                                @endphp
                                <div class="d-flex flex-column align-items-center">
                                    {!! $icon !!}
                                    @if(in_array($status, ['overdue', 'no_pr', 'waiting_internal', 'pr_out', 'due_soon']) && $tool->next_calibration_date)
                                        <span class="small font-weight-bold {{ $status === 'overdue' ? 'text-danger' : 'text-gray-600' }} mt-1" style="font-size: 0.65rem;" title="Target Kalibrasi">
                                            {{ $tool->next_calibration_date->format('d/m/y') }}
                                        </span>
                                    @elseif($lastVerif && $lastVerif->tanggal_verifikasi)
                                        <span class="small font-weight-bold text-gray-600 mt-1" style="font-size: 0.65rem;" title="Terakhir Verifikasi">
                                            {{ \Carbon\Carbon::parse($lastVerif->tanggal_verifikasi)->format('d/m/y') }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="no-export align-middle text-center">
                                <div class="dropdown">
                                    <button class="btn btn-light btn-sm shadow-sm border" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="width: 32px; height: 32px; border-radius: 8px;">
                                        <i class="fas fa-ellipsis-v text-secondary"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right shadow-lg border-0" style="border-radius: 8px; min-width: 180px;">
                                        @if($tool->certification_path)
                                        <button type="button" class="dropdown-item view-pdf" 
                                            data-toggle="modal" 
                                            data-target="#pdfModal" 
                                            data-url="{{ route('calibration.tools.serve-pdf', $tool->id) }}"
                                            data-title="Sertifikat - {{ $tool->name_alat }}">
                                            <i class="fas fa-file-pdf text-primary fa-fw mr-2"></i> Lihat Sertifikat
                                        </button>
                                        @endif

                                        <button type="button" class="dropdown-item btn-verifikasi" 
                                            data-tool-id="{{ $tool->id }}" 
                                            data-toggle="modal" 
                                            data-target="#modalVerifikasiBaru">
                                            <i class="fas fa-check-circle text-success fa-fw mr-2"></i> Verifikasi
                                        </button>

                                        <button type="button" class="dropdown-item btn-edit-tool" data-id="{{ $tool->id }}">
                                            <i class="fas fa-edit text-info fa-fw mr-2"></i> Edit
                                        </button>

                                        <button type="button" class="dropdown-item btn-report-problem" 
                                            data-id="{{ $tool->id }}" 
                                            data-name="{{ $tool->name_alat }}">
                                            <i class="fas fa-exclamation-triangle text-warning fa-fw mr-2"></i> Lapor Masalah
                                        </button>

                                        @if(in_array(auth()->user()->role, ['admin', 'manager', 'asst_manager', 'supervisor']))
                                        <div class="dropdown-divider"></div>
                                        <form action="{{ route('calibration.tools.destroy', [$tool->id, 'plant' => $plantCode]) }}" method="POST" class="d-inline delete-form w-100">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="plant" value="{{ $plantCode }}">
                                            <input type="hidden" name="year" value="{{ $year }}">
                                            <button type="button" class="dropdown-item text-danger btn-delete w-100 text-left">
                                                <i class="fas fa-trash fa-fw mr-2"></i> Hapus
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div> <!-- End Table Container -->
    </div>
</div>

<!-- Card Legenda Status Terpisah -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-0 overflow-hidden">
        <div class="row no-gutters">
            <!-- Kolom 1 -->
            <div class="col-md-3 p-3 border-right">
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-check-circle text-success mr-2" style="font-size: 1.1rem;"></i>
                    <span class="small font-weight-bold text-muted">Sudah Verifikasi</span>
                </div>
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-calendar-alt text-warning mr-2" style="font-size: 1.1rem;"></i>
                    <span class="small font-weight-bold" style="color: #f1c40f;">Mendekati Jadwal Verifikasi</span>
                </div>
                <div class="d-flex align-items-center">
                    <i class="fas fa-hourglass-half text-primary mr-2" style="font-size: 1.1rem;"></i>
                    <span class="small font-weight-bold" style="color: #3498db;">PR Out - Menunggu Verifikasi</span>
                </div>
            </div>
            <!-- Kolom 2 -->
            <div class="col-md-3 p-3 border-right">
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-calendar-check text-info mr-2" style="font-size: 1.1rem;"></i>
                    <span class="small font-weight-bold" style="color: #17a2b8;">Alat Internal - Menunggu Verifikasi</span>
                </div>
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-calendar-times text-secondary mr-2" style="font-size: 1.1rem;"></i>
                    <span class="small font-weight-bold text-secondary">Alat Eksternal - Belum Ada PR</span>
                </div>
                <div class="d-flex align-items-center">
                    <i class="fas fa-wrench text-secondary mr-2" style="font-size: 1.1rem;"></i>
                    <span class="small font-weight-bold text-secondary">Alat Cadangan</span>
                </div>
            </div>
            <!-- Kolom 3 -->
            <div class="col-md-3 p-3 border-right">
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-exclamation-circle text-danger mr-2" style="font-size: 1.1rem;"></i>
                    <span class="small font-weight-bold" style="color: #e74c3c;">Melewati Jadwal Planning</span>
                </div>
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-wrench text-warning mr-2" style="font-size: 1.1rem;"></i>
                    <span class="small font-weight-bold" style="color: #f39c12;">Alat Bermasalah / Judgment</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="badge badge-danger mr-2" style="font-size: 0.6rem;">BROKEN</span>
                    <span class="small font-weight-bold" style="color: #e74c3c;">Alat Rusak / Tidak Digunakan</span>
                </div>
            </div>
            <!-- Catatan -->
            <div class="col-md-3 p-3 bg-light">
                <span class="small font-weight-bold d-block mb-1">Catatan:</span>
                <ul class="pl-3 mb-0" style="font-size: 0.65rem; color: #6c757d;">
                    <li>Icon status berubah otomatis berdasarkan verifikasi & planning.</li>
                    <li>Klik pada icon untuk melihat detail per bulan.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- Modals and Scripts kept at the bottom --}}
@include('calibration.tools.modals')
@include('calibration.tools.modal_verif')

@if(auth()->check() && auth()->user()->role === 'admin')
    <!-- Modal Kelola Item Tersembunyi Master Alat Ukur (Admin Only) -->
    <div class="modal fade" id="modalHiddenTools" tabindex="-1" role="dialog" aria-labelledby="modalHiddenToolsLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                <style>
                    #tableHiddenTools .custom-control-input:checked ~ .custom-control-label::before {
                        background-color: #7c3aed !important;
                        border-color: #7c3aed !important;
                    }
                    #tableHiddenTools tbody tr:hover {
                        background-color: #f5f3ff !important;
                    }
                </style>
                <form action="{{ route('calibration.tools.hidden_tools') }}" method="POST" id="formHiddenTools" class="no-loader">
                    @csrf
                    <input type="hidden" name="plant" value="{{ $plantCode }}">
                    
                    <!-- Header -->
                    <div class="modal-header bg-white py-3 px-4" style="border-bottom: 2px solid #e2e8f0; border-radius: 12px 12px 0 0;">
                        <h5 class="modal-title font-weight-bold" id="modalHiddenToolsLabel" style="font-size: 1.05rem; color: #7c3aed;">
                            <i class="fas fa-eye-slash mr-2" style="color: #7c3aed;"></i>Kelola Item Tersembunyi Alat Ukur
                        </h5>
                        <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    
                    <!-- Body -->
                    <div class="modal-body bg-light px-4 py-4" style="max-height: 70vh; overflow-y: auto;">
                        <!-- Banner Petunjuk -->
                        <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #e2e8f0 !important;">
                            <div class="card-body p-3 bg-white">
                                <div class="d-flex align-items-center text-gray-700 small">
                                    <i class="fas fa-shield-alt fa-lg mr-3" style="color: #7c3aed;"></i>
                                    <div>
                                        <strong class="text-dark">Keamanan Data:</strong> Fitur ini <u>hanya menyembunyikan (filter tampilan)</u> dari pengguna non-admin dan <strong>SAMA SEKALI TIDAK MENGHAPUS DATA</strong> dari database. Tool dapat dimunculkan kembali kapan saja untuk semua pengguna dengan melepas centang.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Option Sembunyikan Baris Overdue -->
                        <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px; border: 1px solid #fee2e2 !important; background-color: #fff5f5;">
                            <div class="card-body p-3">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="hide_overdue_tools" value="1" class="custom-control-input" id="switchHideOverdueTools" {{ ($hideOverdueTools ?? '0') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold text-danger" for="switchHideOverdueTools" style="font-size: 0.86rem; cursor: pointer;">
                                        <i class="fas fa-exclamation-circle mr-1"></i>Sembunyikan Khusus Alat Ukur yang Berstatus Overdue (Telat Kalibrasi)
                                    </label>
                                </div>
                                <small class="form-text text-muted mt-1" style="font-size: 0.76rem; line-height: 1.3;">
                                    Jika diaktifkan, <strong>semua alat ukur yang berstatus Overdue (Telat Kalibrasi)</strong> akan disembunyikan dari pengguna non-admin pada halaman Master Alat Ukur & Jadwal Kalibrasi.
                                </small>
                            </div>
                        </div>

                        <!-- Card Tabel & Pencarian -->
                        <div class="card border-0 shadow-sm mb-1" style="border-radius: 10px; border: 1px solid #e2e8f0 !important; overflow: hidden;">
                            <div class="card-header bg-white py-3 px-3 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="border-bottom: 1px solid #e2e8f0 !important; gap: 10px;">
                                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                    <div class="input-group input-group-sm" style="width: 210px;">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-light border-right-0" style="border-color: #cbd5e1;"><i class="fas fa-search text-muted"></i></span>
                                        </div>
                                        <input type="text" id="searchHiddenModalTool" class="form-control border-left-0" style="border-color: #cbd5e1; font-size: 0.8rem;" placeholder="Cari Nama Alat / Seri / Bagian...">
                                    </div>
                                    <div style="width: 165px;">
                                        <select id="filterStatusModalTool" class="form-control form-control-sm" style="border-color: #cbd5e1; font-size: 0.78rem;">
                                            <option value="">Semua Status</option>
                                            <option value="overdue">Overdue Only</option>
                                            <option value="calibrated">Terkalibrasi (OK)</option>
                                            <option value="broken">Broken (Rusak)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    <button type="button" class="btn btn-sm rounded-pill px-3 shadow-xs" id="btnSelectOverdueHidden" style="font-size: 0.75rem; color: #dc2626; border: 1px solid #fca5a5; background-color: #fef2f2;" title="Centang otomatis semua alat ukur yang berstatus Overdue">
                                        <i class="fas fa-exclamation-circle mr-1"></i>Centang Tool Overdue
                                    </button>
                                    <button type="button" class="btn btn-sm rounded-pill px-3 shadow-xs" id="btnSelectAllHiddenTool" style="font-size: 0.75rem; color: #7c3aed; border: 1px solid #7c3aed; background-color: #f5f3ff;">
                                        <i class="fas fa-check-square mr-1"></i>Centang Semua
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-xs" id="btnUnselectAllHiddenTool" style="font-size: 0.75rem;">
                                        <i class="fas fa-square mr-1"></i>Hapus Centang
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-0 bg-white">
                                <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                                    <table class="table table-hover table-striped mb-0" id="tableHiddenTools">
                                        <thead class="bg-light sticky-top" style="z-index: 10; border-bottom: 2px solid #e2e8f0;">
                                            <tr>
                                                <th style="width: 65px; background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="text-center py-2 font-weight-bold text-uppercase">Hide</th>
                                                <th style="width: 130px; background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="py-2 font-weight-bold text-uppercase">Status</th>
                                                <th style="width: 120px; background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="py-2 font-weight-bold text-uppercase">Bagian</th>
                                                <th style="background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="py-2 font-weight-bold text-uppercase">Nama Alat</th>
                                                <th style="background-color: #f8fafc; color: #475569; font-size: 0.72rem; letter-spacing: 0.5px;" class="py-2 font-weight-bold text-uppercase">Merk / No. Seri</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyHiddenTools">
                                            <tr>
                                                <td colspan="5" class="py-2 px-3"><div class="sk-box" style="height: 18px; width: 92%;"></div></td>
                                            </tr>
                                            <tr>
                                                <td colspan="5" class="py-2 px-3"><div class="sk-box" style="height: 18px; width: 84%;"></div></td>
                                            </tr>
                                            <tr>
                                                <td colspan="5" class="py-2 px-3"><div class="sk-box" style="height: 18px; width: 78%;"></div></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="modal-footer bg-white py-3 px-4" style="border-top: 2px solid #e2e8f0; border-radius: 0 0 12px 12px;">
                        <div class="mr-auto d-flex align-items-center">
                            <span class="badge border px-3 py-2 shadow-xs" style="background-color: #fef2f2; border-color: #fecaca !important; color: #dc2626; font-size: 0.78rem;" id="countSelectedHiddenTool">
                                <i class="fas fa-eye-slash mr-1" style="color: #dc2626;"></i> Total Tool Tersembunyi: <strong style="color: #dc2626;">{{ count($hiddenToolIds ?? []) }}</strong>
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

{{-- Inline Auto-Calc Script --}}
<script id="calibration-tools-data" type="application/json"
    data-plant-code="{{ $plantCode }}"
    data-year="{{ $year ?? date('Y') }}"
    data-csrf="{{ csrf_token() }}"
    data-route-index="{{ route('calibration.tools.index') }}"
    data-route-update-pr="{{ route('calibration.tools.update-pr') }}"
    data-route-edit="{{ route('calibration.tools.edit', ':id') }}"
    data-route-update="{{ route('calibration.tools.update', ':id') }}">
    @json($availableYears)
</script>
<script>
    (function() {
        const dataEl = document.getElementById('calibration-tools-data');
        if (!dataEl) return;

        window.__CALIBRATION_TOOLS__ = {
            plantCode: dataEl.getAttribute('data-plant-code'),
            year: dataEl.getAttribute('data-year'),
            availableYears: JSON.parse(dataEl.textContent),
            csrf: dataEl.getAttribute('data-csrf'),
            routes: {
                index: dataEl.getAttribute('data-route-index'),
                updatePr: dataEl.getAttribute('data-route-update-pr'),
                edit: dataEl.getAttribute('data-route-edit'),
                update: dataEl.getAttribute('data-route-update')
            }
        };
    })();
</script>

@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/item-search.js') }}?v=1.4"></script>
    <script src="{{ asset('js/calibration/calibration-tools.js') }}?v={{ time() }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function sortHiddenToolTableRows() {
                var tbody = $('#tableHiddenTools tbody');
                var rows = tbody.find('tr.hidden-tool-row').get();
                rows.sort(function(a, b) {
                    var aChecked = $(a).find('.chk-hidden-tool').is(':checked') ? 1 : 0;
                    var bChecked = $(b).find('.chk-hidden-tool').is(':checked') ? 1 : 0;
                    if (aChecked !== bChecked) {
                        return bChecked - aChecked;
                    }
                    var aName = $(a).find('td:nth-child(4)').text().trim().toLowerCase();
                    var bName = $(b).find('td:nth-child(4)').text().trim().toLowerCase();
                    return aName.localeCompare(bName);
                });
                $.each(rows, function(index, row) {
                    tbody.append(row);
                });
            }

            function filterHiddenModalToolTable() {
                var query = $('#searchHiddenModalTool').val().toLowerCase().trim();
                var statusFilter = $('#filterStatusModalTool').val();

                $('#tableHiddenTools tbody tr.hidden-tool-row').each(function() {
                    var searchData = $(this).data('search') || '';
                    var status = $(this).attr('data-status');

                    var matchSearch = searchData.indexOf(query) !== -1;
                    var matchStatus = true;
                    if (statusFilter) {
                        matchStatus = (status === statusFilter);
                    }

                    if (matchSearch && matchStatus) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            }

            $('#searchHiddenModalTool').on('input', filterHiddenModalToolTable);
            $('#filterStatusModalTool').on('change', filterHiddenModalToolTable);

            function updateHiddenToolCount() {
                var cnt = $('.chk-hidden-tool:checked').length;
                $('#countSelectedHiddenTool strong').text(cnt);
            }

            var hiddenToolsLoaded = false;
            $('#modalHiddenTools').on('show.bs.modal', function () {
                if (!hiddenToolsLoaded) {
                    $('#tbodyHiddenTools').html(window.renderTableRowsSkeleton ? window.renderTableRowsSkeleton(5, 4) : '');
                    fetch("{{ route('calibration.tools.hidden_tools_data', ['plant' => $plantCode]) }}")
                        .then(function(res) { return res.json(); })
                        .then(function(data) {
                            if (data.success) {
                                $('#tbodyHiddenTools').html(data.html);
                                if (data.hide_overdue_tools == '1') {
                                    $('#switchHideOverdueTools').prop('checked', true);
                                }
                                hiddenToolsLoaded = true;
                                updateHiddenToolCount();
                                sortHiddenToolTableRows();
                            }
                        })
                        .catch(function(err) {
                            console.error('Error loading hidden tools data:', err);
                            $('#tbodyHiddenTools').html('<tr><td colspan="5" class="text-center text-danger py-4"><i class="fas fa-exclamation-triangle mr-1"></i> Gagal memuat data alat ukur. Silakan coba lagi.</td></tr>');
                        });
                }
            });

            $(document).on('change', '.chk-hidden-tool', function() {
                updateHiddenToolCount();
                sortHiddenToolTableRows();
            });

            $('#btnSelectAllHiddenTool').on('click', function() {
                $('#tableHiddenTools tbody tr.hidden-tool-row:visible .chk-hidden-tool').prop('checked', true);
                updateHiddenToolCount();
                sortHiddenToolTableRows();
            });

            $('#btnUnselectAllHiddenTool').on('click', function() {
                $('#tableHiddenTools tbody tr.hidden-tool-row:visible .chk-hidden-tool').prop('checked', false);
                updateHiddenToolCount();
                sortHiddenToolTableRows();
            });

            $('#btnSelectOverdueHidden').on('click', function() {
                $('#switchHideOverdueTools').prop('checked', true);
                var countChecked = 0;
                $('#tableHiddenTools tbody tr.hidden-tool-row[data-is-overdue="1"]').each(function() {
                    var chk = $(this).find('.chk-hidden-tool');
                    if (!chk.is(':checked')) {
                        chk.prop('checked', true);
                        countChecked++;
                    }
                });
                updateHiddenToolCount();
                sortHiddenToolTableRows();

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'info',
                        title: countChecked > 0 ? (countChecked + ' alat ukur Overdue dicentang & opsi sembunyikan alat Overdue diaktifkan') : 'Semua alat ukur Overdue sudah dicentang & opsi sembunyikan alat Overdue diaktifkan',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                }
            });

            $('#modalHiddenTools').on('shown.bs.modal', function() {
                sortHiddenToolTableRows();
            });
        });
    </script>

    <script>
    // PDF Modal Handler
    $('#pdfModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var url = button.data('url');
        var title = button.data('title');
        var modal = $(this);
        modal.find('#pdfModalLabel').text(title);
        modal.find('#pdfFrame').attr('src', url);
        var downloadUrl = url + (url.indexOf('?') !== -1 ? '&' : '?') + 'download=1';
        modal.find('#downloadPdf').attr('href', downloadUrl);
    });
    $('#pdfModal').on('hidden.bs.modal', function () {
        $(this).find('#pdfFrame').attr('src', '');
    });

    // Inline failsafe for Edit Tool to bypass caching/loading issues
    window.openEditToolModal = function (id, btnElement) {
        console.log('--- Edit Modal Failsafe Triggered ---');
        
        if (typeof $ !== 'undefined') {
            $('#global-loader').fadeOut(200);
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open').css('overflow', 'auto');
        }

        if (!window.__CALIBRATION_TOOLS__ || !window.__CALIBRATION_TOOLS__.routes) {
            alert('Konfigurasi sistem belum siap. Mohon refresh halaman.');
            return;
        }

        var btn = btnElement ? $(btnElement) : $(`.btn-edit-tool[data-id="${id}"]`);
        var originalContent = btn.html();
        if (btn.length) btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        var editUrl = window.__CALIBRATION_TOOLS__.routes.edit.replace(':id', id);

        $.ajax({
            url: editUrl,
            type: 'GET',
            data: { plant: window.__CALIBRATION_TOOLS__.plantCode },
            success: function (response) {
                if (!response || !response.tool) {
                    alert('Gagal mengambil data.');
                    if (btn.length) btn.prop('disabled', false).html(originalContent);
                    return;
                }

                const tool = response.tool;
                $('#edit_bagian').val(tool.bagian);
                $('#edit_name_alat').val(tool.name_alat);
                $('#edit_merk').val(tool.merk);
                $('#edit_serial_number').val(tool.serial_number);
                $('#edit_range').val(tool.range);
                $('#edit_resolusi').val(tool.resolusi);
                $('#edit_tanggal_beli').val(tool.tanggal_beli_formatted || '');
                $('#edit_frekuensi_kalibrasi').val(tool.frekuensi_kalibrasi);
                $('#edit_riwayat_kalibrasi').val(tool.riwayat_kalibrasi || '');
                $('#edit_jenis_kalibrasi').val(tool.jenis_kalibrasi);
                $('#edit_tool_delete_certification').val('0');
                if ($('#edit_tool_cert_file').length) $('#edit_tool_cert_file').val('');
                if ($('#edit_tool_selected_pdf_preview').length) $('#edit_tool_selected_pdf_preview').html('');

                function renderEditToolPdfBadge(certUrl) {
                    if (certUrl) {
                        var filename = certUrl.split('/').pop() || 'Sertifikat.pdf';
                        $('#edit_existing_cert').data('certUrl', certUrl).html(`
                            <label class="small font-weight-bold mb-1 d-block text-muted">File tersimpan:</label>
                            <div class="d-flex align-items-center p-2 border rounded bg-light x-small shadow-xs" style="overflow:hidden; gap:8px;">
                                <i class="fas fa-file-pdf text-danger flex-shrink-0" style="font-size: 1.1rem;"></i>
                                <span class="text-truncate mr-2 flex-grow-1 small font-weight-bold text-dark" style="min-width:0;" title="${filename}">${filename}</span>
                                <a href="${certUrl}" target="_blank" class="badge badge-info border-0 px-2 py-1 flex-shrink-0" style="cursor: pointer; text-decoration:none;" title="Lihat PDF">
                                    <i class="fas fa-eye mr-1"></i>View
                                </a>
                                <button type="button" class="badge badge-danger border-0 px-2 py-1 flex-shrink-0" id="btn_delete_edit_tool_pdf" style="cursor: pointer;" title="Hapus PDF">
                                    <i class="fas fa-trash-alt mr-1"></i>Hapus
                                </button>
                            </div>
                        `);
                    } else {
                        $('#edit_existing_cert').data('certUrl', '').html('');
                    }
                }

                var certUrl = tool.certification_path ? `/storage/${tool.certification_path}` : null;
                renderEditToolPdfBadge(certUrl);

                let schHtml = '';
                if (tool.schedules && tool.schedules.length > 0) {
                    tool.schedules.forEach(sch => {
                        schHtml += `<tr>
                            <td><input type="hidden" name="schedule_ids[]" value="${sch.id}"><input type="date" name="schedule_planning[]" class="form-control form-control-sm" value="${sch.schedule_date_formatted}"></td>
                            <td><input type="text" name="schedule_pr_numbers[]" class="form-control form-control-sm no-autoupper" value="${sch.pr_number || ''}" placeholder="PR..."></td>
                            <td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger remove-schedule-row"><i class="fas fa-trash"></i></button></td>
                        </tr>`;
                    });
                }
                $('#edit-schedule-table tbody').html(schHtml);
                $('#formEditAlat').attr('action', window.__CALIBRATION_TOOLS__.routes.update.replace(':id', id));
                $('#modalEditAlat').modal('show');
                if (btn.length) btn.prop('disabled', false).html(originalContent);
            },
            error: function () {
                alert('Gagal mengambil data alat.');
                if (btn.length) btn.prop('disabled', false).html(originalContent);
            }
        });
    };

    $(document).on('click', '#btn_delete_edit_tool_pdf', function () {
        $('#edit_tool_delete_certification').val('1');
        $('#edit_existing_cert').html(`
            <div class="alert alert-warning py-1 px-2 mb-0 d-flex align-items-center justify-content-between small shadow-xs rounded mt-1">
                <span><i class="fas fa-exclamation-triangle mr-1"></i> File tersimpan akan dihapus saat disimpan.</span>
                <button type="button" class="btn btn-sm btn-link text-dark font-weight-bold p-0 text-decoration-none" id="btn_undo_delete_edit_tool_pdf">
                    <i class="fas fa-undo mr-1"></i> Batal Hapus
                </button>
            </div>
        `);
    });

    $(document).on('click', '#btn_undo_delete_edit_tool_pdf', function () {
        $('#edit_tool_delete_certification').val('0');
        var certUrl = $('#edit_existing_cert').data('certUrl');
        if (certUrl) {
            var filename = certUrl.split('/').pop() || 'Sertifikat.pdf';
            $('#edit_existing_cert').html(`
                <label class="small font-weight-bold mb-1 d-block text-muted">File tersimpan:</label>
                <div class="d-flex align-items-center p-2 border rounded bg-light x-small shadow-xs" style="overflow:hidden; gap:8px;">
                    <i class="fas fa-file-pdf text-danger flex-shrink-0" style="font-size: 1.1rem;"></i>
                    <span class="text-truncate mr-2 flex-grow-1 small font-weight-bold text-dark" style="min-width:0;" title="${filename}">${filename}</span>
                    <a href="${certUrl}" target="_blank" class="badge badge-info border-0 px-2 py-1 flex-shrink-0" style="cursor: pointer; text-decoration:none;" title="Lihat PDF">
                        <i class="fas fa-eye mr-1"></i>View
                    </a>
                    <button type="button" class="badge badge-danger border-0 px-2 py-1 flex-shrink-0" id="btn_delete_edit_tool_pdf" style="cursor: pointer;" title="Hapus PDF">
                        <i class="fas fa-trash-alt mr-1"></i>Hapus
                    </button>
                </div>
            `);
        }
    });

    function renderSelectedToolPdfCard(file) {
        var container = $('#edit_tool_selected_pdf_preview');
        if (file) {
            var objectUrl = URL.createObjectURL(file);
            container.data('objectUrl', objectUrl).html(`
                <label class="small font-weight-bold mb-1 d-block text-muted">File dipilih (1):</label>
                <div class="d-flex align-items-center p-2 border rounded bg-white shadow-sm" style="gap:8px; font-size:0.78rem;">
                    <i class="fas fa-file-pdf text-danger flex-shrink-0" style="font-size: 1.3rem;"></i>
                    <span class="text-truncate flex-grow-1 font-weight-bold text-dark" style="max-width: 180px;" title="${file.name}">${file.name}</span>
                    <button type="button" class="btn btn-sm btn-outline-primary px-2 py-1 font-weight-bold d-flex align-items-center btn-preview-selected-tool" data-url="${objectUrl}" style="font-size:0.75rem;">
                        <i class="fas fa-eye mr-1"></i> Preview
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger px-2 py-1 font-weight-bold d-flex align-items-center btn-remove-selected-tool" style="font-size:0.75rem;">
                        <i class="fas fa-times mr-1"></i> Hapus
                    </button>
                </div>
            `);
        } else {
            var oldUrl = container.data('objectUrl');
            if (oldUrl) URL.revokeObjectURL(oldUrl);
            container.data('objectUrl', '').html('');
        }
    }

    $(document).on('change', '#edit_tool_cert_file', function () {
        if (this.files && this.files.length > 0) {
            $('#edit_tool_delete_certification').val('0');
            renderSelectedToolPdfCard(this.files[0]);
        } else {
            renderSelectedToolPdfCard(null);
        }
    });

    $(document).on('click', '.btn-preview-selected-tool', function () {
        var url = $(this).data('url');
        if (url) window.open(url, '_blank');
    });

    $(document).on('click', '.btn-remove-selected-tool', function () {
        $('#edit_tool_cert_file').val('');
        renderSelectedToolPdfCard(null);
    });
</script>
@endpush



