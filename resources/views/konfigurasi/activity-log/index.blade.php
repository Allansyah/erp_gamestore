@extends('layouts.main')

@section('content')
    <div class="card mb-5">
        <div class="card-body">
            <h4 class="mb-1">Log Aktivitas</h4>
            <div class="text-muted mb-5">Semua aktivitas tercatat: akses, transaksi, refund, order joki, pelanggaran, perubahan data. Nilai sensitif (password, token, rekening) disembunyikan.</div>

            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small">Kategori log</label>
                    <select name="log_name" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($options['log_names'] as $name)
                            <option value="{{ $name }}" @selected(request('log_name') === $name)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Pelaku</label>
                    <select name="causer_id" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($options['causers'] as $causer)
                            <option value="{{ $causer->id }}" @selected((string) request('causer_id') === (string) $causer->id)>{{ $causer->name }} ({{ $causer->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Objek (model)</label>
                    <select name="subject_type" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($options['subject_types'] as $type)
                            <option value="{{ $type }}" @selected(request('subject_type') === $type)>{{ class_basename($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label small">ID objek</label>
                    <input type="number" name="subject_id" value="{{ request('subject_id') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Event</label>
                    <select name="event" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($options['events'] as $event)
                            <option value="{{ $event }}" @selected(request('event') === $event)>{{ $event }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Cari (deskripsi / isi perubahan)</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="mis. ban, refund, JOKI-2026">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Dari tanggal</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Sampai tanggal</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check">
                        <input type="checkbox" name="system_only" value="1" id="system_only" class="form-check-input" @checked(request()->boolean('system_only'))>
                        <label for="system_only" class="form-check-label small">Hanya oleh sistem</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-sm btn-primary flex-grow-1">Filter</button>
                    <a href="{{ route('activity-log.index') }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="text-muted mb-3">{{ number_format($activities->total(), 0, ',', '.') }} catatan</div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead>
                        <tr class="fw-bold">
                            <th>Waktu</th>
                            <th>Kategori</th>
                            <th>Aktivitas</th>
                            <th>Pelaku</th>
                            <th>Objek</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="text-nowrap">{{ $activity->created_at->format('d M Y H:i:s') }}</td>
                                <td><span class="badge badge-light-primary">{{ $activity->log_name ?? '-' }}</span></td>
                                <td>{{ $activity->description }} @if ($activity->event)<small class="text-muted">({{ $activity->event }})</small>@endif</td>
                                <td>{{ $activity->causer?->name ?? 'Sistem' }}</td>
                                <td>
                                    @if ($activity->subject_type)
                                        <a href="{{ route('activity-log.index', ['subject_type' => $activity->subject_type, 'subject_id' => $activity->subject_id]) }}" title="Semua log objek ini">
                                            {{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if (! empty($activity->safe_properties))
                                        <details>
                                            <summary class="text-primary" style="cursor: pointer">Lihat</summary>
                                            <pre class="mb-0 small" style="white-space: pre-wrap; max-width: 420px">{{ json_encode($activity->safe_properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </details>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-10">Tidak ada aktivitas yang cocok dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $activities->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
