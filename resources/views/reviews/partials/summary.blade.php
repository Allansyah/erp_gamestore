{{-- REV-02: ringkasan ulasan publik (hanya published). Parameter: $summary, $heading --}}
@if (isset($summary))
    <section id="ulasan" class="px-4 pb-20">
        <div class="max-w-5xl mx-auto p-6 rounded-2xl bg-slate-800/40 border border-white/10">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl font-black text-white">{{ $heading ?? 'Ulasan Pembeli' }}</h2>
                    @if ($summary['count'])
                        <p class="text-slate-300 mt-1">
                            <span class="text-3xl font-black text-amber-300">{{ number_format($summary['average'], 1) }}</span>
                            <span class="text-amber-300">★</span> dari {{ $summary['count'] }} ulasan pembeli terverifikasi
                        </p>
                    @else
                        <p class="text-slate-400 mt-1">Belum ada ulasan.</p>
                    @endif
                </div>
                @if ($summary['count'])
                    <nav class="flex flex-wrap gap-2 text-sm" aria-label="Filter bintang">
                        <a href="{{ request()->fullUrlWithQuery(['bintang' => null]) }}#ulasan"
                            class="px-3 py-1 rounded-full border {{ ! $summary['stars'] ? 'bg-indigo-600 border-indigo-600 text-white' : 'border-white/20 text-slate-300' }}">Semua</a>
                        @foreach ($summary['distribution'] as $star => $total)
                            <a href="{{ request()->fullUrlWithQuery(['bintang' => $star]) }}#ulasan"
                                class="px-3 py-1 rounded-full border {{ $summary['stars'] === $star ? 'bg-indigo-600 border-indigo-600 text-white' : 'border-white/20 text-slate-300' }}">{{ $star }}★ ({{ $total }})</a>
                        @endforeach
                    </nav>
                @endif
            </div>

            <div class="space-y-4">
                @foreach ($summary['items'] as $review)
                    <article class="p-4 rounded-xl bg-slate-900/50 border border-white/5">
                        <div class="flex flex-wrap justify-between gap-2">
                            <div>
                                <span class="font-bold text-white">{{ $review->publicName() }}</span>
                                <span class="ml-2 text-xs px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300">Pembeli terverifikasi</span>
                            </div>
                            <span class="text-amber-300" aria-label="{{ $review->rating }} dari 5 bintang">{{ str_repeat('★', $review->rating) }}<span class="text-slate-600">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                        </div>
                        @if ($review->comment)
                            <p class="text-slate-300 mt-2 whitespace-pre-line">{{ $review->comment }}</p>
                        @endif
                        <p class="text-xs text-slate-500 mt-2">{{ $review->created_at->format('d M Y') }}</p>
                        @if ($review->reply)
                            <div class="mt-3 ml-4 pl-3 border-l-2 border-indigo-500/50 text-sm text-slate-300">
                                <span class="font-bold text-indigo-300">Balasan toko:</span> {{ $review->reply }}
                            </div>
                        @endif
                    </article>
                @endforeach
                @if ($summary['count'] && $summary['items']->isEmpty())
                    <p class="text-slate-400">Tidak ada ulasan dengan {{ $summary['stars'] }} bintang.</p>
                @endif
            </div>
        </div>
    </section>
@endif
