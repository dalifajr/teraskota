<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $storeName = $currentTenant?->name ?? ($platformName ?? 'KasirLoka');
        $storeAddress = $currentTenant?->address;
        $storePhone = $currentTenant?->phone;
        $tzCode = match($currentTenant?->timezone ?? 'Asia/Jakarta') {
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => 'WIB',
        };
    @endphp
    <title>Tutup Buku Harian ({{ $dateStr }}) — {{ $storeName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            background: #f3f6f4;
            color: #1f2937;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            font-variant-numeric: tabular-nums;
        }
        .closing-sheet {
            max-width: 820px;
            margin: 24px auto 40px;
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 12px 32px rgba(17, 54, 27, 0.08);
            overflow: hidden;
        }
        .closing-header {
            background: linear-gradient(135deg, #11361b 0%, #1c572b 100%);
            color: #ffffff;
            padding: 22px 30px;
        }
        .drawer-highlight {
            background: #ecfdf5;
            border: 2px solid #16a34a;
            border-radius: 12px;
            padding: 16px 20px;
        }
        .sign-box {
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            padding: 14px;
            min-height: 112px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .closing-sheet {
                max-width: 100%;
                margin: 0;
                border: 1px solid #cbd5e1;
                box-shadow: none;
                border-radius: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container py-3 no-print" style="max-width: 820px;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex gap-2">
                <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="fa-solid fa-gauge-high me-1"></i>Dashboard
                </a>
                <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="fa-solid fa-chart-line me-1"></i>Laporan
                </a>
            </div>
            <div class="d-flex align-items-center gap-2">
                <form method="GET" action="{{ route('reports.daily-closing') }}" class="d-flex align-items-center gap-1 m-0">
                    <input type="date" name="date" class="form-control form-control-sm" value="{{ $dateStr }}" onchange="this.form.submit()" aria-label="Pilih Tanggal Tutup Kasir">
                </form>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-semibold" onclick="window.print()">
                    <i class="fa-solid fa-print me-1"></i>Cetak Z-Report
                </button>
            </div>
        </div>
    </div>

    <main class="closing-sheet">
        <div class="closing-header d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <div class="small text-uppercase opacity-75 fw-semibold" style="letter-spacing: 0.08em;">Laporan Tutup Buku Kasir Harian (Z-Report)</div>
                <h3 class="fw-bold m-0 mt-1">{{ strtoupper($storeName) }}</h3>
                @if($storeAddress || $storePhone)
                    <div class="small opacity-75 mt-1">{{ $storeAddress }}{{ $storeAddress && $storePhone ? ' · ' : '' }}{{ $storePhone }}</div>
                @endif
            </div>
            <div class="text-md-end small">
                <div class="fw-bold fs-6">{{ $targetDate->translatedFormat('l, d F Y') }}</div>
                <div class="opacity-75">Dicetak: {{ now()->translatedFormat('d M Y, H:i') }} {{ $tzCode }}</div>
                <div class="opacity-75">Oleh: {{ $printedBy }}</div>
            </div>
        </div>

        <div class="p-4">
            <!-- Rekonsiliasi Laci Kasir -->
            <div class="drawer-highlight mb-4">
                <div class="row align-items-center g-3">
                    <div class="col-md-7">
                        <div class="small text-uppercase fw-bold text-success">Estimasi Uang Fisik di Laci Kasir</div>
                        <div class="fs-2 fw-bold {{ $estimatedCashDrawer >= 0 ? 'text-dark' : 'text-danger' }} lh-sm mt-1">
                            Rp{{ number_format($estimatedCashDrawer, 0, ',', '.') }}
                        </div>
                        <div class="small text-muted mt-1">
                            Omzet Tunai (<strong>Rp{{ number_format($cashSales, 0, ',', '.') }}</strong>) &minus; Pengeluaran Tunai (<strong>Rp{{ number_format($cashExpenses, 0, ',', '.') }}</strong>)
                        </div>
                    </div>
                    <div class="col-md-5 text-md-end small border-start-md">
                        <div class="mb-1">Status Nota: <strong class="text-success">{{ $paidCount }} Lunas</strong> · <span class="text-warning-emphasis">{{ $pendingCount }} Pending</span> · <span class="text-muted">{{ $voidCount }} Batal/Exp</span></div>
                        <div class="mb-1">Total Item Terjual: <strong>{{ number_format($totalQty, 0, ',', '.') }} pcs</strong></div>
                        <div>Laba Bersih Hari Ini: <strong class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">Rp{{ number_format($netProfit, 0, ',', '.') }}</strong></div>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Arus Kas -->
            <div class="row g-3 mb-4 small">
                <div class="col-md-6">
                    <div class="p-3 border rounded-3 h-100">
                        <h6 class="fw-bold text-dark mb-2 pb-2 border-bottom"><i class="fa-solid fa-cash-register text-success me-1"></i>Ringkasan Penjualan</h6>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Penjualan Kotor (Subtotal)</span><strong>Rp{{ number_format($grossSubtotal, 0, ',', '.') }}</strong></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Total Diskon Promo</span><strong class="text-warning-emphasis">-Rp{{ number_format($totalDiscount, 0, ',', '.') }}</strong></div>
                        <div class="d-flex justify-content-between py-1 border-top mt-1 pt-2"><span class="fw-bold">Total Omzet Bersih</span><strong class="text-success fs-6">Rp{{ number_format($totalSales, 0, ',', '.') }}</strong></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">&bull; Tunai ({{ $cashCount }} nota)</span><span>Rp{{ number_format($cashSales, 0, ',', '.') }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">&bull; QRIS ({{ $qrisCount }} nota)</span><span>Rp{{ number_format($qrisSales, 0, ',', '.') }}</span></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 border rounded-3 h-100">
                        <h6 class="fw-bold text-dark mb-2 pb-2 border-bottom"><i class="fa-solid fa-money-bill-transfer text-danger me-1"></i>Ringkasan Pengeluaran &amp; Laba</h6>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Pengeluaran Kas Tunai (Laci)</span><strong class="text-danger">Rp{{ number_format($cashExpenses, 0, ',', '.') }}</strong></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Pengeluaran Non-Tunai / Transfer</span><strong class="text-primary">Rp{{ number_format($nonCashExpenses, 0, ',', '.') }}</strong></div>
                        <div class="d-flex justify-content-between py-1 border-top mt-1 pt-2"><span class="fw-bold">Total Pengeluaran</span><strong class="text-danger">Rp{{ number_format($totalExpenses, 0, ',', '.') }}</strong></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Laba Kotor Penjualan</span><span>Rp{{ number_format($totalProfit, 0, ',', '.') }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="fw-bold">Laba Bersih Aktual</span><strong class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">Rp{{ number_format($netProfit, 0, ',', '.') }}</strong></div>
                    </div>
                </div>
            </div>

            <!-- Rekap Setor per Kasir -->
            <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-user-check text-success me-1"></i>Rekap Setor Shift per Kasir</h6>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Kasir / Admin</th>
                            <th class="text-center">Nota</th>
                            <th class="text-end">Setor Tunai</th>
                            <th class="text-end">QRIS</th>
                            <th class="text-end">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cashierBreakdown as $cb)
                            <tr>
                                <td class="fw-semibold">{{ $cb['name'] }} <span class="text-muted text-uppercase">({{ $cb['role'] }})</span></td>
                                <td class="text-center">{{ $cb['tx_count'] }}</td>
                                <td class="text-end fw-semibold">Rp{{ number_format($cb['cash_sales'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp{{ number_format($cb['qris_sales'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold text-success">Rp{{ number_format($cb['total_sales'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada transaksi lunas pada tanggal ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="row g-4 mb-4">
                <!-- Top 5 Menu -->
                <div class="col-md-6">
                    <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-trophy text-warning me-1"></i>Top 5 Menu Hari Ini</h6>
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Menu</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Omzet</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topMenus as $tm)
                                <tr>
                                    <td class="fw-semibold">{{ $tm->menu_name }}</td>
                                    <td class="text-center">{{ $tm->qty }}</td>
                                    <td class="text-end">Rp{{ number_format((float)$tm->sales, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-2">Tidak ada data penjualan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Rincian Pengeluaran Hari Ini -->
                <div class="col-md-6">
                    <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-receipt text-danger me-1"></i>Pengeluaran Hari Ini ({{ $expenses->count() }})</h6>
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Keterangan</th>
                                <th class="text-center">Sumber</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenses as $exp)
                                <tr>
                                    <td>{{ $exp->description }}</td>
                                    <td class="text-center text-uppercase">{{ $exp->payment_method }}</td>
                                    <td class="text-end text-danger fw-semibold">Rp{{ number_format((float)$exp->amount, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-2">Tidak ada pengeluaran kas hari ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kolom Tanda Tangan Serah Terima Shift -->
            <div class="row g-3 pt-2 small">
                <div class="col-6">
                    <div class="sign-box">
                        <div class="text-muted fw-semibold">Diserahkan Oleh (Kasir Shift)</div>
                        <div class="border-top pt-2 text-muted">( ........................................ )</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="sign-box">
                        <div class="text-muted fw-semibold">Diterima &amp; Diperiksa (Admin / Pemilik)</div>
                        <div class="border-top pt-2 text-dark fw-semibold">{{ $printedBy }}</div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
