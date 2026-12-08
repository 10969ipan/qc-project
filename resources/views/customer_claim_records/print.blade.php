<!DOCTYPE html>
@php
    $headerPlantCode = isset($plantCode) ? $plantCode : (isset($plant) && is_string($plant) ? strtolower($plant) : 'karawang');
    $docHeader = \App\Models\GeneralSetting::getDocHeader('customer_claim', $headerPlantCode, [
        'no_dokumen' => 'QC-KRW-F-0215',
        'tgl_terbit' => '01/01/2026',
        'revisi' => '0',
        'halaman' => '- / -'
    ]);
@endphp
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Customer Claim List - Plant {{ strtoupper($plantName ?? $headerPlantCode) }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 6mm 5mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            font-size: 7px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .header-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .logo {
            width: 75px;
            text-align: center;
        }
        .title {
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .doc-info {
            width: 1px;
            white-space: nowrap;
            font-size: 7px;
        }
        .doc-info table {
            border-collapse: collapse;
        }
        .doc-info td {
            border: none;
            padding: 1px 3px;
            font-weight: 600;
            white-space: nowrap;
        }

        .sub-header {
            margin-bottom: 6px;
            font-size: 7.5px;
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            color: #334155;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        thead { display: table-header-group; }
        tfoot { display: table-footer-group; }

        .table th {
            border: 1px solid #cbd5e1;
            padding: 4px 3px;
            text-align: center;
            vertical-align: middle;
            background-color: #f8fafc !important;
            color: #475569 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 5.5px;
            line-height: 1.2;
            white-space: normal;
        }

        .table td {
            border: 1px solid #e2e8f0;
            padding: 3px 4px;
            vertical-align: middle;
            font-size: 6.2px;
            line-height: 1.25;
            word-break: break-word;
            color: #334155;
        }

        .text-left { text-align: left !important; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-weight-bold { font-weight: bold; }
        .text-danger { color: #e74a3b; }
        .text-primary { color: #4e73df; }
        .text-success { color: #1cc88a; }
        .text-nowrap { white-space: nowrap !important; word-break: normal !important; }

        .rich-cell {
            min-width: 90px;
            max-width: 150px;
            text-align: left !important;
        }
        .rich-cell ul,
        .rich-cell ol {
            padding-left: 12px;
            margin: 0;
        }
        .rich-cell p {
            margin: 0 0 2px 0;
        }

        tbody tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .table thead tr.print-doc-header-row > th {
            background-color: #fff !important;
            border: none !important;
            padding: 0 0 6px 0 !important;
            text-align: left !important;
            font-weight: normal !important;
            text-transform: none !important;
            color: #1e293b !important;
        }

        .print-footer {
            margin-top: 4mm;
            font-size: 6.5px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>

<body>
    <table class="table">
        <thead>
            <tr class="print-doc-header-row">
                <th colspan="25">
                    <table class="header-table">
                        <tr>
                            <td class="logo">
                                <img src="{{ asset('master item/ipp.jpg') }}" alt="IPP Logo" style="max-width: 58px; max-height: 44px; object-fit: contain;">
                            </td>
                            <td class="title">CUSTOMER CLAIM LIST - PLANT {{ strtoupper($plantName ?? $headerPlantCode) }}</td>
                            <td class="doc-info">
                                <table>
                                    <tr><td>Doc. No.</td><td>:</td><td>{{ $docHeader['no_dokumen'] ?? '-' }}</td></tr>
                                    <tr><td>Issue Date</td><td>:</td><td>{{ $docHeader['tgl_terbit'] ?? '-' }}</td></tr>
                                    <tr><td>Rev. / Date</td><td>:</td><td>{{ $docHeader['revisi'] ?? '-' }}</td></tr>
                                    <tr><td>Page</td><td>:</td><td>{{ $docHeader['halaman'] ?? '-' }}</td></tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <div class="sub-header">
                        <span><strong>Period:</strong> {{ $startDate }} to {{ $endDate }}</span>
                        <span><strong>Plant:</strong> {{ strtoupper($plantName ?? $headerPlantCode) }}</span>
                        <span><strong>Customer:</strong> {{ $displayCustomer }}</span>
                    </div>
                </th>
            </tr>
            <tr>
                <th class="text-nowrap">No</th>
                <th>Claim<br>Date</th>
                <th>Customer</th>
                <th>Plant / UP<br>(Customer)</th>
                <th>Official /<br>Non Official /<br>Suspect</th>
                <th>External /<br>Internal</th>
                <th>Doc. No.<br>(Report)</th>
                <th>Project<br>(NM/MP)</th>
                <th>Part Name</th>
                <th>Problem</th>
                <th>Qty<br>(pcs)</th>
                <th>Problem<br>Category</th>
                <th>Deviation<br>Category<br>(4M/IPQ/OTHER)</th>
                <th>Operator<br>Initial</th>
                <th>Inspector<br>Initial</th>
                <th>Temporary<br>Action</th>
                <th>Accommodation<br>Cost (Rp)</th>
                <th>Overtime<br>Cost (Rp)</th>
                <th>Irregular<br>Cost (Rp)</th>
                <th>Total Cost<br>(Rp)</th>
                <th>Feedback</th>
                <th>Feedback<br>Status</th>
                <th>Status<br>(C/M)</th>
                <th>Problem<br>Evaluation</th>
                <th>Monitoring<br>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $index => $record)
                <tr>
                    <td class="text-center text-nowrap">{{ $index + 1 }}</td>
                    <td class="text-center text-nowrap">{{ $record->tanggal_claim ? \Carbon\Carbon::parse($record->tanggal_claim)->format('d/m/Y') : '-' }}</td>
                    <td class="text-left font-weight-bold" style="text-transform: uppercase;">{{ $record->customer }}</td>
                    <td class="text-left">{{ \Illuminate\Support\Str::title($record->plant_up_customer) }}</td>
                    <td class="text-center">{{ $record->claim_type }}</td>
                    <td class="text-center">{{ $record->eksternal_internal }}</td>
                    <td class="text-center">{{ $record->no_report }}</td>
                    <td class="text-center">{{ $record->project }}</td>
                    <td class="text-left font-weight-bold" style="text-transform: uppercase;">{{ $record->nama_part }}</td>
                    <td class="rich-cell">{!! preg_match('/<[^>]+>/', (string) $record->problem) ? $record->problem : e(\Illuminate\Support\Str::title($record->problem)) !!}</td>
                    <td class="text-center font-weight-bold text-primary">{{ $record->qty == 0 ? '-' : $record->qty }}</td>
                    <td class="text-center">{{ \Illuminate\Support\Str::title($record->kategori_defect) }}</td>
                    <td class="text-center" style="text-transform: uppercase;">{{ $record->kategori_penyimpangan }}</td>
                    <td class="text-center">{{ $record->initial_operator }}</td>
                    <td class="text-center">{{ $record->initial_inspektor }}</td>
                    <td class="text-center">{{ \Illuminate\Support\Str::title($record->action_taken) }}</td>
                    <td class="text-right text-nowrap">{{ $record->total_akomodasi == 0 ? '-' : number_format($record->total_akomodasi, 0, ',', '.') }}</td>
                    <td class="text-right text-nowrap">{{ $record->total_overtime == 0 ? '-' : number_format($record->total_overtime, 0, ',', '.') }}</td>
                    <td class="text-right text-nowrap">{{ $record->total_irregular == 0 ? '-' : number_format($record->total_irregular, 0, ',', '.') }}</td>
                    <td class="text-right text-nowrap font-weight-bold text-danger">{{ $record->total_cost == 0 ? '-' : number_format($record->total_cost, 0, ',', '.') }}</td>
                    <td class="rich-cell">{!! preg_match('/<[^>]+>/', (string) $record->feedback) ? $record->feedback : e(\Illuminate\Support\Str::title($record->feedback)) !!}</td>
                    <td class="text-center">{{ $record->status_feedback }}</td>
                    <td class="text-center">{{ \Illuminate\Support\Str::title($record->status_cm) }}</td>
                    <td class="text-center text-nowrap">{{ $record->evaluasi_formatted }}</td>
                    <td class="text-center">
                        <span class="font-weight-bold {{ strtolower($record->monitoring_status) === 'close' ? 'text-success' : 'text-primary' }}">
                            {{ $record->monitoring_status }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="25" class="text-center">No data available for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="print-footer">
        Printed on: {{ now()->format('d/m/Y H:i:s') }} by {{ auth()->user()->name }}
    </div>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>

</html>
