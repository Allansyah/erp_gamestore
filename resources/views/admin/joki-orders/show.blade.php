@extends('layouts.main')

@section('content')
    @php
        $manage = $order->isManagedBy(auth()->user());
    @endphp

    <a href="{{ route('admin.joki-orders.index') }}" class="btn btn-sm btn-light mb-5">&larr; Semua order</a>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error') || $errors->any())
        <div class="alert alert-danger">{{ session('error') ?? $errors->first() }}</div>
    @endif
    @if ($refund)
        <div class="alert {{ $refund->status === 'requested' ? 'alert-warning' : 'alert-info' }} d-flex justify-content-between flex-wrap gap-2">
            <span>Refund: <strong>{{ $refund->statusLabel() }}</strong> ({{ $refund->initiated_by === 'customer' ? 'diajukan pembeli' : 'dibatalkan admin' }}, Rp {{ number_format($refund->amount, 0, ',', '.') }})</span>
            @can('read finance/refunds')
                <a href="{{ route('admin.refunds.show', $refund) }}" class="fw-bold">Proses di menu Refund &rarr;</a>
            @endcan
        </div>
    @endif

    <div class="row g-5">
        <div class="col-lg-5">
            <div class="card mb-5">
                <div class="card-body">
                    <h3 class="mb-1">{{ $order->service_snapshot['judul'] ?? '-' }}</h3>
                    <div class="text-muted mb-4">{{ $order->service_snapshot['game'] ?? '' }}</div>
                    <table class="table table-sm mb-0">
                        <tr><th>No. Order</th><td class="font-monospace">{{ $order->order_number }}</td></tr>
                        <tr><th>Status</th><td><span class="badge badge-light-primary">{{ $order->statusLabel() }}</span></td></tr>
                        <tr><th>Pembayaran</th><td>{{ $order->paymentLabel() }} {{ $order->payment_method ? '· ' . $order->payment_method : '' }}</td></tr>
                        <tr><th>Total</th><td>Rp {{ number_format($order->amount, 0, ',', '.') }}</td></tr>
                        <tr><th>Pembeli</th><td>{{ $order->user?->name }}</td></tr>
                        <tr><th>ID Game/Username</th><td>{{ $order->game_user_id }}</td></tr>
                        <tr><th>Catatan</th><td>{{ $order->notes ?: '-' }}</td></tr>
                        @if ($order->service_snapshot['package_requirement'] ?? null)
                            <tr><th>Syarat awal paket</th><td>{{ $order->service_snapshot['package_requirement'] }}</td></tr>
                        @endif
                        @if ($order->service_snapshot['package_target'] ?? null)
                            <tr><th>Target paket</th><td>{{ $order->service_snapshot['package_target'] }}</td></tr>
                        @endif
                        <tr><th>Perkiraan durasi paket</th><td>{{ $order->service_snapshot['estimasi_waktu'] ?? '−' }}</td></tr>
                        <tr><th>Perkiraan mulai</th><td>{{ $order->estimated_start_at?->format('d/m/Y H:i') ?? 'Belum ditentukan' }}</td></tr>
                        <tr><th>Perkiraan selesai</th><td>{{ $order->estimated_finish_at?->format('d/m/Y H:i') ?? 'Belum ditentukan' }}</td></tr>
                        @if ($order->isEstimateOverdue())
                            <tr><th>Ketepatan waktu</th><td><span class="badge badge-light-warning">Lewat estimasi</span></td></tr>
                        @endif
                        <tr><th>Penjoki</th><td>{{ $order->assignee?->name ?? 'Belum ditugaskan' }}</td></tr>
                        @if ($order->dispute_reason)
                            <tr><th>Komplain</th><td class="text-warning">{{ $order->dispute_reason }}</td></tr>
                        @endif
                        @if ($order->cancel_reason)
                            <tr><th>Alasan batal</th><td>{{ $order->cancel_reason }}</td></tr>
                        @endif
                        @if ($order->refund_reference)
                            <tr><th>Refund</th><td>Rp {{ number_format($order->refund_amount, 0, ',', '.') }} (ref: {{ $order->refund_reference }})</td></tr>
                        @endif
                    </table>
                </div>
            </div>

            @if ($order->payment_status !== 'pending')
                <a href="{{ route('chat.subject', ['joki', $order->id]) }}" class="btn btn-light-primary w-100 mb-5"><i class="fas fa-comments"></i> Chat dengan pembeli</a>
            @endif

            @if ($manage && $order->canUpdateEstimate() && ! $refund?->isOpen())
                <form method="POST" action="{{ route('admin.joki-orders.estimate', $order) }}" class="card card-body mb-5">
                    @csrf
                    @method('PATCH')
                    <h5>Perbarui Estimasi</h5>
                    <p class="text-muted mb-3">Zona waktu {{ config('app.timezone') }}. Alasan perubahan terlihat oleh pembeli.</p>
                    @if ($order->status !== 'in_progress')
                        <label for="estimated_start_at" class="form-label">Perkiraan mulai</label>
                        <input id="estimated_start_at" name="estimated_start_at" type="datetime-local" required class="form-control mb-3"
                            value="{{ old('estimated_start_at', $order->estimated_start_at?->format('Y-m-d\TH:i')) }}">
                    @endif
                    <label for="estimated_finish_at" class="form-label">Perkiraan selesai</label>
                    <input id="estimated_finish_at" name="estimated_finish_at" type="datetime-local" required class="form-control mb-3"
                        value="{{ old('estimated_finish_at', $order->estimated_finish_at?->format('Y-m-d\TH:i')) }}">
                    <label for="estimate_reason" class="form-label">Alasan perubahan</label>
                    <textarea id="estimate_reason" name="estimate_reason" required maxlength="500" rows="2" class="form-control mb-3">{{ old('estimate_reason') }}</textarea>
                    <button class="btn btn-light-primary">Simpan Estimasi</button>
                </form>
            @endif

            {{-- Aksi penjoki --}}
            @if ($order->status === 'assigned')
                <form method="POST" action="{{ route('admin.joki-orders.start', $order) }}" class="card card-body mb-5">
                    @csrf
                    <button class="btn btn-primary">Mulai Kerjakan</button>
                </form>
            @endif

            @if (in_array($order->status, ['assigned', 'in_progress'], true) && $order->assigned_user_id === auth()->id())
                <form method="POST" action="{{ route('admin.joki-orders.release', $order) }}" class="card card-body mb-5"
                    onsubmit="return confirm('Lepas order ini? Tindakan ini tercatat dan dihitung di rekap kinerja penjoki.')">
                    @csrf
                    <h5 class="text-warning">Lepas Order</h5>
                    <div class="form-text mb-3">Tidak bisa mengerjakan? Kembalikan ke admin agar ditugaskan ke penjoki lain. Setiap pelepasan tercatat atas nama Anda.</div>
                    <textarea name="reason" class="form-control mb-3" rows="2" required minlength="10" maxlength="1000" placeholder="Alasan (minimal 10 karakter)"></textarea>
                    <button class="btn btn-light-warning">Lepas Order</button>
                </form>
            @endif

            @if ($order->status === 'in_progress')
                <form method="POST" action="{{ route('admin.joki-orders.progress', $order) }}" enctype="multipart/form-data" class="card card-body mb-5">
                    @csrf
                    <h5>Catat Progres</h5>
                    @if ($order->progress_percent !== null)
                        <div class="progress mb-3" style="height: 18px">
                            <div class="progress-bar" role="progressbar" style="width: {{ $order->progress_percent }}%"
                                aria-valuenow="{{ $order->progress_percent }}" aria-valuemin="0" aria-valuemax="100">
                                {{ $order->progress_percent }}%
                            </div>
                        </div>
                    @endif
                    <label for="progress_percent" class="form-label">Progres pengerjaan (%) — opsional</label>
                    <input id="progress_percent" name="progress_percent" type="number" min="0" max="100" step="1"
                        class="form-control mb-3" value="{{ old('progress_percent', $order->progress_percent) }}"
                        placeholder="Mis. 60">
                    <textarea name="note" class="form-control mb-3" rows="2" required maxlength="900" placeholder="Mis. rank sudah naik ke Epic III"></textarea>
                    <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp" class="form-control mb-3">
                    <button class="btn btn-light-primary">Simpan Progres</button>
                </form>

                <form method="POST" action="{{ route('admin.joki-orders.submit', $order) }}" enctype="multipart/form-data" class="card card-body mb-5">
                    @csrf
                    <h5>Kirim Bukti Selesai</h5>
                    <textarea name="note" class="form-control mb-3" rows="2" required maxlength="1000" placeholder="Ringkasan hasil pengerjaan"></textarea>
                    <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp" class="form-control mb-1" required>
                    <div class="form-text mb-3">Wajib screenshot (JPG/PNG/WEBP, maks. 5 MB). Bukti hanya bisa dilihat pembeli, penjoki dan admin.</div>
                    <button class="btn btn-success">Kirim ke Pembeli</button>
                </form>
            @endif

            {{-- Aksi admin --}}
            @if ($manage)
                @if (in_array($order->status, ['queued', 'assigned', 'in_progress', 'disputed'], true))
                    <form method="POST" action="{{ route('admin.joki-orders.assign', $order) }}" class="card card-body mb-5">
                        @csrf
                        <h5>{{ $order->assignee ? 'Ganti Penjoki' : 'Tugaskan Penjoki' }}</h5>
                        <select name="assigned_user_id" class="form-select mb-3" required>
                            <option value="">Pilih...</option>
                            @foreach ($workers as $worker)
                                <option value="{{ $worker->id }}" @selected($order->assigned_user_id === $worker->id)>{{ $worker->name }} ({{ $workerLoads->get($worker->id, 0) }} order aktif lainnya)</option>
                            @endforeach
                        </select>
                        <button class="btn btn-primary">Simpan</button>
                    </form>
                @endif

                @if (in_array($order->status, ['awaiting_confirmation', 'disputed'], true))
                    <form method="POST" action="{{ route('admin.joki-orders.rework', $order) }}" class="card card-body mb-5">
                        @csrf
                        <h5>Kerjakan Ulang</h5>
                        <textarea name="note" class="form-control mb-3" rows="2" required maxlength="1000" placeholder="Apa yang perlu diperbaiki"></textarea>
                        <button class="btn btn-light-warning">Kembalikan ke Pengerjaan</button>
                    </form>
                    <form method="POST" action="{{ route('admin.joki-orders.complete', $order) }}" class="card card-body mb-5">
                        @csrf
                        <h5>Tutup sebagai Selesai</h5>
                        <textarea name="note" class="form-control mb-3" rows="2" required maxlength="1000" placeholder="Alasan (mis. komplain sudah ditinjau, hasil sesuai)"></textarea>
                        <button class="btn btn-light-success">Tandai Selesai</button>
                    </form>
                @endif

                @if (! in_array($order->status, ['waiting_payment', 'completed', 'cancelled'], true))
                    <form method="POST" action="{{ route('admin.joki-orders.cancel', $order) }}" class="card card-body mb-5"
                        onsubmit="return confirm('Batalkan order ini? Dana dikembalikan 100% lewat menu Refund.')">
                        @csrf
                        <h5 class="text-danger">Batalkan Order</h5>
                        <div class="form-text mb-3">Order yang sudah dibayar otomatis masuk menu Finance › Refund (100%). Pembeli diminta melengkapi rekening.</div>
                        <textarea name="reason" class="form-control mb-3" rows="2" required maxlength="1000" placeholder="Alasan pembatalan (terlihat oleh pembeli)"></textarea>
                        <button class="btn btn-light-danger">Batalkan &amp; Refund</button>
                    </form>
                @endif

            @endif
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <h4 class="mb-5">Timeline</h4>
                    @foreach ($order->events as $event)
                        <div class="border-start border-3 border-primary ps-4 mb-5">
                            <div class="d-flex justify-content-between flex-wrap">
                                <strong>
                                    {{ $event->to_status ? (\App\Models\JokiOrder::STATUS_LABELS[$event->to_status] ?? $event->to_status) : ucfirst($event->type) }}
                                    @if ($event->type === 'assign') <span class="badge badge-light-info">penugasan</span> @endif
                                    @if ($event->type === 'release') <span class="badge badge-light-danger">dilepas penjoki</span> @endif
                                    @if ($event->type === 'progress') <span class="badge badge-light">progres</span> @endif
                                    @if ($event->type === 'rework') <span class="badge badge-light-warning">kerjakan ulang</span> @endif
                                    @if ($event->type === 'unassign') <span class="badge badge-light-danger">penjoki di-ban</span> @endif
                                </strong>
                                <span class="text-muted">{{ $event->created_at?->format('d M Y H:i') }} · {{ $event->user?->name ?? 'Sistem' }}</span>
                            </div>
                            @if ($event->note)
                                <div class="mt-1">{{ $event->note }}</div>
                            @endif
                            @if ($event->attachment_path)
                                <a href="{{ route('joki-orders.attachment', [$order, $event]) }}" target="_blank" rel="noopener">Lihat bukti</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
