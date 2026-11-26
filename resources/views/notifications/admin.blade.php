@extends('layouts.main')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-5">
                <h3 class="mb-0">Notifikasi</h3>
                @if ($notifications->total())
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button class="btn btn-sm btn-light-primary">Tandai semua dibaca</button>
                    </form>
                @endif
            </div>

            <div class="list-group">
                @forelse ($notifications as $notification)
                    <a href="{{ route('notifications.open', $notification->id) }}"
                        class="list-group-item list-group-item-action {{ $notification->read_at ? '' : 'list-group-item-primary' }}">
                        <div class="d-flex justify-content-between flex-wrap">
                            <strong>{{ $notification->data['title'] ?? 'Notifikasi' }}</strong>
                            <small class="text-muted">{{ $notification->created_at->format('d M Y H:i') }}</small>
                        </div>
                        <div>{{ $notification->data['message'] ?? '' }}</div>
                    </a>
                @empty
                    <div class="text-center text-muted py-10">Belum ada notifikasi.</div>
                @endforelse
            </div>

            <div class="mt-5">{{ $notifications->links() }}</div>
        </div>
    </div>
@endsection
