@extends('layouts.mainfront')

@section('title', 'Top Up Game Instan - GameStore')

@section('content')
    @include('partials.frontgames')
    <section class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Sidebar Game Info -->
                <div class="lg:col-span-1">
                    <div class="glass p-8 rounded-md sticky top-28">
                        <img src="https://picsum.photos/400/500?mlbb"
                            class="w-full aspect-[4/5] object-cover rounded-md mb-8 shadow-2xl">
                        <h1 class="text-3xl font-black mb-4">Mobile Legends</h1>
                        <p class="text-slate-400 text-sm leading-relaxed mb-6">Top Up Diamond Mobile Legends hanya dalam
                            hitungan detik! Masukkan ID, pilih nominal, dan bayar. Otomatis masuk 24 jam.</p>
                        <div class="space-y-4">
                            <div
                                class="flex items-center gap-3 text-indigo-400 font-bold text-sm bg-indigo-500/5 p-3 rounded-xl border border-indigo-500/10">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                </svg>
                                Proses Instan 1-3 Detik
                            </div>
                            <div
                                class="flex items-center gap-3 text-green-400 font-bold text-sm bg-green-500/5 p-3 rounded-xl border border-green-500/10">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
                                    </path>
                                </svg>
                                Legal & Aman 100%
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Top Up -->
                <div class="lg:col-span-2 space-y-8">
                    <!-- Step 1: Pilih Game -->
                    <div class="glass p-8 md:p-12 rounded-md">
                        <div class="flex items-center gap-4 mb-8">
                            <div
                                class="w-10 h-10 bg-indigo-600 rounded-full flex items-center justify-center font-black text-xl shadow-lg shadow-indigo-600/30">
                                1</div>
                            <h2 class="text-2xl font-extrabold">Pilih Game</h2>
                        </div>
                        <select
                            class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl focus:outline-none focus:border-indigo-500 transition font-bold appearance-none cursor-pointer">
                            <option class="bg-slate-900">Mobile Legends: Bang Bang</option>
                            <option class="bg-slate-900">Free Fire</option>
                            <option class="bg-slate-900">PUBG Mobile</option>
                            <option class="bg-slate-900">Genshin Impact</option>
                            <option class="bg-slate-900">Valorant</option>
                        </select>
                    </div>

                    <!-- Step 2: Account Info -->
                    <div class="glass p-8 md:p-12 rounded-md">
                        <div class="flex items-center gap-4 mb-8">
                            <div
                                class="w-10 h-10 bg-indigo-600 rounded-full flex items-center justify-center font-black text-xl shadow-lg shadow-indigo-600/30">
                                2</div>
                            <h2 class="text-2xl font-extrabold">Data Akun</h2>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-bold text-slate-500 mb-3 uppercase tracking-wider">User
                                    ID</label>
                                <input type="text" placeholder="Contoh: 12345678"
                                    class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl focus:outline-none focus:border-indigo-500 transition font-bold">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-500 mb-3 uppercase tracking-wider">Zone
                                    ID</label>
                                <input type="text" placeholder="Contoh: 1234"
                                    class="w-full px-6 py-4 bg-white/5 border border-white/10 rounded-2xl focus:outline-none focus:border-indigo-500 transition font-bold">
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Nominal -->
                    <div x-data="{ selected: null }" class="glass p-8 md:p-12 rounded-md">
                        <div class="flex items-center gap-4 mb-8">
                            <div
                                class="w-10 h-10 bg-indigo-600 rounded-full flex items-center justify-center font-black text-xl shadow-lg shadow-indigo-600/30">
                                3</div>
                            <h2 class="text-2xl font-extrabold">Pilih Nominal</h2>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                            @foreach ([['qty' => 12, 'price' => 3500], ['qty' => 28, 'price' => 8000], ['qty' => 59, 'price' => 15500], ['qty' => 170, 'price' => 45000], ['qty' => 250, 'price' => 65000], ['qty' => 500, 'price' => 125000], ['qty' => 1000, 'price' => 245000], ['qty' => 2000, 'price' => 480000], ['qty' => 5000, 'price' => 1150000]] as $item)
                                <button @click="selected = {{ $loop->index }}"
                                    :class="selected === {{ $loop->index }} ? 'border-indigo-500 bg-indigo-500/10' :
                                        'border-white/10 bg-white/5 hover:border-white/20'"
                                    class="group p-5 border rounded-2xl transition text-left relative overflow-hidden active:scale-95">
                                    <p class="font-black text-lg mb-1">{{ $item['qty'] }} Diamonds</p>
                                    <p class="text-xs font-bold text-indigo-400">Rp
                                        {{ number_format($item['price'], 0, ',', '.') }}</p>

                                    <div x-show="selected === {{ $loop->index }}"
                                        class="absolute -right-2 -bottom-2 w-8 h-8 bg-indigo-600 rounded-tl-xl flex items-center justify-center">
                                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Step 4: Submit -->
                    <div class="glass p-8 md:p-12 rounded-md border-indigo-500/30">
                        <div class="flex items-center gap-4 mb-8">
                            <div
                                class="w-10 h-10 bg-indigo-600 rounded-full flex items-center justify-center font-black text-xl shadow-lg shadow-indigo-600/30">
                                4</div>
                            <h2 class="text-2xl font-extrabold">Checkout</h2>
                        </div>
                        <a href="https://wa.me/{{ config('store.whatsapp') }}?text=Halo%20min,%20saya%20ingin%20top%20up%20game%20Mobile%20Legends"
                            class="flex items-center justify-center gap-4 w-full py-5 bg-indigo-600 hover:bg-indigo-500 rounded-[2rem] text-center font-black text-xl transition active:scale-[0.98] shadow-2xl shadow-indigo-600/40">
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
                            </svg>
                            Konfirmasi Via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
