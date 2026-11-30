@extends('layouts.main')

@section('content')
    @php($canManage = auth()->user()->can('update joki/violations'))

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error') || $errors->any())
        <div class="alert alert-danger">{{ session('error') ?? $errors->first() }}</div>
    @endif

    {{-- Indikator kinerja --}}
    <div class="card mb-5">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                <div>
                    <h4 class="mb-1">Indikator Kinerja Penjoki</h4>
                    <div class="text-muted">Periode {{ $days }} hari terakhir. Baris merah = ada catatan pelanggaran di periode ini. Ban dilakukan manual.</div>
                </div>
                <form method="GET" class="d-flex gap-2">
                    <select name="days" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ([7, 30, 90, 365] as $option)
                            <option value="{{ $option }}" @selected($days === $option)>{{ $option }} hari</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead>
                        <tr class="fw-bold">
                            <th>Penjoki</th>
                            <th>Sedang dipegang</th>
                            <th>Selesai</th>
                            <th>Dilepas</th>
                            <th>Dikomplain</th>
                            <th>Kerjakan ulang</th>
                            <th>Pelanggaran</th>
                            <th>Status</th>
                            @if ($canManage)<th style="min-width: 260px">Tindakan</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($stats as $stat)
                            @php($worker = $stat->user)
                            <tr class="{{ $stat->violations ? 'table-danger' : '' }}">
                                <td>{{ $worker->name }}<br><small class="text-muted">{{ $worker->email }}</small></td>
                                <td>{{ $stat->active }}</td>
                                <td>{{ $stat->completed }}</td>
                                <td>{{ $stat->released }}</td>
                                <td>{{ $stat->disputed }}</td>
                                <td>{{ $stat->rework }}</td>
                                <td><a href="{{ route('admin.joki-violations.index', ['user_id' => $worker->id, 'days' => $days]) }}">{{ $stat->violations }}</a></td>
                                <td>
                                    @if ($worker->isJokiBanned())
                                        <span class="badge badge-danger">Di-ban</span><br>
                                        <small class="text-muted">{{ $worker->joki_banned_at->format('d M Y H:i') }} — {{ $worker->joki_banned_reason }}</small>
                                    @else
                                        <span class="badge badge-light-success">Aktif</span>
                                    @endif
                                </td>
                                @if ($canManage)
                                    <td>
                                        @if (! $worker->isBannableWorker())
                                            <small class="text-muted">Pengelola (tidak bisa di-ban)</small>
                                        @elseif ($worker->isJokiBanned())
                                            <form method="POST" action="{{ route('admin.joki-violations.unban', $worker) }}" class="d-flex gap-2">
                                                @csrf
                                                <input name="reason" class="form-control form-control-sm" required minlength="5" maxlength="1000" placeholder="Alasan cabut ban">
                                                <button class="btn btn-sm btn-light-success">Cabut</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.joki-violations.ban', $worker) }}" class="d-flex gap-2"
                                                onsubmit="return confirm('Ban {{ e($worker->name) }}? Order yang belum dikirim buktinya dikembalikan ke antrean.')">
                                                @csrf
                                                <input name="reason" class="form-control form-control-sm" required minlength="10" maxlength="1000" placeholder="Alasan ban">
                                                <button class="btn btn-sm btn-danger">Ban</button>
                                            </form>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-8">Belum ada akun dengan role Joki. Buat lewat Configuration › Users.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-5 mb-5">
        {{-- Aturan --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <h4 class="mb-1">Aturan Indikasi Pelanggaran</h4>
                    <div class="text-muted mb-4">Bila ambang tercapai, sistem mencatat pelanggaran dan mengirim notifikasi ke Superuser &amp; Administrator (tanpa ban otomatis).</div>
                    @foreach ($rules as $rule)
                        @if ($canManage)
                            <form method="POST" action="{{ route('admin.joki-violations.rules.update', $rule) }}" class="row g-2 align-items-center border-bottom pb-3 mb-3">
                                @csrf @method('PUT')
                                <div class="col-md-4"><input name="name" value="{{ $rule->name }}" class="form-control form-control-sm" required maxlength="150" aria-label="Nama aturan"></div>
                                <div class="col-md-3">
                                    <select name="event_type" class="form-select form-select-sm" aria-label="Kejadian">
                                        @foreach (\App\Models\JokiViolationRule::EVENT_TYPES as $value => $label)
                                            <option value="{{ $value }}" @selected($rule->event_type === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4 col-md-1"><input type="number" name="threshold" value="{{ $rule->threshold }}" min="1" max="100" class="form-control form-control-sm" title="Ambang (kali)" aria-label="Ambang"></div>
                                <div class="col-4 col-md-1"><input type="number" name="window_days" value="{{ $rule->window_days }}" min="1" max="365" class="form-control form-control-sm" title="Periode (hari)" aria-label="Periode hari"></div>
                                <div class="col-4 col-md-1 form-check ps-8"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="active-{{ $rule->id }}" @checked($rule->is_active)><label for="active-{{ $rule->id }}" class="form-check-label small">Aktif</label></div>
                                <div class="col-md-2"><button class="btn btn-sm btn-light-primary w-100">Simpan</button></div>
                            </form>
                        @else
                            <div class="border-bottom pb-2 mb-2">{{ $rule->name }} — {{ $rule->threshold }}x {{ $rule->eventLabel() }} / {{ $rule->window_days }} hari {{ $rule->is_active ? '' : '(nonaktif)' }}</div>
                        @endif
                    @endforeach
                    <div class="text-muted small mb-3">Kolom: nama · kejadian · ambang (kali) · periode (hari) · aktif.</div>

                    @if ($canManage)
                        @foreach ($rules as $rule)
                            <form method="POST" action="{{ route('admin.joki-violations.rules.destroy', $rule) }}" class="d-inline"
                                onsubmit="return confirm('Hapus aturan {{ e($rule->name) }}? Catatan pelanggaran lama tetap tersimpan.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger p-0 me-3">Hapus "{{ $rule->name }}"</button>
                            </form>
                        @endforeach

                        <form method="POST" action="{{ route('admin.joki-violations.rules.store') }}" class="row g-2 mt-4">
                            @csrf
                            <div class="col-12 fw-bold">Tambah aturan</div>
                            <div class="col-md-4"><input name="name" class="form-control form-control-sm" required maxlength="150" placeholder="Nama aturan"></div>
                            <div class="col-md-3">
                                <select name="event_type" class="form-select form-select-sm">
                                    @foreach (\App\Models\JokiViolationRule::EVENT_TYPES as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2"><input type="number" name="threshold" min="1" max="100" class="form-control form-control-sm" required placeholder="Ambang"></div>
                            <div class="col-md-2"><input type="number" name="window_days" min="1" max="365" class="form-control form-control-sm" required placeholder="Hari"></div>
                            <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">+</button></div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Catat manual --}}
        @if ($canManage)
            <div class="col-lg-5">
                <form method="POST" action="{{ route('admin.joki-violations.store') }}" class="card card-body h-100">
                    @csrf
                    <h4 class="mb-1">Catat Pelanggaran Manual</h4>
                    <div class="text-muted mb-4">Untuk pelanggaran yang tidak terdeteksi otomatis (mis. hasil asal-asalan, tidak sopan ke pembeli).</div>
                    <select name="user_id" class="form-select mb-3" required>
                        <option value="">Pilih penjoki...</option>
                        @foreach ($workers as $worker)
                            <option value="{{ $worker->id }}" @selected(old('user_id') == $worker->id)>{{ $worker->name }} ({{ $worker->email }})</option>
                        @endforeach
                    </select>
                    <input name="order_number" value="{{ old('order_number') }}" class="form-control mb-3" maxlength="50" placeholder="No. order JOKI-... (opsional)">
                    <textarea name="note" class="form-control mb-3" rows="3" required minlength="10" maxlength="1000" placeholder="Uraian pelanggaran">{{ old('note') }}</textarea>
                    <button class="btn btn-warning">Catat Pelanggaran</button>
                </form>
            </div>
        @endif
    </div>

    {{-- Riwayat pelanggaran --}}
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0">Riwayat Pelanggaran</h4>
                @if (request('user_id'))
                    <a href="{{ route('admin.joki-violations.index', ['days' => $days]) }}" class="btn btn-sm btn-light">Tampilkan semua penjoki</a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr class="fw-bold"><th>Waktu</th><th>Penjoki</th><th>Sumber</th><th>Keterangan</th><th>Order</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($violations as $violation)
                            <tr>
                                <td>{{ $violation->created_at->format('d M Y H:i') }}</td>
                                <td>{{ $violation->user?->name }}</td>
                                <td>{!! $violation->source === 'auto' ? '<span class="badge badge-light-warning">Otomatis</span>' : '<span class="badge badge-light-info">Manual · ' . e($violation->creator?->name) . '</span>' !!}</td>
                                <td>{{ $violation->note }}</td>
                                <td>
                                    @if ($violation->order)
                                        <a href="{{ route('admin.joki-orders.show', $violation->order) }}" class="font-monospace">{{ $violation->order->order_number }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-8">Belum ada pelanggaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $violations->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
