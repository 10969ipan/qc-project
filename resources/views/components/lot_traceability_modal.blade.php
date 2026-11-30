@php
    $canViewTrial = app(\App\Services\LotTraceabilityService::class)->canViewTrialData(auth()->user());
@endphp

<style>
    @media print {
        a.btn-trace-lot {
            text-decoration: none !important;
            color: inherit !important;
        }
        a.btn-trace-lot::after {
            content: none !important;
        }
    }
</style>

{{-- Modal Traceability No Lot (Reusable: Durability Plating <-> Checksheet Plating) --}}
<div class="modal fade" id="modalLotTraceability" tabindex="-1" role="dialog" aria-hidden="true"
    data-trace-url="{{ route('traceability.lot') }}"
    data-can-view-trial="{{ $canViewTrial ? '1' : '0' }}">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 10px; overflow: hidden;">

            {{-- Header --}}
            <div class="modal-header bg-white border-bottom py-3 px-4 align-items-center">
                <div>
                    <h5 class="modal-title font-weight-bold text-gray-800 mb-0" style="font-size: 1rem;">
                        Traceability No Lot Produksi
                    </h5>
                    <small class="text-muted" id="traceMetaSubtitle">Memuat informasi lot...</small>
                </div>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body px-4 py-3" style="background-color: #f8fafc; max-height: 78vh; overflow-y: auto;">

                {{-- Summary Strip Identitas Lot + Scope Control --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 px-3 py-2 bg-white rounded border" style="gap: 1rem;">
                    <div class="d-flex flex-wrap align-items-center" style="gap: 1.75rem; font-size: 0.82rem;">
                        <div>
                            <div class="text-uppercase text-muted" style="font-size: 0.65rem; letter-spacing: 0.04em;">Part Name / Number</div>
                            <div class="font-weight-bold text-gray-800">
                                <span id="tracePartName">-</span>
                                <span class="text-muted ml-1 font-weight-normal" id="tracePartNumber"></span>
                            </div>
                        </div>
                        <div>
                            <div class="text-uppercase text-muted" style="font-size: 0.65rem; letter-spacing: 0.04em;">Tgl Produksi</div>
                            <div class="font-weight-bold text-gray-800" id="traceProdDate">-</div>
                        </div>
                        <div>
                            <div class="text-uppercase text-muted" style="font-size: 0.65rem; letter-spacing: 0.04em;">Shift</div>
                            <div class="font-weight-bold text-gray-800" id="traceProdShift">-</div>
                        </div>
                        <div>
                            <div class="text-uppercase text-muted" style="font-size: 0.65rem; letter-spacing: 0.04em;">No Lot</div>
                            <div class="font-weight-bold text-gray-800" id="traceLotNo">-</div>
                        </div>
                    </div>

                    @if($canViewTrial)
                        <div class="btn-group btn-group-sm flex-shrink-0" role="group" aria-label="Scope Data Durability">
                            <button type="button" class="btn btn-primary btn-trace-scope active" data-scope="aktual">Aktual</button>
                            <button type="button" class="btn btn-outline-primary btn-trace-scope" data-scope="trial">Uji Coba</button>
                            <button type="button" class="btn btn-outline-primary btn-trace-scope" data-scope="all">Semua</button>
                        </div>
                    @else
                        <span class="text-muted small font-weight-bold">Aktual</span>
                    @endif
                </div>

                {{-- Loading Indicator --}}
                <div id="traceLoadingState" class="text-center py-5 d-none">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small font-weight-bold text-muted">Mengambil data traceability...</div>
                </div>

                {{-- Error State --}}
                <div id="traceErrorState" class="alert alert-danger d-none mb-3"></div>

                {{-- Content Columns --}}
                <div id="traceContentContainer" class="row">
                    {{-- Kolom Kiri: Checksheet Plating --}}
                    <div class="col-lg-6 mb-3 mb-lg-0">
                        <div class="bg-white border rounded h-100 d-flex flex-column">
                            <div class="bg-white border-bottom py-2 px-3">
                                <span class="font-weight-bold text-gray-800" style="font-size: 0.88rem;">Checksheet Plating</span>
                            </div>
                            <div class="p-3 flex-grow-1" id="tracePlatingList">
                                <div class="text-muted small text-center py-3">Tidak ada data.</div>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan: Durability Plating --}}
                    <div class="col-lg-6">
                        <div class="bg-white border rounded h-100 d-flex flex-column">
                            <div class="bg-white border-bottom py-2 px-3">
                                <span class="font-weight-bold text-gray-800" style="font-size: 0.88rem;">Uji Durability Plating</span>
                            </div>
                            <div class="p-3 flex-grow-1" id="traceDurabilityList">
                                <div class="text-muted small text-center py-3">Tidak ada data.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white border-top py-2 px-4">
                <button type="button" class="btn btn-secondary btn-sm px-4 font-weight-bold" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
