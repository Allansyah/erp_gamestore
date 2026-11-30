<?php

namespace App\Http\Controllers;

use App\Support\Csv;
use App\Support\Finance\FinanceMetrics;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Response;

class FinanceReportController extends Controller
{
    public function index(Request $request, FinanceMetrics $metrics)
    {
        Gate::authorize('read finance/report');
        $title = 'Laporan & KPI';
        [$from, $to] = $this->period($request);

        $report = $metrics->summary($from, $to);

        return view('finance.report', compact('title', 'report', 'from', 'to'));
    }

    public function export(Request $request, FinanceMetrics $metrics)
    {
        Gate::authorize('read finance/report');
        [$from, $to] = $this->period($request);
        $ledger = $metrics->ledger($from, $to);

        activity('finance')->causedBy($request->user())
            ->withProperties(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'rows' => $ledger->count()])
            ->log('ekspor laporan keuangan');

        return Response::streamDownload(function () use ($ledger) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Lini', 'Jenis', 'No. Referensi', 'Pembeli', 'Metode', 'Masuk (IDR)', 'Keluar/Refund (IDR)', 'Ref. Transfer'], escape: '');
            foreach ($ledger->lazy() as $row) {
                $payment = in_array((int) $row->stream, [1, 3], true);
                fputcsv($out, array_map(Csv::safe(...), [
                    Carbon::parse($row->happened_at)->format('Y-m-d H:i'),
                    $row->stream <= 2 ? 'Akun' : 'Joki',
                    $payment ? 'Pembayaran' : 'Refund',
                    $row->reference,
                    $row->email,
                    $row->method,
                    (int) $row->gross,
                    (int) $row->refund,
                    $row->transfer_reference,
                ]), escape: '');
            }
            fclose($out);
        }, 'Laporan_Keuangan_' . $from->format('Ymd') . '_' . $to->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }

    private function period(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $timezone = config('app.timezone');
        $from = $request->filled('from') ? Carbon::parse($request->from, $timezone)->setTimezone($timezone) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to, $timezone)->setTimezone($timezone) : now();

        return [$from->startOfDay(), $to->startOfDay()];
    }
}
