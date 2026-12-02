<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Plating Balance Part Report</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .header-table td {
            border: 1px solid #000;
            padding: 5px 8px;
            vertical-align: middle;
        }

        .logo-cell {
            width: 80px;
            text-align: center;
        }

        .title-cell {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .meta-cell {
            width: 165px;
            font-size: 8.5px;
            line-height: 1.4;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table thead { display: table-header-group; }

        .data-table th {
            border: 1px solid #000;
            padding: 5px 6px;
            text-align: center;
            vertical-align: middle;
            background-color: #f2f2f2 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8px;
        }

        .data-table td {
            border: 1px solid #000;
            padding: 4px 6px;
            text-align: center;
            vertical-align: middle;
            font-size: 8.5px;
            word-wrap: break-word;
        }

        .data-table tbody tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .text-left { text-align: left !important; }
        .font-bold { font-weight: bold; }
        .part-no { color: #333; font-size: 7.5px; display: block; margin-top: 1px; }

        .summary-row td {
            background-color: #f8f9fa !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            font-weight: bold;
        }

        .print-footer {
            margin-top: 8mm;
            font-size: 8px;
            color: #333;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                <img src="{{ asset('master item/ipp.jpg') }}" alt="IPP Logo" style="max-width: 62px; max-height: 44px; object-fit: contain;">
            </td>
            <td class="title-cell">
                Plating Balance Part Report
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 26px;">No</th>
                <th class="text-left" style="width: 135px;">Item Part / Part No</th>
                <th class="text-left">Customer</th>
                <th style="white-space: nowrap;">Prod. Date / Shift / Lot No</th>
                <th style="width: 55px; white-space: nowrap;">Balance</th>
                <th style="width: 95px; white-space: nowrap;">Updated At</th>
            </tr>
        </thead>
        <tbody>
            @forelse($balances as $bal)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-left">
                        <span class="font-bold">{{ $bal->item?->name ?? '-' }}</span>
                        <span class="part-no">{{ $bal->item?->part_number ?? '-' }}</span>
                    </td>
                    <td class="text-left">{{ $bal->item?->customer ?? '-' }}</td>
                    <td style="white-space: nowrap;">{{ $bal->plating_date ? $bal->plating_date->format('d/m/Y') : '-' }} / {{ $bal->plating_shift ?? '-' }} / <strong>{{ $bal->no_lot }}</strong></td>
                    <td class="font-bold" style="white-space: nowrap;">{{ number_format($bal->qty_sisa) }} pcs</td>
                    <td style="white-space: nowrap;">{{ $bal->updated_at ? $bal->updated_at->format('d/m/Y H:i') : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="padding: 16px; color: #666;">No active Balance Part data available.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="print-footer">
        Printed by: {{ auth()->user()->name ?? '-' }} &bull; {{ now()->format('d/m/Y H:i:s') }}
    </div>

    <script src="{{ asset('js/checksheet/plating-balance-print.js') }}?v={{ filemtime(public_path('js/checksheet/plating-balance-print.js')) }}"></script>
</body>
</html>
