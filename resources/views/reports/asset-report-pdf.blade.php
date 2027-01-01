<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Fixed Asset Depreciation Report</title>

    <style>
        @page {
            size: A4 landscape;
            margin: 20px;
        }

        body {
            color: #222;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
        }

        h1,
        h2 {
            margin: 0 0 5px;
        }

        h1 {
            color: #1f3864;
            font-size: 15px;
        }

        h2 {
            font-size: 12px;
        }

        .metadata {
            color: #555;
            margin-bottom: 10px;
        }

        table.assets {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        .assets th,
        .assets td {
            border: 1px solid #b7c9d6;
            font-size: 5.5px;
            padding: 3px 2px;
            overflow-wrap: break-word;
            vertical-align: middle;
        }

        .assets th {
            background: #1f3864;
            color: #fff;
            font-size: 6px;
            text-align: center;
        }

        .assets td.number {
            text-align: right;
            white-space: nowrap;
        }

        .assets tr.category {
            background: #dce6f1;
            font-weight: bold;
            page-break-inside: avoid;
        }

        .assets tr.asset {
            page-break-inside: avoid;
        }

        .signatures {
            border-collapse: collapse;
            margin-top: 28px;
            page-break-inside: avoid;
            table-layout: fixed;
            width: 100%;
        }

        .signatures td {
            padding: 0;
        }

        .signatures .section-title {
            font-weight: bold;
        }

        .signatures .prepared {
            width: 10%;
  
        }

        .signatures .spacer {
            width: 33.33%;
        }

        .signatures .verified {
            text-align: left;
            width: 10%;

        }

        .signatures .signature-space {
            height: 48px;
        }

        .signatures .signature-name-space {
            height: 16px;
        }

        .signatures .signature-line {
            border-bottom: 1px solid #222;
            height: 1px;
        }
    </style>
</head>
<body>
    <h1>{{ $organizationName ?? '' }}</h1>

    <h2>Fixed Asset Depreciation Report</h2>
    <div class="metadata">
        Report Date: {{ \Carbon\CarbonImmutable::parse($report['generated_at'] ?? now())->format('d-M-Y') }}
        &nbsp;&nbsp; Reporting Period: {{ $report['period']['start_date'] }} to {{ $report['period']['end_date'] }}
    </div>

    <table class="assets">
        <colgroup>
            <col style="width: 14%">
            <col style="width: 6%">
            <col style="width: 8%">
            <col style="width: 5%">
            <col style="width: 6%">
            <col style="width: 6%">
            <col style="width: 6%">
            <col style="width: 6%">
            <col style="width: 4%">
            <col style="width: 6%">
            <col style="width: 6%">
            <col style="width: 5%">
            <col style="width: 9%">
            <col style="width: 7%">
            <col style="width: 6%">
        </colgroup>
        <thead>
            <tr>
                <th>No</th>
                <th>Tran. Date</th>
                <th>Asset Name</th>
                <th>Asset #</th>
                <th>Acquisition Date</th>
                <th>Transfer Date</th>
                <th>Historical Cost</th>
                <th>NBC Total Cost</th>
                <th>Useful Life</th>
                <th>Straight Line Rate (Year)</th>
                <th>Straight Line Rate (Month)</th>
                <th>Depr. Exp</th>
                <th>Total Accumulated as of Current Date</th>
                <th>Current Month Depre.</th>
                <th>Ending Net Book Value</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['groups'] as $group)
                <tr class="category">
                    <td>Type: {{ $group['category_name'] ?? 'Uncategorized' }}</td>
                    <td colspan="11"></td>
                    <td class="number">{{ number_format((float) $group['totals']['total_accumulated_depreciation'], 2) }}</td>
                    <td class="number">{{ number_format((float) $group['totals']['current_month_depreciation'], 2) }}</td>
                    <td class="number">{{ number_format((float) $group['totals']['ending_net_book_value'], 2) }}</td>
                </tr>
                @foreach ($group['assets'] as $index => $asset)
                    <tr class="asset">
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $asset['transaction_date'] ? \Carbon\CarbonImmutable::parse($asset['transaction_date'])->format('d-M-Y') : '-' }}</td>
                        <td>{{ $asset['asset_name'] }}</td>
                        <td>{{ $asset['asset_tag'] ?? '-' }}</td>
                        <td>{{ $asset['acquisition_date'] ? \Carbon\CarbonImmutable::parse($asset['acquisition_date'])->format('d-M-Y') : '-' }}</td>
                        <td>{{ $asset['transfer_date'] ? \Carbon\CarbonImmutable::parse($asset['transfer_date'])->format('d-M-Y') : '-' }}</td>
                        <td class="number">{{ number_format((float) $asset['historical_cost'], 2) }}</td>
                        <td class="number">{{ number_format((float) $asset['ending_net_book_value'], 2) }}</td>
                        <td class="number">{{ (int) $asset['useful_life_years'] }}</td>
                        <td class="number">{{ number_format((float) $asset['straight_line_rate_year'], 2) }}%</td>
                        <td class="number">{{ number_format((float) $asset['straight_line_rate_month'], 2) }}%</td>
                        <td class="number">{{ number_format((float) $asset['period_depreciation'], 2) }}</td>
                        <td class="number">{{ number_format((float) $asset['total_accumulated_depreciation'], 2) }}</td>
                        <td class="number">{{ number_format((float) $asset['current_month_depreciation'], 2) }}</td>
                        <td class="number">{{ number_format((float) $asset['ending_net_book_value'], 2) }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="15">No assets found for this reporting period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td class="section-title prepared">Prepared By</td>
            <td class="spacer"></td>
            <td class="section-title verified">Verified By</td>
        </tr>
        <tr>
            <td class="signature-space prepared"></td>
            <td class="spacer"></td>
            <td class="signature-space verified"></td>
        </tr>
        <tr>
            <td class="signature-line prepared"></td>
            <td class="spacer"></td>
            <td class="signature-line verified"></td>
        </tr>
        <tr>
            <td class="signature-name-space prepared"></td>
            <td class="spacer"></td>
            <td class="signature-name-space verified"></td>
        </tr>
        <tr>
            <td class="prepared">Name:</td>
            <td class="spacer"></td>
            <td class="verified">Name:</td>
        </tr>
        <tr>
            <td class="prepared">Position:</td>
            <td class="spacer"></td>
            <td class="verified">Position:</td>
        </tr>
        <tr>
            <td class="prepared">Date:</td>
            <td class="spacer"></td>
            <td class="verified">Date:</td>
        </tr>
    </table>
</body>
</html>
