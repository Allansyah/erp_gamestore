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

            <div id="chat-inbox-list">
            <div class="list-group">
                @forelse ($conversations as $conversation)
                    <a href="{{ route('chat.show', $conversation) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $conversation->unread ? 'fw-bold' : '' }}">
                        <div>
                            <div>{{ $conversation->title() }}</div>
                            <small class="text-muted">{{ $conversation->customer?->name }} · {{ $conversation->customer?->email }}</small>
                        </div>
                        <div class="text-end">
                            <small class="text-muted d-block">{{ $conversation->last_message_at?->format('d M Y H:i') }}</small>
                            <span class="badge badge-circle badge-success" data-conv-unread="{{ $conversation->id }}" @if(! $conversation->unread) hidden @endif>{{ $conversation->unread }}</span>
                        </div>
                    </a>
                @empty
                    <div class="text-center text-muted py-10">Belum ada percakapan.</div>
                @endforelse
            </div>
            </div>

            <div class="mt-5">{{ $conversations->links() }}</div>
        </div>
    </div>
@endsection

@push('js')
<script>
    (() => {
        const list = document.getElementById('chat-inbox-list');
        if (!list) return;
        let timer = null;

        async function refresh() {
            try {
                const res = await fetch(location.href, { headers: { 'Accept': 'text/html' }, credentials: 'same-origin' });
                if (!res.ok) return;
                const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                const fresh = doc.getElementById('chat-inbox-list');
                if (!fresh) return;
                while (list.firstChild) list.removeChild(list.firstChild);
                while (fresh.firstChild) list.appendChild(fresh.firstChild);
            } catch (e) { /* biarkan daftar lama sampai realtime/polling berikutnya */ }
        }

        window.addEventListener('chat:inbox', () => {
            clearTimeout(timer);
            timer = setTimeout(refresh, 700);
        });

        // Cadangan bila WebSocket tidak pernah tersambung (Reverb mati)
        setInterval(() => { if (!window.Echo && !document.hidden) refresh(); }, 30000);
    })();
</script>
@endpush
