@extends('layouts.admin')

@section('title', 'Input Data Checksheet')

@section('content')



    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-body">
            @php
                $plant = $plant ?? request('plant') ?? auth()->user()->plant_id;
                $plantCode = (is_string($plant) && strlen($plant) > 30) ? \App\Models\Plant::where('id', $plant)->value('code') : (string) $plant;
                $plantCode = strtolower($plantCode ?: 'karawang');

                $docHeader = \App\Models\GeneralSetting::getDocHeader('cross_cut', $plantCode, [
                    'no_dokumen' => 'QC-KRW-F-0204',
                    'tgl_terbit' => '01/01/2026',
                    'revisi' => '0',
                    'halaman' => '- / -'
                ]);
            @endphp

            <div class="mb-3">
                <table style="width:100%; border-collapse:collapse; border: 1px solid #dee2e6;">
                    <tr>
                        <td style="width:75px; border:1px solid #dee2e6; padding:5px; text-align:center; vertical-align:middle;">
                            <img src="{{ asset('master item/ipp.jpg') }}" alt="IPP Logo" style="max-width:58px; max-height:44px; object-fit:contain;">
                        </td>
                        <td style="border:1px solid #dee2e6; border-left:none; padding:5px 8px; text-align:center; vertical-align:middle;">
                            <h1 class="mb-0 font-weight-bold text-uppercase text-gray-800" style="font-size:0.85rem; letter-spacing:0.3px;">
                                CHECK SHEET CROSS CUT TEST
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
                                                <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:700; color:#212529; white-space:nowrap;">{{ $docHeader['no_dokumen'] }}</td>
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
                                                <tr>
                                                    <td rowspan="3" style="border:1px solid #dee2e6; padding:2px; vertical-align:middle; text-align:center; width:28px;">
                                                        <div style="writing-mode:vertical-rl; transform:rotate(180deg); -webkit-transform:rotate(180deg); white-space:nowrap; font-size:0.58rem; font-weight:400; margin:0 auto; color:#6c757d;">
                                                            06-Jan-26
                                                        </div>
                                                    </td>
                                                    <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                        @if(in_array(strtolower($plantCode ?? 'karawang'), ['jakarta', 'jkt']))
                                                            <img src="{{ asset('signatures/suli.png') }}" alt="Masuli" style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                                        @else
                                                            <img src="{{ asset('signatures/arif.png') }}" alt="Arief H" style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                                        @endif
                                                    </td>
                                                    <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                        <img src="{{ asset('signatures/iwan.png') }}" alt="Iwan S" style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                                    </td>
                                                    <td style="border:1px solid #dee2e6; padding:4px; vertical-align:middle; height:58px; background:#fff; text-align:center;">
                                                        <img src="{{ asset('signatures/desti.png') }}" alt="Desti K" style="max-height:68px; max-width:130px; object-fit:contain; mix-blend-mode:multiply; transform:scale(1.35); transform-origin:center;">
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">{{ in_array(strtolower($plantCode ?? 'karawang'), ['jakarta', 'jkt']) ? 'Masuli' : 'Arief H' }}</td>
                                                    <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">Iwan S</td>
                                                    <td style="border:1px solid #dee2e6; padding:2px 6px; font-weight:600; font-size:0.63rem; color:#212529; white-space:nowrap;">Desti K</td>
                                                </tr>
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

            <form action="{{ route('cross_cut.store') }}" method="POST" enctype="multipart/form-data" id="checksheetForm" novalidate>
                @csrf
                <input type="hidden" name="plant" value="{{ $plant }}">
                <div class="table-responsive">
                    <table class="table" id="checksheetTable" width="100%" cellspacing="0">
                        <thead>
                            <tr class="text-center">

                                <th>Item Part</th>
                                <th>Tanggal, Shift &amp; Meja</th>
                                <th>Hasil Cross Cut</th>
                                <th>Bak No</th>
                                <th>Posisi Remark (Judgement / No Lot QC)</th>
                                <th>Result Remark</th>
                                <th>Inisial QC</th>
                                <th>DESCRIPTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>

                                <!-- Item Part -->
                                <td class="align-middle" style="min-width: 150px;">
                                    <div class="form-group mb-2">
                                        <label class="font-weight-bold">Kode SAP</label>
                                        <input type="text" class="form-control" id="sapCodeInput"
                                            placeholder="Ketik Kode SAP..." style="min-width: 150px;">
                                        <small class="text-muted">Auto-select item berdasarkan SAP code</small>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="font-weight-bold">Item Part</label>
                                        <select class="form-control" id="item_id" name="item_id" required>
                                            <option value="" disabled selected style="font-weight: bold; color: #6c757d;">
                                                Pilih Item Part</option>
                                            @foreach($items as $item)
                                                <option value="{{ $item->id }}"
                                                    data-image="{{ $item->image_path ? asset($item->image_path) : '' }}"
                                                    data-file="{{ $item->file_path ? route('items.pdf', $item->id) : '' }}"
                                                    data-files="{{ json_encode($item->file_paths ?? ($item->file_path ? [$item->file_path] : [])) }}"
                                                    data-similar="{{ $item->similar_part_file_path ? route('items.pdf', ['id' => $item->id, 'index' => 'similar']) : '' }}"
                                                    data-name="{{ $item->name }}"
                                                    data-part-number="{{ $item->part_number ?? '' }}"
                                                    data-customer="{{ $item->customer ?? '' }}"
                                                    data-description="{{ $item->description ?? '' }}"
                                                    data-sap-code="{{ $item->sap_code ?? '' }}">
                                                    {{ $item->name }} ({{ $item->part_number ?? '-' }})
                                                    {{ $item->sap_code ? '- SAP: ' . $item->sap_code : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>
                                <!-- Tanggal & Shift Produksi / QC -->
                                <td class="align-middle" style="min-width: 180px;">
                                    <div class="form-group mb-2">
                                        <label>Tgl. & Shift Produksi</label>
                                        <div class="input-group">
                                            <input type="date" class="form-control" name="production_date" id="productionDateInput"
                                                value="{{ $defaultDate }}" required>
                                            <select class="form-control" name="production_shift" id="productionShiftInput" required>
                                                <option value="1" {{ ($defaultShift ?? 1) == 1 ? 'selected' : '' }}>Shift 1
                                                </option>
                                                <option value="2" {{ ($defaultShift ?? 1) == 2 ? 'selected' : '' }}>Shift 2
                                                </option>
                                                <option value="3" {{ ($defaultShift ?? 1) == 3 ? 'selected' : '' }}>Shift 3
                                                </option>
                                            </select>
                                        </div>
                                        <input type="text" class="form-control form-control-sm mt-1" name="no_lot" id="productionNoLotInput"
                                            placeholder="No Lot Produksi..." inputmode="numeric" pattern="[0-9]*" autocomplete="off"
                                            data-check-lot-url="{{ route('cross_cut.check_lot_conflict') }}"
                                            data-module-label="Cross Cut" required>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label>Tgl. & Shift QC</label>
                                        <div class="input-group">
                                            <input type="date" class="form-control" name="qc_date"
                                                value="{{ $defaultDate }}" required>
                                            <select class="form-control" name="qc_shift" id="qcShiftInput" required>
                                                <option value="1" {{ ($defaultShift ?? 1) == 1 ? 'selected' : '' }}>Shift 1
                                                </option>
                                                <option value="2" {{ ($defaultShift ?? 1) == 2 ? 'selected' : '' }}>Shift 2
                                                </option>
                                                <option value="3" {{ ($defaultShift ?? 1) == 3 ? 'selected' : '' }}>Shift 3
                                                </option>
                                            </select>
                                        </div>
                                        </div>
                                    </div>
                                    <div class="form-group mb-0 mt-2">
                                        <label>Meja</label>
                                        <select class="form-control" name="line" id="lineSelect" required>
                                            <option value="" disabled selected>Pilih Meja</option>
                                            @foreach (range(1, 12) as $i)
                                                <option value="{{ $i }}">Meja {{ $i }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>
                                <!-- Hasil Cross Cut (Gambar) -->
                                <td class="align-middle text-center">
                                    <label for="image" class="mb-2 d-block">Ambil Gambar</label>
                                    <!-- Input file tersembunyi -->
                                    <input type="file" class="d-none" id="image" name="image" accept="image/*"
                                        capture="environment">
                                    <!-- Tombol kustom untuk memicu input file -->
                                    <button type="button" class="btn btn-primary btn-block mb-2" id="captureBtn">
                                        <i class="fas fa-camera"></i> <span id="captureBtnText">Buka Kamera / Pilih
                                            Foto</span>
                                    </button>
                                    <!-- Tombol pratinjau -->
                                    <button type="button" id="previewBtn" class="btn btn-info btn-sm btn-block"
                                        style="display: none;">
                                        <i class="fas fa-eye"></i> Preview Foto
                                    </button>
                                    <!-- Tampilan nama file -->
                                    <small id="fileName" class="text-muted d-block"></small>
                                </td>
                                <!-- No Bak -->
                                <td class="align-middle" style="min-width: 150px;">
                                    <div class="form-group mb-2"><label>Catalyst</label><input type="text"
                                            class="form-control" name="chemical_catalyst" id="chemicalCatalystInput"></div>
                                    <div class="form-group mb-0"><label>Copper</label><input type="text" class="form-control"
                                            name="chemical_abu" id="chemicalCopperInput"></div>
                                </td>
                                <!-- Posisi Remark -->
                                <td class="align-middle" style="min-width: 120px;">
                                    <div class="form-group mb-2">
                                        <label>Judgment</label>
                                        <select class="form-control" name="position_remark_judgment" required>
                                            <option value="OK">OK</option>
                                            <option value="NG">NG</option>
                                        </select>
                                     </div>
                                    <div class="form-group mb-0">
                                        <label>No Lot QC</label>
                                        <div class="position-relative">
                                            <input type="text" class="form-control" name="position_remark_no_lot" id="noLotInput" placeholder="..." autocomplete="off" required>
                                            <small id="noLotHint" class="text-muted d-none" style="font-size:11px;"></small>
                                        </div>
                                    </div>
                                    <div class="form-group mb-0 mt-2">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="visualOkCheck" name="visual_ok" value="1">
                                            <label class="custom-control-label" for="visualOkCheck">Visual 100% OK</label>
                                        </div>
                                    </div>
                                </td>
                                <!-- Result Remark -->
                                <td class="align-middle">
                                    <div class="position-relative">
                                        <input type="text" class="form-control" name="result_remark" id="resultRemarkInput"
                                            placeholder="..." autocomplete="off">
                                        <small id="remarkHint" class="text-muted d-none" style="font-size:11px;"></small>
                                    </div>
                                </td>
                                <!-- Inisial QC -->
                                <td class="align-middle">
                                    <input type="text" class="form-control text-center" name="operator_initials" id="operatorInitialsInput"
                                        placeholder="Inisial" value="{{ auth()->user()->initials ?? '' }}" required>
                                </td>
                                <!-- Keterangan -->
                                <td class="align-middle" style="min-width: 320px;">
                                    <div class="form-group mb-2" id="nextProsesContainer" style="display: none;">
                                        <label for="nextProses" class="font-weight-bold text-danger">Next
                                            Proses:</label>
                                        <select class="form-control" id="nextProses" name="next_proses">
                                            <option value="">-- Pilih Next Proses --</option>
                                            @foreach($nextProcesses as $opt)
                                                <option value="{{ $opt->name }}">{{ $opt->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <textarea class="form-control" name="keterangan" id="keteranganInput" rows="6"
                                        style="min-height:140px; min-width:300px; width:100%; resize:both;"></textarea>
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
                            <i class="fas fa-save fa-sm"></i> Simpan Data
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Bagian Tampilan PDF -->
    <div class="card shadow mb-4" id="pdfDisplaySection">
        <div class="card-header py-3 bg-light">
            <h6 class="m-0 font-weight-bold text-primary">STANDARD</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-dark mb-0">TSH6504 G-S (30&deg;)</h6>
                        <div class="d-flex align-items-center">
                            <!-- Kontrol Zoom -->
                            <div class="btn-group mr-2">
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="zoomOutStandard"
                                    title="Zoom Out">
                                    <i class="fas fa-search-minus"></i>
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="zoomResetStandard"
                                    title="Reset Zoom">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="zoomInStandard"
                                    title="Zoom In">
                                    <i class="fas fa-search-plus"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center standard-nav-controls" style="display:none;">
                                <button type="button" class="btn btn-xs btn-dark mr-1" id="prevStandardPage"
                                    title="Previous Page">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <span id="standardPageInfo" class="small mx-1">P 1/1</span>
                                <button type="button" class="btn btn-xs btn-dark ml-1" id="nextStandardPage"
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
                            <a id="downloadStandardBtn" class="btn btn-sm btn-success" href="#" download title="Download Standard PDF" style="display:none;">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    </div>
                    <div id="standardPdfContainer" class="rounded border"
                        style="height: 800px; position: relative; background-color: #eee; overflow: auto;">
                        <div id="standardPdfPlaceholder"
                            class="h-100 d-flex flex-column align-items-center justify-content-center text-muted p-4 text-center">
                            <i class="fas fa-file-pdf fa-3x mb-3"></i>
                            <p class="mb-0">Pilih Item untuk menampilkan Standard PDF</p>
                        </div>
                        <canvas id="standardPdfCanvas" class="d-none" style="margin: 0 auto;"></canvas>
                        <div id="standardPdfLoading" class="h-100 d-none align-items-center justify-content-center">
                            <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-dark mb-0">JIS H 8502 (70&deg;)</h6>
                        <div class="d-flex align-items-center">
                            <!-- Kontrol Zoom Similar -->
                            <div class="btn-group mr-2">
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="zoomOutSimilar"
                                    title="Zoom Out">
                                    <i class="fas fa-search-minus"></i>
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="zoomResetSimilar"
                                    title="Reset Zoom">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="zoomInSimilar"
                                    title="Zoom In">
                                    <i class="fas fa-search-plus"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center similar-nav-controls" style="display:none;">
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
                            <p class="mb-0">Pilih Item untuk menampilkan Similar PDF</p>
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

    <!-- Modal Pratinjau Gambar (untuk hasil Cross Cut) -->
    <div class="modal fade" id="imagePreviewModal" tabindex="-1" role="dialog" aria-labelledby="imagePreviewModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imagePreviewModalLabel">Image Preview</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <img id="previewImage" src="" class="img-fluid" alt="Image Preview">
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Gambar (untuk Gambar Standar) -->
    <div class="modal fade" id="imageModal" tabindex="-1" role="dialog" aria-labelledby="imageModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel">STANDARD (Image)</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-center mb-2">
                        <button type="button" class="btn btn-primary btn-sm mr-2" id="zoomIn">
                            <i class="fas fa-search-plus"></i> Zoom In
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm mr-2" id="zoomReset">
                            <i class="fas fa-sync-alt"></i> Reset
                        </button>
                        <button type="button" class="btn btn-primary btn-sm" id="zoomOut">
                            <i class="fas fa-search-minus"></i> Zoom Out
                        </button>
                    </div>
                    <div class="text-center" style="overflow: auto; max-height: 70vh;">
                        <img id="modalImage" src="" class="img-fluid mb-3" alt="Detail Gambar"
                            style="transition: transform 0.2s ease;">
                    </div>
                    <div class="text-center">
                        <h5 id="modalTitle" class="font-weight-bold"></h5>
                        <p id="modalDescription"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal PDF (untuk Standar PDF) -->
    <div class="modal fade" id="pdfModal" tabindex="-1" role="dialog" aria-labelledby="pdfModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document" style="max-width: 90%;">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="pdfModalLabel">STANDARD (PDF)</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-center mb-2 align-items-center flex-wrap">
                        <div class="mr-3 mb-2">
                            <button type="button" class="btn btn-dark btn-sm" id="prevPdf">
                                <i class="fas fa-file-pdf"></i> <i class="fas fa-arrow-left"></i>
                            </button>
                            <span id="pdfInfo" class="mx-2 font-weight-bold">File 1 of ?</span>
                            <button type="button" class="btn btn-dark btn-sm" id="nextPdf">
                                <i class="fas fa-arrow-right"></i> <i class="fas fa-file-pdf"></i>
                            </button>
                        </div>
                        <div class="mr-3 mb-2 border-left pl-3">
                            <button type="button" class="btn btn-secondary btn-sm" id="prevPage">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <span id="pageInfo" class="mx-2">Page 1 of ?</span>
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
                    <div class="text-center bg-dark" style="overflow: auto; max-height: 80vh;">
                        <canvas id="the-canvas" style="border: 1px solid black; direction: ltr;"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/pdf.min.js') }}"></script>
    <script src="{{ asset('js/vendor/item-search.js') }}"></script>
    <script src="{{ asset('js/checksheet/cross-cut.js') }}?v={{ time() }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            window.initCrossCutCreate({
                pdfWorkerSrc: "{{ asset('js/vendor/pdf.worker.min.js') }}",
                pdfUrlPattern: "{{ route('items.pdf', ['id' => 'ID_PLACEHOLDER', 'index' => 'INDEX_PLACEHOLDER']) }}"
            });
            window.initItemSearch('item_id');

            // --- Auto-fill Result Remark ---
            var nextRemarkUrl = "{{ route('cross_cut.next_remark') }}";
            var itemSelect    = document.getElementById('item_id');
            var remarkInput   = document.getElementById('resultRemarkInput');
            var remarkHint    = document.getElementById('remarkHint');

            function fetchNextRemark() {
                var itemId = itemSelect ? itemSelect.value : '';
                var initials = initialsInput ? initialsInput.value : '';

                if (!itemId) {
                    remarkInput.readOnly = false;
                    remarkInput.value = '';
                    remarkHint.classList.add('d-none');
                    return;
                }

                fetch(nextRemarkUrl + '?item_id=' + encodeURIComponent(itemId) + '&operator_initials=' + encodeURIComponent(initials), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.remark && data.count > 0) {
                        // Has previous records: auto-fill & lock, allow manual override on click
                        remarkInput.value    = data.remark;
                        remarkInput.readOnly = true;
                        remarkInput.title    = 'Klik untuk edit manual';
                        remarkHint.classList.add('d-none');

                        remarkInput.onclick = function() {
                            remarkInput.readOnly = false;
                            remarkInput.title    = '';
                        };
                    } else if (data.remark) {
                        // First time for this item: suggest but keep editable
                        remarkInput.value    = data.remark;
                        remarkInput.readOnly = false;
                        remarkHint.classList.add('d-none');
                    } else {
                        // No initials configured: manual
                        remarkInput.value    = '';
                        remarkInput.readOnly = false;
                        remarkHint.classList.add('d-none');
                    }
                })
                .catch(function() {
                    remarkInput.readOnly = false;
                });
            }

            if (itemSelect) {
                itemSelect.addEventListener('change', function() {
                    fetchNextRemark();
                });
                // Trigger on page load if item already selected (e.g. after validation error)
                if (itemSelect.value) fetchNextRemark();
            }

            // --- Auto-fill No Lot QC ---
            var nextNoLotUrl     = "{{ route('cross_cut.next_no_lot') }}";
            var prodDateInput    = document.getElementById('productionDateInput');
            var prodShiftInput   = document.getElementById('productionShiftInput');
            var qcShiftInput     = document.getElementById('qcShiftInput');
            var initialsInput    = document.getElementById('operatorInitialsInput');
            var noLotInput       = document.getElementById('noLotInput');
            var noLotHint        = document.getElementById('noLotHint');

            function fetchNextNoLot() {
                var itemId = itemSelect ? itemSelect.value : '';
                var prodDate = prodDateInput ? prodDateInput.value : '';
                var prodShift = prodShiftInput ? prodShiftInput.value : '1';
                var qcShift = qcShiftInput ? qcShiftInput.value : '1';
                var initials = initialsInput ? initialsInput.value : '';

                if (!itemId || !prodDate || !initials) {
                    noLotInput.readOnly = false;
                    noLotHint.classList.add('d-none');
                    return;
                }

                var queryParams = '?item_id=' + encodeURIComponent(itemId) +
                                  '&production_date=' + encodeURIComponent(prodDate) +
                                  '&production_shift=' + encodeURIComponent(prodShift) +
                                  '&qc_shift=' + encodeURIComponent(qcShift) +
                                  '&operator_initials=' + encodeURIComponent(initials);

                fetch(nextNoLotUrl + queryParams, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.no_lot) {
                        noLotInput.value = data.no_lot;
                        noLotInput.readOnly = false; // Always editable based on user preference
                        noLotHint.classList.add('d-none');
                    } else {
                        noLotInput.readOnly = false;
                        noLotHint.classList.add('d-none');
                    }
                })
                .catch(function(e) {
                    console.error('Failed to fetch auto no lot:', e);
                    noLotInput.readOnly = false;
                });
            }

            // Helper to delay network requests on typing
            function debounce(func, wait) {
                var timeout;
                return function() {
                    var context = this, args = arguments;
                    clearTimeout(timeout);
                    timeout = setTimeout(function() { func.apply(context, args); }, wait);
                };
            }

            if (itemSelect) itemSelect.addEventListener('change', fetchNextNoLot);
            if (prodDateInput) prodDateInput.addEventListener('change', fetchNextNoLot);
            if (prodShiftInput) prodShiftInput.addEventListener('change', fetchNextNoLot);
            if (qcShiftInput) qcShiftInput.addEventListener('change', fetchNextNoLot);
            if (initialsInput) initialsInput.addEventListener('input', debounce(function() {
                fetchNextNoLot();
                fetchNextRemark();
            }, 500));

            // Trigger fetch on page load if values are already filled
            setTimeout(fetchNextNoLot, 300);

            // --- Auto-fill Meja (Line) ---
            var lastDataUrl = "{{ route('cross_cut.last_data') }}";
            var lineSelect = document.getElementById('lineSelect');

            function fetchLastData() {
                var initials = initialsInput ? initialsInput.value : '';

                if (!initials) return;

                var params = new URLSearchParams({
                    operator_initials: initials
                });

                fetch(lastDataUrl + '?' + params.toString())
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.success && data.line) {
                            lineSelect.value = data.line;
                        }
                    })
                    .catch(function(e) { console.error('Error fetching last data:', e); });
            }
            if (initialsInput) initialsInput.addEventListener('input', debounce(function() {
                fetchNextNoLot();
                fetchNextRemark();
                fetchLastData();
            }, 500));
            setTimeout(fetchLastData, 300);

            // --- Auto-fill Keterangan Visual OK ---
            var visualOkCheck = document.getElementById('visualOkCheck');
            var keteranganInput = document.getElementById('keteranganInput');
            if (visualOkCheck && keteranganInput) {
                visualOkCheck.addEventListener('change', function() {
                    var currentVal = keteranganInput.value;
                    var appendStr = "1. Pengecekan visual telah dilakukan secara menyeluruh (100%)\n2. Hasil pengecekan  OK, tidak ditemukan NG yang menyimpang dari standar";
                    if (this.checked) {
                        Swal.fire({
                            title: 'Perhatian!',
                            text: 'Pilihan ini HANYA dicentang jika Anda benar-benar tidak menemukan NG visual 100% saat pengecekan!',
                            icon: 'warning',
                            confirmButtonColor: '#f6c23e',
                            confirmButtonText: 'Mengerti'
                        });
                        
                        if (currentVal.indexOf(appendStr) === -1) {
                            keteranganInput.value = currentVal ? currentVal + '\n' + appendStr : appendStr;
                        }
                    } else {
                        keteranganInput.value = currentVal.replace(new RegExp('\n?' + appendStr, 'g'), '').trim();
                    }
                });
            }
        });
    </script>
    <script src="{{ asset('js/checksheet/plating-lot-guard.js') }}?v={{ filemtime(public_path('js/checksheet/plating-lot-guard.js')) }}"></script>
@endpush
