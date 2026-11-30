@extends('layouts.main')

@section('content')
    @php
        $badge = ['ok' => 'success', 'warn' => 'warning text-dark', 'fail' => 'danger'];
        $label = ['ok' => 'Normal', 'warn' => 'Perlu dicek', 'fail' => 'Bermasalah'];
        $checks = collect($status['sections'])->flatMap(fn ($section) => $section['checks']);
        $counts = $checks->countBy('status');
        $human = function (int $bytes): string {
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $value = max(0, $bytes);
            $unit = 0;
            while ($value >= 1024 && $unit < count($units) - 1) {
                $value /= 1024;
                $unit++;
            }
            return number_format($value, $unit === 0 ? 0 : 1, ',', '.').' '.$units[$unit];
        };
    @endphp

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card mb-5">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h4 class="mb-1">Status Sistem</h4>
                <div class="text-muted">
                    Diperiksa {{ $status['generated_at']->format('d/m/Y H:i:s') }}.
                    Halaman ini hanya untuk Owner/Admin.
                </div>
            </div>
            <span class="badge fs-6 bg-{{ $badge[$status['overall']] }}">
                {{ $label[$status['overall']] }}
            </span>
        </div>
    </div>

    <div class="row g-3 mb-5">
        @foreach (['ok' => 'Normal', 'warn' => 'Perlu dicek', 'fail' => 'Bermasalah'] as $key => $text)
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <div class="text-muted small">{{ $text }}</div>
                        <div class="fs-3 fw-bold text-{{ $badge[$key] === 'warning text-dark' ? 'warning' : $badge[$key] }}">
                            {{ $counts[$key] ?? 0 }}
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @foreach ($status['sections'] as $section)
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="mb-1">{{ $section['title'] }}</h5>
                <div class="text-muted mb-3">{{ $section['description'] }}</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @foreach ($section['checks'] as $check)
                                <tr>
                                    <td class="text-muted" style="width: 220px">{{ $check['label'] }}</td>
                                    <td class="fw-semibold">{{ $check['value'] }}</td>
                                    <td class="text-end" style="width: 130px">
                                        <span class="badge bg-{{ $badge[$check['status']] }}">{{ $label[$check['status']] }}</span>
                                    </td>
                                </tr>
                                @if ($check['hint'])
                                    <tr>
                                        <td></td>
                                        <td colspan="2" class="text-muted small pt-0">{{ $check['hint'] }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
                <div>
                    <h5 class="mb-1">Berkas Backup</h5>
                    <div class="text-muted">
                        Disimpan di <code>{{ $backupDirectory }}</code>, retensi {{ $keepDays }} hari.
                        Backup terbaru selalu dipertahankan.
                    </div>
                </div>
                @can('manage konfigurasi/status-sistem')
                    <form method="POST" action="{{ route('system.backup') }}"
                        onsubmit="return confirm('Buat backup database sekarang? Proses ini bisa memakan waktu beberapa detik.')">
                        @csrf
                        <button class="btn btn-primary">Buat Backup Sekarang</button>
                    </form>
                @endcan
            </div>

            @if ($backups->isEmpty())
                <p class="text-muted mb-0">Belum ada berkas backup.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Berkas</th>
                                <th>Ukuran</th>
                                <th>Dibuat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($backups as $file)
                                <tr>
                                    <td class="font-monospace small">{{ $file['name'] }}</td>
                                    <td>{{ $human($file['bytes']) }}</td>
                                    <td>{{ $file['modified_at']->timezone(config('backup.timezone', 'Asia/Jakarta'))->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="text-muted small mt-4">
                Jadwal otomatis: <code>* * * * * cd {{ base_path() }} &amp;&amp; php artisan schedule:run</code>.
                Backup harian berjalan pukul 02.00 dan bisa dijalankan manual dengan
                <code>php artisan system:backup</code>.
            </div>
        </div>
    </div>
@endsection
