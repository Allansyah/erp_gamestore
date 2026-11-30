<footer class="bg-navy-950 border-t border-white/5 pt-16 pb-24 md:pb-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-[minmax(200px,1fr)_repeat(3,minmax(0,1fr))] gap-10 mb-12">
            <!-- Brand -->
            <div class="col-span-2 md:col-span-1">
                <img src="/brand/logo-horizontal-white.png" srcset="/brand/logo-horizontal-white.png 1x, /brand/logo-horizontal-white@2x.png 2x" width="200" height="36" alt="{{ config('store.name') }}" class="w-[200px] h-auto mb-5">
                <p class="text-slate-400 text-sm leading-relaxed">
                    Toko akun game siap pakai dan jasa joki game. Pembayaran diverifikasi otomatis, data akun dienkripsi,
                    dan refund sesuai kebijakan untuk masalah yang dapat dibuktikan.
                </p>
            </div>

            <div>
                <h4 class="text-white font-bold mb-5 text-xs uppercase tracking-widest">Layanan</h4>
                <ul class="space-y-3 text-slate-400 text-sm">
                    <li><a href="/accounts" class="text-teal-400 hover:text-teal-300 transition">Beli Akun Game</a></li>
                    <li><a href="/joki" class="text-teal-400 hover:text-teal-300 transition">Jasa Joki</a></li>
                    <li><a href="{{ route('reviews.index') }}" class="text-teal-400 hover:text-teal-300 transition">Ulasan Pembeli</a></li>
                    <li><a href="/topup" class="text-teal-400 hover:text-teal-300 transition">Top Up <span class="text-amber-300 text-xs">(segera)</span></a></li>
                    <li><a href="{{ route('customer.orders') }}" class="text-teal-400 hover:text-teal-300 transition">Cek Pesanan Saya</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-white font-bold mb-5 text-xs uppercase tracking-widest">Bantuan</h4>
                <ul class="space-y-3 text-slate-400 text-sm">
                    <li><a href="{{ route('policy.help') }}#faq" class="text-teal-400 hover:text-teal-300 transition">FAQ & Cara Pesan</a></li>
                    <li><a href="{{ route('policy.refund') }}" class="text-teal-400 hover:text-teal-300 transition">Kebijakan Refund</a></li>
                    <li><a href="{{ route('policy.terms') }}" class="text-teal-400 hover:text-teal-300 transition">Syarat & Ketentuan</a></li>
                    <li><a href="{{ route('policy.privacy') }}" class="text-teal-400 hover:text-teal-300 transition">Kebijakan Privasi</a></li>
                </ul>
            </div>

            <div class="col-span-2 md:col-span-1">
                <h4 class="text-white font-bold mb-5 text-xs uppercase tracking-widest">Hubungi Kami</h4>
                <p class="text-slate-400 text-sm mb-5">Admin membalas chat {{ \App\Support\StoreSettings::get('contact.chat_hours') }}. Kendala pesanan? Hubungi lewat chat di website atau WhatsApp.</p>
                <a href="https://wa.me/{{ \App\Support\StoreSettings::get('contact.whatsapp') }}" target="_blank" rel="noopener"
                    class="inline-flex items-center gap-2.5 px-5 py-3 bg-emerald-600/10 text-emerald-400 border border-emerald-600/20 rounded-xl font-bold hover:bg-emerald-600 hover:text-white transition">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" /></svg>
                    WhatsApp CS
                </a>
            </div>
        </div>

        <div class="border-t border-white/5 pt-8 flex flex-col md:flex-row gap-4 items-center justify-between">
            <p class="text-slate-500 text-xs">&copy; {{ date('Y') }} {{ config('store.name') }}. Bukan mitra resmi publisher game mana pun. Nama & logo game milik pemiliknya masing-masing.</p>
            <p class="text-slate-500 text-xs">Pembayaran diproses oleh <span class="text-slate-300 font-semibold">Xendit</span></p>
        </div>
    </div>
</footer>
