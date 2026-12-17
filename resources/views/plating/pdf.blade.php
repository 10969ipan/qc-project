<!DOCTYPE html>
    @php
        $headerPlantCode = isset($plantCode) ? $plantCode : (isset($plant) && is_string($plant) ? strtolower($plant) : 'karawang');
        $docHeader = \App\Models\GeneralSetting::getDocHeader('plating', $headerPlantCode, [
            'no_dokumen' => '-',
            'tgl_terbit' => '-',
            'revisi' => '-',
            'halaman' => '- / -'
        ]);
    @endphp
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Plating Checksheet Report</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 8px;
            color: #333;
            margin: 0;
            padding: 0;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            table-layout: fixed;
        }

        .table th,
        .table td {
            border: 1px solid #000;
            padding: 4px;
            text-align: center;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .table thead th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 6px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .header-table td {
            border: 1px solid #000;
            padding: 5px;
            vertical-align: middle;
        }

        .logo {
            width: 80px;
            text-align: center;
        }

        .title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            color: #000;
        }

        .doc-info {
            width: 150px;
            font-size: 9px;
            text-align: left;
        }

        .doc-info table {
            width: 100%;
            border: none;
        }

        .doc-info td {
            border: none;
            padding: 1px 2px;
            text-align: left;
        }

        .text-success {
            color: #28a745;
        }

        .text-danger {
            color: #dc3545;
        }

        .badge {
            display: inline-block;
            padding: .25em .4em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: .25rem;
        }

        .badge-success {
            color: #fff;
            background-color: #28a745;
        }

        .badge-danger {
            color: #fff;
            background-color: #dc3545;
        }

        .badge-warning {
            color: #212529;
            background-color: #ffc107;
        }

        .text-uppercase {
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <table class="header-table">
        <tr>
            <td class="logo">
                <img src="{{ public_path('master item/ipp.jpg') }}" style="max-width: 70px;">
            </td>
            <td class="title">OUTGOING PLATING DATA REPORT</td>
            <td class="doc-info">
                <table>
                    <tr>
                        <td>Document No.</td>
                        <td>: QC-KRW-F-0183</td>
                    </tr>
                    <tr>
                        <td>Issue Date</td>
                        <td>: 25/03/2015</td>
                    </tr>
                    <tr>
                        <td>Revision No.</td>
                        <td>: 3</td>
                    </tr>
                    <tr>
                        <td>Revision Date</td>
                        <td>: 22/12/2025</td>
                    </tr>
                    <tr>
                        <td>Page</td>
                        <td>: 1/1</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="margin-bottom: 10px; font-size: 10px;">
        <strong>Period:</strong>
        {{ $startDate }} to {{ $endDate }}
        <br>
        <strong>Plant:</strong> {{ strtoupper($plantName) }}
    </div>

    <table class="table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 20px;">No</th>
                <th rowspan="2">Injection<br>(Date/Shf/Init)</th>
                <th rowspan="2">Plating<br>(Date/Shf/Lot)</th>
                <th rowspan="2">Quality<br>(Date/Shf)</th>
                <th rowspan="2">Time (Bef)</th>
                <th rowspan="2">Time (Aft)</th>
                <th rowspan="2">Cycle (s)</th>
                <th rowspan="2">SAP Code</th>
                <th rowspan="2" style="width: 80px;">Item Part</th>
                <th rowspan="2" style="width: 40px;">Cust</th>
                <th rowspan="2" style="width: 70px;">Part No</th>
                <th rowspan="2" style="width: 30px;">Total</th>
                <th rowspan="2" style="width: 30px;">OK</th>
                <th rowspan="2" style="width: 30px;">NG</th>
                <th colspan="2">NG Detail</th>
                {{-- <th rowspan="2">Jdg</th> --}}
                <th rowspan="2">Initials</th>
                <th rowspan="2">Remarks</th>
            </tr>
            <tr>
                <th style="width: 30px; min-width: 30px;">Pcs</th>
                <th style="width: 80px; min-width: 80px;">Type</th>
            </tr>
        </thead>
        <tbody>
            @foreach($checksheets as $checksheet)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $checksheet->injection_date ? $checksheet->injection_date->format('d/m/y') : '-' }} / {{ $checksheet->injection_shift ?? '-' }} / {{ $checksheet->injection_initials ?? '-' }}</td>
                    <td>{{ $checksheet->plating_date ? $checksheet->plating_date->format('d/m/y') : '-' }} / {{ $checksheet->plating_shift ?? '-' }} / {{ $checksheet->no_lot ?? '-' }}</td>
                    <td>{{ \Carbon\Carbon::parse($checksheet->date)->format('d/m/y') }} / {{ $checksheet->shift }}</td>
                    <td>{{ $checksheet->created_at->copy()->subSeconds($checksheet->cycle_time ?? 0)->format('H:i') }}</td>
                    <td>{{ $checksheet->created_at->format('H:i') }}</td>
                    <td>{{ $checksheet->cycle_time ?? '-' }}</td>
                    <td>{{ $checksheet->item->sap_code ?? '-' }}</td>
                    <td>{{ $checksheet->item->name ?? '-' }}</td>
                    <td>{{ $checksheet->item->customer ?? '-' }}</td>
                    <td>{{ $checksheet->item->part_number ?? '-' }}</td>
                    @php
                        $balIn = (int) ($checksheet->qty_from_balance ?? 0);
                        $rawCheckOk = max(0, (int) ($checksheet->total_qty ?? 0) - (int) ($checksheet->total_ng ?? 0));
                        $displayOk = ($balIn > 0 && (int) $checksheet->total_ok === ($rawCheckOk + $balIn))
                            ? $rawCheckOk
                            : (int) $checksheet->total_ok;
                    @endphp
                    <td>{{ $checksheet->total_qty }}</td>
                    <td class="text-success">
                        {{ $displayOk }}
                        @if($balIn > 0)
                            <div style="font-size: 6px; color: #333;">+{{ $balIn }}</div>
                        @endif
                    </td>
                    <td class="text-danger">{{ $checksheet->total_ng }}</td>

                    @php
                        $defectsData = is_array($checksheet->defects) ? $checksheet->defects : json_decode($checksheet->defects, true);
                        $pcsLines = [];
                        $nameLines = [];

                        if (is_array($defectsData)) {
                            foreach ($defectsData as $d) {
                                if (is_array($d) && isset($d['type'])) {
                                    $qty = $d['qty'] ?? 1;
                                    $pcsLines[] = $qty;
                                    $nameLines[] = $d['type'];
                                } elseif (is_string($d)) {
                                    $pcsLines[] = 1;
                                    $nameLines[] = $d;
                                }
                            }
                        }
                    @endphp

                    <td colspan="2" class="p-0 align-middle">
                        @if(count($pcsLines) > 0)
                            <table style="width: 100%; border-collapse: collapse; margin: 0; border: none; table-layout: fixed;">
                                <tbody>
                                    @foreach($pcsLines as $index => $qty)
                                        <tr style="border-bottom: {{ $index < count($pcsLines) - 1 ? '1px solid #000' : 'none' }};">
                                            <td style="width: 30px; min-width: 30px; border: none !important; border-right: 1px solid #000 !important; padding: 2px; text-align: center; vertical-align: middle;" class="text-danger">
                                                {{ $qty }}
                                            </td>
                                            <td style="width: 80px; min-width: 80px; border: none !important; padding: 2px; text-align: center; vertical-align: middle; font-size: 7px;" class="text-danger">
                                                {{ $nameLines[$index] ?? '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            -
                        @endif
                    </td>

                    {{--
                    <td>
                        <span class="badge badge-{{ $checksheet->judgment == 'OK' ? 'success' : 'danger' }}">
                            {{ $checksheet->judgment }}
                        </span>
                    </td>
                    --}}
                    <td class="text-uppercase">{{ $checksheet->operator_initials }}</td>
                    <td>{{ $checksheet->remarks ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
