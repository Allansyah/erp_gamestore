@php
    $statusColor = match ($order->status) {
        'completed' => 'bg-emerald-500/15 text-emerald-300',
        'cancelled' => 'bg-red-500/15 text-red-300',
        'disputed' => 'bg-amber-500/15 text-amber-300',
        'awaiting_confirmation' => 'bg-sky-500/15 text-sky-300',
        default => 'bg-indigo-500/15 text-indigo-300',
    };
@endphp
<div class="flex flex-wrap justify-end gap-2 mt-1">
    <span class="px-2 py-1 rounded-md text-xs font-bold {{ $statusColor }}">{{ $order->statusLabel() }}</span>
    <span class="px-2 py-1 rounded-md text-xs font-bold bg-white/5 text-slate-300">{{ $order->paymentLabel() }}</span>
</div>
