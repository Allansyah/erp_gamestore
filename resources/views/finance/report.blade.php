@extends('layouts.main')

@php
    $rp = fn ($v) => $v === null ? '—' : 'Rp ' . number_format($v, 0, ',', '.');
    $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.') . '%';
    $total = collect($report['lines']);
@endphp

@section('content')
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
                        @foreach ($report['lines'] as $line)
                            <tr>
                                <td>{{ $line['label'] }}</td>
                                <td class="text-end">{{ $line['count'] }}</td>
                                <td class="text-end">{{ $rp($line['gross']) }}</td>
                                <td class="text-end text-danger">{{ $line['refund'] ? '− ' . $rp($line['refund']) : $rp(0) }}</td>
                                <td class="text-end fw-bold">{{ $rp($line['net']) }}</td>
                                <td class="text-end">{{ $rp($line['cost']) }}</td>
                                <td class="text-end">{{ $rp($line['margin']) }}</td>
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
                Biaya gateway Xendit dan biaya/komisi penjoki <strong>belum dihitung</strong> karena tarifnya belum ditetapkan.
                Angka ini bukan rekonsiliasi settlement Xendit.
            </div>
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
@endsection
