{{-- Satu toast. $style = [judul, warna ikon, path ikon, timeout ms (0 = tidak hilang sendiri)] --}}
@php
    [$toastTitle, $toastColor, $toastIcon, $toastTimeout] = $style;
    $isUrgent = in_array($type, ['error', 'warning'], true);
@endphp
<div data-toast data-timeout="{{ $toastTimeout }}" role="{{ $isUrgent ? 'alert' : 'status' }}" aria-live="{{ $isUrgent ? 'assertive' : 'polite' }}"
    class="pointer-events-auto flex w-full max-w-sm sm:w-96 items-start gap-3 rounded-xl border border-white/10 bg-slate-900/95 p-4 text-sm shadow-xl shadow-black/40 backdrop-blur transition duration-200 ease-out motion-reduce:transition-none">
    <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $toastColor }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $toastIcon }}" />
    </svg>
    <div class="min-w-0 flex-1">
        <p class="font-semibold text-white">{{ $toastTitle }}</p>
        <p class="mt-0.5 break-words leading-relaxed text-slate-300" data-toast-text>{{ $message }}</p>
    </div>
    <button type="button" data-toast-close aria-label="Tutup notifikasi"
        class="-m-1 shrink-0 rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
    </button>
</div>
