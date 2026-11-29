@extends('layouts.main')

@section('content')
    <div class="d-flex flex-wrap gap-2 mb-5">
        @can('read cx/chat')
            <a href="{{ route('admin.chat.index') }}" class="btn btn-sm btn-light">&larr; Inbox</a>
        @endcan
        <span class="align-self-center text-muted">Pembeli: <strong>{{ $conversation->customer?->name }}</strong> ({{ $conversation->customer?->email }})</span>
    </div>

    @include('chat.partials.thread', ['conversation' => $conversation, 'dark' => false, 'backUrl' => $backUrl, 'presence' => $presence ?? null])
@endsection
