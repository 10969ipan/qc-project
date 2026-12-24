@extends('layouts.admin')

@section('title', 'Pengaturan Sistem Utama')

@push('styles')
    @include('settings.styles')
@endpush

@section('content')
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <div>
        <h1 class="h3 mb-1 text-gray-800 font-weight-bold"></i>Pengaturan Sistem</h1>
    </div>
</div>

<div class="row">
    <!-- Sidebar / Nav Pills -->
    <div class="col-xl-3 col-lg-4 mb-4">
        <div class="card shadow-sm border-0 bg-white settings-sidebar-container">
            <div class="card-body p-0">
                <div class="nav flex-column settings-sidebar-nav" id="settings-tabs" role="tablist" aria-orientation="vertical">
                    
                    <!-- Group: Sistem -->
                    <div class="settings-sidebar-header">
                        <i class="fas fa-laptop-code mr-2 text-secondary"></i> Sistem
                    </div>
                    <a class="nav-link active settings-sidebar-item" id="general-tab" data-toggle="pill" href="#general" role="tab" aria-controls="general" aria-selected="true">
                        <span>Umum</span>
                    </a>
                    <a class="nav-link settings-sidebar-item" id="activity-logs-tab" data-toggle="pill" href="#activity-logs" role="tab" aria-controls="activity-logs" aria-selected="false">
                        <span>Log Aktivitas</span>
                    </a>
                    <a class="nav-link settings-sidebar-item" id="dashboard-layout-tab" data-toggle="pill" href="#dashboard-layout" role="tab" aria-controls="dashboard-layout" aria-selected="false">
                        <span>Layout Dashboard</span>
                    </a>
                    <a class="nav-link settings-sidebar-item" id="header-dokumen-tab" data-toggle="pill" href="#header-dokumen" role="tab" aria-controls="header-dokumen" aria-selected="false">
                        <span>Header Dokumen</span>
                    </a>

                    <!-- Group: Pengguna & Akses -->
                    <div class="settings-sidebar-header">
                        <i class="fas fa-users-cog mr-2 text-secondary"></i> Pengguna & Akses
                    </div>
                    <a class="nav-link settings-sidebar-item" id="users-tab" data-toggle="pill" href="#users" role="tab" aria-controls="users" aria-selected="false">
                        <span>Manajemen Pengguna</span>
                    </a>
                    <a class="nav-link settings-sidebar-item" id="permissions-tab" data-toggle="pill" href="#permissions" role="tab" aria-controls="permissions" aria-selected="false">
                        <span>Hak Akses Modul</span>
                    </a>
                    @if(in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'superadmin', 'administrator']))
                    <a class="nav-link settings-sidebar-item" id="backup-restore-tab" data-toggle="pill" href="#backup-restore" role="tab" aria-controls="backup-restore" aria-selected="false">
                        <span>Backup & Restore</span>
                    </a>
                    @endif

                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="col-xl-9 col-lg-8">
        <div class="tab-content" id="settings-tabContent">
            
            <!-- Tab 0: Pengaturan Umum -->
            <div class="tab-pane show active" id="general" role="tabpanel" aria-labelledby="general-tab">
                <div class="card shadow border-0 rounded-lg mb-4 slide-in">
                    <div class="card-header bg-white py-4 d-flex justify-content-between align-items-center border-bottom-0 px-4">
                        <div>
                            <h6 class="m-0 font-weight-bold text-dark mb-1" style="font-size: 1.1rem; letter-spacing: -0.3px;">Konfigurasi Umum</h6>
                            <p class="text-muted small mb-0">Kostumisasi fitur dan parameter global sistem</p>
                        </div>
                        <button type="button" id="saveGeneralSettings" class="btn btn-primary rounded-pill px-4 shadow-sm btn-sm-modern h-100 py-2">
                            <i class="fas fa-save mr-2"></i> Simpan Perubahan
                        </button>
                    </div>
                    <div class="card-body px-4 pt-0">
                        <div class="row">
                            <div class="col-lg-12">
                                <h6 class="font-weight-bold text-dark mb-3">
                                    Keamanan & Kontrol Akses
                                </h6>
                                
                                <div class="premium-setting-item d-flex align-items-center justify-content-between p-3 rounded-xl mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                                    <div class="d-flex align-items-center">
                                        <div class="icon-box-modern bg-soft-info text-info mr-3">
                                        </div>
                                        <div>
                                            <h6 class="mb-0 font-weight-bold text-dark">Pengamanan Daily Approval</h6>
                                            <small class="text-muted">Kunci input data jika rate approval < 90% setelah jam 12:00 siang</small>
                                        </div>
                                    </div>
                                    <div class="custom-control custom-switch custom-switch-success custom-switch-md">
                                        <input type="checkbox" class="custom-control-input" id="dailyApprovalGate" 
                                            {{ ($generalSettings['daily_approval_gate_enabled']->value ?? '1') == '1' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="dailyApprovalGate"></label>
                                    </div>
                                </div>

                                @php
                                    $tracePerfScope = \App\Models\GeneralSetting::getTraceabilityPerformanceScope();
                                    $traceShowAktual = in_array($tracePerfScope, ['aktual', 'both'], true);
                                    $traceShowTrial = in_array($tracePerfScope, ['trial', 'both'], true);
                                @endphp
                                <div class="premium-setting-item d-flex flex-wrap align-items-center justify-content-between p-3 rounded-xl mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; gap: 12px;">
                                    <div>
                                        <h6 class="mb-0 font-weight-bold text-dark"><i class="fas fa-flask mr-2 text-primary"></i>Sumber Data Performance Test (Lot Traceability)</h6>
                                        <small class="text-muted">Aktifkan toggle Aktual dan/atau Trial yang ditampilkan pada modal Traceability No Lot Produksi.</small>
                                    </div>
                                    <div class="d-flex align-items-center" style="gap: 1.5rem;">
                                        <div class="custom-control custom-switch custom-switch-success custom-switch-md">
                                            <input type="checkbox" class="custom-control-input trace-scope-toggle" id="traceScopeAktual" {{ $traceShowAktual ? 'checked' : '' }}>
                                            <label class="custom-control-label font-weight-bold text-dark" for="traceScopeAktual" style="cursor: pointer;">Aktual</label>
                                        </div>
                                        <div class="custom-control custom-switch custom-switch-success custom-switch-md">
                                            <input type="checkbox" class="custom-control-input trace-scope-toggle" id="traceScopeTrial" {{ $traceShowTrial ? 'checked' : '' }}>
                                            <label class="custom-control-label font-weight-bold text-dark" for="traceScopeTrial" style="cursor: pointer;">Trial</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="premium-setting-item p-3 rounded-xl mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                                    <div class="d-flex align-items-center mb-2">
                                        <div>
                                            <h6 class="mb-0 font-weight-bold text-dark"><i class="fas fa-tags mr-2 text-primary"></i>Kategori First Piece Approval (FPA)</h6>
                                            <small class="text-muted">Daftar opsi kategori yang tampil pada form input First Piece Approval (pisahkan tiap kategori dengan baris baru)</small>
                                        </div>
                                    </div>
                                    @php
                                        $categoriesSetting = isset($generalSettings['fpa_categories']) ? $generalSettings['fpa_categories']->value : null;
                                        if ($categoriesSetting !== null && $categoriesSetting !== '') {
                                            $decoded = json_decode($categoriesSetting, true);
                                            if (is_array($decoded)) {
                                                $categoriesText = implode("\n", $decoded);
                                            } else {
                                                $categoriesText = $categoriesSetting;
                                            }
                                        } else {
                                            $categoriesText = implode("\n", \App\Models\GeneralSetting::getFpaCategories());
                                        }
                                    @endphp
                                    <textarea id="fpaCategoriesInput" class="form-control mt-2" rows="6" style="font-size: 0.85rem; background: #fff;" placeholder="awal produksi&#10;operator istirahat&#10;...">{!! e($categoriesText) !!}</textarea>
                                </div>

                                <div class="premium-setting-item p-3 rounded-xl mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                                    <div class="d-flex align-items-center mb-2">
                                        <div>
                                            <h6 class="mb-0 font-weight-bold text-dark"><i class="fas fa-user-check mr-2 text-primary"></i>Supervisor PIC Approval Master Item</h6>
                                            <small class="text-muted">Tentukan Supervisor (SPV) spesifik yang berwenang menyetujui Master Data Item. SPV yang tidak dicentang tidak akan menerima notifikasi atau pop-up saat baru login.</small>
                                        </div>
                                    </div>

                                    @php
                                        $selectedSpvIds = \App\Models\GeneralSetting::getItemApproverSpvIds();
                                        $spvUsers = $users->filter(function($u) {
                                            return in_array($u->role, ['supervisor', 'supervisor_qc']) && $u->is_active;
                                        })->sortBy(function($u) {
                                            $plantOrder = (strtolower($u->plant->code ?? '') === 'jakarta') ? 1 : 2;
                                            return $plantOrder . '_' . $u->name;
                                        });
                                    @endphp

                                    <div class="row mt-2">
                                        @forelse($spvUsers as $spvUser)
                                            @php
                                                $plantName = $spvUser->plant ? $spvUser->plant->name : 'Semua Plant';
                                                $isChecked = in_array((int)$spvUser->id, $selectedSpvIds, true);
                                            @endphp
                                            <div class="col-md-6 mb-2">
                                                <div class="spv-approver-box d-flex align-items-center justify-content-between px-3 py-2 bg-white border rounded mb-0 w-100" 
                                                     style="border-color: #cbd5e1 !important; transition: all 0.15s ease;">
                                                    <div class="d-flex align-items-center pr-2" style="min-width: 0;">
                                                        <label class="small font-weight-bold text-dark mb-0 cursor-pointer text-truncate" for="spvAppr_{{ $spvUser->id }}" style="cursor: pointer;">
                                                            {{ $spvUser->name }}
                                                        </label>
                                                        <span class="badge badge-light border text-muted px-2 py-0.5 ml-2" style="font-size: 0.7rem;">{{ $plantName }}</span>
                                                    </div>
                                                    <div class="custom-control custom-switch custom-switch-success custom-switch-md">
                                                        <input type="checkbox" class="custom-control-input spv-approver-cb" 
                                                               id="spvAppr_{{ $spvUser->id }}" 
                                                               value="{{ $spvUser->id }}"
                                                               {{ $isChecked ? 'checked' : '' }}>
                                                        <label class="custom-control-label cursor-pointer" for="spvAppr_{{ $spvUser->id }}" style="cursor: pointer;"></label>
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="col-12">
                                                <span class="text-muted small font-italic">Tidak ada user dengan role Supervisor aktif.</span>
                                            </div>
                                        @endforelse
                                    </div>

                                    <small class="text-muted font-italic mt-1 d-block" style="font-size: 0.75rem;">
                                        <i class="fas fa-info-circle mr-1"></i>Jika tidak ada yang diaktifkan sama sekali, sistem akan menerapkan aturan default (semua Supervisor berhak melakukan approval).
                                    </small>
                                </div>

                                @php
                                    $toolsSetting = isset($generalSettings['measuring_tools']) ? $generalSettings['measuring_tools']->value : null;
                                    if ($toolsSetting !== null && $toolsSetting !== '') {
                                        $decodedTools = json_decode($toolsSetting, true);
                                        $toolsText = is_array($decodedTools) ? implode("\n", $decodedTools) : $toolsSetting;
                                    } else {
                                        $toolsText = implode("\n", \App\Models\GeneralSetting::getMeasuringTools());
                                    }
                                @endphp
                                <textarea id="measuringToolsInput" style="display: none;">{!! e($toolsText) !!}</textarea>

                                <div class="premium-setting-item p-3 rounded-xl mb-4" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                                    <div class="mb-3">
                                        <h6 class="mb-1 font-weight-bold text-dark" style="font-size: 0.95rem;">
                                            Manajemen Alat Ukur Per Plant (In Process & FPA)
                                        </h6>
                                        <p class="text-muted small mb-0">
                                            Kelola daftar alat ukur, nomor seri fisik per plant (contoh: <code>54A05051</code> di Jakarta / <code>5TA05048</code> di Karawang), serta kategori pengukurannya (Angka Dimensi atau Cukup OK/NG).
                                        </p>
                                    </div>

                                    @php
                                        $activePlants = $plants->filter(fn($p) => strtoupper($p->name) !== 'TOTAL');
                                    @endphp

                                    <!-- Action Bar (Gaya Index Checksheet In-Process) -->
                                    <div class="d-flex flex-wrap justify-content-between align-items-center bg-light p-2 rounded mb-3 shadow-sm" style="gap: 8px;">
                                        <ul class="nav nav-pills measuring-tools-pills" id="pillsPlantMeasuringTools" role="tablist" style="gap: 6px;">
                                            @foreach($activePlants as $index => $plant)
                                                <li class="nav-item">
                                                    <a class="nav-link rounded-pill {{ $index === 0 ? 'active' : '' }}" 
                                                       id="tab-mtool-{{ $plant->id }}" 
                                                       data-toggle="pill" 
                                                       href="#content-mtool-{{ $plant->id }}" 
                                                       role="tab">
                                                        <i class="fas fa-industry mr-1 fa-xs opacity-75"></i> Plant {{ $plant->name }}
                                                        <span class="badge ml-1 count-badge">{{ count($measuringToolsByPlant[$plant->id] ?? []) }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                        <div>
                                            <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 shadow-sm font-weight-bold d-flex align-items-center" data-toggle="modal" data-target="#modalAddMeasuringTool" style="font-size: 0.72rem; height: 30px;">
                                                <i class="fas fa-plus mr-1 fa-xs"></i> Tambah Alat Ukur
                                            </button>
                                        </div>
                                    </div>

                                    <div class="tab-content" id="pillsPlantMeasuringToolsContent">
                                        @foreach($activePlants as $index => $plant)
                                            <div class="tab-pane {{ $index === 0 ? 'show active' : '' }}" id="content-mtool-{{ $plant->id }}" role="tabpanel">
                                                <div class="table-responsive measuring-tools-wrapper">
                                                    <table class="table table-hover table-sm text-nowrap table-inprocess-tools mb-0" id="tableMeasuringTools_{{ $plant->id }}">
                                                        <thead>
                                                            <tr>
                                                                <th style="width: 45px;" class="text-center">#</th>
                                                                <th class="text-left" style="min-width: 180px;">Nama Alat Ukur</th>
                                                                <th class="text-left" style="min-width: 170px;">No. Seri (Serial Number)</th>
                                                                <th class="text-center" style="width: 160px;">Kategori Input</th>
                                                                <th style="width: 85px;" class="text-center">Status</th>
                                                                <th style="width: 95px;" class="text-center">Aksi</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @forelse($measuringToolsByPlant[$plant->id] ?? [] as $toolIdx => $tool)
                                                                <tr>
                                                                    <td class="text-center font-weight-bold text-muted">
                                                                        {{ $tool->order_no ?? ($toolIdx + 1) }}
                                                                    </td>
                                                                    <td class="text-left">
                                                                        <span class="font-weight-bold text-dark" style="font-size: 0.72rem;">{{ $tool->name }}</span>
                                                                    </td>
                                                                    <td class="text-left">
                                                                        @if(!empty($tool->serial_number))
                                                                            <span class="badge border text-dark font-weight-bold px-2 py-0.5 rounded shadow-none" style="font-size: 0.65rem; background: #f8fafc; border-color: #cbd5e1 !important; letter-spacing: 0.4px;">
                                                                                {{ $tool->serial_number }}
                                                                            </span>
                                                                        @else
                                                                            <span class="text-muted font-italic" style="font-size: 0.62rem;">- belum diisi -</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="text-center">
                                                                        @if($tool->isOkNg())
                                                                            <span class="badge font-weight-bold px-2 py-0.5 rounded-pill" style="font-size: 0.60rem; background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                                                                                <i class="fas fa-check-circle mr-1"></i>OK / NG (JUDGMENT)
                                                                            </span>
                                                                        @else
                                                                            <span class="badge font-weight-bold px-2 py-0.5 rounded-pill" style="font-size: 0.60rem; background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                                                                                <i class="fas fa-hashtag mr-1"></i>ANGKA (NUMERIC)
                                                                            </span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="text-center">
                                                                        @if($tool->is_active)
                                                                            <span class="badge badge-success px-2 py-0.5 rounded-pill font-weight-bold" style="font-size: 0.60rem; background-color: #10b981;">
                                                                                <i class="fas fa-circle mr-1" style="font-size: 0.45rem;"></i>Aktif
                                                                            </span>
                                                                        @else
                                                                            <span class="badge badge-secondary px-2 py-0.5 rounded-pill font-weight-bold" style="font-size: 0.60rem; background-color: #94a3b8;">
                                                                                <i class="fas fa-circle mr-1" style="font-size: 0.45rem;"></i>Non-aktif
                                                                            </span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="text-center">
                                                                        <button type="button" 
                                                                                class="btn btn-sm btn-outline-primary py-0 px-2 rounded btn-edit-measuring-tool mr-1"
                                                                                style="padding: 0.18rem 0.45rem; font-size: 0.60rem;"
                                                                                data-id="{{ $tool->id }}"
                                                                                data-plant-id="{{ $tool->plant_id }}"
                                                                                data-name="{{ $tool->name }}"
                                                                                data-serial="{{ $tool->serial_number }}"
                                                                                data-category="{{ $tool->category ?? 'numeric' }}"
                                                                                data-order="{{ $tool->order_no }}"
                                                                                data-active="{{ $tool->is_active ? 1 : 0 }}"
                                                                                title="Edit Alat Ukur">
                                                                            <i class="fas fa-pen fa-xs"></i>
                                                                        </button>
                                                                        <button type="button" 
                                                                                class="btn btn-sm btn-outline-danger py-0 px-2 rounded btn-delete-measuring-tool"
                                                                                style="padding: 0.18rem 0.45rem; font-size: 0.60rem;"
                                                                                data-id="{{ $tool->id }}"
                                                                                data-name="{{ $tool->display_name }}"
                                                                                title="Hapus Alat Ukur">
                                                                            <i class="fas fa-trash fa-xs"></i>
                                                                        </button>
                                                                    </td>
                                                                </tr>
                                                            @empty
                                                                <tr>
                                                                    <td colspan="6" class="text-center py-4 text-muted" style="font-size: 0.72rem;">
                                                                        <div class="py-2">
                                                                            <i class="fas fa-ruler-combined text-gray-300 fa-2x mb-2 d-block"></i>
                                                                            Belum ada alat ukur terdaftar untuk Plant {{ $plant->name }}. Klik <strong>Tambah Alat Ukur</strong> untuk menambahkan.
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            @endforelse
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <hr class="my-4" style="border-top: 1px dashed #e2e8f0;">

                                <div class="premium-setting-item p-3 rounded-xl mb-4" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                                    <div class="mb-3">
                                        <h6 class="mb-1 font-weight-bold text-dark" style="font-size: 0.95rem;">
                                            Manajemen Next Process
                                        </h6>
                                        <p class="text-muted small mb-0">
                                            Kelola opsi proses selanjutnya per modul QC dan per plant secara ringkas.
                                        </p>
                                    </div>

                                    <!-- Action Bar Ringkas (Gaya In-Process) -->
                                    <div class="d-flex flex-wrap justify-content-between align-items-center bg-light p-2 rounded mb-3 shadow-sm" style="gap: 8px;">
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                            <!-- Filter Modul QC -->
                                            <div class="d-flex align-items-center">
                                                <span class="small font-weight-bold text-gray-700 mr-2" style="font-size: 0.72rem; white-space: nowrap;">
                                                    <i class="fas fa-layer-group mr-1 text-primary"></i> Modul:
                                                </span>
                                                <select id="filterNextProcessModule" class="form-control form-control-sm border-0 shadow-sm font-weight-bold" style="min-width: 220px; font-size: 0.72rem; height: 30px;">
                                                    <option value="">Semua Modul QC ({{ $nextProcesses->count() }} Opsi)</option>
                                                    @foreach($qcModules as $moduleKey => $moduleLabel)
                                                        @php $mCount = $nextProcesses->where('module', $moduleKey)->count(); @endphp
                                                        <option value="{{ $moduleKey }}">
                                                            {{ $moduleLabel }} ({{ $mCount }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <!-- Filter Plant -->
                                            <div class="d-flex align-items-center">
                                                <span class="small font-weight-bold text-gray-700 mr-2" style="font-size: 0.72rem; white-space: nowrap;">
                                                    <i class="fas fa-industry mr-1 text-secondary"></i> Plant:
                                                </span>
                                                <select id="filterNextProcessPlant" class="form-control form-control-sm border-0 shadow-sm font-weight-bold" style="min-width: 140px; font-size: 0.72rem; height: 30px;">
                                                    <option value="">Semua Plant</option>
                                                    @foreach($plants as $plant)
                                                        @if(strtoupper($plant->name) !== 'TOTAL')
                                                            <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div>
                                            <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 shadow-sm font-weight-bold d-flex align-items-center" data-toggle="modal" data-target="#modalAddNextProcess" style="font-size: 0.72rem; height: 30px;">
                                                <i class="fas fa-plus mr-1 fa-xs"></i> Tambah Opsi
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Tabel Tunggal Ramping (Gaya In-Process) -->
                                    <div class="table-responsive measuring-tools-wrapper">
                                        <table class="table table-hover table-sm text-nowrap table-inprocess-tools mb-0" id="tableNextProcess">
                                            <thead>
                                                <tr>
                                                    <th style="width: 50px;" class="text-center">#</th>
                                                    <th style="min-width: 160px;" class="text-left">Modul QC</th>
                                                    <th style="min-width: 200px;" class="text-left">Nama Proses</th>
                                                    <th style="width: 110px;" class="text-center">Plant</th>
                                                    <th style="width: 90px;" class="text-center">Status</th>
                                                    <th style="width: 95px;" class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($nextProcesses as $idx => $process)
                                                    <tr class="process-row" data-module="{{ $process->module }}" data-plant="{{ $process->plant_id }}">
                                                        <td class="text-center font-weight-bold text-muted">
                                                            <span class="badge border text-dark font-weight-bold px-2 py-0.5 rounded shadow-none" style="font-size: 0.65rem; background: #f8fafc; border-color: #cbd5e1 !important;">
                                                                {{ $process->order ?? ($idx + 1) }}
                                                            </span>
                                                        </td>
                                                        <td class="text-left">
                                                            <span class="badge font-weight-bold px-2 py-0.5 rounded-pill" style="font-size: 0.60rem; background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;">
                                                                <i class="fas fa-layer-group mr-1 text-primary"></i>{{ $qcModules[$process->module] ?? ucwords(str_replace('_', ' ', $process->module)) }}
                                                            </span>
                                                        </td>
                                                        <td class="text-left">
                                                            <h6 class="mb-0 font-weight-bold text-dark process-name-text" style="font-size: 0.72rem;">{{ $process->name }}</h6>
                                                        </td>
                                                        <td class="text-center">
                                                            @if($process->plant && strtoupper($process->plant->name) !== 'TOTAL')
                                                                <span class="badge badge-pill px-2 py-0.5 font-weight-bold {{ strtolower($process->plant->code ?? $process->plant->name) === 'jakarta' ? 'badge-info' : 'badge-primary' }}" style="font-size: 0.62rem;">
                                                                    {{ $process->plant->name }}
                                                                </span>
                                                            @else
                                                                <span class="badge badge-pill px-2 py-0.5 badge-secondary font-weight-bold" style="font-size: 0.62rem;">
                                                                    Global
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td class="text-center">
                                                            <div class="custom-control custom-switch custom-switch-success custom-switch-md d-inline-block">
                                                                <input type="checkbox" class="custom-control-input toggle-process-status" id="processStatus{{ $process->id }}" data-id="{{ $process->id }}" data-plant="{{ $process->plant_id }}" data-module="{{ $process->module }}" {{ $process->is_active ? 'checked' : '' }}>
                                                                <label class="custom-control-label" for="processStatus{{ $process->id }}"></label>
                                                            </div>
                                                        </td>
                                                        <td class="text-center">
                                                            <button type="button" 
                                                                    class="btn btn-sm btn-outline-primary py-0 px-2 rounded edit-process mr-1"
                                                                    style="padding: 0.18rem 0.45rem; font-size: 0.60rem;"
                                                                    data-id="{{ $process->id }}" 
                                                                    data-name="{{ $process->name }}" 
                                                                    data-order="{{ $process->order }}"
                                                                    data-plant="{{ $process->plant_id }}"
                                                                    data-module="{{ $process->module }}"
                                                                    title="Edit Opsi">
                                                                <i class="fas fa-pen fa-xs"></i>
                                                            </button>
                                                            <button type="button" 
                                                                    class="btn btn-sm btn-outline-danger py-0 px-2 rounded delete-process"
                                                                    style="padding: 0.18rem 0.45rem; font-size: 0.60rem;"
                                                                    data-id="{{ $process->id }}" 
                                                                    data-name="{{ $process->name }}" 
                                                                    title="Hapus Opsi">
                                                                <i class="fas fa-trash fa-xs"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr id="nextProcessInitialEmpty">
                                                        <td colspan="6" class="text-center py-4 text-muted" style="font-size: 0.72rem;">
                                                            <div class="py-2">
                                                                <i class="fas fa-sitemap text-gray-300 fa-2x mb-2 d-block"></i>
                                                                Belum ada opsi proses yang terdaftar. Klik <strong>Tambah Opsi</strong> untuk menambahkan.
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforelse
                                                <tr id="nextProcessEmptyRow" style="display: none;">
                                                    <td colspan="6" class="text-center py-4 text-muted" style="font-size: 0.72rem;">
                                                        <div class="py-2">
                                                            <i class="fas fa-filter text-gray-300 fa-2x mb-2 d-block"></i>
                                                            Tidak ada opsi proses untuk filter modul / plant yang dipilih.
                                                        </div>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Dashboard Layout -->
            <div class="tab-pane" id="dashboard-layout" role="tabpanel" aria-labelledby="dashboard-layout-tab">
                <div class="card shadow border-0 rounded-lg mb-4 slide-in">
                    <div class="card-header bg-white py-4 d-flex justify-content-between align-items-center border-bottom-0 px-4">
                        <div>
                            <h6 class="m-0 font-weight-bold text-dark mb-1" style="font-size: 1.1rem; letter-spacing: -0.3px;">Layout Dashboard</h6>
                            <p class="text-muted small mb-0">Konfigurasi visibilitas grafik dashboard berdasarkan Role</p>
                        </div>
                        <div class="d-flex align-items-center mt-3 mt-md-0">
                            <!-- Role Selector -->
                            <div class="premium-input-group mr-3 mb-2 mb-md-0">
                                <span class="input-icon"><i class="fas fa-user-tag"></i></span>
                                <select id="dashboardRoleSelector" class="premium-input" style="min-width: 150px;">
                                    @foreach($roles as $role)
                                    <option value="{{ $role }}" {{ $role == $selectedRole ? 'selected' : '' }}>{{ $role }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="button" id="saveDashboardLayout" class="btn btn-dark rounded-pill px-4 shadow-sm btn-sm-modern h-100 py-2">
                                <i class="fas fa-save mr-2"></i> Simpan
                            </button>
                        </div>
                    </div>
                    <div class="card-body px-4 pt-0">
                        <div class="alert alert-info border-0 shadow-sm" style="border-radius: 10px;">
                            <i class="fas fa-info-circle mr-2"></i> Secara default, jika tidak ada konfigurasi, semua grafik akan ditampilkan.
                        </div>
                        
                        <div class="row" id="dashboardLayoutCheckboxes">
                            @php
                                $dashboardWidgets = [
                                    'chartClaimJakarta' => 'Claim Jakarta',
                                    'chartClaimKarawang' => 'Claim Karawang',
                                    'chartClaimFrequency' => 'Frekuensi Claim (Total)',
                                    'chartJakarta' => 'Approval Jakarta (Bar/Line Chart)',
                                    'gauge-jakarta' => 'Approval Daily Jakarta (Gauge)',
                                    'chartKarawang' => 'Approval Karawang (Bar/Line Chart)',
                                    'gauge-karawang' => 'Approval Daily Karawang (Gauge)',
                                    'chartNgJakarta' => 'Monitoring Rate NG Jakarta',
                                    'chartNgKarawang' => 'Monitoring Rate NG Karawang',
                                    'productionJakarta' => 'Produksi Sub Assy Jakarta',
                                    'productionKarawang' => 'Produksi Sub Assy Karawang',
                                    'injectionJakarta' => 'Produksi Injection Jakarta',
                                    'injectionKarawang' => 'Produksi Injection Karawang',
                                    'chartContainer' => 'Approval [Plant] (Single View)',
                                    'gauge-total' => 'Approval Daily [Plant] (Single View)',
                                    'chartNgSingle' => 'Monitoring Rate NG [Plant] (Single View)',
                                    'productionSingle' => 'Produksi Sub Assy [Plant] (Single View)',
                                    'injectionSingle' => 'Produksi Injection [Plant] (Single View)',
                                    'monitoringPlating' => 'Produksi Plating',
                                    'monitoringPainting' => 'Produksi Painting',
                                    'monitoringCrossCutPlating' => 'Cross Cut Plating',
                                    'monitoringCrossCutPainting' => 'Cross Cut Painting',
                                    'monitoringDoubleTape' => 'Double Tape',
                                ];
                            @endphp

                            @foreach($dashboardWidgets as $widgetId => $widgetLabel)
                                <div class="col-md-6 mb-3">
                                    <div class="premium-setting-item d-flex align-items-center justify-content-between p-3 rounded-xl h-100" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                                        <div class="d-flex align-items-center">
                                            <div>
                                                <h6 class="mb-0 font-weight-bold text-dark" style="font-size: 0.9rem;">{{ $widgetLabel }}</h6>
                                                <small class="text-muted" style="font-size: 0.75rem;">ID: {{ $widgetId }}</small>
                                            </div>
                                        </div>
                                        <div class="custom-control custom-switch custom-switch-success custom-switch-md">
                                            <input type="checkbox" class="custom-control-input dashboard-layout-toggle" id="layout_{{ $widgetId }}" data-widget-id="{{ $widgetId }}" checked>
                                            <label class="custom-control-label" for="layout_{{ $widgetId }}"></label>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Header Dokumen -->
            <div class="tab-pane" id="header-dokumen" role="tabpanel" aria-labelledby="header-dokumen-tab">
                <div class="card shadow border-0 rounded-lg mb-4 slide-in">
                    <div class="card-header bg-white py-4 d-flex justify-content-between align-items-center border-bottom-0 px-4">
                        <div>
                            <h6 class="m-0 font-weight-bold text-dark mb-1" style="font-size: 1.1rem; letter-spacing: -0.3px;">Manajemen Header Dokumen</h6>
                            <p class="text-muted small mb-0">Kustomisasi No. Dokumen, Tgl. Terbit, Revisi, dan Halaman per Modul & Plant</p>
                        </div>
                        <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm btn-sm-modern h-100 py-2" id="btnAddDocumentHeader">
                            <i class="fas fa-plus mr-2"></i> Tambah Header
                        </button>
                    </div>
                    <div class="card-body px-4 pt-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle custom-table table-minimalist mb-0 w-100" id="documentHeadersTable">
                                <thead class="bg-light text-muted">
                                    <tr>
                                        <th class="font-weight-bold py-2 text-left small" style="text-transform: uppercase;">Modul / Laporan</th>
                                        <th class="font-weight-bold py-2 text-center small" style="text-transform: uppercase;">Plant</th>
                                        <th class="font-weight-bold py-2 text-left small" style="text-transform: uppercase;">No. Dokumen</th>
                                        <th class="font-weight-bold py-2 text-center small" style="text-transform: uppercase;">Tgl. Terbit</th>
                                        <th class="font-weight-bold py-2 text-center small" style="text-transform: uppercase;">Revisi / Tgl</th>
                                        <th class="font-weight-bold py-2 text-center small" style="text-transform: uppercase;">Halaman</th>
                                        <th class="font-weight-bold py-2 text-center small" style="text-transform: uppercase;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted small">Memuat data header dokumen...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 1: Manajemen Akun -->
            <div class="tab-pane" id="users" role="tabpanel" aria-labelledby="users-tab">
                <div class="card shadow border-0 rounded-lg mb-4 slide-in">
                    <div class="card-header bg-white py-3 border-bottom-0">
                        <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
                            <h6 class="m-0 font-weight-bold text-dark letter-spacing-1 font-size-sm mb-3 mb-md-0">Daftar Pengguna</h6>
                            
                            <div class="d-flex flex-column flex-sm-row gap-2 w-100 justify-content-end align-items-center" style="max-width: 550px;">
                                <div class="input-group rounded-pill overflow-hidden bg-white" style="border: 1px solid #e2e8f0; height: 38px;">
                                    <div class="input-group-prepend h-100">
                                        <span class="input-group-text bg-transparent border-0 text-muted px-3 h-100 d-flex align-items-center justify-content-center" id="basic-addon2">
                                            <i class="fas fa-search" style="color: #94a3b8;"></i>
                                        </span>
                                    </div>
                                    <input type="text" id="liveSearchUser" class="form-control bg-transparent border-0 font-size-sm shadow-none no-autoupper pl-0 h-100 d-flex align-items-center" placeholder="Cari pengguna..." aria-label="Search" aria-describedby="basic-addon2" style="color: #475569; padding-top: 0; padding-bottom: 0;">
                                </div>
                                
                                <div class="d-flex align-items-center gap-2 mt-2 mt-sm-0 ml-sm-2 flex-wrap flex-sm-nowrap">
                                    <button class="btn bg-white rounded-pill px-3 btn-sm-modern d-inline-flex align-items-center justify-content-center" data-toggle="modal" data-target="#modalImportUser" style="height: 38px; white-space: nowrap; border: 1px solid #cbd5e1; color: #64748b; font-weight: 500;">
                                        <i class="fas fa-upload fa-sm mr-2" style="color: #94a3b8;"></i> <span>Upload</span>
                                    </button>
                                    <a href="{{ route('admin.settings.users.export') }}" class="btn bg-white rounded-pill px-3 btn-sm-modern no-loader d-inline-flex align-items-center justify-content-center" style="height: 38px; white-space: nowrap; border: 1px solid #cbd5e1; color: #64748b; font-weight: 500;">
                                        <i class="fas fa-download fa-sm mr-2" style="color: #94a3b8;"></i> <span>Ekspor</span>
                                    </a>
                                    <button class="btn rounded-pill px-4 btn-sm-modern text-nowrap ml-sm-2 d-inline-flex align-items-center justify-content-center text-white" data-toggle="modal" data-target="#modalAddUser" style="height: 38px; background-color: #2d3748; border: none; font-weight: 500;">
                                        <i class="fas fa-user-plus fa-sm text-white-50 mr-2"></i> <span>Tambah Pengguna</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body pt-0">
                        <div class="table-responsive px-1">
                            <table class="table table-borderless align-middle custom-table table-minimalist mb-0 w-100" id="usersTable">
                                <thead class="bg-light rounded text-muted">
                                    <tr>
                                        <th width="35%" class="font-weight-bold pb-2 pt-3 text-left pl-4" style="border-radius: 10px 0 0 10px; font-size: 0.8rem; text-transform: uppercase;">Profil Pengguna</th>
                                        <th width="30%" class="font-weight-bold pb-2 pt-3 text-left" style="font-size: 0.8rem; text-transform: uppercase;">Otorisasi & Area</th>
                                        <th width="15%" class="font-weight-bold pb-2 pt-3 text-center" style="font-size: 0.8rem; text-transform: uppercase;">Status</th>
                                        <th width="20%" class="font-weight-bold pb-2 pt-3 text-center" style="border-radius: 0 10px 10px 0; font-size: 0.8rem; text-transform: uppercase;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($users as $user)
                                    <tr class="table-row-hover" style="border-bottom: 1px solid #f8f9fa;">
                                        <td class="pt-3 pb-3 pl-4">
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-modern shadow-sm mr-3">
                                                    {{ strtoupper(substr(!empty($user->initials) ? $user->initials : $user->name, 0, 2)) }}
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 font-weight-bold text-dark" style="font-size: 0.95rem;">{{ $user->name }}</h6>
                                                    <small class="text-muted" style="font-size: 0.8rem;">{{ $user->email }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="pt-3 pb-3">
                                            @php
                                                $roleColor = match(strtolower($user->role)) {
                                                    'admin' => '#4e73df',
                                                    'supervisor' => '#36b9cc',
                                                    'inspector' => '#1cc88a',
                                                    'manager', 'asst_manager' => '#f6c23e',
                                                    default => '#858796'
                                                };
                                            @endphp
                                            <div class="d-flex flex-column">
                                                <span class="font-weight-bold mb-1" style="font-size: 0.75rem; color: {{ $roleColor }}; text-transform: uppercase;">
                                                    <i class="fas fa-user-shield mr-1"></i> {{ $user->role ?? 'No Role' }}
                                                </span>
                                                <div class="small text-muted" style="font-size: 0.75rem;">
                                                    <i class="fas fa-map-marker-alt mr-1 text-danger"></i>
                                                    {{ ($user->plant && strtoupper($user->plant->name) !== 'TOTAL') ? str_replace(' / Head Office', '', $user->plant->name) : 'Semua Area (Global)' }}
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center pt-3 pb-3">
                                            <div class="custom-control custom-switch custom-switch-success custom-switch-md d-inline-block">
                                                <input type="checkbox" class="custom-control-input toggle-user-status" id="status{{ $user->id }}" data-id="{{ $user->id }}" {{ $user->is_active ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="status{{ $user->id }}"></label>
                                            </div>
                                        </td>
                                        <td class="text-center pt-3 pb-3">
                                            <div class="d-flex justify-content-center align-items-center gap-2">
                                                <button class="btn btn-sm btn-light rounded-circle shadow-sm edit-user mr-1" 
                                                    data-id="{{ $user->id }}" 
                                                    data-name="{{ $user->name }}" 
                                                    data-email="{{ $user->email }}" 
                                                    data-role="{{ $user->role }}" 
                                                    data-plant="{{ $user->plant_id }}" 
                                                    data-initials="{{ $user->initials }}"
                                                    data-toggle="tooltip" title="Edit Profil">
                                                    <i class="fas fa-pen text-primary" style="font-size: 0.75rem;"></i>
                                                </button>
                                                <button class="btn btn-sm btn-light rounded-circle shadow-sm reset-password mr-1" 
                                                    data-id="{{ $user->id }}" 
                                                    data-name="{{ $user->name }}" 
                                                    data-toggle="tooltip" title="Reset Sandi">
                                                    <i class="fas fa-key text-warning" style="font-size: 0.75rem;"></i>
                                                </button>
                                                <button class="btn btn-sm btn-light rounded-circle shadow-sm delete-user" 
                                                    data-id="{{ $user->id }}" 
                                                    data-name="{{ $user->name }}" 
                                                    data-toggle="tooltip" title="Hapus Akun">
                                                    <i class="fas fa-trash text-danger" style="font-size: 0.75rem;"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>



            <!-- Tab 3: Hak Akses Modul -->
            <div class="tab-pane" id="permissions" role="tabpanel" aria-labelledby="permissions-tab">
                <div class="card shadow border-0 rounded-lg mb-4 slide-in">
                    <div class="card-header bg-white py-4 d-flex flex-wrap justify-content-between align-items-center border-bottom-0 px-4">
                        <div>
                            <h6 class="m-0 font-weight-bold text-dark mb-1" id="permissionTitle" style="font-size: 1.1rem; letter-spacing: -0.3px;">Izin Modul</h6>
                            <p class="text-muted small mb-0" id="permissionSubtitle">Konfigurasi hak akses spesifik untuk setiap peran pengguna</p>
                        </div>
                        <div class="d-flex align-items-center mt-3 mt-md-0">
                            <!-- Mode Switcher -->
                            <div class="premium-input-group mr-2 mb-2 mb-md-0">
                                <span class="input-icon"><i class="fas fa-sliders-h"></i></span>
                                <select id="permissionMode" class="premium-input" style="min-width: 170px;">
                                    <option value="role">Berdasarkan Role</option>
                                    <option value="user">Berdasarkan User</option>
                                </select>
                            </div>

                            <!-- Role Selector -->
                            <div id="roleSelectorContainer" class="premium-input-group mr-2 mb-2 mb-md-0">
                                <span class="input-icon"><i class="fas fa-user-tag"></i></span>
                                <select id="roleSelector" class="premium-input" style="min-width: 150px;">
                                    @foreach($roles as $role)
                                    <option value="{{ $role }}" {{ $role == $selectedRole ? 'selected' : '' }}>{{ $role }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- User Selector -->
                            <div id="userSelectorContainer" class="premium-input-group mr-2 d-none mb-2 mb-md-0">
                                <span class="input-icon"><i class="fas fa-user"></i></span>
                                <select id="userSelector" class="premium-input" style="min-width: 220px;">
                                    <option value="">Pilih User...</option>
                                    @foreach($users->sortBy('name') as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->role }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <button type="button" id="savePermissions" class="btn btn-dark rounded-pill px-4 shadow-sm btn-sm-modern h-100 py-2">
                                <i class="fas fa-save mr-2"></i> Simpan
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-3" id="permissionAccordion">
                        @php
                            $parentMenus = \App\Models\AppMenu::whereNull('parent_id')->orderBy('order')->get();
                        @endphp

                        @foreach($parentMenus as $parent)
                        <div class="perm-module-card mb-3" data-module-id="{{ $parent->id }}">

                            {{-- Card Header --}}
                            <div class="perm-module-card-header"
                                 data-toggle="collapse"
                                 data-target="#perm-collapse-{{ $parent->id }}"
                                 aria-expanded="false"
                                 aria-controls="perm-collapse-{{ $parent->id }}">

                                <div class="d-flex align-items-center" style="min-width:0;">
                                    {{-- Power Toggle Button --}}
                                    <button type="button"
                                            class="module-master-toggle mr-3"
                                            data-menu-id="{{ $parent->id }}"
                                            title="Nonaktifkan seluruh modul">
                                        <i class="fas fa-power-off"></i>
                                    </button>

                                    {{-- Module Icon --}}
                                    <div class="perm-module-icon mr-3">
                                        <i class="{{ $parent->icon ?? 'fas fa-th-large' }}"></i>
                                    </div>

                                    {{-- Title --}}
                                    <div style="min-width:0;">
                                        <div class="perm-module-title">{{ $parent->name }}</div>
                                        @if($parent->children->isNotEmpty())
                                            <div class="perm-module-meta">
                                                <i class="fas fa-sitemap mr-1" style="font-size:0.6rem;"></i>
                                                {{ $parent->children->count() }} sub-modul
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="d-flex align-items-center">
                                    <span class="perm-module-status-badge mr-3" id="status-badge-{{ $parent->id }}">Aktif</span>
                                    <i class="fas fa-chevron-down perm-collapse-arrow collapsed-arrow"></i>
                                </div>
                            </div>

                            {{-- Card Body (Collapsible) --}}
                            <div id="perm-collapse-{{ $parent->id }}"
                                 class="collapse">
                                <div class="perm-module-card-body">

                                    {{-- Grid Header --}}
                                    <div class="permission-grid-header">
                                        <div>Modul / Sub-Modul</div>
                                        <div>View</div>
                                        <div>Input</div>
                                        <div>Edit/Hapus</div>
                                        <div>Approve</div>
                                        <div style="line-height:1.2;">Approve<br><small>Semua</small></div>
                                        <div>Export</div>
                                    </div>

                                    {{-- Permission rows (parent + children recursively) --}}
                                    @include('settings.partials.permission_row', [
                                        'menu'        => $parent,
                                        'level'       => 0,
                                        'ancestorIds' => [],
                                    ])
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>


            <!-- Tab: Header Dokumen -->
            <div class="tab-pane" id="header-dokumen" role="tabpanel" aria-labelledby="header-dokumen-tab">
                <div class="card shadow border-0 rounded-lg mb-4 slide-in">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom-0">
                        <div>
                            <h6 class="m-0 font-weight-bold text-dark letter-spacing-1 font-size-sm mb-1">Header Dokumen</h6>
                            <p class="text-muted small mb-0">Kustomisasi dinamis untuk data dokumen di berbagai halaman laporan</p>
                        </div>
                        <button type="button" class="btn btn-dark rounded-pill px-4 shadow-sm btn-sm-modern py-2" data-toggle="modal" data-target="#modalAddDocumentHeader">
                            <i class="fas fa-plus mr-2"></i> Tambah Kustomisasi
                        </button>
                    </div>
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <table class="table table-borderless align-middle custom-table table-minimalist mb-0 w-100" id="documentHeadersTable">
                                <thead class="bg-light text-muted">
                                    <tr>
                                        <th class="font-weight-bold py-2 text-left small" style="text-transform: uppercase;">Modul / Area</th>
                                        <th class="font-weight-bold py-2 text-left small" style="text-transform: uppercase;">No. Dokumen</th>
                                        <th class="font-weight-bold py-2 text-left small" style="text-transform: uppercase;">Tgl. Terbit</th>
                                        <th class="font-weight-bold py-2 text-left small" style="text-transform: uppercase;">Revisi / Tgl</th>
                                        <th class="font-weight-bold py-2 text-left small" style="text-transform: uppercase;">Halaman</th>
                                        <th class="font-weight-bold py-2 text-center small" style="text-transform: uppercase;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted small">Memuat data...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 4: Log Aktivitas -->
            <div class="tab-pane" id="activity-logs" role="tabpanel" aria-labelledby="activity-logs-tab">
                <div class="card shadow border-0 rounded-lg mb-4 slide-in">
                    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center border-bottom-0" style="gap: 8px;">
                        <h6 class="m-0 font-weight-bold text-dark">System Activity Logs</h6>
                        <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                            <input type="date" id="dateFromLogs" class="form-control form-control-sm border-0 shadow-sm" title="Dari Tanggal" style="width: 135px; font-size: 0.75rem;">
                            <span class="text-muted small">s/d</span>
                            <input type="date" id="dateToLogs" class="form-control form-control-sm border-0 shadow-sm" title="Sampai Tanggal" style="width: 135px; font-size: 0.75rem;">
                            <input type="text" id="searchLogs" class="form-control form-control-sm border-0 shadow-sm no-autoupper" placeholder="Cari log..." style="width: 190px; font-size: 0.75rem;">
                            <button type="button" id="refreshLogs" class="btn btn-sm btn-outline-dark rounded-pill px-3 shadow-sm btn-sm-modern">
                                <i class="fas fa-search mr-1"></i> Cari
                            </button>
                            <button type="button" id="resetLogs" class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-sm btn-sm-modern">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <table class="table table-borderless align-middle custom-table table-minimalist mb-0 w-100" id="activityLogsTable">
                                <thead class="bg-white">
                                    <tr>
                                        <th width="30%" class="text-dark font-weight-bold pb-3 text-center border-bottom-0">User</th>
                                        <th width="15%" class="text-dark font-weight-bold pb-3 text-center border-bottom-0">Actions</th>
                                        <th width="35%" class="text-dark font-weight-bold pb-3 text-center border-bottom-0">Activity</th>
                                        <th width="20%" class="text-dark font-weight-bold pb-3 text-center border-bottom-0">Time</th>
                                    </tr>
                                </thead>
                                <tbody id="activityLogsBody">
                                    <tr>
                                        <td colspan="4" class="text-center py-5">
                                            <div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div>
                                            Memuat data log...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div id="logsPagination" class="mt-4 d-flex justify-content-center"></div>
                    </div>
                </div>
            </div>

            @if(in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'superadmin', 'administrator']))
            <!-- Tab: Backup & Restore -->
            <div class="tab-pane" id="backup-restore" role="tabpanel" aria-labelledby="backup-restore-tab">
                <!-- Section 1: Full System Backup & Restore -->
                <div class="card shadow border-0 rounded-lg mb-4 slide-in">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom-0">
                        <div>
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-database text-warning mr-2"></i>Full System Backup & Restore</h6>
                            <small class="text-muted">Pencadangan dan pemulihan seluruh database (.sql)</small>
                        </div>
                        <button type="button" id="btnCreateFullBackup" class="btn btn-warning rounded-pill px-4 shadow-sm btn-sm-modern font-weight-bold">
                            <i class="fas fa-download mr-1"></i> Backup Database Now
                        </button>
                    </div>
                    <div class="card-body pt-0">
                        <!-- Backup Progress Bar Container (Hidden by default) -->
                        <div id="backupProgressContainer" class="p-3 mb-4 rounded-lg bg-light border border-warning d-none slide-in" style="border-left: 5px solid #f6c23e !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold text-dark small" id="backupProgressStatus">
                                    <i class="fas fa-spinner fa-spin text-warning mr-2"></i>Memulai proses backup database...
                                </span>
                                <span class="badge badge-warning px-2 py-1 font-weight-bold" id="backupProgressPercent">0%</span>
                            </div>
                            <div class="progress shadow-sm" style="height: 14px; border-radius: 7px; background-color: #e2e8f0;">
                                <div id="backupProgressBar" class="progress-bar bg-warning progress-bar-striped progress-bar-animated font-weight-bold text-dark" role="progressbar" style="width: 0%; font-size: 0.7rem;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                                <small id="backupProgressDetail"><i class="fas fa-info-circle mr-1 text-info"></i>Mohon tunggu, sedang memproses file cadangan database SQL...</small>
                                <small class="font-weight-bold"><i class="fas fa-database mr-1"></i>Database Backup</small>
                            </div>
                        </div>

                        <!-- Form Restore SQL -->
                        <div class="p-3 mb-4 rounded-lg bg-light border">
                            <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-upload text-primary mr-2"></i>Restore Database (.sql)</h6>
                            <p class="small text-muted mb-3">Unggah file backup .sql untuk mengembalikan seluruh isi database. <strong>Sistem secara otomatis akan membuat snapshot backup cadangan sebelum memulihkan data.</strong></p>
                            <form id="formRestoreFullBackup" class="ajax-form no-loader d-flex align-items-center flex-wrap" enctype="multipart/form-data">
                                @csrf
                                <input type="file" name="backup_file" id="backupSqlFile" accept=".sql,.txt" class="form-control-file border p-2 rounded bg-white mr-3 mb-2" required style="max-width: 400px;">
                                <button type="submit" id="btnRestoreFullBackup" class="btn btn-danger rounded-pill px-4 shadow-sm mb-2">
                                    <i class="fas fa-sync-alt mr-1"></i> Restore Database
                                </button>
                            </form>

                            <!-- Restore Progress Bar Container (Hidden by default) -->
                            <div id="restoreProgressContainer" class="p-3 mt-3 rounded-lg bg-white border border-danger d-none slide-in" style="border-left: 5px solid #e74a3b !important;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="font-weight-bold text-dark small" id="restoreProgressStatus">
                                        <i class="fas fa-spinner fa-spin text-danger mr-2"></i>Mempersiapkan proses restore...
                                    </span>
                                    <span class="badge badge-danger px-2 py-1 font-weight-bold" id="restoreProgressPercent">0%</span>
                                </div>
                                <div class="progress shadow-sm" style="height: 16px; border-radius: 8px; background-color: #e2e8f0;">
                                    <div id="restoreProgressBar" class="progress-bar bg-danger progress-bar-striped progress-bar-animated font-weight-bold text-white" role="progressbar" style="width: 0%; font-size: 0.72rem;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                                    <small id="restoreProgressDetail"><i class="fas fa-info-circle mr-1 text-info"></i>Mohon jangan menutup atau me-refresh halaman ini...</small>
                                    <small id="restoreElapsedTime" class="font-weight-bold">00:00</small>
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Riwayat Backup -->
                        <h6 class="font-weight-bold text-dark mb-3">Daftar File Backup Database</h6>
                        <div class="table-responsive">
                            <table class="table table-borderless custom-table table-minimalist w-100" id="tableBackups">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Nama File</th>
                                        <th>Tipe</th>
                                        <th>Ukuran</th>
                                        <th>Waktu Dibuat</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="bodyTableBackups">
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">Memuat file backup...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Per-Menu (Modular) Backup & Restore -->
                <div class="card shadow border-0 rounded-lg mb-4 slide-in">
                    <div class="card-header bg-white py-3 border-bottom-0">
                        <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-cubes text-info mr-2"></i>Per-Menu (Modular) Backup & Restore</h6>
                        <small class="text-muted">Pencadangan dan pemulihan terisolasi per fitur/modul tanpa mengganggu menu lainnya (JSON Format)</small>
                    </div>
                    <div class="card-body pt-0">
                        <div class="row">
                            <!-- Export Modul -->
                            <div class="col-md-6 mb-3">
                                <div class="p-3 rounded-lg border bg-light h-100">
                                    <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-file-export text-success mr-2"></i>Export Data Per-Menu</h6>
                                    <p class="small text-muted mb-3">Pilih modul yang ingin di-backup data tabelnya.</p>
                                    <form id="formExportModule" action="{{ url('admin/backup/export-module/sub_assy') }}" method="GET">
                                        <div class="form-group mb-3">
                                            <label class="small font-weight-bold text-dark">Pilih Modul</label>
                                            <select id="selectExportModule" class="form-control rounded-pill border-0 bg-white shadow-sm" onchange="document.getElementById('formExportModule').action = '{{ url('admin/backup/export-module') }}/' + this.value;">
                                                <option value="all">⭐ SEMUA MODUL & SEMUA DATA (Complete System JSON)</option>
                                                <option value="kakotora">Record Kakotora</option>
                                                <option value="sub_assy">Checksheet Sub-Assy</option>
                                                <option value="in_process">Checksheet In-Process</option>
                                                <option value="cross_cut">Checksheet Cross Cut</option>
                                                <option value="painting">Checksheet Painting</option>
                                                <option value="plating">Checksheet Plating</option>
                                                <option value="double_tape">Checksheet Double Tape</option>
                                                <option value="first_piece">First Piece Approval (FPA)</option>
                                                <option value="sortir">Checksheet Sortir</option>
                                                <option value="durability">Laporan Durability Plating</option>
                                                <option value="incoming">Data Incoming (Parts/Materials/Sub-Parts/Chemicals)</option>
                                                <option value="items">Master Items & Kategori</option>
                                                <option value="categories">Master Kategori</option>
                                                <option value="calibration">Alat Ukur & Kalibrasi</option>
                                                <option value="customer_claims">Customer Claims & Records</option>
                                                <option value="settings_system">Pengaturan Sistem & Layout</option>
                                                <option value="users">Data User & Hak Akses</option>
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm btn-block">
                                            <i class="fas fa-file-download mr-1"></i> Export Data Modul (.JSON)
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Import Modul -->
                            <div class="col-md-6 mb-3">
                                <div class="p-3 rounded-lg border bg-light h-100">
                                    <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-file-import text-primary mr-2"></i>Import / Restore Data Per-Menu</h6>
                                    <p class="small text-muted mb-3">Unggah file .JSON hasil export modul untuk mengembalikan data spesifik tersebut.</p>
                                    <form id="formImportModule" class="ajax-form no-loader" enctype="multipart/form-data">
                                        @csrf
                                        <div class="form-group mb-3">
                                            <label class="small font-weight-bold text-dark">File Modul (.JSON)</label>
                                            <input type="file" name="module_file" accept=".json" class="form-control-file border p-2 rounded bg-white w-100" required>
                                        </div>
                                        <button type="submit" id="btnImportModule" class="btn btn-primary rounded-pill px-4 shadow-sm btn-block">
                                            <i class="fas fa-upload mr-1"></i> Import Data Modul
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Riwayat Backup Per-Menu -->
                        <hr class="my-4">
                        <h6 class="font-weight-bold text-dark mb-3">Daftar File Backup Per-Menu (JSON)</h6>
                        <div class="table-responsive">
                            <table class="table table-borderless custom-table table-minimalist w-100" id="tableMenuBackups">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Nama File</th>
                                        <th>Tipe Modul</th>
                                        <th>Ukuran</th>
                                        <th>Waktu Dibuat</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="bodyTableMenuBackups">
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">Memuat file backup per-menu...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
    <!-- Modal Add User -->
    <div class="modal fade" id="modalAddUser" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg rounded-lg">
                <div class="modal-header bg-dark text-white border-0 py-3">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-user-plus mr-2"></i>Tambah Pengguna Baru</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formAddUser">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required placeholder="Contoh: Irfan Arfian">
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Alamat Email</label>
                            <input type="email" name="email" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required placeholder="email@perusahaan.com">
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Password</label>
                            <div class="password-field-wrapper">
                                <input type="password" name="password" autocomplete="new-password" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" placeholder="Opsional (Default: indoplat2526)">
                                <div class="password-toggle-icon">
                                    <i class="fas fa-eye"></i>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="small font-weight-bold text-dark mb-0">Role / Jabatan</label>
                                        <button type="button" class="btn btn-sm btn-link text-primary p-0 toggle-new-role" style="font-size: 0.7rem; font-weight: 600; text-decoration: none;" data-target="add"><i class="fas fa-plus mr-1"></i>Role Baru</button>
                                    </div>
                                    <div class="position-relative" id="role_container_add">
                                        <select name="role" id="add_role" class="form-control rounded-pill border-0 bg-light px-3" required>
                                            @foreach($roles as $role)
                                            <option value="{{ $role }}">{{ $role }}</option>
                                            @endforeach
                                        </select>
                                        <div class="input-group d-none" id="role_input_group_add">
                                            <input type="text" id="role_input_add" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" placeholder="Ketik nama role baru..." style="border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important;">
                                            <div class="input-group-append">
                                                <button class="btn btn-danger cancel-new-role" type="button" data-target="add" style="border-top-right-radius: 50rem; border-bottom-right-radius: 50rem; padding-left: 1rem; padding-right: 1rem;" title="Batal Tambah Role Baru"><i class="fas fa-times"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="small font-weight-bold text-dark">Lokasi Plant</label>
                                    <select name="plant_id" class="form-control rounded-pill border-0 bg-light px-3">
                                        <option value="">Global</option>
                                        @foreach($plants as $plant)
                                            @if(strtoupper($plant->name) !== 'TOTAL')
                                                <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold text-dark">Inisial (Opsional)</label>
                            <input type="text" name="initials" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" placeholder="Contoh: IA" maxlength="5">
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark rounded-pill px-4 shadow-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit User -->
    <div class="modal fade" id="modalEditUser" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg rounded-lg">
                <div class="modal-header bg-dark text-white border-0 py-3">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-user-edit mr-2"></i>Edit Pengguna</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formEditUser">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="id" id="edit_user_id">
                    <div class="modal-body p-4">
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Nama Lengkap</label>
                            <input type="text" name="name" id="edit_name" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required>
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Alamat Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required>
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Password Baru</label>
                            <div class="password-field-wrapper">
                                <input type="password" name="password" id="edit_password" autocomplete="new-password" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" placeholder="Biarkan kosong jika tidak ingin mengubah password">
                                <div class="password-toggle-icon">
                                    <i class="fas fa-eye"></i>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="small font-weight-bold text-dark mb-0">Role / Jabatan</label>
                                        <button type="button" class="btn btn-sm btn-link text-primary p-0 toggle-new-role" style="font-size: 0.7rem; font-weight: 600; text-decoration: none;" data-target="edit"><i class="fas fa-plus mr-1"></i>Role Baru</button>
                                    </div>
                                    <div class="position-relative" id="role_container_edit">
                                        <select name="role" id="edit_role" class="form-control rounded-pill border-0 bg-light px-3" required>
                                            @foreach($roles as $role)
                                            <option value="{{ $role }}">{{ $role }}</option>
                                            @endforeach
                                        </select>
                                        <div class="input-group d-none" id="role_input_group_edit">
                                            <input type="text" id="role_input_edit" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" placeholder="Ketik nama role baru..." style="border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important;">
                                            <div class="input-group-append">
                                                <button class="btn btn-danger cancel-new-role" type="button" data-target="edit" style="border-top-right-radius: 50rem; border-bottom-right-radius: 50rem; padding-left: 1rem; padding-right: 1rem;" title="Batal Tambah Role Baru"><i class="fas fa-times"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="small font-weight-bold text-dark">Lokasi Plant</label>
                                    <select name="plant_id" id="edit_plant_id" class="form-control rounded-pill border-0 bg-light px-3">
                                        <option value="">Global</option>
                                        @foreach($plants as $plant)
                                            @if(strtoupper($plant->name) !== 'TOTAL')
                                                <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold text-dark">Inisial (Opsional)</label>
                            <input type="text" name="initials" id="edit_initials" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" maxlength="5">
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark rounded-pill px-4 shadow-sm">Perbarui Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Reset Password -->
    <div class="modal fade" id="modalResetPassword" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
            <div class="modal-content border-0 shadow-lg rounded-lg">
                <div class="modal-body p-4 text-center">
                    <div class="icon-circle bg-soft-warning text-warning mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fas fa-key"></i>
                    </div>
                    <h5 class="font-weight-bold text-dark mb-2">Reset Password?</h5>
                    <p class="small text-muted mb-4">Password user <strong id="reset_user_name"></strong> akan direset menjadi default: <b>password123</b></p>
                    
                    <button type="button" id="confirmResetPassword" class="btn btn-dark btn-block rounded-pill shadow-sm font-weight-bold mb-2">Ya, Reset Sekarang</button>
                    <button type="button" class="btn btn-outline-light btn-block rounded-pill text-muted small" data-dismiss="modal">Batalkan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add Next Process -->
    <div class="modal fade" id="modalAddNextProcess" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg rounded-lg">
                <div class="modal-header bg-dark text-white border-0 py-3">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-plus mr-2"></i>Tambah Next Process</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formAddNextProcess">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Nama Proses</label>
                            <input type="text" name="name" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required placeholder="Contoh: CRUSHING">
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Plant</label>
                            <select name="plant_id" class="form-control rounded-pill border-0 bg-light px-3" required>
                                @foreach($plants as $plant)
                                    @if(strtoupper($plant->name) !== 'TOTAL')
                                        <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Modul</label>
                            <select name="module" class="form-control rounded-pill border-0 bg-light px-3" required>
                                <option value="">-- Pilih Modul --</option>
                                @foreach($qcModules as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold text-dark">Urutan (Order)</label>
                            <input type="number" name="order" class="form-control rounded-pill border-0 bg-light px-3" value="0">
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark rounded-pill px-4 shadow-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Next Process -->
    <div class="modal fade" id="modalEditNextProcess" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg rounded-lg">
                <div class="modal-header bg-dark text-white border-0 py-3">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-pen mr-2"></i>Edit Next Process</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formEditNextProcess">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="id" id="edit_process_id">
                    <div class="modal-body p-4">
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Nama Proses</label>
                            <input type="text" name="name" id="edit_process_name" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required>
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Plant</label>
                            <select name="plant_id" id="edit_process_plant_id" class="form-control rounded-pill border-0 bg-light px-3" required>
                                @foreach($plants as $plant)
                                    @if(strtoupper($plant->name) !== 'TOTAL')
                                        <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Modul</label>
                            <select name="module" id="edit_process_module" class="form-control rounded-pill border-0 bg-light px-3" required>
                                @foreach($qcModules as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold text-dark">Urutan (Order)</label>
                            <input type="number" name="order" id="edit_process_order" class="form-control rounded-pill border-0 bg-light px-3">
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark rounded-pill px-4 shadow-sm">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add Measuring Tool -->
    <div class="modal fade" id="modalAddMeasuringTool" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg rounded-xl overflow-hidden" style="border-radius: 12px;">
                <div class="modal-header bg-dark text-white border-0 py-3 px-4">
                    <h5 class="modal-title font-weight-bold" style="font-size: 1rem;">
                        Tambah Alat Ukur Plant
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formAddMeasuringTool">
                    @csrf
                    <div class="modal-body p-4" style="background: #f8fafc;">
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-gray-700">Plant <span class="text-danger">*</span></label>
                            <select name="plant_id" id="add_mt_plant_id" class="form-control form-control-sm border-0 shadow-sm" required>
                                @foreach($plants as $plant)
                                    @if(strtoupper($plant->name) !== 'TOTAL')
                                        <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-gray-700">Nama Alat Ukur <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="add_mt_name" class="form-control form-control-sm border-0 shadow-sm font-weight-bold text-uppercase" required placeholder="Contoh: DIGIMATIC CALIPER / CHECKING FIXTURE">
                        </div>

                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-gray-700">
                                No. Seri Fisik (Serial Number)
                            </label>
                            <input type="text" name="serial_number" id="add_mt_serial" class="form-control form-control-sm border-0 shadow-sm font-weight-bold text-primary" placeholder="Contoh: 54A05051 (JKT) / 5TA05048 (KRW)">
                            <small class="text-muted d-block mt-1">Akan tampil otomatis di index checksheet: <em>Digimatic Caliper (54A05051)</em></small>
                        </div>

                        <div class="row">
                            <div class="col-md-8 form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Kategori Input Dimensi <span class="text-danger">*</span></label>
                                <select name="category" id="add_mt_category" class="form-control form-control-sm border-0 shadow-sm font-weight-bold" required>
                                    <option value="numeric">Pengukuran Angka (Numeric / Min - Max)</option>
                                    <option value="ok_ng">Cukup OK / NG (Judgment / Fixture / Jig)</option>
                                </select>
                                <small class="text-muted d-block mt-1">
                                    Pilih <strong>OK / NG</strong> jika part hanya cukup di-cek status fitting tanpa input angka.
                                </small>
                            </div>
                            <div class="col-md-4 form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Urutan</label>
                                <input type="number" name="order_no" id="add_mt_order" class="form-control form-control-sm border-0 shadow-sm" value="0">
                            </div>
                        </div>

                        <div class="custom-control custom-switch mt-2">
                            <input type="checkbox" class="custom-control-input" id="add_mt_active" name="is_active" value="1" checked>
                            <label class="custom-control-label small font-weight-bold text-dark" for="add_mt_active">Aktifkan alat ukur ini pada form dropdown checksheet</label>
                        </div>
                    </div>
                    <div class="modal-footer bg-white border-top py-3 px-4">
                        <button type="button" class="btn btn-light border rounded-pill px-4" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm font-weight-bold">
                            <i class="fas fa-save mr-1"></i> Simpan Alat Ukur
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Measuring Tool -->
    <div class="modal fade" id="modalEditMeasuringTool" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg rounded-xl overflow-hidden" style="border-radius: 12px;">
                <div class="modal-header bg-dark text-white border-0 py-3 px-4">
                    <h5 class="modal-title font-weight-bold" style="font-size: 1rem;">
                        Edit Alat Ukur Plant
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formEditMeasuringTool">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="id" id="edit_mt_id">
                    <div class="modal-body p-4" style="background: #f8fafc;">
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-gray-700">Plant <span class="text-danger">*</span></label>
                            <select name="plant_id" id="edit_mt_plant_id" class="form-control form-control-sm border-0 shadow-sm" required>
                                @foreach($plants as $plant)
                                    @if(strtoupper($plant->name) !== 'TOTAL')
                                        <option value="{{ $plant->id }}">{{ $plant->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-gray-700">Nama Alat Ukur <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_mt_name" class="form-control form-control-sm border-0 shadow-sm font-weight-bold text-uppercase" required>
                            <small class="text-muted d-block mt-1">Perubahan nama akan otomatis tersinkronisasi ke Master Item plant ini.</small>
                        </div>

                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-gray-700">
                                No. Seri Fisik (Serial Number)
                            </label>
                            <input type="text" name="serial_number" id="edit_mt_serial" class="form-control form-control-sm border-0 shadow-sm font-weight-bold text-primary">
                            <small class="text-muted d-block mt-1">Contoh: <code>54A05051</code> untuk Jakarta / <code>5TA05048</code> untuk Karawang.</small>
                        </div>

                        <div class="row">
                            <div class="col-md-8 form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Kategori Input Dimensi <span class="text-danger">*</span></label>
                                <select name="category" id="edit_mt_category" class="form-control form-control-sm border-0 shadow-sm font-weight-bold" required>
                                    <option value="numeric">Pengukuran Angka (Numeric / Min - Max)</option>
                                    <option value="ok_ng">Cukup OK / NG (Judgment / Fixture / Jig)</option>
                                </select>
                                <small class="text-muted d-block mt-1">
                                    Pilih <strong>OK / NG</strong> jika part hanya cukup di-cek status fitting tanpa input angka.
                                </small>
                            </div>
                            <div class="col-md-4 form-group mb-3">
                                <label class="small font-weight-bold text-gray-700">Urutan</label>
                                <input type="number" name="order_no" id="edit_mt_order" class="form-control form-control-sm border-0 shadow-sm">
                            </div>
                        </div>

                        <div class="custom-control custom-switch mt-2">
                            <input type="checkbox" class="custom-control-input" id="edit_mt_active" name="is_active" value="1">
                            <label class="custom-control-label small font-weight-bold text-dark" for="edit_mt_active">Aktifkan alat ukur ini pada form dropdown checksheet</label>
                        </div>
                    </div>
                    <div class="modal-footer bg-white border-top py-3 px-4">
                        <button type="button" class="btn btn-light border rounded-pill px-4" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm font-weight-bold">
                            <i class="fas fa-save mr-1"></i> Perbarui Alat Ukur
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add/Edit Document Header -->
    <div class="modal fade" id="modalAddDocumentHeader" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg rounded-lg">
                <div class="modal-header bg-dark text-white border-0 py-3">
                    <h5 class="modal-title font-weight-bold" id="documentHeaderModalTitle"><i class="fas fa-file-alt mr-2"></i>Kustomisasi Header Dokumen</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formDocumentHeader">
                    @csrf
                    <input type="hidden" name="id" id="doc_header_id">
                    <div class="modal-body p-4">
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Pilih Modul / Laporan</label>
                            <select name="key" id="doc_header_key" class="form-control rounded-pill border-0 bg-light px-3 d-none" style="display: none !important;" required>
                                <option value="">-- Pilih Modul / Laporan --</option>
                                <option value="master_data">Master Data Item</option>
                                @foreach($qcModules as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">Pilih Plant / Area</label>
                            <select name="plant_code" id="doc_header_plant_code" class="form-control rounded-pill border-0 bg-light px-3" required>
                                <option value="">-- Pilih Plant --</option>
                                <option value="jakarta">Jakarta</option>
                                <option value="karawang">Karawang</option>
                            </select>
                        </div>
                        
                        <hr class="my-4" style="border-top: 1px dashed #e2e8f0;">
                        
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark">No. Dokumen</label>
                            <input type="text" name="no_dokumen" id="doc_header_no_dokumen" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required placeholder="Contoh: QC-KRW-F-0213">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="small font-weight-bold text-dark">Tgl. Terbit</label>
                                    <input type="text" name="tgl_terbit" id="doc_header_tgl_terbit" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required placeholder="Contoh: 25/03/2015">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="small font-weight-bold text-dark">Revisi / Tgl</label>
                                    <input type="text" name="revisi" id="doc_header_revisi" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required placeholder="Contoh: 3 / 22/12/2025">
                                </div>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold text-dark">Halaman</label>
                            <input type="text" name="halaman" id="doc_header_halaman" class="form-control rounded-pill border-0 bg-light px-3 no-autoupper" required placeholder="Contoh: 1 / 1" value="1 / 1">
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark rounded-pill px-4 shadow-sm">Simpan Kustomisasi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <!-- Modal Import User -->
    <div class="modal fade" id="modalImportUser" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 1060;">
        <div class="modal-dialog modal-dialog-centered" role="document" style="z-index: 1061; pointer-events: auto;">
            <div class="card shadow border-0 rounded-lg w-100 slide-up border-left-primary" style="z-index: 1062; pointer-events: auto;">
                <div class="card-header bg-white py-3 d-flex align-items-center border-bottom-0">
                    <div class="bg-light p-2 rounded-circle mr-3">
                        <i class="fas fa-file-import text-primary"></i>
                    </div>
                    <h6 class="m-0 font-weight-bold text-dark">Upload Konfigurasi User</h6>
                    <button type="button" class="close ml-auto" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('admin.settings.users.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4 pt-0" style="pointer-events: auto; position: relative; z-index: 1063;">
                        <div class="mb-4 text-center">
                            <i class="fas fa-file-csv fa-4x text-light mb-3"></i>
                            <p class="small text-muted mb-0 font-weight-500">Pilih file CSV hasil ekspor untuk mengupdate data user secara otomatis.</p>
                        </div>
                        <div class="form-group mb-0" style="pointer-events: auto; position: relative; z-index: 1064;">
                            <label class="font-weight-bold text-dark">File CSV</label>
                            <input type="file" name="file" id="importFile" accept=".csv,text/csv" class="form-control-file border p-2 rounded bg-light" required style="cursor: pointer; position: relative; z-index: 1065; pointer-events: auto !important;">
                        </div>
                        <div class="alert alert-info border-0 rounded-lg small mb-0 mt-3 shadow-sm bg-light">
                            <i class="fas fa-info-circle mr-2 text-info"></i>
                            <span class="text-dark"><strong>Tips:</strong> Gunakan file hasil **Ekspor Konfigurasi** sebagai template agar format data tetap konsisten.</span>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0" style="pointer-events: auto;">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark rounded-pill px-4 shadow-sm">Upload & Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
    window.settingsConfig = {
        var_0: "{{ url('admin/settings/menus') }}",
        var_1: '{{ csrf_token() }}',
        var_2: "{{ route("admin.settings.menus.order") }}",
        var_3: "{{ route("admin.settings.permissions") }}",
        var_4: "{{ route("admin.settings.permissions.save") }}",
        var_5: "{{ url('admin/settings/users') }}",
        var_6: "{{ route("admin.settings.users.store") }}",
        var_7: "{{ route('admin.settings.activity_logs') }}",
        var_8: "{{ route('admin.settings.general.update') }}",
        var_9: "{{ route('admin.settings.next-processes.store') }}",
        var_10: "{{ url('admin/settings/next-processes') }}",
        var_11: "{{ route('admin.settings.dashboard-layouts') }}",
        var_12: "{{ route('admin.settings.dashboard-layouts.save') }}",
        var_13: "{{ route('admin.settings.document-headers') }}",
        var_14: "{{ route('admin.settings.document-headers.store') }}",
        var_15: "{{ url('admin/settings/document-headers') }}",
        var_backup: "{{ url('admin/backup') }}",
        var_mt_store: "{{ route('admin.settings.measuring-tools.store') }}",
        var_mt_url: "{{ url('admin/settings/measuring-tools') }}",
        var_mt_sync: "{{ route('admin.settings.measuring-tools.sync-items') }}",
    };
</script>

    <script src="{{ asset('js/vendor/moment.min.js') }}"></script>
    <script src="{{ asset('js/vendor/Sortable.min.js') }}"></script>
    <script src="{{ asset('js/vendor/moment-id.min.js') }}"></script>
    <script src="{{ asset('js/vendor/item-search.js') }}?v=1.4"></script>
    <script src="{{ asset('js/settings/index.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('js/settings/measuring-tools.js') }}?v={{ time() }}"></script>
@endpush
