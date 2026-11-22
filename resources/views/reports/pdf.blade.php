<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    @php
        $pdfStoreName = $currentTenant?->name ?? ($platformName ?? 'KasirLoka');
        $pdfStoreAddress = $currentTenant?->address;
    @endphp
    <title>Laporan Penjualan {{ $pdfStoreName }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11pt;
            color: #333333;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #11361b;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .header h1 {
            color: #11361b;
            margin: 0 0 5px 0;
            font-size: 22pt;
            font-weight: bold;
        }
        .header p {
            margin: 0;
            font-size: 10pt;
            color: #666666;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 25px;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 4px 0;
            font-size: 9.5pt;
        }
        .meta-label {
            font-weight: bold;
            color: #555555;
            width: 150px;
        }
        .summary-box {
            background-color: #f4f6f3;
            border-left: 4px solid #11361b;
            padding: 15px;
            margin-bottom: 25px;
        }
        .summary-title {
            font-weight: bold;
            color: #11361b;
            font-size: 12pt;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .summary-grid {
            width: 100%;
        }
        .summary-grid td {
            width: 33.33%;
            padding: 8px 5px;
            vertical-align: top;
        }
        .summary-value {
            font-size: 14pt;
            font-weight: bold;
            color: #11361b;
            margin-top: 3px;
        }
        .summary-value.danger {
            color: #c0392b;
        }
        .summary-label {
            font-size: 8.5pt;
            color: #666666;
            text-transform: uppercase;
        }
        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .report-table th {
            background-color: #11361b;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 8px 10px;
            font-size: 9.5pt;
        }
        .report-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #dddddd;
            font-size: 9.5pt;
            vertical-align: middle;
        }
        .report-table tr:nth-child(even) {
            background-color: #f9fbf9;
        }
        .text-center {
            text-align: center;
        }
        .text-end {
            text-align: right;
        }
        .fw-bold {
            font-weight: bold;
        }
        .badge {
            display: inline-block;
            padding: 3px 6px;
            font-size: 7.5pt;
            font-weight: bold;
            color: #11361b;
            background-color: #e8f5e9;
            border-radius: 4px;
        }
    </style>
</head>
<body>

    <!-- Header / Kop Laporan -->
    <div class="header">
        <h1>{{ strtoupper($pdfStoreName) }}</h1>
        <p>Laporan Kinerja Keuangan & Penjualan Produk{{ $pdfStoreAddress ? ' · ' . $pdfStoreAddress : '' }}</p>
    </div>

    <!-- Metadata Laporan -->
    <table class="meta-table">
        <tr>
            <td class="meta-label">Judul Laporan</td>
            <td>: Laporan Penjualan &amp; Laba Bersih</td>
            <td class="meta-label" style="text-align: right; width: 100px;">Tanggal Cetak</td>
            <td style="text-align: right;">: {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
        <tr>
            <td class="meta-label">Periode Laporan</td>
            <td>: {{ $date_range_label }}</td>
            <td class="meta-label" style="text-align: right; width: 100px;">Nama Admin</td>
            <td style="text-align: right;">: {{ $admin_name }}</td>
        </tr>
    </table>

    <!-- Ringkasan Finansial -->
    <div class="summary-box">
        <div class="summary-title">Ringkasan Finansial</div>
        <table class="summary-grid">
            <tr>
                <td>
                    <div class="summary-label">Total Omzet (Sales)</div>
                    <div class="summary-value">Rp{{ number_format($total_sales, 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Total Keuntungan (Profit)</div>
                    <div class="summary-value" style="color: #27ae60;">Rp{{ number_format($total_profit, 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Estimasi Modal (Cost)</div>
                    <div class="summary-value danger">Rp{{ number_format($estimated_cost, 0, ',', '.') }}</div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="summary-label">Jumlah Transaksi</div>
                    <div class="summary-value" style="color: #2c3e50;">{{ number_format($total_transactions, 0, ',', '.') }} nota</div>
                </td>
                <td>
                    <div class="summary-label">Total Pengeluaran Kas</div>
                    <div class="summary-value danger">Rp{{ number_format($total_expenses ?? 0, 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Laba Bersih Aktual (Net Profit)</div>
                    <div class="summary-value" style="color: {{ ($net_profit ?? 0) >= 0 ? '#11361b' : '#c0392b' }};">Rp{{ number_format($net_profit ?? 0, 0, ',', '.') }}</div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="summary-label">Omzet Tunai ({{ $cash_count ?? 0 }} nota)</div>
                    <div class="summary-value" style="font-size: 11.5pt; color: #166534;">Rp{{ number_format($cash_sales ?? 0, 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Omzet QRIS ({{ $qris_count ?? 0 }} nota)</div>
                    <div class="summary-value" style="font-size: 11.5pt; color: #0369a1;">Rp{{ number_format($qris_sales ?? 0, 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Diskon Promo · Jam Puncak</div>
                    <div class="summary-value" style="font-size: 10.5pt; color: #b45309;">
                        Rp{{ number_format($total_discount ?? 0, 0, ',', '.') }}
                        @if(!empty($peak_hour_label) && ($peak_hour_count ?? 0) > 0)
                            · {{ $peak_hour_label }}
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Rincian Penjualan per Menu -->
    <div style="font-weight: bold; font-size: 11pt; color: #11361b; margin-top: 15px; margin-bottom: 5px; text-transform: uppercase;">
        Rincian Penjualan per Menu
    </div>
    
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">No</th>
                <th>Nama Menu</th>
                <th>Kategori</th>
                <th class="text-center" style="width: 80px;">Jumlah</th>
                <th class="text-end" style="width: 100px;">Omzet</th>
                <th class="text-end" style="width: 100px;">Keuntungan</th>
                <th class="text-end" style="width: 100px;">Estimasi Modal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="fw-bold">{{ $item->menu_name }}</td>
                    <td><span class="badge">{{ $item->category_name }}</span></td>
                    <td class="text-center fw-bold">{{ $item->total_quantity }} pcs</td>
                    <td class="text-end">Rp{{ number_format($item->total_sales, 0, ',', '.') }}</td>
                    <td class="text-end fw-bold" style="color: #27ae60;">Rp{{ number_format($item->total_profit, 0, ',', '.') }}</td>
                    <td class="text-end" style="color: #c0392b;">Rp{{ number_format($item->total_estimated_cost, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if(!empty($cashier_breakdown) && count($cashier_breakdown) > 0)
        <div style="font-weight: bold; font-size: 11pt; color: #11361b; margin-top: 25px; margin-bottom: 5px; text-transform: uppercase;">
            Rekap Penjualan &amp; Setor Kas per Kasir
        </div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 35px;" class="text-center">No</th>
                    <th>Nama Kasir / Admin</th>
                    <th class="text-center" style="width: 75px;">Peran</th>
                    <th class="text-center" style="width: 75px;">Nota</th>
                    <th class="text-end" style="width: 110px;">Omzet Tunai</th>
                    <th class="text-end" style="width: 110px;">Omzet QRIS</th>
                    <th class="text-end" style="width: 115px;">Total Omzet</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cashier_breakdown as $cIdx => $cb)
                    <tr>
                        <td class="text-center">{{ $cIdx + 1 }}</td>
                        <td class="fw-bold">{{ $cb['name'] }}</td>
                        <td class="text-center">{{ strtoupper($cb['role']) }}</td>
                        <td class="text-center">{{ number_format($cb['tx_count'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp{{ number_format($cb['cash_sales'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp{{ number_format($cb['qris_sales'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold" style="color: #11361b;">Rp{{ number_format($cb['total_sales'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(!empty($expenses_list) && count($expenses_list) > 0)
        <div style="font-weight: bold; font-size: 11pt; color: #991b1b; margin-top: 25px; margin-bottom: 5px; text-transform: uppercase;">
            Rincian Pengeluaran Kas Operasional
        </div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 35px; background-color: #991b1b;" class="text-center">No</th>
                    <th style="width: 85px; background-color: #991b1b;">Tanggal</th>
                    <th style="width: 110px; background-color: #991b1b;">Kategori</th>
                    <th style="background-color: #991b1b;">Keterangan</th>
                    <th style="width: 75px; background-color: #991b1b;" class="text-center">Sumber</th>
                    <th style="width: 105px; background-color: #991b1b;" class="text-end">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($expenses_list as $eIdx => $exp)
                    <tr>
                        <td class="text-center">{{ $eIdx + 1 }}</td>
                        <td>{{ $exp->expense_date?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $exp->category }}</td>
                        <td>{{ $exp->description }}</td>
                        <td class="text-center">{{ strtoupper($exp->payment_method ?? 'TUNAI') }}</td>
                        <td class="text-end fw-bold" style="color: #c0392b;">Rp{{ number_format((float)$exp->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

</body>
</html>
