@extends('layouts.app')

@section('title', 'Laporan Penjualan')
@section('page_title', 'Laporan Penjualan')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page">Laporan Penjualan</li>
@endsection

@section('content')
<!-- Compact Filter Toolbar -->
<div class="kl-filter-toolbar p-3 mb-4">
    <form action="{{ route('reports.index') }}" method="GET" id="reportFilterForm" class="row g-2 align-items-end">
        <!-- Period dropdown -->
        <div class="col-6 col-md-2">
            <label for="period" class="form-label fw-semibold text-dark small mb-1"><i class="fa-solid fa-calendar text-success me-1"></i>Periode</label>
            <select name="period" id="period" class="form-select form-select-sm">
                <option value="today" {{ $period === 'today' ? 'selected' : '' }}>Hari Ini</option>
                <option value="this_week" {{ $period === 'this_week' ? 'selected' : '' }}>Minggu Ini</option>
                <option value="this_month" {{ $period === 'this_month' ? 'selected' : '' }}>Bulan Ini</option>
                <option value="this_year" {{ $period === 'this_year' ? 'selected' : '' }}>Tahun Ini</option>
                <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Rentang Tanggal...</option>
            </select>
        </div>

        <!-- Custom date parameters -->
        <div class="col-6 col-md-2 custom-date-field" id="start_date_container" style="display: none;">
            <label for="start_date" class="form-label fw-semibold text-dark small mb-1">Mulai</label>
            <input type="date" name="start_date" id="start_date" class="form-control form-control-sm" value="{{ $start_date }}">
        </div>

        <div class="col-6 col-md-2 custom-date-field" id="end_date_container" style="display: none;">
            <label for="end_date" class="form-label fw-semibold text-dark small mb-1">Akhir</label>
            <input type="date" name="end_date" id="end_date" class="form-control form-control-sm" value="{{ $end_date }}">
        </div>

        <!-- Category selection -->
        <div class="col-6 col-md-2">
            <label for="category_id" class="form-label fw-semibold text-dark small mb-1"><i class="fa-solid fa-tag text-success me-1"></i>Kategori</label>
            <select name="category_id" id="category_id" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ $category_id == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Menu selection -->
        <div class="col-6 col-md-2">
            <label for="menu_id" class="form-label fw-semibold text-dark small mb-1"><i class="fa-solid fa-mug-hot text-success me-1"></i>Menu</label>
            <select name="menu_id" id="menu_id" class="form-select form-select-sm">
                <option value="">Semua Menu</option>
                @foreach($menus as $menu)
                    <option value="{{ $menu->id }}" {{ $menu_id == $menu->id ? 'selected' : '' }}>
                        [{{ $menu->code }}] {{ $menu->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Buttons -->
        <div class="col-12 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-green flex-grow-1"><i class="fa-solid fa-filter me-1"></i>Terapkan</button>
            <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<!-- Metrics summary boxes (Fixed valid Bootstrap 5 5-column responsive grid) -->
<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4" style="font-variant-numeric: tabular-nums;">
    <!-- Transactions count -->
    <div class="col">
        <div class="card premium-card border-0 bg-white h-100 shadow-sm">
            <div class="card-body p-3">
                <small class="text-muted d-block fw-semibold mb-2 text-uppercase">Transaksi</small>
                <h3 class="fw-bold text-dark m-0">{{ number_format($total_transactions, 0, ',', '.') }}</h3>
                <small class="text-muted">Total nota invoice</small>
            </div>
        </div>
    </div>
    
    <!-- Product quantity count -->
    <div class="col">
        <div class="card premium-card border-0 bg-white h-100 shadow-sm">
            <div class="card-body p-3">
                <small class="text-muted d-block fw-semibold mb-2 text-uppercase">Item Terjual</small>
                <h3 class="fw-bold text-success m-0">{{ number_format($total_quantity, 0, ',', '.') }} pcs</h3>
                <small class="text-muted">Volume produk terjual</small>
            </div>
        </div>
    </div>

    <!-- Sales Omzet -->
    <div class="col">
        <div class="card premium-card border-0 bg-white h-100 shadow-sm">
            <div class="card-body p-3">
                <small class="text-muted d-block fw-semibold mb-2 text-uppercase">Total Omzet</small>
                <h3 class="fw-bold text-primary m-0">Rp{{ number_format($total_sales, 0, ',', '.') }}</h3>
                <small class="text-muted">Pendapatan kotor</small>
            </div>
        </div>
    </div>

    <!-- Total profit -->
    <div class="col">
        <div class="card premium-card border-0 bg-white h-100 shadow-sm">
            <div class="card-body p-3">
                <small class="text-muted d-block fw-semibold mb-2 text-uppercase">Laba Kotor</small>
                <h3 class="fw-bold text-success m-0">Rp{{ number_format($total_profit, 0, ',', '.') }}</h3>
                <small class="text-muted">Omzet &minus; estimasi modal</small>
            </div>
        </div>
    </div>

    <!-- Estimated cost -->
    <div class="col">
        <div class="card premium-card border-0 bg-white h-100 shadow-sm">
            <div class="card-body p-3">
                <small class="text-muted d-block fw-semibold mb-2 text-uppercase">Estimasi Modal</small>
                <h3 class="fw-bold text-danger m-0">Rp{{ number_format($estimated_cost, 0, ',', '.') }}</h3>
                <small class="text-muted">Harga pokok penjualan</small>
            </div>
        </div>
    </div>
</div>

<!-- Secondary metrics cards + Payment Channel Breakdown -->
<div class="row g-3 mb-4" style="font-variant-numeric: tabular-nums;">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card premium-card border-0 p-3 bg-white shadow-sm h-100">
            <span class="small text-muted d-block mb-1"><i class="fa-solid fa-money-bill-wave text-success me-1"></i>Omzet Tunai</span>
            <strong class="fs-6 text-dark">Rp{{ number_format($cash_sales ?? 0, 0, ',', '.') }}</strong>
            <small class="text-muted d-block">{{ $cash_count ?? 0 }} nota</small>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card premium-card border-0 p-3 bg-white shadow-sm h-100">
            <span class="small text-muted d-block mb-1"><i class="fa-solid fa-qrcode text-info me-1"></i>Omzet QRIS</span>
            <strong class="fs-6 text-dark">Rp{{ number_format($qris_sales ?? 0, 0, ',', '.') }}</strong>
            <small class="text-muted d-block">{{ $qris_count ?? 0 }} nota</small>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card premium-card border-0 p-3 bg-white shadow-sm h-100">
            <span class="small text-muted d-block mb-1">Diskon Promo</span>
            <strong class="fs-6 text-warning">Rp{{ number_format($total_discount ?? 0, 0, ',', '.') }}</strong>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card premium-card border-0 p-3 bg-white shadow-sm h-100">
            <span class="small text-muted d-block mb-1">Pengeluaran Kas</span>
            <strong class="fs-6 text-danger">Rp{{ number_format($total_expenses ?? 0, 0, ',', '.') }}</strong>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card premium-card border-0 p-3 bg-white shadow-sm h-100" style="border-left: 4px solid var(--primary-green) !important;">
            <span class="small text-muted d-block mb-1">Laba Bersih Aktual</span>
            <strong class="fs-6 {{ ($net_profit ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">Rp{{ number_format($net_profit ?? 0, 0, ',', '.') }}</strong>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card premium-card border-0 p-3 bg-white shadow-sm h-100">
            <span class="small text-muted d-block mb-1"><i class="fa-solid fa-trophy text-warning me-1"></i>Terlaris</span>
            <strong class="small text-success text-truncate d-block" title="{{ $best_seller }}">{{ $best_seller }}</strong>
        </div>
    </div>
</div>

@php
    $repStoreName = $currentTenant?->name ?? ($platformName ?? 'KasirLoka');
    $waReportSummary = "*LAPORAN PENJUALAN " . strtoupper($repStoreName) . "*\n"
        . "Periode: {$date_range_label}\n"
        . "--------------------------------\n"
        . "Transaksi   : " . number_format($total_transactions, 0, ',', '.') . " nota (" . number_format($total_quantity, 0, ',', '.') . " pcs)\n"
        . "Total Omzet : Rp" . number_format($total_sales, 0, ',', '.') . "\n"
        . "  - Tunai   : Rp" . number_format($cash_sales ?? 0, 0, ',', '.') . "\n"
        . "  - QRIS    : Rp" . number_format($qris_sales ?? 0, 0, ',', '.') . "\n"
        . "Laba Kotor  : Rp" . number_format($total_profit, 0, ',', '.') . "\n"
        . "Pengeluaran : Rp" . number_format($total_expenses ?? 0, 0, ',', '.') . "\n"
        . "--------------------------------\n"
        . "*LABA BERSIH: Rp" . number_format($net_profit ?? 0, 0, ',', '.') . "*\n"
        . "Terlaris    : {$best_seller}";
@endphp

<!-- Analisa Jam Ramai (Peak Hours) -->
@if(!empty($hourly_stats))
<div class="card premium-card mb-4">
    <div class="premium-header py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-clock text-success me-2"></i>Analisa Jam Ramai (Peak Hours)</h6>
            <small class="text-muted">Distribusi jumlah transaksi per jam operasional untuk membantu atur shift kasir &amp; stok.</small>
        </div>
        @if(($peak_hour_count ?? 0) > 0)
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-3 py-2">
                <i class="fa-solid fa-fire text-warning me-1"></i>Puncak Ramai: <strong>{{ $peak_hour_label }}</strong> ({{ $peak_hour_count }} nota)
            </span>
        @endif
    </div>
    <div class="card-body p-3 p-md-4">
        <div style="height: 210px; position: relative;">
            <canvas id="peakHoursChart"></canvas>
        </div>
    </div>
</div>
@endif

<!-- Rekap Setor Kas per Kasir / Admin -->
@if(!empty($cashier_breakdown))
<div class="card premium-card mb-4">
    <div class="premium-header py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-user-check text-success me-2"></i>Rekap Penjualan &amp; Setor Kas per Kasir</h6>
            <small class="text-muted">Ringkasan kontribusi nota serta pemisahan omzet Tunai vs QRIS per akun pada periode terpilih.</small>
        </div>
        <span class="badge bg-light text-dark border rounded-pill px-3 py-2">{{ count($cashier_breakdown) }} Akun Aktif</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small" style="font-variant-numeric: tabular-nums;">
                <thead class="table-light">
                    <tr>
                        <th style="width: 54px;">No</th>
                        <th>Nama Kasir / Admin</th>
                        <th class="text-center">Peran</th>
                        <th class="text-center">Jumlah Nota</th>
                        <th class="text-end">Omzet Tunai (Setor Laci)</th>
                        <th class="text-end">Omzet QRIS</th>
                        <th class="text-end">Total Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cashier_breakdown as $cIdx => $cb)
                        <tr>
                            <td>{{ $cIdx + 1 }}</td>
                            <td class="fw-semibold text-dark">{{ $cb['name'] }}</td>
                            <td class="text-center">
                                <span class="badge {{ $cb['role'] === 'admin' ? 'bg-primary' : 'bg-success' }} rounded-pill text-uppercase" style="font-size: 0.68rem;">{{ $cb['role'] }}</span>
                            </td>
                            <td class="text-center fw-semibold">{{ number_format($cb['tx_count'], 0, ',', '.') }} nota</td>
                            <td class="text-end fw-semibold text-dark">Rp{{ number_format($cb['cash_sales'], 0, ',', '.') }}</td>
                            <td class="text-end text-info fw-semibold">Rp{{ number_format($cb['qris_sales'], 0, ',', '.') }}</td>
                            <td class="text-end fw-bold text-success">Rp{{ number_format($cb['total_sales'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<!-- Laporan detail table -->
<div class="card premium-card">
    <div class="premium-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="m-0 fw-semibold text-dark"><i class="fa-solid fa-file-invoice text-success me-2"></i> Rincian Laporan</h5>
            <small class="text-muted">Menampilkan data periode: <strong>{{ $date_range_label }}</strong></small>
        </div>
        
        <!-- Print, Share WA & Export Actions (Primary + Compact Dropdown) -->
        <div class="kl-action-group">
            <a href="{{ route('reports.daily-closing') }}" target="_blank" class="btn btn-outline-dark btn-sm fw-semibold" title="Cetak Laporan Tutup Kasir Harian (Z-Report)">
                <i class="fa-solid fa-print me-1"></i>Tutup Kasir
            </a>
            <a href="{{ route('reports.pdf', request()->query()) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i>Cetak PDF
            </a>
            <div class="dropdown kl-action-dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold d-inline-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opsi Ekspor dan Bagikan">
                    <i class="fa-solid fa-bars"></i>
                    <span>Ekspor &amp; Bagikan</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end kl-action-menu">
                    <li>
                        <a href="https://wa.me/?text={{ urlencode($waReportSummary) }}" target="_blank" rel="noopener noreferrer" class="dropdown-item">
                            <i class="fa-brands fa-whatsapp text-success"></i>
                            <span>Bagikan WA</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('reports.export', request()->query()) }}" class="dropdown-item">
                            <i class="fa-solid fa-file-csv text-success"></i>
                            <span>Unduh CSV / Excel</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="card-body p-4">
        @if(count($items) > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle border">
                    <thead>
                        <tr>
                            <th style="width: 60px;">No.</th>
                            <th>Menu</th>
                            <th>Kategori</th>
                            <th class="text-center">Jumlah Terjual</th>
                            <th class="text-end">Omzet</th>
                            <th class="text-end">Keuntungan</th>
                            <th class="text-end">Estimasi Modal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $idx => $item)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="fw-semibold text-dark">{{ $item->menu_name }}</td>
                                <td><span class="badge bg-mint-soft text-success">{{ $item->category_name }}</span></td>
                                <td class="text-center fw-semibold">{{ $item->total_quantity }} pcs</td>
                                <td class="text-end fw-bold text-success">Rp{{ number_format($item->total_sales, 0, ',', '.') }}</td>
                                <td class="text-end text-primary">Rp{{ number_format($item->total_profit, 0, ',', '.') }}</td>
                                <td class="text-end text-danger small">Rp{{ number_format($item->total_estimated_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center text-muted py-5">
                <i class="fa-solid fa-folder-open fs-1 mb-3 text-secondary"></i>
                <p class="m-0">Tidak ada rincian data penjualan untuk filter terpilih.</p>
            </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const periodSelect = document.getElementById('period');
        
        function toggleCustomDateFields() {
            const isCustom = periodSelect.value === 'custom';
            document.getElementById('start_date_container').style.display = isCustom ? 'block' : 'none';
            document.getElementById('end_date_container').style.display = isCustom ? 'block' : 'none';
        }

        periodSelect.addEventListener('change', toggleCustomDateFields);
        toggleCustomDateFields(); // Run on mount

        // Peak Hours Bar Chart
        const peakCanvas = document.getElementById('peakHoursChart');
        if (peakCanvas && typeof Chart !== 'undefined') {
            @php $peakStatsPayload = $hourly_stats ?? []; @endphp
            const hourlyData = @json($peakStatsPayload);
            new Chart(peakCanvas, {
                type: 'bar',
                data: {
                    labels: hourlyData.map(h => h.hour),
                    datasets: [{
                        label: 'Jumlah Transaksi',
                        data: hourlyData.map(h => h.count),
                        backgroundColor: 'rgba(22, 163, 74, 0.78)',
                        borderColor: '#15803d',
                        borderWidth: 1,
                        borderRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                afterLabel: function(ctx) {
                                    const item = hourlyData[ctx.dataIndex];
                                    return item ? 'Omzet: Rp' + new Intl.NumberFormat('id-ID').format(Math.round(item.sales || 0)) : '';
                                }
                            }
                        }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 }, grid: { color: 'rgba(148,163,184,0.14)' } },
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                    }
                }
            });
        }
    });
</script>
@endsection
