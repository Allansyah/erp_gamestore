@extends('layouts.main')

@php
    $rp = fn ($v) => $v === null ? '—' : 'Rp ' . number_format($v, 0, ',', '.');
    $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.') . '%';
    $total = collect($report['lines']);
    $daily = $report['daily'] ?? null;
    $dailyActions = $daily['actions'] ?? [];
    $actionTotal = collect(['refund_overdue', 'refund_open', 'joki_unassigned', 'failed_jobs', 'quarantined_accounts'])
        ->sum(fn ($key) => (int) ($dailyActions[$key] ?? 0));
    $overdue = (int) ($dailyActions['refund_overdue'] ?? 0);
@endphp

@section('content')
    @if ($daily)
        <div class="mb-5">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                <h4 class="mb-0">Hari ini</h4>
                <span class="text-muted small">{{ $daily['date'] ?? now()->toDateString() }}</span>
            </div>
            <div class="row g-5">
                <div class="col-md-4">
                    <div class="card card-body h-100">
                        <div class="text-muted small">Pembayaran masuk</div>
                        <div class="fs-2 fw-bold mt-2">{{ (int) ($daily['paid_count'] ?? 0) }}</div>
                        <div class="text-muted small">transaksi terkonfirmasi hari ini</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-body h-100">
                        <div class="text-muted small">Omzet hari ini</div>
                        <div class="fs-2 fw-bold mt-2">{{ $rp((int) ($daily['gross'] ?? 0)) }}</div>
                        <div class="text-muted small">dari pembayaran terkonfirmasi</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-body h-100">
                        <div class="text-muted small">Refund hari ini</div>
                        <div class="fs-2 fw-bold mt-2 text-danger">{{ $rp((int) ($daily['refund'] ?? 0)) }}</div>
                        @can('read finance/refunds')<a href="{{ route('admin.refunds.index') }}" class="small">Buka menu Refund &rarr;</a>@endcan
                    </div>
                </div>
            </div>
            <div class="card mt-5">
                <div class="card-body">
                    <h5 class="mb-4">Daftar tindakan</h5>
                    @if ($actionTotal > 0)
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0 py-3">
                                <span class="small">Refund terlambat SLA</span>
                                @can('read finance/refunds')
                                    <a href="{{ route('admin.refunds.index') }}" class="badge badge-light-{{ $overdue > 0 ? 'danger' : 'secondary' }} fs-7 fw-bold">{{ $overdue }}</a>
                                @else
                                    <span class="badge badge-light-{{ $overdue > 0 ? 'danger' : 'secondary' }} fs-7 fw-bold">{{ $overdue }}</span>
                                @endcan
                            </li>
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0 py-3">
                                <span class="small">Refund terbuka</span>
                                @can('read finance/refunds')
                                    <a href="{{ route('admin.refunds.index') }}" class="badge badge-light-{{ (int) ($dailyActions['refund_open'] ?? 0) > 0 ? 'warning' : 'secondary' }} fs-7 fw-bold">{{ (int) ($dailyActions['refund_open'] ?? 0) }}</a>
                                @else
                                    <span class="badge badge-light-{{ (int) ($dailyActions['refund_open'] ?? 0) > 0 ? 'warning' : 'secondary' }} fs-7 fw-bold">{{ (int) ($dailyActions['refund_open'] ?? 0) }}</span>
                                @endcan
                            </li>
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0 py-3">
                                <span class="small">Joki belum ada penjoki</span>
                                @can('read joki/orders')
                                    <a href="{{ route('admin.joki-orders.index') }}" class="badge badge-light-{{ (int) ($dailyActions['joki_unassigned'] ?? 0) > 0 ? 'warning' : 'secondary' }} fs-7 fw-bold">{{ (int) ($dailyActions['joki_unassigned'] ?? 0) }}</a>
                                @else
                                    <span class="badge badge-light-{{ (int) ($dailyActions['joki_unassigned'] ?? 0) > 0 ? 'warning' : 'secondary' }} fs-7 fw-bold">{{ (int) ($dailyActions['joki_unassigned'] ?? 0) }}</span>
                                @endcan
                            </li>
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0 py-3">
                                <span class="small">Akun karantina perlu diamankan</span>
                                @can('read finance/refunds')
                                    <a href="{{ route('admin.refunds.index') }}" class="badge badge-light-{{ (int) ($dailyActions['quarantined_accounts'] ?? 0) > 0 ? 'warning' : 'secondary' }} fs-7 fw-bold">{{ (int) ($dailyActions['quarantined_accounts'] ?? 0) }}</a>
                                @else
                                    <span class="badge badge-light-{{ (int) ($dailyActions['quarantined_accounts'] ?? 0) > 0 ? 'warning' : 'secondary' }} fs-7 fw-bold">{{ (int) ($dailyActions['quarantined_accounts'] ?? 0) }}</span>
                                @endcan
                            </li>
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0 py-3">
                                <span class="small">Error sistem/antrian gagal</span>
                                <span class="badge badge-light-{{ (int) ($dailyActions['failed_jobs'] ?? 0) > 0 ? 'warning' : 'secondary' }} fs-7 fw-bold">{{ (int) ($dailyActions['failed_jobs'] ?? 0) }}</span>
                            </li>
                        </ul>
                    @else
                        <div class="text-muted">Tidak ada yang perlu ditangani</div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="card mb-5">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">Dari</label>
                    <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Sampai</label>
                    <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button class="btn btn-sm btn-primary">Terapkan</button>
                    <a href="{{ route('finance.report') }}" class="btn btn-sm btn-light">Bulan ini</a>
                    <a href="{{ route('finance.report.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-sm btn-light-success ms-auto">
                        <i class="fas fa-file-csv"></i> Ekspor CSV
                    </a>
                </div>
            </form>
            <div class="form-text mt-3">Omzet dihitung dari tanggal pembayaran terkonfirmasi; refund dari tanggal dana dikembalikan. Tagihan yang belum dibayar tidak dihitung sebagai omzet.</div>
        </div>
    </div>

    <div class="card mb-5">
        <div class="card-body">
            <h4 class="mb-4">Ringkasan Keuangan</h4>
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead>
                        <tr class="fw-bold">
                            <th>Lini</th><th class="text-end">Transaksi dibayar</th><th class="text-end">Omzet</th><th class="text-end">Refund</th>
                            <th class="text-end">Omzet bersih</th><th class="text-end">Modal</th><th class="text-end">Estimasi margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['lines'] as $key => $line)
                            <tr>
                                <td>
                                    {{ $line['label'] }}
                                    @if ($key === 'joki' && ($line['wage_note'] ?? null))
                                        <div class="text-muted small mt-1">{{ $line['wage_note'] }}</div>
                                    @endif
                                    @if ($key === 'akun' && (int) ($line['cost_estimated_count'] ?? 0) > 0)
                                        <div class="text-muted small mt-1">{{ (int) $line['cost_estimated_count'] }} transaksi memakai modal estimasi (data lama)</div>
                                    @endif
                                </td>
                                <td class="text-end">{{ $line['count'] }}</td>
                                <td class="text-end">{{ $rp($line['gross']) }}</td>
                                <td class="text-end text-danger">{{ $line['refund'] ? '− ' . $rp($line['refund']) : $rp(0) }}</td>
                                <td class="text-end fw-bold">{{ $rp($line['net']) }}</td>
                                <td class="text-end">{{ $key === 'joki' ? '—' : $rp($line['cost']) }}</td>
                                <td class="text-end">{{ $key === 'joki' ? '—' : $rp($line['margin']) }}</td>
                            </tr>
                        @endforeach
                        <tr class="fw-bold bg-light">
                            <td>Total</td>
                            <td class="text-end">{{ $total->sum('count') }}</td>
                            <td class="text-end">{{ $rp($total->sum('gross')) }}</td>
                            <td class="text-end text-danger">− {{ $rp($total->sum('refund')) }}</td>
                            <td class="text-end">{{ $rp($total->sum('net')) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="form-text mt-3">
                Estimasi margin akun = penjualan yang tidak direfund dikurangi harga beli (modal) akun tersebut.
                Fee Xendit belum dihitung (menunggu tarif resmi). Gaji penjoki dibayar owner di luar sistem.
                Angka ini bukan rekonsiliasi settlement Xendit.
            </div>
        </div>
    </div>

    <div class="card mb-5">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h4 class="mb-0">Omzet &amp; refund 6 bulan terakhir</h4>
                <span class="text-muted small">Garis laba akun mengikuti estimasi modal akun</span>
            </div>
            <div id="finance-monthly-chart" class="mt-5" style="min-height: 320px">Belum ada data 6 bulan terakhir.</div>
        </div>
    </div>

    <div class="row g-5 mb-5">
        <div class="col-md-4">
            <div class="card card-body h-100">
                <div class="text-muted">Tagihan belum dibayar (bukan omzet)</div>
                <div class="fs-5 fw-bold mt-2">Akun: {{ $report['pending']['akun']['count'] }} · {{ $rp($report['pending']['akun']['sum']) }}</div>
                <div class="fs-5 fw-bold">Joki: {{ $report['pending']['joki']['count'] }} · {{ $rp($report['pending']['joki']['sum']) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-body h-100">
                <div class="text-muted">Refund yang belum selesai (kewajiban)</div>
                <div class="fs-2 fw-bold mt-2 text-danger">{{ $rp($report['pending']['refund_open']) }}</div>
                @can('read finance/refunds')<a href="{{ route('admin.refunds.index') }}" class="small">Buka menu Refund &rarr;</a>@endcan
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-body h-100 {{ $report['kpi']['failed_jobs'] || $report['kpi']['refund_overdue'] ? 'border border-danger' : '' }}">
                <div class="text-muted">Perlu perhatian</div>
                <div class="mt-2">Refund lewat batas: <strong class="{{ $report['kpi']['refund_overdue'] ? 'text-danger' : '' }}">{{ $report['kpi']['refund_overdue'] }}</strong></div>
                <div>Email/antrean gagal (failed jobs): <strong class="{{ $report['kpi']['failed_jobs'] ? 'text-danger' : '' }}">{{ $report['kpi']['failed_jobs'] }}</strong></div>
                <div>Order joki belum ditugaskan: <strong>{{ $report['kpi']['joki_unassigned'] }}</strong></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h4 class="mb-4">Indikator Operasional (periode terpilih)</h4>
            <div class="row g-4">
                @foreach ([
                    ['Konversi bayar — akun', $pct($report['kpi']['conversion_akun']), 'tagihan dibuat → dibayar'],
                    ['Konversi bayar — joki', $pct($report['kpi']['conversion_joki']), 'order dibuat → dibayar'],
                    ['Penyelesaian joki', $pct($report['kpi']['joki_completion']), 'selesai ÷ (selesai + batal setelah bayar)'],
                    ['Rasio pengajuan refund', $pct($report['kpi']['refund_rate']), 'pengajuan ÷ transaksi dibayar'],
                    ['Rating rata-rata', $report['kpi']['rating_avg'] ? $report['kpi']['rating_avg'] . '★ (' . $report['kpi']['rating_count'] . ')' : '—', 'ulasan tampil'],
                    ['Waktu balas chat', $report['kpi']['chat_response_minutes'] !== null ? number_format($report['kpi']['chat_response_minutes'], 1, ',', '.') . ' menit' : '—', 'rata-rata balasan pertama staf'],
                ] as [$label, $value, $hint])
                    <div class="col-6 col-md-4">
                        <div class="border rounded p-4 h-100">
                            <div class="text-muted small">{{ $label }}</div>
                            <div class="fs-3 fw-bold">{{ $value }}</div>
                            <div class="text-muted small">{{ $hint }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="form-text mt-3">Target angka KPI ditetapkan setelah ada data awal (PRD). "—" berarti belum ada data pada periode ini.</div>
        </div>
    </div>

    <script>
        (function () {
            const el = document.getElementById('finance-monthly-chart');
            const rows = @json($report['monthly'] ?? []);

            if (window.ApexCharts && el) {
                if (!rows.length) {
                    return;
                }

                const rootStyle = getComputedStyle(document.documentElement);
                const cssVar = (...names) => names.map((name) => rootStyle.getPropertyValue(name).trim()).find(Boolean);
                const colors = [
                    cssVar('--kt-primary', '--bs-primary'),
                    cssVar('--kt-danger', '--bs-danger'),
                    cssVar('--kt-warning', '--bs-warning'),
                ];
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                const foreColor = getComputedStyle(document.body).color;
                const compactRupiah = (value) => {
                    const n = Number(value);
                    const abs = Math.abs(n);
                    const short = (divisor, suffix, digits) => 'Rp ' + (n / divisor).toFixed(digits).replace('.', ',') + ' ' + suffix;
                    if (abs >= 1000000000) return short(1000000000, 'M', 1);
                    if (abs >= 1000000) return short(1000000, 'jt', abs >= 10000000 ? 0 : 1);
                    if (abs >= 1000) return short(1000, 'rb', abs >= 10000 ? 0 : 1);
                    return 'Rp ' + n.toLocaleString('id-ID');
                };

                const options = {
                    series: [
                        { name: 'Omzet', type: 'column', data: rows.map((row) => Number(row.gross ?? 0)) },
                        { name: 'Refund', type: 'column', data: rows.map((row) => Number(row.refund ?? 0)) },
                        { name: 'Laba kotor (sebelum fee & gaji)', type: 'line', data: rows.map((row) => Number(row.margin ?? 0)) },
                    ],
                    chart: {
                        type: 'line',
                        height: 320,
                        fontFamily: 'Geist, Inter, sans-serif',
                        foreColor: foreColor,
                        toolbar: { show: false },
                    },
                    stroke: { width: [0, 0, 3], curve: 'smooth' },
                    markers: { size: [0, 0, 4] },
                    plotOptions: { column: { borderRadius: 3, columnWidth: '45%' } },
                    xaxis: {
                        categories: rows.map((row) => row.label ?? row.month ?? ''),
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { colors: foreColor } },
                    },
                    yaxis: {
                        labels: {
                            formatter: compactRupiah,
                            style: { colors: foreColor },
                        },
                    },
                    grid: {
                        borderColor: isDark ? 'rgba(255, 255, 255, .08)' : 'rgba(0, 0, 0, .08)',
                    },
                    legend: {
                        position: 'top',
                        horizontalAlign: 'right',
                        labels: { colors: foreColor },
                    },
                    tooltip: {
                        theme: isDark ? 'dark' : 'light',
                        y: { formatter: (value) => 'Rp ' + Number(value).toLocaleString('id-ID') },
                    },
                };

                if (colors.every(Boolean)) {
                    options.colors = colors;
                }

                new ApexCharts(el, options).render();
            }
        })();
    </script>
@endsection
