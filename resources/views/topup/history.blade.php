@extends('layouts.mainfront')

@section('title', $title)

@section('content')
    <section class="py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-black text-white mb-8">Riwayat Top Up</h1>

            @if($transactions->count())
                <div class="space-y-4">
                    @foreach($transactions as $t)
                        <div class="glass p-6 rounded-2xl">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-bold text-white">{{ $t->product_name }}</p>
                                    <p class="text-sm text-slate-500">{{ $t->game_name }} | {{ $t->reference_id }}</p>
                                    <p class="text-xs text-slate-600 mt-1">{{ $t->created_at->format('d M Y H:i') }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-indigo-400">Rp {{ number_format($t->initial_price ?? 0, 0, ',', '.') }}</p>
                                    @switch($t->status)
                                        @case('SUCCESS')
                                            <span class="badge bg-success">Success</span>
                                            @break
                                        @case('PENDING ORDER')
                                            <span class="badge bg-warning">Pending</span>
                                            @break
                                        @case('PROCESS')
                                            <span class="badge bg-info">Process</span>
                                            @break
                                        @case('REFUNDED')
                                            <span class="badge bg-danger">Refunded</span>
                                            @break
                                        @default
                                            <span class="badge bg-secondary">{{ $t->status }}</span>
                                    @endswitch
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-8">
                    {{ $transactions->links() }}
                </div>
            @else
                <div class="glass p-12 rounded-2xl text-center">
                    <p class="text-slate-500 text-lg">Belum ada riwayat top up</p>
                    <a href="{{ route('topup') }}" class="inline-block mt-4 py-3 px-8 bg-indigo-600 hover:bg-indigo-500 rounded-xl text-white font-bold transition">
                        Mulai Top Up
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
