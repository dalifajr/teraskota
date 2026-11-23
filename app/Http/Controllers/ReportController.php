<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Menu;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    /**
     * Display report index.
     */
    public function index(Request $request)
    {
        $reportData = $this->getReportData($request);
        $categories = Category::all();
        $menus = Menu::all();

        return view('reports.index', array_merge($reportData, [
            'categories' => $categories,
            'menus' => $menus,
            'period' => $request->get('period', 'this_month'),
            'start_date' => $reportData['start_date'],
            'end_date' => $reportData['end_date'],
            'category_id' => $request->get('category_id'),
            'menu_id' => $request->get('menu_id'),
        ]));
    }

    /**
     * Print-ready Daily Closing / Z-Report Summary for shift cash drawer reconciliation.
     */
    public function dailyClosing(Request $request)
    {
        Transaction::expireOverdueQris();

        try {
            $targetDate = $request->filled('date')
                ? Carbon::parse($request->query('date'))
                : Carbon::today();
        } catch (\Throwable $e) {
            $targetDate = Carbon::today();
        }
        $dateStr = $targetDate->format('Y-m-d');

        $allDayTx = Transaction::with('admin:id,name,role')
            ->whereDate('transaction_date', $dateStr)
            ->orderBy('transaction_time', 'asc')
            ->get();

        $paidTx = $allDayTx->where('status', 'paid');
        $pendingCount = $allDayTx->where('status', 'pending')->count();
        $voidCount = $allDayTx->whereIn('status', ['cancelled', 'expired'])->count();

        $totalSales = (float) $paidTx->sum('total_sales');
        $totalDiscount = (float) $paidTx->sum('discount_amount');
        $grossSubtotal = $totalSales + $totalDiscount;
        $totalProfit = (float) $paidTx->sum('total_profit');
        $totalQty = (int) $paidTx->sum('total_quantity');

        $cashTx = $paidTx->where('payment_method', 'tunai');
        $qrisTx = $paidTx->where('payment_method', 'qris');
        $cashSales = (float) $cashTx->sum('total_sales');
        $cashCount = $cashTx->count();
        $qrisSales = (float) $qrisTx->sum('total_sales');
        $qrisCount = $qrisTx->count();

        $expenses = Expense::with('creator:id,name')
            ->whereDate('expense_date', $dateStr)
            ->orderBy('id', 'asc')
            ->get();
        $totalExpenses = (float) $expenses->sum('amount');
        $cashExpenses = (float) $expenses->where('payment_method', 'tunai')->sum('amount');
        $nonCashExpenses = (float) $expenses->where('payment_method', 'non-tunai')->sum('amount');

        $estimatedCashDrawer = $cashSales - $cashExpenses;
        $netProfit = $totalProfit - $totalExpenses;

        // Per-cashier breakdown for shift handover
        $cashierMap = [];
        foreach ($paidTx as $tx) {
            $uid = $tx->created_by ?? 0;
            if (!isset($cashierMap[$uid])) {
                $cashierMap[$uid] = [
                    'name' => $tx->admin?->name ?? 'System / Kasir',
                    'role' => $tx->admin?->role ?? 'kasir',
                    'tx_count' => 0,
                    'cash_sales' => 0.0,
                    'qris_sales' => 0.0,
                    'total_sales' => 0.0,
                ];
            }
            $cashierMap[$uid]['tx_count']++;
            $amt = (float) $tx->total_sales;
            if (($tx->payment_method ?? 'tunai') === 'qris') {
                $cashierMap[$uid]['qris_sales'] += $amt;
            } else {
                $cashierMap[$uid]['cash_sales'] += $amt;
            }
            $cashierMap[$uid]['total_sales'] += $amt;
        }
        usort($cashierMap, fn($a, $b) => $b['total_sales'] <=> $a['total_sales']);

        $topMenus = TransactionDetail::whereHas('transaction', function ($q) use ($dateStr) {
                $q->paid()->whereDate('transaction_date', $dateStr);
            })
            ->select(
                'menu_name_snapshot as menu_name',
                'category_name_snapshot as category_name',
                DB::raw('SUM(quantity) as qty'),
                DB::raw('SUM(subtotal) as sales')
            )
            ->groupBy('menu_name_snapshot', 'category_name_snapshot')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        return view('reports.daily-closing', [
            'targetDate' => $targetDate,
            'dateStr' => $dateStr,
            'paidCount' => $paidTx->count(),
            'pendingCount' => $pendingCount,
            'voidCount' => $voidCount,
            'totalQty' => $totalQty,
            'grossSubtotal' => $grossSubtotal,
            'totalDiscount' => $totalDiscount,
            'totalSales' => $totalSales,
            'totalProfit' => $totalProfit,
            'cashSales' => $cashSales,
            'cashCount' => $cashCount,
            'qrisSales' => $qrisSales,
            'qrisCount' => $qrisCount,
            'expenses' => $expenses,
            'totalExpenses' => $totalExpenses,
            'cashExpenses' => $cashExpenses,
            'nonCashExpenses' => $nonCashExpenses,
            'estimatedCashDrawer' => $estimatedCashDrawer,
            'netProfit' => $netProfit,
            'cashierBreakdown' => array_values($cashierMap),
            'topMenus' => $topMenus,
            'printedBy' => Auth::user()->name,
        ]);
    }

    /**
     * Export report to PDF.
     */
    public function pdf(Request $request)
    {
        // Ensure valid public path and physical directories exist for DomPDF on shared hosting (InfinityFree)
        $corePublic = base_path('public');
        if (!is_dir($corePublic)) {
            @mkdir($corePublic, 0755, true);
        }

        $resolvedPublicPath = (function_exists('public_path') && is_dir(public_path()))
            ? public_path()
            : (is_dir($corePublic) ? $corePublic : base_path());

        $fontDir = storage_path('fonts');
        if (!is_dir($fontDir)) {
            @mkdir($fontDir, 0755, true);
        }

        config([
            'dompdf.public_path' => $resolvedPublicPath,
            'dompdf.options.font_dir' => $fontDir,
            'dompdf.options.font_cache' => $fontDir,
            'dompdf.options.chroot' => array_filter([
                realpath(base_path()),
                realpath($resolvedPublicPath),
            ]),
        ]);

        $data = $this->getReportData($request);
        $pdf = Pdf::loadView('reports.pdf', $data);
        
        $filename = 'laporan-penjualan-' . Carbon::parse($data['start_date'])->format('Ymd') . '-to-' . Carbon::parse($data['end_date'])->format('Ymd') . '.pdf';
        return $pdf->stream($filename);
    }

    /**
     * Export report to CSV/Excel.
     */
    public function export(Request $request)
    {
        $data = $this->getReportData($request);
        $filename = "laporan-penjualan-" . Carbon::parse($data['start_date'])->format('Ymd') . "-to-" . Carbon::parse($data['end_date'])->format('Ymd') . ".csv";

        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');
            
            // Excel UTF-8 BOM
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            $storeTitle = strtoupper(TenantContext::current()?->name ?? PlatformSetting::platformName());
            fputcsv($file, ['LAPORAN PENJUALAN ' . $storeTitle]);
            fputcsv($file, ['Periode', $data['date_range_label']]);
            fputcsv($file, ['Tanggal Cetak', now()->translatedFormat('d F Y H:i')]);
            fputcsv($file, ['Nama Admin', $data['admin_name']]);
            fputcsv($file, []);

            fputcsv($file, ['RINGKASAN']);
            fputcsv($file, ['Total Transaksi', $data['total_transactions']]);
            fputcsv($file, ['Total Produk Terjual', $data['total_quantity']]);
            fputcsv($file, ['Total Diskon Promo (Rp)', number_format($data['total_discount'], 0, ',', '.')]);
            fputcsv($file, ['Total Omzet Bersih (Rp)', number_format($data['total_sales'], 0, ',', '.')]);
            fputcsv($file, ['  - Omzet Tunai (Rp)', number_format($data['cash_sales'], 0, ',', '.')]);
            fputcsv($file, ['  - Omzet QRIS (Rp)', number_format($data['qris_sales'], 0, ',', '.')]);
            fputcsv($file, ['Laba Kotor Penjualan (Rp)', number_format($data['total_profit'], 0, ',', '.')]);
            fputcsv($file, ['Estimasi Modal HPP (Rp)', number_format($data['estimated_cost'], 0, ',', '.')]);
            fputcsv($file, ['Total Pengeluaran Operasional (Rp)', number_format($data['total_expenses'], 0, ',', '.')]);
            fputcsv($file, ['Laba Bersih Aktual (Rp)', number_format($data['net_profit'], 0, ',', '.')]);
            fputcsv($file, []);

            fputcsv($file, ['RINCIAN TRANSAKSI']);
            fputcsv($file, ['No', 'Menu', 'Kategori', 'Jumlah Terjual', 'Omzet (Rp)', 'Keuntungan (Rp)', 'Estimasi Modal (Rp)']);

            $no = 1;
            foreach ($data['items'] as $item) {
                fputcsv($file, [
                    $no++,
                    $item->menu_name,
                    $item->category_name,
                    $item->total_quantity,
                    $item->total_sales,
                    $item->total_profit,
                    $item->total_estimated_cost
                ]);
            }

            if (!empty($data['cashier_breakdown'])) {
                fputcsv($file, []);
                fputcsv($file, ['REKAP SETOR KAS PER KASIR / ADMIN']);
                fputcsv($file, ['No', 'Nama Kasir/Admin', 'Peran', 'Jumlah Nota', 'Omzet Tunai (Rp)', 'Omzet QRIS (Rp)', 'Total Omzet (Rp)']);
                $cNo = 1;
                foreach ($data['cashier_breakdown'] as $cb) {
                    fputcsv($file, [
                        $cNo++,
                        $cb['name'],
                        strtoupper($cb['role']),
                        $cb['tx_count'],
                        $cb['cash_sales'],
                        $cb['qris_sales'],
                        $cb['total_sales'],
                    ]);
                }
            }

            if (!empty($data['expenses_list']) && count($data['expenses_list']) > 0) {
                fputcsv($file, []);
                fputcsv($file, ['RINCIAN PENGELUARAN OPERASIONAL']);
                fputcsv($file, ['No', 'Tanggal', 'Kategori', 'Keterangan', 'Sumber Dana', 'Nominal (Rp)']);
                $eNo = 1;
                foreach ($data['expenses_list'] as $exp) {
                    fputcsv($file, [
                        $eNo++,
                        $exp->expense_date?->format('Y-m-d') ?? '-',
                        $exp->category,
                        $exp->description,
                        strtoupper($exp->payment_method ?? 'tunai'),
                        (float) $exp->amount,
                    ]);
                }
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Parse filter params and compute report statistics.
     */
    private function getReportData(Request $request): array
    {
        $period = $request->get('period', 'this_month');
        $startDate = null;
        $endDate = null;

        // Parse date limits
        switch ($period) {
            case 'today':
                $startDate = Carbon::today();
                $endDate = Carbon::today();
                break;
            case 'this_week':
                $startDate = Carbon::now()->startOfWeek();
                $endDate = Carbon::now()->endOfWeek();
                break;
            case 'this_month':
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
            case 'this_year':
                $startDate = Carbon::now()->startOfYear();
                $endDate = Carbon::now()->endOfYear();
                break;
            case 'custom':
                $startDate = Carbon::parse($request->get('start_date', Carbon::today()->format('Y-m-d')));
                $endDate = Carbon::parse($request->get('end_date', Carbon::today()->format('Y-m-d')));
                if ($startDate->gt($endDate)) {
                    [$startDate, $endDate] = [$endDate, $startDate];
                }
                break;
            default:
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
        }

        $startStr = $startDate->format('Y-m-d');
        $endStr = $endDate->format('Y-m-d');

        // Auto-expire overdue pending QRIS transactions before generating reports
        Transaction::expireOverdueQris();

        $detailsQuery = TransactionDetail::whereHas('transaction', function ($q) use ($startStr, $endStr) {
            $q->paid()
              ->whereDate('transaction_date', '>=', $startStr)
              ->whereDate('transaction_date', '<=', $endStr);
        });

        // Filter by Category
        if ($request->filled('category_id')) {
            $category = Category::find($request->category_id);
            if ($category) {
                $detailsQuery->where('category_name_snapshot', $category->name);
            }
        }

        // Filter by Menu
        if ($request->filled('menu_id')) {
            $menu = Menu::find($request->menu_id);
            if ($menu) {
                $detailsQuery->where('menu_name_snapshot', $menu->name);
            }
        }

        // Total Summary Values
        $hasItemFilter = $request->filled('category_id') || $request->filled('menu_id');
        if (!$hasItemFilter) {
            $txSummaryQuery = Transaction::paid()
                ->whereDate('transaction_date', '>=', $startStr)
                ->whereDate('transaction_date', '<=', $endStr);

            $totalSales = (float) (clone $txSummaryQuery)->sum('total_sales');
            $totalProfit = (float) (clone $txSummaryQuery)->sum('total_profit');
            $estimatedCost = (float) (clone $txSummaryQuery)->sum('estimated_cost');
            $totalDiscount = (float) (clone $txSummaryQuery)->sum('discount_amount');
            $totalQuantity = (int) (clone $txSummaryQuery)->sum('total_quantity');
            $totalTransactions = (clone $txSummaryQuery)->count();
        } else {
            $totalSales = (float) $detailsQuery->sum('subtotal');
            $totalProfit = (float) $detailsQuery->sum('profit_amount');
            $estimatedCost = (float) $detailsQuery->sum('estimated_cost');
            $totalDiscount = 0.0;
            $totalQuantity = (int) $detailsQuery->sum('quantity');
            $totalTransactions = $detailsQuery->distinct('transaction_id')->count('transaction_id');
        }

        // Operational Expenses in Period
        $expensesList = Expense::with('creator')
            ->whereDate('expense_date', '>=', $startStr)
            ->whereDate('expense_date', '<=', $endStr)
            ->orderBy('expense_date', 'asc')
            ->get();
        $totalExpenses = (float) $expensesList->sum('amount');
        $netProfit = $totalProfit - $totalExpenses;

        // Average sales per day
        $daysCount = $startDate->diffInDays($endDate) + 1;
        $averageSalesPerDay = $daysCount > 0 ? ($totalSales / $daysCount) : $totalSales;

        // Best seller and least seller menu inside filtered parameters
        $bestSeller = (clone $detailsQuery)
            ->select('menu_name_snapshot', DB::raw('SUM(quantity) as qty'))
            ->groupBy('menu_name_snapshot')
            ->orderBy('qty', 'desc')
            ->first();

        $leastSeller = (clone $detailsQuery)
            ->select('menu_name_snapshot', DB::raw('SUM(quantity) as qty'))
            ->groupBy('menu_name_snapshot')
            ->orderBy('qty', 'asc')
            ->first();

        // Rincian items list grouped by menu and category name
        $items = $detailsQuery
            ->select(
                'menu_name_snapshot as menu_name',
                'category_name_snapshot as category_name',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(subtotal) as total_sales'),
                DB::raw('SUM(profit_amount) as total_profit'),
                DB::raw('SUM(estimated_cost) as total_estimated_cost')
            )
            ->groupBy('menu_name_snapshot', 'category_name_snapshot')
            ->orderBy('total_quantity', 'desc')
            ->get();

        // Date range text description (Indonesian)
        if ($startDate->equalTo($endDate)) {
            $dateRangeLabel = $startDate->translatedFormat('d F Y');
        } else {
            $dateRangeLabel = $startDate->translatedFormat('d F Y') . ' - ' . $endDate->translatedFormat('d F Y');
        }

        // Payment method breakdown, Peak Hours & Cashier Shift Breakdown (synchronized with item filters when active)
        $periodTxBase = Transaction::paid()
            ->whereDate('transaction_date', '>=', $startStr)
            ->whereDate('transaction_date', '<=', $endStr);

        if ($hasItemFilter) {
            $filteredTxIds = (clone $detailsQuery)->distinct()->pluck('transaction_id')->all();
            $periodTxBase->whereIn('id', $filteredTxIds ?: [-1]);

            $cashSales = (float) (clone $detailsQuery)->whereHas('transaction', fn($q) => $q->where('payment_method', 'tunai'))->sum('subtotal');
            $cashCount = (int) (clone $detailsQuery)->whereHas('transaction', fn($q) => $q->where('payment_method', 'tunai'))->distinct('transaction_id')->count('transaction_id');
            $qrisSales = (float) (clone $detailsQuery)->whereHas('transaction', fn($q) => $q->where('payment_method', 'qris'))->sum('subtotal');
            $qrisCount = (int) (clone $detailsQuery)->whereHas('transaction', fn($q) => $q->where('payment_method', 'qris'))->distinct('transaction_id')->count('transaction_id');
        } else {
            $cashSales = (float) (clone $periodTxBase)->where('payment_method', 'tunai')->sum('total_sales');
            $cashCount = (int) (clone $periodTxBase)->where('payment_method', 'tunai')->count();
            $qrisSales = (float) (clone $periodTxBase)->where('payment_method', 'qris')->sum('total_sales');
            $qrisCount = (int) (clone $periodTxBase)->where('payment_method', 'qris')->count();
        }

        // Portable Peak Hours (Hourly Distribution 00..23) - safe on MySQL & SQLite
        $hourlyBuckets = [];
        for ($h = 0; $h < 24; $h++) {
            $hourlyBuckets[$h] = ['hour' => sprintf('%02d:00', $h), 'count' => 0, 'sales' => 0.0];
        }
        $periodTxsForMetrics = (clone $periodTxBase)
            ->with('admin:id,name,role')
            ->get(['id', 'created_by', 'transaction_time', 'payment_method', 'total_sales']);

        $cashierMap = [];
        foreach ($periodTxsForMetrics as $ptx) {
            $hourInt = (int) substr((string) ($ptx->transaction_time ?? '00:00'), 0, 2);
            if ($hourInt >= 0 && $hourInt <= 23) {
                $hourlyBuckets[$hourInt]['count']++;
                $hourlyBuckets[$hourInt]['sales'] += (float) $ptx->total_sales;
            }

            $uid = $ptx->created_by ?? 0;
            if (!isset($cashierMap[$uid])) {
                $cashierMap[$uid] = [
                    'name' => $ptx->admin?->name ?? 'System / Kasir',
                    'role' => $ptx->admin?->role ?? 'kasir',
                    'tx_count' => 0,
                    'cash_sales' => 0.0,
                    'qris_sales' => 0.0,
                    'total_sales' => 0.0,
                ];
            }
            $cashierMap[$uid]['tx_count']++;
            $txAmt = (float) $ptx->total_sales;
            if (($ptx->payment_method ?? 'tunai') === 'qris') {
                $cashierMap[$uid]['qris_sales'] += $txAmt;
            } else {
                $cashierMap[$uid]['cash_sales'] += $txAmt;
            }
            $cashierMap[$uid]['total_sales'] += $txAmt;
        }
        usort($cashierMap, fn($a, $b) => $b['total_sales'] <=> $a['total_sales']);
        $cashierBreakdown = array_values($cashierMap);

        $peakHourLabel = '-';
        $peakHourCount = 0;
        foreach ($hourlyBuckets as $hb) {
            if ($hb['count'] > $peakHourCount) {
                $peakHourCount = $hb['count'];
                $peakHourLabel = $hb['hour'] . ' - ' . sprintf('%02d:59', (int) substr($hb['hour'], 0, 2));
            }
        }

        return [
            'start_date' => $startStr,
            'end_date' => $endStr,
            'date_range_label' => $dateRangeLabel,
            'total_sales' => $totalSales,
            'total_profit' => $totalProfit,
            'estimated_cost' => $estimatedCost,
            'total_discount' => $totalDiscount,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'expenses_list' => $expensesList,
            'total_quantity' => $totalQuantity,
            'total_transactions' => $totalTransactions,
            'cash_sales' => $cashSales,
            'cash_count' => $cashCount,
            'qris_sales' => $qrisSales,
            'qris_count' => $qrisCount,
            'hourly_stats' => array_values($hourlyBuckets),
            'peak_hour_label' => $peakHourLabel,
            'peak_hour_count' => $peakHourCount,
            'cashier_breakdown' => $cashierBreakdown,
            'average_sales_per_day' => $averageSalesPerDay,
            'best_seller' => $bestSeller ? $bestSeller->menu_name_snapshot . ' (' . $bestSeller->qty . ' pcs)' : '-',
            'least_seller' => $leastSeller ? $leastSeller->menu_name_snapshot . ' (' . $leastSeller->qty . ' pcs)' : '-',
            'items' => $items,
            'admin_name' => Auth::user()->name,
        ];
    }
}
