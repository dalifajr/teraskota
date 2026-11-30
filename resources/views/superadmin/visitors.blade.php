@extends('layouts.app')

@section('title', 'Analitik Pengunjung Website')
@section('page_title', 'Analitik & Monitoring Pengunjung Website')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Pengunjung Website</li>
@endsection

@section('styles')
<style>
    .kl-live-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #16a34a;
        box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.7);
        animation: klPulseDot 1.8s infinite;
    }
    @keyframes klPulseDot {
        0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.7); }
        70% { box-shadow: 0 0 0 7px rgba(22, 163, 74, 0); }
        100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
    }
</style>
@endsection

@section('content')
<!-- KPI Metric Strip -->
<div class="row g-3 mb-4" style="font-variant-numeric: tabular-nums;">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-uppercase text-muted fw-bold d-block" style="font-size: 0.7rem;">
                        <span class="kl-live-dot me-1"></span>Online Sekarang
                    </small>
                    <div class="fs-3 fw-bold text-success lh-sm mt-1">{{ number_format($onlineNowCount, 0, ',', '.') }}</div>
                    <small class="text-muted" style="font-size: 0.75rem;">Aktif &le; 2 menit terakhir</small>
                </div>
                <div class="rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fa-solid fa-signal fs-5"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-uppercase text-muted fw-bold d-block" style="font-size: 0.7rem;">Total Kunjungan</small>
                    <div class="fs-3 fw-bold text-dark lh-sm mt-1">{{ number_format($totalVisits, 0, ',', '.') }}</div>
                    <small class="text-muted" style="font-size: 0.75rem;">
                        <span class="text-warning-emphasis fw-semibold">{{ number_format($guestVisits, 0, ',', '.') }} Tamu</span> ·
                        <span class="text-primary fw-semibold">{{ number_format($registeredVisits, 0, ',', '.') }} Login</span>
                    </small>
                </div>
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fa-solid fa-earth-asia fs-5"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-uppercase text-muted fw-bold d-block" style="font-size: 0.7rem;">Pengunjung Unik</small>
                    <div class="fs-3 fw-bold text-info lh-sm mt-1">{{ number_format($uniqueVisitors, 0, ',', '.') }}</div>
                    <small class="text-muted" style="font-size: 0.75rem;">Perangkat / sesi berbeda</small>
                </div>
                <div class="rounded-3 bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fa-solid fa-users-viewfinder fs-5"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-uppercase text-muted fw-bold d-block" style="font-size: 0.7rem;">Rata-rata Durasi</small>
                    <div class="fs-3 fw-bold text-dark lh-sm mt-1">{{ \App\Models\WebsiteVisit::formatDuration($avgDurationSec) }}</div>
                    <small class="text-muted" style="font-size: 0.75rem;">Waktu aktif di halaman</small>
                </div>
                <div class="rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fa-solid fa-stopwatch fs-5"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: 7-Day Trend Chart + Top Pages & Top Locations -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold m-0"><i class="fa-solid fa-chart-line text-success me-2"></i>Tren Kunjungan 7 Hari Terakhir</h6>
                    <small class="text-muted">Perbandingan trafik pengunjung Tamu (belum login) vs Pengguna Terdaftar</small>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <div style="height: 230px; position: relative;">
                    <canvas id="visitorTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100" style="font-variant-numeric: tabular-nums;">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold m-0"><i class="fa-solid fa-ranking-star text-primary me-2"></i>Top Laman &amp; Lokasi Pengunjung</h6>
            </div>
            <div class="card-body p-3">
                <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size: 0.7rem;">Laman Paling Sering Dikunjungi</div>
                @forelse($topPages as $tp)
                    <a href="{{ route('superadmin.visitors', array_merge(request()->except('page'), ['page_path' => $tp->page_path])) }}"
                       class="d-flex justify-content-between align-items-center text-decoration-none text-dark py-1 px-2 rounded-2 mb-1 bg-light">
                        <div class="text-truncate me-2 small">
                            <span class="fw-semibold">{{ $tp->page_title ?: $tp->page_path }}</span>
                            <code class="text-muted ms-1" style="font-size: 0.72rem;">{{ $tp->page_path }}</code>
                        </div>
                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill flex-shrink-0">
                            {{ number_format((int)$tp->visits_count, 0, ',', '.') }}x · {{ \App\Models\WebsiteVisit::formatDuration((int)round((float)$tp->avg_sec)) }}
                        </span>
                    </a>
                @empty
                    <div class="text-muted small mb-3">Belum ada data laman.</div>
                @endforelse

                <hr class="my-3">

                <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size: 0.7rem;">Lokasi Kunjungan Terbanyak (IP)</div>
                <div class="d-flex flex-wrap gap-2">
                    @forelse($topLocations as $tl)
                        @php $locLabel = $tl->location_label ?: 'Tidak Diketahui'; @endphp
                        <a href="{{ route('superadmin.visitors', array_merge(request()->except('page'), ['location' => $locLabel])) }}"
                           class="text-decoration-none px-2 py-1 rounded-3 border bg-light small d-inline-flex align-items-center gap-1">
                            <i class="fa-solid fa-location-dot text-danger"></i>
                            <span class="text-dark fw-semibold">{{ $locLabel }}</span>
                            <span class="badge bg-dark rounded-pill">{{ $tl->visits_count }}</span>
                        </a>
                    @empty
                        <span class="text-muted small">Belum ada data lokasi.</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Visitor Log Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h6 class="fw-bold m-0 me-1"><i class="fa-solid fa-list-ul text-success me-2"></i>Log Kunjungan Pengunjung</h6>
            @php $curType = request('type', ''); @endphp
            <div class="btn-group btn-group-sm" role="group" aria-label="Filter Tipe Pengunjung">
                <a href="{{ route('superadmin.visitors', array_filter(['search' => request('search'), 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'show_bots' => request('show_bots')])) }}"
                   class="btn {{ $curType === '' ? 'btn-dark' : 'btn-outline-secondary' }}">Semua</a>
                <a href="{{ route('superadmin.visitors', array_filter(['type' => 'guest', 'search' => request('search'), 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'show_bots' => request('show_bots')])) }}"
                   class="btn {{ $curType === 'guest' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-warning text-dark' }}">Tamu</a>
                <a href="{{ route('superadmin.visitors', array_filter(['type' => 'registered', 'search' => request('search'), 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'show_bots' => request('show_bots')])) }}"
                   class="btn {{ $curType === 'registered' ? 'btn-primary' : 'btn-outline-primary' }}">Sudah Login</a>
                <a href="{{ route('superadmin.visitors', array_filter(['type' => 'online', 'search' => request('search'), 'show_bots' => request('show_bots')])) }}"
                   class="btn {{ $curType === 'online' ? 'btn-success' : 'btn-outline-success' }}">Online</a>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('superadmin.visitors') }}" class="d-flex flex-wrap align-items-center gap-2 m-0">
                @if($curType !== '')
                    <input type="hidden" name="type" value="{{ $curType }}">
                @endif
                <input type="date" name="start_date" class="form-control form-control-sm" style="width: 132px;" value="{{ request('start_date') }}" title="Dari Tanggal">
                <input type="date" name="end_date" class="form-control form-control-sm" style="width: 132px;" value="{{ request('end_date') }}" title="Sampai Tanggal">
                <input type="text" name="search" class="form-control form-control-sm" style="min-width: 195px;" placeholder="Username / IP / lokasi / laman..." value="{{ request('search') }}">
                <div class="form-check form-check-inline m-0 small">
                    <input class="form-check-input" type="checkbox" name="show_bots" value="1" id="showBotsCheck" {{ request()->boolean('show_bots') ? 'checked' : '' }} onchange="this.form.submit()">
                    <label class="form-check-label text-muted" for="showBotsCheck">Bot</label>
                </div>
                <button type="submit" class="btn btn-sm btn-outline-success">Cari</button>
                @if(request()->hasAny(['type', 'search', 'start_date', 'end_date', 'page_path', 'location', 'show_bots']))
                    <a href="{{ route('superadmin.visitors') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </form>

            <form action="{{ route('superadmin.visitors.enrich') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary" title="Lengkapi nama kota & provinsi untuk data kunjungan lama yang masih hanya menampilkan kode negara">
                    <i class="fa-solid fa-location-crosshairs me-1"></i>Lengkapi Kota
                </button>
            </form>

            <a href="{{ route('superadmin.visitors.export', request()->query()) }}" class="btn btn-sm btn-outline-dark" title="Unduh Data Pengunjung (CSV)">
                <i class="fa-solid fa-file-csv me-1"></i>CSV
            </a>

            <form action="{{ route('superadmin.visitors.prune') }}" method="POST" class="m-0" data-confirm="Hapus semua log kunjungan website yang berusia lebih dari 30 hari?">
                @csrf
                <input type="hidden" name="days" value="30">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Bersihkan Log Pengunjung > 30 Hari">
                    <i class="fa-solid fa-broom me-1"></i>Bersihkan &gt;30H
                </button>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small" style="font-variant-numeric: tabular-nums;">
            <thead class="table-light">
                <tr>
                    <th>Pengunjung &amp; Username</th>
                    <th style="width: 150px;">Tanggal &amp; Jam</th>
                    <th>Lokasi &amp; IP Address</th>
                    <th>Laman Dikunjungi</th>
                    <th class="text-center" style="width: 120px;">Durasi</th>
                    <th class="text-end" style="width: 135px;">Perangkat</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visits as $v)
                    @php
                        $online = $v->isOnline();
                        $devIcon = match($v->device_type) {
                            'mobile' => 'fa-mobile-screen-button text-primary',
                            'tablet' => 'fa-tablet-screen-button text-info',
                            'bot' => 'fa-robot text-secondary',
                            default => 'fa-desktop text-dark',
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($online)
                                    <span class="kl-live-dot flex-shrink-0" title="Aktif Online Sekarang"></span>
                                @endif
                                <div>
                                    @if($v->user_id)
                                        <div class="fw-bold text-dark">
                                            <span>&#64;{{ $v->username ?: ($v->user?->username ?? '-') }}</span>
                                            <span class="badge {{ $v->user_role === 'super_admin' ? 'bg-dark text-info' : ($v->user_role === 'admin' ? 'bg-primary' : 'bg-success') }} ms-1" style="font-size: 0.64rem;">
                                                {{ strtoupper($v->user_role) }}
                                            </span>
                                        </div>
                                        <small class="text-muted">
                                            {{ $v->user?->name ?? '-' }}
                                            @if($v->tenant)
                                                · <span class="text-success fw-semibold">{{ $v->tenant->name }}</span>
                                            @endif
                                        </small>
                                    @else
                                        <div class="fw-semibold text-dark">
                                            <span class="badge bg-warning bg-opacity-25 text-dark border border-warning">Tamu (Belum Login)</span>
                                        </div>
                                        <small class="text-muted font-monospace" style="font-size: 0.72rem;">ID: {{ substr((string)$v->visitor_token, 0, 8) }}</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $v->visited_at?->translatedFormat('d M Y') }}</div>
                            <div class="text-muted font-monospace" style="font-size: 0.78rem;">{{ $v->visited_at?->format('H:i:s') }} WIB</div>
                        </td>
                        <td>
                            @if($v->city)
                                <div class="fw-bold text-dark">
                                    <i class="fa-solid fa-location-dot text-danger me-1"></i>{{ $v->city }}
                                </div>
                                <div class="text-muted" style="font-size: 0.74rem;">
                                    {{ implode(', ', array_filter([$v->region, $v->country])) ?: $v->location_label }}
                                </div>
                            @else
                                <div class="fw-semibold text-dark">
                                    <i class="fa-solid fa-location-dot text-danger me-1"></i>{{ $v->location_label ?: 'Tidak Diketahui' }}
                                </div>
                            @endif
                            <code class="text-muted" style="font-size: 0.74rem;">{{ $v->ip_address }}</code>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark text-truncate" style="max-width: 260px;" title="{{ $v->page_title ?: $v->page_path }}">
                                {{ $v->page_title ?: $v->page_path }}
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1">
                                <code class="text-success" style="font-size: 0.74rem;">{{ $v->page_path }}</code>
                                @if($v->referrer)
                                    <span class="badge bg-light text-muted border fw-normal text-truncate" style="max-width: 160px; font-size: 0.68rem;" title="Referrer: {{ $v->referrer }}">
                                        dari {{ $v->referrer }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $v->duration_seconds >= 60 ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' : 'bg-light text-dark border' }} px-2 py-1 fw-semibold">
                                <i class="fa-regular fa-clock me-1"></i>{{ $v->formatted_duration }}
                            </span>
                            @if($online)
                                <div class="text-success fw-semibold" style="font-size: 0.68rem;">Online</div>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="fw-semibold text-dark">
                                <i class="fa-solid {{ $devIcon }} me-1"></i>{{ ucfirst((string)$v->device_type) }}
                            </div>
                            <small class="text-muted">{{ $v->browser ?: '-' }}</small>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="fa-solid fa-earth-asia fs-2 mb-2 d-block opacity-50"></i>
                            Belum ada catatan pengunjung yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($visits->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">Menampilkan {{ $visits->firstItem() }}–{{ $visits->lastItem() }} dari {{ number_format($visits->total(), 0, ',', '.') }} kunjungan</small>
            <div>{{ $visits->links() }}</div>
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const ctx = document.getElementById('visitorTrendChart');
        if (!ctx || typeof Chart === 'undefined') return;

        const trend = @json($visitorTrend);
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: trend.labels || [],
                datasets: [
                    {
                        label: 'Tamu (Belum Login)',
                        data: trend.guests || [],
                        backgroundColor: 'rgba(245, 158, 11, 0.8)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Pengguna Login',
                        data: trend.registered || [],
                        backgroundColor: 'rgba(22, 163, 74, 0.85)',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 12 } } }
                },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    })();
</script>
@endsection
