@props([
    'title' => 'Yakin ingin melanjutkan?',
    'message' => '',
    'confirm' => 'Ya, lanjutkan',
    'cancel' => 'Kembali',
    'tone' => 'danger',
])

@php
    $danger = $tone === 'danger';
    $dialogId = 'confirm-' . uniqid();
@endphp

{{-- Dipakai di dalam form: slot berisi tombol pemicu (type="submit"). --}}
<div
    x-data="{
        open: false,
        confirmed: false,
        submitter: null,
        form: null,
        init() {
            this.form = this.$el.closest('form');
            if (!this.form) return;
            this.form.addEventListener('submit', event => {
                if (this.confirmed) {
                    this.confirmed = false;
                    return;
                }
                event.preventDefault();
                this.openDialog(event);
            });
        },
        openDialog(event) {
            this.submitter = event?.submitter ?? null;
            this.submitter?.setAttribute?.('aria-expanded', 'true');
            this.open = true;
            this.$nextTick(() => this.$refs.confirmButton?.focus());
        },
        close() {
            this.open = false;
            this.submitter?.setAttribute?.('aria-expanded', 'false');
            this.$nextTick(() => this.submitter?.focus?.());
        },
        approve() {
            if (!this.form) return;
            this.confirmed = true;
            try {
                if (typeof this.form.requestSubmit === 'function') {
                    this.form.requestSubmit(this.submitter ?? undefined);
                } else {
                    this.form.submit();
                }
            } finally {
                this.confirmed = false;
            }
            this.open = false;
        },
        focusables() {
            return [...this.$refs.dialog.querySelectorAll('button:not([disabled]), [href], input:not([type=\'hidden\']), textarea, select, [tabindex]:not([tabindex=\'-1\'])')]
                .filter(el => el.getClientRects().length);
        },
        trapTab(event) {
            const items = this.focusables();
            if (!items.length) return;
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    }"
    x-on:keydown.escape.window="if (open) close()"
    class="inline-flex"
>
    {{ $slot }}

    <div x-show="open" x-cloak style="display: none;"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[100] flex items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-navy-950/80 backdrop-blur-sm" x-on:click="close()" aria-hidden="true"></div>

        <div x-ref="dialog" role="dialog" aria-modal="true" aria-labelledby="{{ $dialogId }}-title"
            aria-describedby="{{ $dialogId }}-message"
            x-on:keydown.tab="trapTab($event)"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            class="relative w-full max-w-lg rounded-t-2xl border border-white/10 bg-navy-900 p-5 text-slate-200 shadow-2xl sm:rounded-2xl sm:p-6">
            <div class="flex items-start gap-4">
                <span @class([
                    'flex h-11 w-11 shrink-0 items-center justify-center rounded-full',
                    'bg-red-500/15 text-red-400' => $danger,
                    'bg-amber-500/15 text-amber-300' => ! $danger,
                ]) aria-hidden="true">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.3 3.9 1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                        <path d="M12 9v4m0 4h.01" />
                    </svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 id="{{ $dialogId }}-title" class="text-lg font-extrabold text-white">{{ $title }}</h2>
                    <p id="{{ $dialogId }}-message" class="mt-2 text-sm leading-relaxed text-slate-300">{{ $message }}</p>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" x-on:click="close()"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-white/15 px-5 py-3 text-sm font-bold text-slate-200 transition hover:bg-white/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                    {{ $cancel }}
                </button>
                <button type="button" x-ref="confirmButton" x-on:click="approve()" @class([
                    'inline-flex min-h-[44px] items-center justify-center rounded-xl px-5 py-3 text-sm font-extrabold text-white transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2',
                    'bg-red-600 hover:bg-red-500 focus-visible:outline-red-400' => $danger,
                    'bg-teal-600 hover:bg-teal-500 focus-visible:outline-teal-400' => ! $danger,
                ])>
                    {{ $confirm }}
                </button>
            </div>
        </div>
    </div>
</div>
