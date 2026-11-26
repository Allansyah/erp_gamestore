@extends('layouts.main')

@push('css')
    <style>
        .stat-card {
            background: #fff;
            border-radius: 12px;
            padding: 24px;
            border: 1px solid #f1f1f4;
            transition: all 0.2s;
        }
        .stat-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            transform: translateY(-2px);
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #1e1e2d;
            margin: 8px 0 4px;
        }
        .stat-label {
            font-size: 12px;
            color: #a1a5b7;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-growth {
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 6px;
        }
        .growth-up { background: #e8fff3; color: #50cd89; }
        .growth-down { background: #fff5f5; color: #f1416c; }
        .growth-neutral { background: #f1f1f4; color: #a1a5b7; }
        .chart-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #f1f1f4;
            overflow: hidden;
        }
        .chart-card-header {
            padding: 20px 24px 0;
        }
        .chart-card-title {
            font-size: 16px;
            font-weight: 600;
            color: #1e1e2d;
        }
        .chart-card-subtitle {
            font-size: 12px;
            color: #a1a5b7;
            margin-top: 2px;
        }
        .chart-card-body {
            padding: 16px 24px 24px;
        }
        .recent-tx-row td {
            padding: 14px 16px;
            vertical-align: middle;
        }
        .recent-tx-id {
            font-family: 'Monaco', 'Consolas', monospace;
            font-size: 12px;
            color: #5b6ef5;
            font-weight: 600;
        }
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-paid { background: #e8fff3; color: #50cd89; }
        .badge-pending { background: #fff8dd; color: #f6c23e; }
        .badge-failed { background: #fff5f5; color: #f1416c; }
        .badge-expired { background: #f1f1f4; color: #a1a5b7; }
        .game-bar-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
        }
        .game-bar-wrap:last-child { margin-bottom: 0; }
        .game-bar-label {
            font-size: 13px;
            font-weight: 500;
            color: #1e1e2d;
            min-width: 120px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .game-bar-track {
            flex: 1;
            height: 8px;
            background: #f1f1f4;
            border-radius: 4px;
            overflow: hidden;
        }
        .game-bar-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.6s ease;
        }
        .game-bar-value {
            font-size: 13px;
            font-weight: 600;
            color: #1e1e2d;
            min-width: 100px;
            text-align: right;
        }
    </style>
@endpush

@section('content')
    @php
        $barColors = ['#5b6ef5', '#50cd89', '#f6c23e', '#f1416c', '#7239ea'];
        $maxRevenue = $revenueByGame->max('total') ?: 1;
    @endphp

    {{-- KPI Cards --}}
    <div class="row g-4 mb-5">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="stat-icon" style="background: #eff6ff; color: #5b6ef5;">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <span class="stat-growth {{ $revenueGrowth >= 0 ? 'growth-up' : 'growth-down' }}">
                        <i class="fas fa-arrow-{{ $revenueGrowth >= 0 ? 'up' : 'down' }}" style="font-size:10px;"></i>
                        {{ abs($revenueGrowth) }}%
                    </span>
                </div>
                <div class="stat-value">Rp {{ number_format($currentMonthRevenue, 0, ',', '.') }}</div>
                <div class="stat-label">Revenue Bulan Ini</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="stat-icon" style="background: #e8fff3; color: #50cd89;">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <span class="stat-growth {{ $transactionGrowth >= 0 ? 'growth-up' : 'growth-down' }}">
                        <i class="fas fa-arrow-{{ $transactionGrowth >= 0 ? 'up' : 'down' }}" style="font-size:10px;"></i>
                        {{ abs($transactionGrowth) }}%
                    </span>
                </div>
                <div class="stat-value">{{ $currentMonthPaid }}</div>
                <div class="stat-label">Transaksi Selesai</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="stat-icon" style="background: #fff8dd; color: #f6c23e;">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <span class="stat-growth growth-neutral">{{ $conversionRate }}%</span>
                </div>
                <div class="stat-value">{{ $conversionRate }}%</div>
                <div class="stat-label">Conversion Rate</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="stat-icon" style="background: #f0e6ff; color: #7239ea;">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <span class="stat-growth growth-neutral">Rata-rata</span>
                </div>
                <div class="stat-value">Rp {{ number_format($avgOrderValue, 0, ',', '.') }}</div>
                <div class="stat-label">Avg. Order Value</div>
            </div>
        </div>
    </div>

    {{-- Phase 3: jasa joki (kartu di atas = jual akun) --}}
    <div class="row g-4 mb-5">
        @foreach ([
            ['Revenue Joki Bulan Ini', 'Rp ' . number_format($jokiStats['revenue_month'], 0, ',', '.'), 'fa-gamepad', '#eff6ff', '#5b6ef5', null],
            ['Order Joki Berjalan', $jokiStats['active'], 'fa-tasks', '#e8fff3', '#50cd89', null],
            ['Belum Ditugaskan', $jokiStats['unassigned'], 'fa-user-clock', '#fff8dd', '#f6c23e', 'unassigned'],
            ['Komplain / Menunggu Refund', $jokiStats['disputed'] . ' / ' . $jokiStats['refund_pending'], 'fa-exclamation-triangle', '#fff5f8', '#f1416c', 'disputed'],
        ] as [$label, $value, $icon, $bg, $color, $filter])
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('admin.joki-orders.index', array_filter(['status' => $filter])) }}" class="stat-card d-block text-reset">
                    <div class="stat-icon" style="background: {{ $bg }}; color: {{ $color }};"><i class="fas {{ $icon }}"></i></div>
                    <div class="stat-value">{{ $value }}</div>
                    <div class="stat-label">{{ $label }}</div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Charts Row 1 --}}
    <div class="row g-4 mb-5">
        <div class="col-xl-8">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div class="chart-card-title">Revenue 30 Hari Terakhir</div>
                    <div class="chart-card-subtitle">Grafik pendapatan harian dari transaksi yang berhasil</div>
                </div>
                <div class="chart-card-body">
                    <canvas id="revenueChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div class="chart-card-title">Status Transaksi</div>
                    <div class="chart-card-subtitle">Distribusi status semua transaksi</div>
                </div>
                <div class="chart-card-body d-flex align-items-center justify-content-center">
                    <canvas id="statusChart" height="280"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Row 2 --}}
    <div class="row g-4 mb-5">
        <div class="col-xl-6">
            <div class="chart-card">
                <div class="chart-card-header">
                    <div class="chart-card-title">Revenue per Game</div>
                    <div class="chart-card-subtitle">Top 5 game berdasarkan total pendapatan</div>
                </div>
                <div class="chart-card-body">
                    @if($revenueByGame->count() > 0)
                        @foreach($revenueByGame as $idx => $game)
                            @php
                                $pct = $maxRevenue > 0 ? ($game->total / $maxRevenue) * 100 : 0;
                            @endphp
                            <div class="game-bar-wrap">
                                <div class="game-bar-label">{{ $game->game_name }}</div>
                                <div class="game-bar-track">
                                    <div class="game-bar-fill" style="width: {{ $pct }}%; background: {{ $barColors[$idx % 5] }};"></div>
                                </div>
                                <div class="game-bar-value">Rp {{ number_format($game->total, 0, ',', '.') }}</div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-chart-bar fa-3x mb-3" style="color: #f1f1f4;"></i>
                            <p class="text-muted">Belum ada data revenue</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="chart-card">
                <div class="chart-card-header d-flex align-items-center justify-content-between">
                    <div>
                        <div class="chart-card-title">Transaksi Terbaru</div>
                        <div class="chart-card-subtitle">5 transaksi berhasil terakhir</div>
                    </div>
                    <a href="{{ route('finance.index') }}" class="btn btn-sm btn-light-primary fw-bold">Lihat Semua</a>
                </div>
                <div class="chart-card-body" style="padding-top: 8px;">
                    @if($recentTransactions->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-borderless mb-0">
                                <thead>
                                    <tr>
                                        <th class="fw-bold text-muted fs-8 text-uppercase" style="padding: 8px 16px;">Transaksi</th>
                                        <th class="fw-bold text-muted fs-8 text-uppercase" style="padding: 8px 16px;">Produk</th>
                                        <th class="fw-bold text-muted fs-8 text-uppercase" style="padding: 8px 16px;">Jumlah</th>
                                        <th class="fw-bold text-muted fs-8 text-uppercase" style="padding: 8px 16px;">Status</th>
                                        <th class="fw-bold text-muted fs-8 text-uppercase" style="padding: 8px 16px;">Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentTransactions as $tx)
                                        @php
                                            $badgeClass = [
                                                'paid' => 'badge-paid',
                                                'pending' => 'badge-pending',
                                                'failed' => 'badge-failed',
                                            ][$tx->status] ?? 'badge-expired';
                                        @endphp
                                        <tr class="recent-tx-row">
                                            <td style="padding: 14px 16px;">
                                                <span class="recent-tx-id">#{{ $tx->transaction_id }}</span>
                                            </td>
                                            <td style="padding: 14px 16px;">
                                                <span class="fw-semibold fs-7">{{ $tx->akunGame->judul ?? '-' }}</span>
                                            </td>
                                            <td style="padding: 14px 16px;">
                                                <span class="fw-bold fs-7">Rp {{ number_format($tx->amount, 0, ',', '.') }}</span>
                                            </td>
                                            <td style="padding: 14px 16px;">
                                                <span class="badge-status {{ $badgeClass }}">
                                                    <i class="fas fa-circle" style="font-size:5px;"></i>
                                                    {{ strtoupper($tx->status) }}
                                                </span>
                                            </td>
                                            <td style="padding: 14px 16px;">
                                                <div class="fs-7">{{ $tx->paid_at ? $tx->paid_at->format('d M Y') : '-' }}</div>
                                                <div class="fs-8 text-muted">{{ $tx->paid_at ? $tx->paid_at->format('H:i') : '' }}</div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x mb-3" style="color: #f1f1f4;"></i>
                            <p class="text-muted">Belum ada transaksi</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const chartDefaults = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            }
        };

        // Revenue 30 Hari Chart
        const revenueData = @json($chart30Days);
        new Chart(document.getElementById('revenueChart'), {
            type: 'line',
            data: {
                labels: revenueData.map(d => d.date),
                datasets: [{
                    label: 'Revenue',
                    data: revenueData.map(d => d.revenue),
                    borderColor: '#5b6ef5',
                    backgroundColor: 'rgba(91,110,245,0.08)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: '#5b6ef5',
                    pointHoverBorderColor: '#fff',
                    pointHoverBorderWidth: 3,
                }]
            },
            options: {
                ...chartDefaults,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e1e2d',
                        titleFont: { size: 12, weight: '600' },
                        bodyFont: { size: 12 },
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(ctx) {
                                return 'Rp ' + ctx.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 }, color: '#a1a5b7', maxTicksLimit: 10 }
                    },
                    y: {
                        grid: { color: '#f1f1f4' },
                        ticks: {
                            font: { size: 10 },
                            color: '#a1a5b7',
                            callback: function(val) {
                                if (val >= 1000000) return (val/1000000).toFixed(0) + 'jt';
                                if (val >= 1000) return (val/1000).toFixed(0) + 'rb';
                                return val;
                            }
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });

        // Status Transaksi Chart
        const statusData = @json($statusCounts);
        const statusLabels = statusData.map(s => s.status.charAt(0).toUpperCase() + s.status.slice(1));
        const statusValues = statusData.map(s => s.total);
        const statusColors = statusData.map(s => {
            const map = { paid: '#50cd89', pending: '#f6c23e', failed: '#f1416c', expired: '#a1a5b7' };
            return map[s.status] || '#a1a5b7';
        });

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusValues,
                    backgroundColor: statusColors,
                    borderWidth: 0,
                    hoverOffset: 6,
                }]
            },
            options: {
                ...chartDefaults,
                cutout: '65%',
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            padding: 16,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: { size: 11, weight: '500' }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e1e2d',
                        titleFont: { size: 12, weight: '600' },
                        bodyFont: { size: 12 },
                        padding: 12,
                        cornerRadius: 8,
                    }
                }
            }
        });
    </script>
@endpush
