@extends('layouts.main')

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-3 mb-5">
                <div class="col-md-3">
                    <select name="type" class="form-select form-select-sm">
                        <option value="">Semua percakapan</option>
                        <option value="support" @selected(request('type') === 'support')>Bantuan & konsultasi</option>
                        <option value="order" @selected(request('type') === 'order')>Per pesanan</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Nama atau email pembeli">
                </div>
                <div class="col-md-2 d-flex align-items-center">
                    <div class="form-check">
                        <input type="checkbox" name="unread" value="1" id="unread" class="form-check-input" @checked(request()->boolean('unread'))>
                        <label for="unread" class="form-check-label">Belum dibaca</label>
                    </div>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-sm btn-primary flex-grow-1">Filter</button>
                    <a href="{{ route('admin.chat.index') }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>

            <div class="list-group">
                @forelse ($conversations as $conversation)
                    <a href="{{ route('chat.show', $conversation) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $conversation->unread ? 'fw-bold' : '' }}">
                        <div>
                            <div>{{ $conversation->title() }}</div>
                            <small class="text-muted">{{ $conversation->customer?->name }} · {{ $conversation->customer?->email }}</small>
                        </div>
                        <div class="text-end">
                            <small class="text-muted d-block">{{ $conversation->last_message_at?->format('d M Y H:i') }}</small>
                            @if ($conversation->unread)
                                <span class="badge badge-danger">{{ $conversation->unread }} baru</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="text-center text-muted py-10">Belum ada percakapan.</div>
                @endforelse
            </div>

            <div class="mt-5">{{ $conversations->links() }}</div>
        </div>
    </div>
@endsection
