@extends('layouts.admin')

@section('title', 'Claim Records')

@section('content')
    @php
        $currentPlant = $plants->firstWhere('id', $plantId);
        $plantCode = strtolower($currentPlant->name ?? 'ALL');
        
        // Resolve menu IDs for permission checks
        $menuIds = \App\Models\AppMenu::where('route', 'admin.customer-claim-records.index')->pluck('id');
        $canExport = true; $canEdit = true; $canDelete = true;
        if ($menuIds->isNotEmpty()) {
            $canExport = false; $canEdit = false; $canDelete = false;
            foreach ($menuIds as $mId) {
                if (auth()->user()->role === 'admin' || auth()->user()->hasPermission($mId, 'export')) $canExport = true;
                if (auth()->user()->role === 'admin' || auth()->user()->hasPermission($mId, 'edit')) $canEdit = true;
                if (auth()->user()->role === 'admin' || auth()->user()->hasPermission($mId, 'delete')) $canDelete = true;
            }
        }

        $docHeader = \App\Models\GeneralSetting::getDocHeader('customer_claim', $plantCode, [
            'no_dokumen' => 'QC-KRW-F-0215',
            'tgl_terbit' => '01/01/2026',
            'revisi' => '0',
            'halaman' => '- / -'
        ]);
    @endphp

    <div class="card shadow mb-4">
        <div class="card-body p-2">
            <div class="mb-2">
                <table style="width:100%; border-collapse:collapse; border: 1px solid #dee2e6;">
                    <tr>
                        <td style="width:75px; border:1px solid #dee2e6; padding:5px; text-align:center; vertical-align:middle;">
                            <img src="{{ asset('master item/ipp.jpg') }}" alt="IPP Logo" style="max-width:58px; max-height:44px; object-fit:contain;">
                        </td>
                        <td style="border:1px solid #dee2e6; border-left:none; padding:5px 8px; text-align:center; vertical-align:middle;">
                            <h1 class="mb-0 font-weight-bold text-uppercase text-gray-800" style="font-size:0.85rem; letter-spacing:0.3px;">
                                CUSTOMER CLAIM LIST - PLANT {{ strtoupper($currentPlant->name ?? 'ALL') }}
                            </h1>
                        </td>
                        <td style="width:1px; border:1px solid #dee2e6; border-left:none; padding:4px 8px; vertical-align:middle; white-space:nowrap;">
                            <table style="border-collapse:collapse; font-size:0.68rem;">
                                <tr>
                                    <td style="padding:1px 3px; font-weight:600; white-space:nowrap;">Doc. No.</td>
                                    <td style="padding:1px 2px;">:</td>
                                    <td style="padding:1px 3px; font-weight:600; white-space:nowrap;">{{ $docHeader['no_dokumen'] }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:1px 3px; font-weight:600; white-space:nowrap;">Issue Date</td>
                                    <td style="padding:1px 2px;">:</td>
                                    <td style="padding:1px 3px; font-weight:600; white-space:nowrap;">{{ $docHeader['tgl_terbit'] }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:1px 3px; font-weight:600; white-space:nowrap;">Rev. / Date</td>
                                    <td style="padding:1px 2px;">:</td>
                                    <td style="padding:1px 3px; font-weight:600; white-space:nowrap;">{{ $docHeader['revisi'] }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:1px 3px; font-weight:600; white-space:nowrap;">Page</td>
                                    <td style="padding:1px 2px;">:</td>
                                    <td style="padding:1px 3px; font-weight:600; white-space:nowrap;">{{ $docHeader['halaman'] }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>

            <form action="{{ route('admin.customer-claim-records.index') }}" method="GET"
                class="d-flex flex-wrap align-items-end bg-white p-2 rounded mb-2 border"
                style="gap: 8px; overflow-x: auto; border-color: #e2e8f0 !important;" id="filterFormClaim">

                {{-- Preserve Context Parameters --}}
                @if(request('plant'))
                    <input type="hidden" name="plant" value="{{ request('plant') }}">
                @endif

                <!-- 1. Field: Search -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Search</label>
                    <div style="width: 220px;" class="custom-filter-wrapper">
                        <input type="text" name="search" class="form-control form-control-sm no-autoupper" 
                            placeholder="Type to search..." value="{{ request('search') }}" style="font-size: 0.68rem; height: 26px;">
                    </div>
                </div>

                <!-- 2. Field: Customer -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Customer</label>
                    <div style="width: 150px;" class="custom-filter-wrapper">
                        <select name="customer" id="filterCustomer" class="form-control form-control-sm border-0 shadow-sm d-none">
                            <option value="">All Customers</option>
                            @foreach($customers as $cust)
                                <option value="{{ $cust }}" {{ request('customer') == $cust ? 'selected' : '' }}>{{ $cust }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 3. Field: Date (from - to) -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Date</label>
                    <div class="d-flex align-items-center rounded bg-white overflow-hidden" style="border: 1px solid #cbd5e1; height: 26px;">
                        <input type="date" name="start_date" id="start_date" class="form-control form-control-sm border-0 shadow-none"
                            style="width: 125px; font-size: 0.68rem; height: 24px;" value="{{ request('start_date') }}" title="From Date">
                        <span class="px-2 text-gray-500 font-weight-bold small">to</span>
                        <input type="date" name="end_date" id="end_date" class="form-control form-control-sm border-0 shadow-none"
                            style="width: 125px; font-size: 0.68rem; height: 24px;" value="{{ request('end_date') }}" title="To Date">
                    </div>
                </div>

                <!-- 4. Field: Claim Type -->
                <div class="d-flex flex-column align-items-start">
                    <label class="mb-1 small font-weight-bold text-gray-700" style="font-size: 0.68rem;">Type</label>
                    <div style="width: 130px;" class="custom-filter-wrapper">
                        <select name="claim_type" id="filterClaimType" class="form-control form-control-sm" style="font-size: 0.68rem; height: 26px;">
                            <option value="">All</option>
                            <option value="OFFICIAL" {{ request('claim_type') == 'OFFICIAL' ? 'selected' : '' }}>Official</option>
                            <option value="NON OFFICIAL" {{ request('claim_type') == 'NON OFFICIAL' ? 'selected' : '' }}>Non Official</option>
                            <option value="SUSPECT" {{ request('claim_type') == 'SUSPECT' ? 'selected' : '' }}>Suspect</option>
                        </select>
                    </div>
                </div>

                <!-- Navigation & Export Buttons -->
                <div class="d-flex align-items-center ml-auto" style="gap: 4px; align-self: flex-end;">
                    @if($canExport)
                    <a href="{{ route('admin.customer-claim-records.export', request()->only(['plant', 'start_date', 'end_date', 'smart_filter', 'customer', 'claim_type', 'search'])) }}"
                        id="btnExportClaim"
                        class="btn btn-danger btn-sm shadow-sm rounded-pill px-2 py-1 no-loader btn-download d-flex align-items-center" title="Export PDF"
                        style="font-size: 0.68rem; height: 26px;">
                        <i class="fas fa-file-pdf fa-sm mr-1"></i> Export PDF
                    </a>
                    <a href="{{ route('admin.customer-claim-records.print', request()->only(['plant', 'start_date', 'end_date', 'smart_filter', 'customer', 'claim_type', 'search'])) }}"
                        id="btnPrintClaim"
                        data-print-url="{{ route('admin.customer-claim-records.print') }}"
                        class="btn btn-sm shadow-sm rounded-pill px-2 py-1 no-loader btn-print d-flex align-items-center" title="Print"
                        style="background-color: #17a589; color: white; font-size: 0.68rem; height: 26px;">
                        <i class="fas fa-print fa-sm mr-1"></i> Print
                    </a>
                    @endif
                    @if (!in_array(auth()->user()->role, ['manager', 'asst_manager']))
                        <button type="button" class="btn btn-primary btn-sm shadow-sm rounded-pill px-2 py-1 d-flex align-items-center"
                            style="font-size: 0.68rem; height: 26px;" data-toggle="modal" data-target="#modalTambahRecord">
                            <i class="fas fa-plus fa-sm mr-1"></i> Add Data
                        </button>
                    @endif
                </div>

                <style>
                    .custom-filter-wrapper .ips-wrapper { margin-bottom: 0 !important; }
                    .custom-filter-wrapper .ips-input { padding: 2px 18px 2px 6px !important; font-size: 0.68rem !important; border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; height: 26px !important; }
                    .custom-filter-wrapper .ips-clear { right: 5px; font-size: 10px; }
                    .custom-filter-wrapper { position: relative; top: 0px; }
                    #filterFormClaim label { white-space: nowrap; }
                    #filterFormClaim input[type="text"].form-control-sm,
                    #filterFormClaim select.form-control-sm { height: 26px !important; min-height: 26px !important; font-size: 0.68rem !important; padding: 2px 8px !important; border: 1px solid #cbd5e1 !important; border-radius: 4px !important; box-shadow: none !important; }
                    .uppercase-input { text-transform: uppercase; }
                </style>
            </form>

@if(isset($errors) && (is_object($errors) ? $errors->any() : (is_array($errors) && count($errors) > 0)))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <style>
                .table-responsive {
                    max-height: none !important;
                    overflow-x: auto !important;
                    overflow-y: visible !important;
                    border: none !important;
                    box-shadow: none !important;
                }
                #dataTable {
                    border-collapse: separate !important;
                    border-spacing: 0 !important;
                    border: none !important;
                    width: max-content !important;
                    min-width: 100% !important;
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
                    padding: 6px 8px !important;
                    font-size: 0.72rem !important;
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
                    font-size: 0.63rem !important;
                    letter-spacing: 0.2px !important;
                    padding: 8px 10px !important;
                    border-left: none !important;
                    border-right: 1px solid #e2e8f0 !important;
                    border-bottom: 1px solid #e2e8f0 !important;
                    border-top: 1px solid #e2e8f0 !important;
                    vertical-align: middle !important;
                    text-align: center !important;
                    line-height: 1.25 !important;
                    white-space: normal !important;
                    box-shadow: inset 0 -1px 0 #cbd5e1 !important;
                    top: 0 !important;
                    z-index: 105 !important;
                }

                #dataTable.dataTable thead th:not(.sorting_disabled) {
                    padding-right: 24px !important;
                }

                #dataTable.dataTable thead .sorting:before,
                #dataTable.dataTable thead .sorting:after,
                #dataTable.dataTable thead .sorting_asc:before,
                #dataTable.dataTable thead .sorting_asc:after,
                #dataTable.dataTable thead .sorting_desc:before,
                #dataTable.dataTable thead .sorting_desc:after {
                    bottom: 50% !important;
                    transform: translateY(50%);
                }

                #dataTable tbody tr:hover {
                    background-color: #f1f5f9 !important;
                    transition: background-color 0.2s ease;
                }

                /* DataTables overrides matching Kakotora */
                #dataTable.dataTable thead th,
                #dataTable.dataTable thead .sorting,
                #dataTable.dataTable thead .sorting_asc,
                #dataTable.dataTable thead .sorting_desc {
                    background-image: none !important;
                    background-color: #f8fafc !important;
                    color: #475569 !important;
                }

                /* Compact wrapped headers & spacious text columns */
                .th-wrap-sm { max-width: 125px; }
                .th-wrap-md { max-width: 150px; }
                .col-part-cell { min-width: 150px; max-width: 220px; white-space: normal !important; word-break: break-word; }
                .col-rich-cell { min-width: 220px; max-width: 340px; white-space: normal !important; word-break: break-word; }
                .col-rich-cell ul, .col-rich-cell ol { padding-left: 18px; margin-bottom: 0; }
                .col-rich-cell p { margin-bottom: 2px; }
                .dataTables_wrapper > .row:last-child {
                    background-color: transparent !important;
                    padding: 0 !important;
                    margin: 1rem 0 0 0 !important;
                    border-top: none !important;
                    position: static !important;
                    box-shadow: none !important;
                }
                .dataTables_info {
                    font-size: 0.875rem !important;
                    color: #6c757d !important;
                    font-weight: 400 !important;
                    padding-top: 0.35rem !important;
                }
                .dataTables_paginate .pagination {
                    margin: 0 !important;
                }

                .badge {
                    font-size: 0.65rem !important;
                    padding: 0.25rem 0.45rem !important;
                    font-weight: 600 !important;
                    letter-spacing: 0.2px;
                }
                .btn-xs { 
                    padding: 0.2rem 0.4rem !important; 
                    font-size: 0.65rem !important;
                }
            </style>

            <!-- Loading Spinner -->
            <div id="tableLoader" class="text-center py-5">
                <div class="spinner-border text-primary mb-2" role="status" style="width: 2.5rem; height: 2.5rem;">
                    <span class="sr-only">Loading...</span>
                </div>
                <p class="text-muted small mb-0 font-weight-bold">Loading claim data...</p>
            </div>

            <div id="tableContainer" style="display: none;">
                <table class="table table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead class="bg-light">
                        <tr>
                            <th class="th-wrap-sm">No</th>
                            <th class="th-wrap-sm">Claim<br>Date</th>
                            <th>Customer</th>
                            <th class="th-wrap-sm">Plant / UP<br>(Customer)</th>
                            <th class="th-wrap-md">Official /<br>Non Official /<br>Suspect</th>
                            <th class="th-wrap-sm">External /<br>Internal</th>
                            <th class="th-wrap-md">Doc. No.<br>(Report)</th>
                            <th class="th-wrap-sm">Project<br>(NM/MP)</th>
                            <th class="col-part-cell">Part Name</th>
                            <th class="col-rich-cell">Problem</th>
                            <th class="th-wrap-sm">Qty<br>(pcs)</th>
                            <th class="th-wrap-sm">Problem<br>Category</th>
                            <th class="th-wrap-md">Deviation<br>Category<br>(4M/IPQ/OTHER)</th>
                            <th class="th-wrap-sm">Operator<br>Initial</th>
                            <th class="th-wrap-sm">Inspector<br>Initial</th>
                            <th class="th-wrap-md">Temporary<br>Action</th>
                            <th class="th-wrap-sm">Accommodation<br>Cost (Rp)</th>
                            <th class="th-wrap-sm">Overtime<br>Cost (Rp)</th>
                            <th class="th-wrap-sm">Irregular<br>Cost (Rp)</th>
                            <th class="th-wrap-sm">Total Cost<br>(Rp)</th>
                            <th class="col-rich-cell">Feedback</th>
                            <th class="th-wrap-sm">Feedback<br>Status</th>
                            <th class="th-wrap-sm">Status<br>(C/M)</th>
                            <th class="th-wrap-md">Evidence<br>Document</th>
                            <th class="th-wrap-sm">Problem<br>Evaluation</th>
                            <th class="th-wrap-sm">Monitoring<br>Status</th>
                            <th class="th-wrap-sm">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($records as $record)
                            <tr>
                                <td class="text-center align-middle">{{ $loop->iteration }}</td>
                                <td class="text-nowrap align-middle text-center" data-order="{{ $record->tanggal_claim ? $record->tanggal_claim->format('Y-m-d') : '' }}">
                                    {{ $record->tanggal_claim ? $record->tanggal_claim->format('d/m/Y') : '-' }}
                                </td>
                                <td class="align-middle font-weight-bold">{{ $record->customer }}</td>
                                <td class="align-middle">{{ Str::title($record->plant_up_customer) }}</td>
                                <td class="text-center align-middle">
                                    @php
                                        $claimBadge = match(strtoupper($record->claim_type ?? '')) {
                                            'OFFICIAL'    => 'danger',
                                            'NON OFFICIAL'=> 'warning',
                                            'SUSPECT'     => 'success',
                                            default       => 'secondary',
                                        };
                                    @endphp
                                    <span class="badge badge-{{ $claimBadge }}">
                                        {{ $record->claim_type }}
                                    </span>
                                </td>
                                <td class="text-center align-middle">{{ $record->eksternal_internal }}</td>
                                <td class="align-middle">{{ $record->no_report }}</td>
                                <td class="text-center align-middle">{{ $record->project }}</td>
                                <td class="align-middle font-weight-bold col-part-cell">{{ $record->nama_part }}</td>
                                <td class="align-middle small col-rich-cell">{!! preg_match('/<[^>]+>/', (string) $record->problem) ? $record->problem : e(Str::title($record->problem)) !!}</td>
                                <td class="text-center align-middle font-weight-bold text-primary">{{ $record->qty == 0 ? '-' : $record->qty }}</td>
                                <td class="align-middle text-center">{{ Str::title($record->kategori_defect) }}</td>
                                <td class="align-middle text-center text-uppercase small">{{ $record->kategori_penyimpangan }}
                                </td>
                                <td class="text-center align-middle">{{ $record->initial_operator }}</td>
                                <td class="text-center align-middle">{{ $record->initial_inspektor }}</td>
                                <td class="align-middle small text-center">{{ Str::title($record->action_taken) }}</td>
                                <td class="text-right align-middle">{{ $record->total_akomodasi == 0 ? '-' : number_format($record->total_akomodasi, 0, ',', '.') }}
                                </td>
                                <td class="text-right align-middle">{{ $record->total_overtime == 0 ? '-' : number_format($record->total_overtime, 0, ',', '.') }}
                                </td>
                                <td class="text-right align-middle">{{ $record->total_irregular == 0 ? '-' : number_format($record->total_irregular, 0, ',', '.') }}
                                </td>
                                <td class="text-right align-middle font-weight-bold text-danger">{{ $record->total_cost == 0 ? '-' : number_format($record->total_cost, 0, ',', '.') }}
                                </td>
                                <td class="align-middle small col-rich-cell">{!! preg_match('/<[^>]+>/', (string) $record->feedback) ? $record->feedback : e(Str::title($record->feedback)) !!}</td>
                                <td class="text-center align-middle">{{ $record->status_feedback }}</td>
                                <td class="text-center align-middle">{{ Str::title($record->status_cm) }}</td>
                                <td class="text-left align-middle">
                                    @if($record->attachments && is_array($record->attachments))
                                        @foreach($record->attachments as $index => $path)
                                            @php 
                                                $fullFilename = basename($path);
                                                $displayFilename = preg_replace('/^\d+_/', '', $fullFilename);
                                                $fileMeta = \App\Models\Kakotora::fileIconMeta($path);
                                            @endphp
                                            <div class="d-flex align-items-center mb-1 bg-light p-1 rounded border shadow-sm"
                                                style="font-size: 0.7rem;">
                                                <a href="javascript:void(0)" class="text-dark text-truncate mr-auto btn-preview-file"
                                                    style="max-width: 100px; text-decoration: none;"
                                                    data-url="{{ asset('storage/' . $path) }}" data-name="{{ $displayFilename }}"
                                                    title="Preview: {{ $displayFilename }}">
                                                    {{ $displayFilename }}
                                                </a>
                                                <a href="{{ asset('storage/' . $path) }}" download class="{{ $fileMeta['text'] }} ml-2"
                                                    title="Download {{ $displayFilename }}">
                                                    <i class="{{ $fileMeta['icon'] }}" style="font-size: 0.72rem;"></i>
                                                </a>
                                            </div>
                                        @endforeach
                                    @else
                                        -
                                    @endif
                                </td>
                                @php
                                    $evaluasiOrder = '';
                                    if (!empty($record->evaluasi)) {
                                        try {
                                            $evaluasiOrder = \Carbon\Carbon::parse(trim($record->evaluasi))->format('Y-m-d');
                                        } catch (\Throwable $e) {
                                            $evaluasiOrder = '';
                                        }
                                    }
                                @endphp
                                <td class="align-middle small text-center" data-order="{{ $evaluasiOrder }}">{{ $record->evaluasi_formatted }}</td>
                                <td class="text-center align-middle">
                                    <span
                                        class="badge badge-{{ strtolower($record->monitoring_status) == 'open' ? 'primary' : 'success' }}">
                                        {{ $record->monitoring_status }}
                                    </span>
                                </td>
                                <td class="text-center align-middle text-nowrap">
                                    @if(!in_array(auth()->user()->role, ['manager', 'asst_manager']))
                                        @if($canEdit)
                                            <button type="button" class="btn btn-warning btn-xs py-0 btn-edit-record"
                                                data-toggle="modal" data-target="#modalEditRecord" data-id="{{ $record->id }}"
                                                data-json="{{ json_encode($record) }}">
                                                <i class="fas fa-edit fa-xs"></i>
                                            </button>
                                        @endif
                                        @if($canDelete)
                                            <form action="{{ route('admin.customer-claim-records.destroy', $record->id) }}"
                                                method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" class="btn btn-danger btn-xs py-0 btn-delete-record">
                                                    <i class="fas fa-trash fa-xs"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('customer_claim_records.modals')

    <!-- Preview Modal -->
    <div class="modal fade" id="previewModal" tabindex="-1" role="dialog" aria-labelledby="previewModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                    <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;" id="previewModalLabel">
                        <i class="fas fa-file-alt text-info mr-2"></i>Preview File
                    </h5>
                    <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-0 bg-dark" id="file_preview_body"
                    style="min-height: 400px; display: flex; align-items: center; justify-content: center;">
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4" style="border-radius: 0 0 12px 12px;">
                    <a href="#" id="btn-download-full" download class="btn btn-info mr-auto px-4 font-weight-bold shadow-sm">
                        <i class="fas fa-download mr-1"></i> Download File
                    </a>
                    <button type="button" class="btn btn-light border px-4 font-weight-bold" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('styles')
    <style>
        .text-xs { font-size: 0.75rem; }
        .btn-xs { padding: 0.1rem 0.3rem; font-size: 0.7rem; }

        /* Rich Text Editor Toolbar (matches Kakotora & Leveling Inspector) */
        .lvl-rte-wrapper {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #fff;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        }
        .lvl-rte-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 2px;
            padding: 3px 6px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .lvl-rte-btn {
            border: 1px solid transparent;
            background: transparent;
            color: #334155;
            font-size: 0.7rem;
            padding: 2px 5px;
            border-radius: 4px;
            cursor: pointer;
            line-height: 1.2;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 24px;
            height: 22px;
        }
        .lvl-rte-btn:hover {
            background: #e2e8f0;
            border-color: #cbd5e1;
            color: #0f172a;
        }
        .lvl-rte-sep {
            width: 1px;
            height: 16px;
            background: #cbd5e1;
            margin: 0 3px;
        }
        .lvl-rte-editor {
            min-height: 85px;
            max-height: 220px;
            overflow-y: auto;
            padding: 7px 9px;
            font-size: 0.8rem;
            line-height: 1.45;
            color: #1e293b;
            outline: none;
            resize: vertical;
            background: #fff;
        }
        .lvl-rte-editor:empty:before {
            content: attr(data-placeholder);
            color: #94a3b8;
            pointer-events: none;
        }
        .lvl-rte-editor ol,
        .lvl-rte-editor ul {
            padding-left: 20px;
            margin: 4px 0;
        }
        .lvl-rte-editor p {
            margin: 0 0 4px 0;
        }

        /* Invalid Field Highlight */
        .claim-field-invalid {
            border: 1.5px solid #e74a3b !important;
            box-shadow: 0 0 0 0.15rem rgba(231, 74, 59, 0.2) !important;
            border-radius: 4px !important;
        }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('js/vendor/item-search.js') }}?v=1.4"></script>
    <script>
        window.__CUSTOMER_CLAIM_RECORDS__ = {
            baseUrl: "{{ url('admin/customer-claim-records') }}",
            exportUrl: "{{ route('admin.customer-claim-records.export') }}",
            printUrl: "{{ route('admin.customer-claim-records.print') }}",
            deleteAttachmentUrl: "{{ route('admin.customer-claim-records.attachment.destroy', [':id', ':index']) }}",
            plant: "{{ request('plant') }}"
        };
    </script>
    <script src="{{ asset('js/customer-claim-records/customer-claim-records.js') }}?v={{ filemtime(public_path('js/customer-claim-records/customer-claim-records.js')) }}"></script>
@endpush



