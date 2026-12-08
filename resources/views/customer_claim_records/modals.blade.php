<div class="modal fade" id="modalTambahRecord" tabindex="-1" role="dialog" aria-labelledby="modalTambahRecordLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;" id="modalTambahRecordLabel">
                    Add Claim Data
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formTambahRecord" action="{{ route('admin.customer-claim-records.store') }}" method="POST"
                enctype="multipart/form-data" novalidate>
                @csrf
                <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 65vh; overflow-y: auto;">
                    <input type="hidden" name="plant_id" value="{{ $plantId }}">

                    <!-- Section 1: Informasi Dasar -->
                    <div class="font-weight-bold text-dark mb-3 pb-2" style="border-bottom: 2px solid #e2e8f0; font-size: 0.9rem;">BASIC INFORMATION</div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Claim Date <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="date" name="tanggal_claim" id="tambah_tanggal_claim" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Customer <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <select id="tambah_customer_select" class="form-control form-control-sm customer-select border-0 shadow-sm" required>
                                        <option value="">-- Select --</option>
                                        <option value="YIMM">YIMM</option>
                                        <option value="AHM">AHM</option>
                                        <option value="SANKO">SANKO</option>
                                        <option value="SIM">SIM</option>
                                        <option value="YUJU">YUJU</option>
                                        <option value="PTI">PTI</option>
                                        <option value="MSI">MSI</option>
                                        <option value="TSC">TSC</option>
                                        <option value="USRA">USRA</option>
                                        <option value="SUNSHINE">SUNSHINE</option>
                                        <option value="PRIMA K">PRIMA K</option>
                                        <option value="OPSINDO">OPSINDO</option>
                                        <option value="OTHER">Other...</option>
                                    </select>
                                    <input type="text" name="customer" id="tambah_customer_manual" class="form-control form-control-sm border-0 shadow-sm mt-1 customer-manual d-none no-autoupper" placeholder="Customer Name">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Plant / UP</label>
                                <div class="col-sm-8">
                                    <input type="text" name="plant_up_customer" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Type <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <select name="claim_type" class="form-control form-control-sm border-0 shadow-sm" required>
                                        <option value="OFFICIAL">OFFICIAL</option>
                                        <option value="NON OFFICIAL">NON OFFICIAL</option>
                                        <option value="SUSPECT">SUSPECT</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">External / Internal <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <select name="eksternal_internal" class="form-control form-control-sm border-0 shadow-sm" required>
                                        <option value="EKSTERNAL">EXTERNAL</option>
                                        <option value="INTERNAL">INTERNAL</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Doc No (Report)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="no_report" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Project</label>
                                <div class="col-sm-8">
                                    <select name="project" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="MP">MP</option>
                                        <option value="NM">NM</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Qty (pcs) <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="number" name="qty" class="form-control form-control-sm border-0 shadow-sm" value="0" required>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Accommodation (Rp)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="total_akomodasi" class="form-control form-control-sm border-0 shadow-sm cost-input format-rupiah">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Overtime (Rp)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="total_overtime" class="form-control form-control-sm border-0 shadow-sm cost-input format-rupiah">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Irregular (Rp)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="total_irregular" class="form-control form-control-sm border-0 shadow-sm cost-input format-rupiah">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Total Cost (Rp)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="total_cost" class="form-control form-control-sm border-0 shadow-sm bg-light font-weight-bold text-danger format-rupiah" readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Detail Part & Problem -->
                    <div class="font-weight-bold text-dark mb-3 pb-2" style="border-bottom: 2px solid #e2e8f0; font-size: 0.9rem;">PART & PROBLEM DETAILS</div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Part Name <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="text" name="nama_part" class="form-control form-control-sm border-0 shadow-sm no-autoupper" required>
                                </div>
                            </div>
                            <div class="form-group row align-items-start mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700 pt-2">Problem <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <div class="lvl-rte-wrapper">
                                        <div class="lvl-rte-toolbar lvl-rte-toolbar-sm">
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="bold" title="Bold (Ctrl+B)"><i class="fas fa-bold"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="italic" title="Italic (Ctrl+I)"><i class="fas fa-italic"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="underline" title="Underline (Ctrl+U)"><i class="fas fa-underline"></i></button>
                                            <span class="lvl-rte-sep"></span>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="insertOrderedList" title="Numbered List"><i class="fas fa-list-ol"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="insertUnorderedList" title="Bullet List"><i class="fas fa-list-ul"></i></button>
                                            <span class="lvl-rte-sep"></span>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="removeFormat" title="Clear Format"><i class="fas fa-remove-format"></i></button>
                                        </div>
                                        <div class="lvl-rte-editor lvl-rte-compact" contenteditable="true" data-placeholder="Enter problem description..."></div>
                                    </div>
                                    <textarea name="problem" class="d-none" required></textarea>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Problem Category</label>
                                <div class="col-sm-8">
                                    <select name="kategori_defect" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- Select --</option>
                                        <option value="Qty">Qty</option>
                                        <option value="Appearance">Appearance</option>
                                        <option value="Function">Function</option>
                                        <option value="Performance">Performance</option>
                                        <option value="Handling">Handling</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Deviation Category</label>
                                <div class="col-sm-8">
                                    <select name="kategori_penyimpangan" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- SELECT --</option>
                                        <optgroup label="4M">
                                            <option value="4M - MAN">4M - MAN</option>
                                            <option value="4M - METHOD">4M - METHOD</option>
                                            <option value="4M - MATERIAL">4M - MATERIAL</option>
                                            <option value="4M - MESIN">4M - MESIN</option>
                                        </optgroup>
                                        <optgroup label="IPQ">
                                            <option value="IPQ - MSK">IPQ - MSK</option>
                                            <option value="IPQ - KT">IPQ - KT</option>
                                            <option value="IPQ - PSSP">IPQ - PSSP</option>
                                            <option value="IPQ - PNG">IPQ - PNG</option>
                                        </optgroup>
                                        <optgroup label="OTHER">
                                            <option value="OTHER">OTHER</option>
                                        </optgroup>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Operator Initial</label>
                                <div class="col-sm-8">
                                    <input type="text" name="initial_operator" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Inspector Initial</label>
                                <div class="col-sm-8">
                                    <input type="text" name="initial_inspektor" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Temp Action</label>
                                <div class="col-sm-8">
                                    <select name="action_taken" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- Select --</option>
                                        <option value="Report">Report</option>
                                        <option value="No Report">No Report</option>
                                        <option value="Replacement">Replacement</option>
                                        <option value="Sortir">Sortir</option>
                                        <option value="Tukar Guling">Tukar Guling</option>
                                        <option value="Repair">Repair</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Feedback & Evaluasi -->
                    <div class="font-weight-bold text-dark mb-3 pb-2" style="border-bottom: 2px solid #e2e8f0; font-size: 0.9rem;">FEEDBACK & EVALUATION</div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <div class="form-group row align-items-start mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700 pt-2">Feedback</label>
                                <div class="col-sm-8">
                                    <div class="lvl-rte-wrapper">
                                        <div class="lvl-rte-toolbar lvl-rte-toolbar-sm">
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="bold" title="Bold (Ctrl+B)"><i class="fas fa-bold"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="italic" title="Italic (Ctrl+I)"><i class="fas fa-italic"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="underline" title="Underline (Ctrl+U)"><i class="fas fa-underline"></i></button>
                                            <span class="lvl-rte-sep"></span>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="insertOrderedList" title="Numbered List"><i class="fas fa-list-ol"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="insertUnorderedList" title="Bullet List"><i class="fas fa-list-ul"></i></button>
                                            <span class="lvl-rte-sep"></span>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="removeFormat" title="Clear Format"><i class="fas fa-remove-format"></i></button>
                                        </div>
                                        <div class="lvl-rte-editor lvl-rte-compact" contenteditable="true" data-placeholder="Enter feedback..."></div>
                                    </div>
                                    <textarea name="feedback" class="d-none"></textarea>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Feedback Status</label>
                                <div class="col-sm-8">
                                    <input type="text" name="status_feedback" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Status (C/M)</label>
                                <div class="col-sm-8">
                                    <select name="status_cm" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- Select --</option>
                                        <option value="Progres">Progres</option>
                                        <option value="Open">Open</option>
                                        <option value="Close">Close</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Problem Evaluation</label>
                                <div class="col-sm-8">
                                    <input type="text" name="evaluasi" id="tambah_evaluasi" class="form-control form-control-sm border-0 shadow-sm bg-light" placeholder="(Auto 4 Months Ahead)" readonly>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Monitoring</label>
                                <div class="col-sm-8">
                                    <select name="monitoring" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- Select --</option>
                                        <option value="Kepala Regu">Team Leader</option>
                                        <option value="Kepala Shift">Shift Leader</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Monitoring Status</label>
                                <div class="col-sm-8">
                                    <select name="monitoring_status" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="Open">Open</option>
                                        <option value="Close">Close</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3 bg-white" style="border: 1px solid #e9ecef; border-radius: 6px;">
                                <div class="px-3 py-2 bg-light d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #e9ecef; border-radius: 6px 6px 0 0;">
                                    <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">Evidence</span>
                                </div>
                                <div class="p-3">
                                    <label class="font-weight-bold d-block mb-1" style="font-size:0.82rem;">
                                        <i class="fas fa-paperclip text-danger mr-1"></i> Evidence Document
                                    </label>
                                    <input type="file" name="attachments[]" class="form-control-file form-control-sm border-0 shadow-sm" style="background:#fff;" multiple>
                                    <small class="text-muted text-xs d-block mt-1">Upload evidence file. Max 10MB (PDF/XLS/PPT/DOC).</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4" style="border-radius: 0 0 12px 12px;">
                    <button type="button" class="btn btn-light border px-4 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold shadow-sm">
                        <i class="fas fa-save mr-1"></i> Save Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditRecord" tabindex="-1" role="dialog" aria-labelledby="modalEditRecordLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-3 px-4" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-gray-800" style="font-size: 1.1rem;" id="modalEditRecordLabel">
                    Edit Claim Data
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formEditRecord" action="" method="POST" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')
                <div class="modal-body px-4 py-4" style="background-color: #f8fafc; max-height: 65vh; overflow-y: auto;">
                    <input type="hidden" name="plant_id" id="edit_plant_id">

                    <!-- Section 1: Informasi Dasar -->
                    <div class="font-weight-bold text-dark mb-3 pb-2" style="border-bottom: 2px solid #e2e8f0; font-size: 0.9rem;">BASIC INFORMATION</div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Claim Date <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="date" name="tanggal_claim" id="edit_tanggal_claim" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Customer <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <select id="edit_customer_select" class="form-control form-control-sm customer-select border-0 shadow-sm" required>
                                        <option value="">-- Select --</option>
                                        <option value="YIMM">YIMM</option>
                                        <option value="AHM">AHM</option>
                                        <option value="SANKO">SANKO</option>
                                        <option value="SIM">SIM</option>
                                        <option value="YUJU">YUJU</option>
                                        <option value="PTI">PTI</option>
                                        <option value="MSI">MSI</option>
                                        <option value="TSC">TSC</option>
                                        <option value="USRA">USRA</option>
                                        <option value="SUNSHINE">SUNSHINE</option>
                                        <option value="PRIMA K">PRIMA K</option>
                                        <option value="OPSINDO">OPSINDO</option>
                                        <option value="OTHER">Other...</option>
                                    </select>
                                    <input type="text" name="customer" id="edit_customer_manual" class="form-control form-control-sm border-0 shadow-sm mt-1 customer-manual d-none no-autoupper" required>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Plant / UP</label>
                                <div class="col-sm-8">
                                    <input type="text" name="plant_up_customer" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Type <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <select name="claim_type" class="form-control form-control-sm border-0 shadow-sm" required>
                                        <option value="OFFICIAL">OFFICIAL</option>
                                        <option value="NON OFFICIAL">NON OFFICIAL</option>
                                        <option value="SUSPECT">SUSPECT</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">External / Internal <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <select name="eksternal_internal" class="form-control form-control-sm border-0 shadow-sm" required>
                                        <option value="EKSTERNAL">EXTERNAL</option>
                                        <option value="INTERNAL">INTERNAL</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Doc No (Report)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="no_report" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Project</label>
                                <div class="col-sm-8">
                                    <select name="project" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="MP">MP</option>
                                        <option value="NM">NM</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Qty (pcs) <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="number" name="qty" class="form-control form-control-sm border-0 shadow-sm" required>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Accommodation (Rp)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="total_akomodasi" class="form-control form-control-sm border-0 shadow-sm cost-input format-rupiah">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Overtime (Rp)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="total_overtime" class="form-control form-control-sm border-0 shadow-sm cost-input format-rupiah">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Irregular (Rp)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="total_irregular" class="form-control form-control-sm border-0 shadow-sm cost-input format-rupiah">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Total Cost (Rp)</label>
                                <div class="col-sm-8">
                                    <input type="text" name="total_cost" class="form-control form-control-sm border-0 shadow-sm bg-light font-weight-bold text-danger format-rupiah" readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Detail Part & Problem -->
                    <div class="font-weight-bold text-dark mb-3 pb-2" style="border-bottom: 2px solid #e2e8f0; font-size: 0.9rem;">PART & PROBLEM DETAILS</div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Part Name <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="text" name="nama_part" class="form-control form-control-sm border-0 shadow-sm no-autoupper" required>
                                </div>
                            </div>
                            <div class="form-group row align-items-start mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700 pt-2">Problem <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <div class="lvl-rte-wrapper">
                                        <div class="lvl-rte-toolbar lvl-rte-toolbar-sm">
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="bold" title="Bold (Ctrl+B)"><i class="fas fa-bold"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="italic" title="Italic (Ctrl+I)"><i class="fas fa-italic"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="underline" title="Underline (Ctrl+U)"><i class="fas fa-underline"></i></button>
                                            <span class="lvl-rte-sep"></span>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="insertOrderedList" title="Numbered List"><i class="fas fa-list-ol"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="insertUnorderedList" title="Bullet List"><i class="fas fa-list-ul"></i></button>
                                            <span class="lvl-rte-sep"></span>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="removeFormat" title="Clear Format"><i class="fas fa-remove-format"></i></button>
                                        </div>
                                        <div class="lvl-rte-editor lvl-rte-compact" contenteditable="true" data-placeholder="Enter problem description..."></div>
                                    </div>
                                    <textarea name="problem" class="d-none" required></textarea>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Problem Category</label>
                                <div class="col-sm-8">
                                    <select name="kategori_defect" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- Select --</option>
                                        <option value="Qty">Qty</option>
                                        <option value="Appearance">Appearance</option>
                                        <option value="Function">Function</option>
                                        <option value="Performance">Performance</option>
                                        <option value="Handling">Handling</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Deviation Category</label>
                                <div class="col-sm-8">
                                    <select name="kategori_penyimpangan" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- SELECT --</option>
                                        <optgroup label="4M">
                                            <option value="4M - MAN">4M - MAN</option>
                                            <option value="4M - METHOD">4M - METHOD</option>
                                            <option value="4M - MATERIAL">4M - MATERIAL</option>
                                            <option value="4M - MESIN">4M - MESIN</option>
                                        </optgroup>
                                        <optgroup label="IPQ">
                                            <option value="IPQ - MSK">IPQ - MSK</option>
                                            <option value="IPQ - KT">IPQ - KT</option>
                                            <option value="IPQ - PSSP">IPQ - PSSP</option>
                                            <option value="IPQ - PNG">IPQ - PNG</option>
                                        </optgroup>
                                        <optgroup label="OTHER">
                                            <option value="OTHER">OTHER</option>
                                        </optgroup>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Operator Initial</label>
                                <div class="col-sm-8">
                                    <input type="text" name="initial_operator" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Inspector Initial</label>
                                <div class="col-sm-8">
                                    <input type="text" name="initial_inspektor" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Temp Action</label>
                                <div class="col-sm-8">
                                    <select name="action_taken" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- Select --</option>
                                        <option value="Report">Report</option>
                                        <option value="No Report">No Report</option>
                                        <option value="Replacement">Replacement</option>
                                        <option value="Sortir">Sortir</option>
                                        <option value="Tukar Guling">Tukar Guling</option>
                                        <option value="Repair">Repair</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Feedback & Evaluasi -->
                    <div class="font-weight-bold text-dark mb-3 pb-2" style="border-bottom: 2px solid #e2e8f0; font-size: 0.9rem;">FEEDBACK & EVALUATION</div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <div class="form-group row align-items-start mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700 pt-2">Feedback</label>
                                <div class="col-sm-8">
                                    <div class="lvl-rte-wrapper">
                                        <div class="lvl-rte-toolbar lvl-rte-toolbar-sm">
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="bold" title="Bold (Ctrl+B)"><i class="fas fa-bold"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="italic" title="Italic (Ctrl+I)"><i class="fas fa-italic"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="underline" title="Underline (Ctrl+U)"><i class="fas fa-underline"></i></button>
                                            <span class="lvl-rte-sep"></span>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="insertOrderedList" title="Numbered List"><i class="fas fa-list-ol"></i></button>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="insertUnorderedList" title="Bullet List"><i class="fas fa-list-ul"></i></button>
                                            <span class="lvl-rte-sep"></span>
                                            <button type="button" class="lvl-rte-btn js-rte-cmd" data-cmd="removeFormat" title="Clear Format"><i class="fas fa-remove-format"></i></button>
                                        </div>
                                        <div class="lvl-rte-editor lvl-rte-compact" contenteditable="true" data-placeholder="Enter feedback..."></div>
                                    </div>
                                    <textarea name="feedback" class="d-none"></textarea>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Feedback Status</label>
                                <div class="col-sm-8">
                                    <input type="text" name="status_feedback" class="form-control form-control-sm border-0 shadow-sm no-autoupper">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Status (C/M)</label>
                                <div class="col-sm-8">
                                    <select name="status_cm" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- Select --</option>
                                        <option value="Progres">Progres</option>
                                        <option value="Open">Open</option>
                                        <option value="Close">Close</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Problem Evaluation</label>
                                <div class="col-sm-8">
                                    <input type="text" name="evaluasi" id="edit_evaluasi" class="form-control form-control-sm border-0 shadow-sm no-autoupper" placeholder="Auto 4 Months / Editable">
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Monitoring</label>
                                <div class="col-sm-8">
                                    <select name="monitoring" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="">-- Select --</option>
                                        <option value="Kepala Regu">Team Leader</option>
                                        <option value="Kepala Shift">Shift Leader</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-4 col-form-label small font-weight-bold text-gray-700">Monitoring Status</label>
                                <div class="col-sm-8">
                                    <select name="monitoring_status" class="form-control form-control-sm border-0 shadow-sm">
                                        <option value="Open">Open</option>
                                        <option value="Close">Close</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3 bg-white" style="border: 1px solid #e9ecef; border-radius: 6px;">
                                <div class="px-3 py-2 bg-light d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #e9ecef; border-radius: 6px 6px 0 0;">
                                    <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">Evidence</span>
                                </div>
                                <div class="p-3">
                                    <label class="font-weight-bold d-block mb-1" style="font-size:0.82rem;">
                                        <i class="fas fa-paperclip text-danger mr-1"></i> Evidence Document
                                    </label>
                                    <input type="file" name="attachments[]" class="form-control-file form-control-sm border-0 shadow-sm" style="background:#fff;" multiple>
                                    <small class="text-muted text-xs d-block mt-1">Upload evidence file. Max 10MB (PDF/XLS/PPT/DOC). <i>Leave blank if you do not want to add files.</i></small>
                                    <div id="edit_attachments_list" class="mt-2"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3 px-4" style="border-radius: 0 0 12px 12px;">
                    <button type="button" class="btn btn-light border px-4 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning px-4 font-weight-bold shadow-sm">
                        <i class="fas fa-sync mr-1"></i> Update Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
