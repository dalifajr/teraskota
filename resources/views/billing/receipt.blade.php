<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $brandName = $platformName ?? config('platform.name', 'KasirLoka');
        $grossPrice = (float) $invoice->base_amount + (float) ($invoice->discount_amount ?? 0);
        $isPaid = $invoice->status === 'paid';
        $isUnpaid = $invoice->status === 'unpaid';
        $statusLabel = match ($invoice->status) {
            'paid' => 'LUNAS',
            'unpaid' => 'MENUNGGU PEMBAYARAN',
            'expired' => 'KEDALUWARSA',
            'cancelled' => 'DIBATALKAN',
            default => strtoupper((string) $invoice->status),
        };
        $statusColor = $isPaid ? '#15803d' : ($isUnpaid ? '#b45309' : '#64748b');
        $statusBg = $isPaid ? '#dcfce7' : ($isUnpaid ? '#fef3c7' : '#f1f5f9');
    @endphp
    <title>Kwitansi {{ $invoice->invoice_number }} — {{ $brandName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            background: #f3f6f4;
            color: #1f2937;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            font-variant-numeric: tabular-nums;
        }
        .receipt-sheet {
            max-width: 760px;
            margin: 28px auto;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(17, 54, 27, 0.08);
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        .receipt-banner {
            background: linear-gradient(135deg, #11361b 0%, #1c572b 100%);
            color: #ffffff;
            padding: 24px 32px;
        }
        .status-stamp {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.78rem;
            letter-spacing: 0.06em;
            color: {{ $statusColor }};
            background: {{ $statusBg }};
            border: 1.5px solid {{ $statusColor }};
        }
        .receipt-body {
            padding: 28px 32px;
        }
        .summary-table td {
            padding: 7px 0;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }
            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .receipt-sheet {
                max-width: 100%;
                margin: 0;
                box-shadow: none;
                border: 1px solid #cbd5e1;
                border-radius: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container py-3 no-print" style="max-width: 760px;">
        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <a href="{{ $backUrl }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i>{{ $backLabel }}
            </a>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-semibold" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i>Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <main class="receipt-sheet">
        <div class="receipt-banner d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <div class="small text-uppercase opacity-75 fw-semibold" style="letter-spacing: 0.08em;">
                    {{ $isPaid ? 'Kwitansi Pembayaran Resmi' : 'Invoice Tagihan Langganan' }}
                </div>
                <h3 class="fw-bold m-0 mt-1">{{ $brandName }}</h3>
                <div class="small opacity-75 mt-1">Platform Kasir POS &amp; Pembukuan UMKM</div>
            </div>
            <div class="text-md-end">
                <div class="font-monospace fw-bold fs-5">{{ $invoice->invoice_number }}</div>
                <div class="mt-2">
                    <span class="status-stamp">{{ $statusLabel }}</span>
                </div>
            </div>
        </div>

        <div class="receipt-body">
            <div class="row g-3 pb-3 mb-4 border-bottom small">
                <div class="col-md-6">
                    <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size: 0.72rem;">Ditagihkan Kepada</div>
                    <div class="fw-bold fs-6 text-dark">{{ $invoice->tenant?->name ?? '-' }}</div>
                    @if($invoice->tenant?->business_type)
                        <div class="text-muted">{{ $invoice->tenant->business_type }}</div>
                    @endif
                    @if($invoice->tenant?->address)
                        <div class="text-muted">{{ $invoice->tenant->address }}</div>
                    @endif
                    @if($invoice->tenant?->phone)
                        <div class="text-muted">Telp/WA: {{ $invoice->tenant->phone }}</div>
                    @endif
                </div>
                <div class="col-md-6 text-md-end">
                    <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size: 0.72rem;">Informasi Tagihan</div>
                    <div>Tanggal Terbit: <strong>{{ $invoice->created_at?->translatedFormat('d F Y, H:i') }}</strong></div>
                    @if($isPaid && $invoice->paid_at)
                        <div class="text-success">Tanggal Lunas: <strong>{{ $invoice->paid_at->translatedFormat('d F Y, H:i') }}</strong></div>
                    @elseif($isUnpaid && $invoice->qris_expired_at)
                        <div class="text-warning-emphasis">Batas Bayar: <strong>{{ $invoice->qris_expired_at->translatedFormat('d F Y, H:i') }}</strong></div>
                    @endif
                    <div>Metode Bayar: <strong class="text-uppercase">{{ $invoice->payment_method }}</strong></div>
                    @if($invoice->payment_reference)
                        <div>Referensi: <code class="text-dark">{{ $invoice->payment_reference }}</code></div>
                    @endif
                </div>
            </div>

            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Deskripsi Layanan</th>
                            <th class="text-center" style="width: 120px;">Siklus</th>
                            <th class="text-end" style="width: 170px;">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">Langganan Paket {{ $invoice->plan?->name ?? '-' }}</div>
                                @if($invoice->plan?->description)
                                    <small class="text-muted">{{ $invoice->plan->description }}</small>
                                @endif
                            </td>
                            <td class="text-center">
                                {{ $invoice->billing_cycle === 'yearly' ? 'Tahunan (12 Bln)' : 'Bulanan (1 Bln)' }}
                            </td>
                            <td class="text-end fw-semibold">
                                Rp{{ number_format($grossPrice, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="row justify-content-end mb-4">
                <div class="col-md-7 col-lg-6">
                    <table class="w-100 summary-table small">
                        <tr>
                            <td class="text-muted">Harga Paket</td>
                            <td class="text-end fw-semibold">Rp{{ number_format($grossPrice, 0, ',', '.') }}</td>
                        </tr>
                        @if((float) ($invoice->discount_amount ?? 0) > 0)
                            <tr class="text-success">
                                <td>
                                    Diskon Promo
                                    @if($invoice->promo_code_snapshot)
                                        <span class="badge bg-success bg-opacity-10 text-success ms-1">{{ $invoice->promo_code_snapshot }}</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold">-Rp{{ number_format((float) $invoice->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="text-muted">Harga Dasar Bersih</td>
                            <td class="text-end fw-semibold">Rp{{ number_format((float) $invoice->base_amount, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Kode Unik Verifikasi</td>
                            <td class="text-end fw-semibold">+Rp{{ number_format((int) $invoice->unique_code, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="border-top">
                            <td class="pt-2 fw-bold fs-6 text-dark">Total {{ $isPaid ? 'Dibayar' : 'Tagihan' }}</td>
                            <td class="pt-2 text-end fw-bold fs-5 text-success">Rp{{ number_format((float) $invoice->final_amount, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            @if($isUnpaid && !empty($bankInfo['account_number']))
                <div class="p-3 rounded-3 bg-light border small mb-4">
                    <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-building-columns text-success me-1"></i>Instruksi Pembayaran Transfer</div>
                    <div>Bank <strong>{{ $bankInfo['bank_name'] }}</strong> · No. Rek: <code class="fs-6 text-dark fw-bold">{{ $bankInfo['account_number'] }}</code> a.n. <strong>{{ $bankInfo['account_name'] }}</strong></div>
                    <div class="text-muted mt-1">Mohon transfer tepat hingga 3 digit kode unik (<strong>Rp{{ number_format((float) $invoice->final_amount, 0, ',', '.') }}</strong>) untuk verifikasi otomatis.</div>
                </div>
            @endif

            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 pt-3 border-top small text-muted">
                <div>
                    <div>Dokumen ini diterbitkan secara elektronik oleh sistem <strong>{{ $brandName }}</strong> dan sah tanpa tanda tangan basah.</div>
                    @if(!empty($bankInfo['support_whatsapp']))
                        <div>Bantuan &amp; Layanan Pelanggan (WhatsApp): <strong>{{ $bankInfo['support_whatsapp'] }}</strong></div>
                    @endif
                </div>
                <div class="text-md-end">
                    @if($isPaid)
                        <div class="text-success fw-semibold">
                            <i class="fa-solid fa-circle-check me-1"></i>Terverifikasi
                            {{ $invoice->payment_source_app ? '(' . $invoice->payment_source_app . ')' : ($invoice->approver ? 'oleh ' . $invoice->approver->name : 'Otomatis') }}
                        </div>
                    @endif
                    <div>Dicetak: {{ now()->translatedFormat('d M Y, H:i') }}</div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
