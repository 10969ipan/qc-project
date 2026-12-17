@php
    $canViewTrial = app(\App\Services\LotTraceabilityService::class)->canViewTrialData(auth()->user());
@endphp

<style>
    #modalLotTraceability table th {
        background-color: #f8fafc !important;
        color: #64748b !important;
        text-transform: none !important;
    }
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
                        Production Lot Traceability
                    </h5>
                    <small class="text-muted" id="traceMetaSubtitle">Loading lot information...</small>
                </div>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body px-4 py-3" style="background-color: #f8fafc; max-height: 78vh; overflow-y: auto;">

                {{-- Summary Strip Identitas Lot --}}
                <div class="d-flex flex-wrap align-items-center mb-3 px-3 py-2 bg-white rounded border" style="gap: 1.75rem; font-size: 0.82rem;">
                    <div>
                        <div class="text-uppercase text-muted" style="font-size: 0.65rem; letter-spacing: 0.04em;">Part Name / Number</div>
                        <div class="font-weight-bold text-gray-800">
                            <span id="tracePartName">-</span>
                            <span class="text-muted ml-1 font-weight-normal" id="tracePartNumber"></span>
                        </div>
                    </div>
                    <div>
                        <div class="text-uppercase text-muted" style="font-size: 0.65rem; letter-spacing: 0.04em;">Production Date</div>
                        <div class="font-weight-bold text-gray-800" id="traceProdDate">-</div>
                    </div>
                    <div>
                        <div class="text-uppercase text-muted" style="font-size: 0.65rem; letter-spacing: 0.04em;">Shift</div>
                        <div class="font-weight-bold text-gray-800" id="traceProdShift">-</div>
                    </div>
                    <div>
                        <div class="text-uppercase text-muted" style="font-size: 0.65rem; letter-spacing: 0.04em;">Lot No</div>
                        <div class="font-weight-bold text-gray-800" id="traceLotNo">-</div>
                    </div>
                </div>

                {{-- Loading Indicator (Skeleton 2 Kolom sesuai konten traceability) --}}
                <div id="traceLoadingState" class="d-none py-2">
                    <div class="sk-grid-2">
                        <div class="sk-modal-card">
                            <div class="sk-box" style="height: 16px; width: 45%; margin-bottom: 0.25rem;"></div>
                            <div class="sk-box" style="height: 54px; width: 100%;"></div>
                            <div class="sk-box" style="height: 54px; width: 100%;"></div>
                            <div class="sk-box" style="height: 54px; width: 92%;"></div>
                        </div>
                        <div class="sk-modal-card">
                            <div class="sk-box" style="height: 16px; width: 55%; margin-bottom: 0.25rem;"></div>
                            <div class="sk-box" style="height: 54px; width: 100%;"></div>
                            <div class="sk-box" style="height: 54px; width: 100%;"></div>
                            <div class="sk-box" style="height: 54px; width: 88%;"></div>
                        </div>
                    </div>
                </div>

                {{-- Error State --}}
                <div id="traceErrorState" class="alert alert-danger d-none mb-3"></div>

                {{-- Content Columns --}}
                <div id="traceContentContainer" class="row">
                    {{-- Kolom Kiri: Checksheet Plating --}}
                    <div class="col-lg-6 mb-3">
                        <div class="bg-white border rounded h-100 d-flex flex-column">
                            <div class="bg-white border-bottom py-2 px-3">
                                <span class="font-weight-bold text-gray-800" style="font-size: 0.88rem;">Plating Checksheet</span>
                            </div>
                            <div class="p-3 flex-grow-1" id="tracePlatingList">
                                <div class="text-muted small text-center py-3">No data available.</div>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan: Durability Plating --}}
                    <div class="col-lg-6 mb-3">
                        <div class="bg-white border rounded h-100 d-flex flex-column">
                            <div class="bg-white border-bottom py-2 px-3">
                                <span class="font-weight-bold text-gray-800" style="font-size: 0.88rem;">Performance Test</span>
                            </div>
                            <div class="p-3 flex-grow-1" id="traceDurabilityList">
                                <div class="text-muted small text-center py-3">No data available.</div>
                            </div>
                        </div>
                    </div>

                    {{-- Panel Bawah: Cross Cut Plating --}}
                    <div class="col-12 mb-3">
                        <div class="bg-white border rounded d-flex flex-column">
                            <div class="bg-white border-bottom py-2 px-3">
                                <span class="font-weight-bold text-gray-800" style="font-size: 0.88rem;">Cross Cut Plating</span>
                            </div>
                            <div class="p-3" id="traceCrossCutList">
                                <div class="text-muted small text-center py-3">No data available.</div>
                            </div>
                        </div>
                    </div>

                    {{-- Panel Verifikasi QR Code --}}
                    <div class="col-12 mb-3">
                        <div class="bg-white border rounded d-flex flex-column">
                            <div class="bg-white border-bottom py-2 px-3">
                                <span class="font-weight-bold text-gray-800" style="font-size: 0.88rem;">QR Code Verification</span>
                            </div>
                            <div class="p-3" id="traceQrVerificationList">
                                <div class="text-muted small text-center py-3">No QR Code Verification data for this lot.</div>
                            </div>
                        </div>
                    </div>

                    {{-- Panel Hulu: Sumber Balance Part (Upstream Balance) --}}
                    <div class="col-lg-6 mb-3 d-none" id="traceUpstreamBalanceCol">
                        <div class="bg-white border rounded h-100 d-flex flex-column">
                            <div class="bg-white border-bottom py-2 px-3">
                                <span class="font-weight-bold text-gray-800" style="font-size: 0.88rem;">Balance Part Source (Merged from Previous Lot)</span>
                            </div>
                            <div class="p-3 flex-grow-1" id="traceUpstreamBalanceList"></div>
                        </div>
                    </div>

                    {{-- Panel Hilir: Penyaluran Balance Part (Downstream Balance) --}}
                    <div class="col-lg-6 mb-3 d-none" id="traceDownstreamBalanceCol">
                        <div class="bg-white border rounded h-100 d-flex flex-column">
                            <div class="bg-white border-bottom py-2 px-3">
                                <span class="font-weight-bold text-gray-800" style="font-size: 0.88rem;">Balance Part Distribution (Used by Next Lot)</span>
                            </div>
                            <div class="p-3 flex-grow-1" id="traceDownstreamBalanceList"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white border-top py-2 px-4">
                <button type="button" class="btn btn-secondary btn-sm px-4 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
