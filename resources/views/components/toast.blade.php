{{--
    Notifikasi toast toko (satu-satunya tempat pesan berhasil/gagal di halaman toko & Akun Saya).
    Aturan: berhasil hilang sendiri 5 dtk, info 6 dtk; peringatan/gagal bertahan sampai ditutup.
    Laptop: kanan atas di bawah navbar. HP: bawah layar, di atas tombol chat. Maks. 3 tampil.
    Ringan: dirender server (terbaca tanpa JS), JS murni ±40 baris, animasi hanya opacity/transform.
    Kesalahan isian form TIDAK lewat sini (tetap di bawah kolomnya).
--}}
@php
    // Status bernama dari controller (mis. Profil) → kalimat yang ditampilkan. Status lain diabaikan
    // agar tidak dobel dengan halaman yang menampilkan status sendiri (mis. login/reset password).
    $statusText = [
        'profile-updated' => ['success', 'Data diri berhasil disimpan.'],
        'password-updated' => ['success', 'Password berhasil diganti.'],
        'password-link-sent' => ['info', 'Link untuk membuat password sudah dikirim ke email Anda. Cek kotak masuk atau folder spam.'],
        'password-exists' => ['info', 'Akun Anda sudah punya password.'],
        'password-reset-link-sent' => ['info', 'Link untuk mengganti password sudah dikirim ke email Anda. Cek kotak masuk atau folder spam.'],
        'other-devices-logged-out' => ['success', 'Semua perangkat lain sudah dikeluarkan dari akun Anda.'],
        'verification-link-sent' => ['info', 'Link verifikasi baru sudah dikirim ke email Anda.'],
    ];
    $toasts = [];
    foreach (['success', 'info', 'warning', 'error'] as $type) {
        if (is_string($msg = session($type)) && $msg !== '') {
            $toasts[] = [$type, $msg];
        }
    }
    if (is_string($key = session('status')) && isset($statusText[$key])) {
        $toasts[] = $statusText[$key];
    }
    $toastStyles = [
        'success' => ['Berhasil', 'text-emerald-400', 'M5 13l4 4L19 7', 5000],
        'info' => ['Info', 'text-sky-400', 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 6000],
        'warning' => ['Perhatian', 'text-amber-400', 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z', 0],
        'error' => ['Gagal', 'text-red-400', 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 0],
    ];
@endphp

<div id="toast-region" aria-label="Notifikasi"
    class="pointer-events-none fixed inset-x-0 bottom-24 z-[100] flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:bottom-auto sm:right-6 sm:top-24 sm:items-end sm:px-0">
    @foreach ($toasts as [$type, $message])
        @include('components.partials.toast-item', ['type' => $type, 'message' => $message, 'style' => $toastStyles[$type]])
    @endforeach
</div>

{{-- Cetakan untuk toast dari JavaScript: window.showToast('success'|'info'|'warning'|'error', 'teks') --}}
@foreach ($toastStyles as $type => $style)
    <template data-toast-template="{{ $type }}">
        @include('components.partials.toast-item', ['type' => $type, 'message' => '', 'style' => $style])
    </template>
@endforeach

<script>
    (() => {
        const region = document.getElementById('toast-region');
        if (!region) return;
        const MAX = 3;
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const live = () => region.querySelectorAll('[data-toast]:not([data-closing])');

        const dismiss = (el) => {
            if (el.dataset.closing) return;
            el.dataset.closing = '1';
            clearTimeout(el._timer);
            el.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => el.remove(), reduceMotion ? 0 : 200);
        };

        // Timer berhenti saat disorot/difokus/disentuh, lanjut dengan sisa waktu
        const arm = (el) => {
            let left = Number(el.dataset.timeout) || 0;
            if (!left) return;
            let startedAt = 0;
            const run = () => { clearTimeout(el._timer); startedAt = Date.now(); el._timer = setTimeout(() => dismiss(el), left); };
            const pause = () => { clearTimeout(el._timer); left = Math.max(1000, left - (Date.now() - startedAt)); };
            ['mouseenter', 'focusin', 'touchstart'].forEach((ev) => el.addEventListener(ev, pause, { passive: true }));
            ['mouseleave', 'focusout', 'touchend'].forEach((ev) => el.addEventListener(ev, run, { passive: true }));
            run();
        };

        const enter = (el) => {
            el.querySelector('[data-toast-close]')?.addEventListener('click', () => dismiss(el));
            // Masuk dengan animasi ringan (dua frame agar transisi terlihat); tanpa JS toast tetap tampil
            el.classList.add('opacity-0', 'translate-y-2');
            requestAnimationFrame(() => requestAnimationFrame(() => el.classList.remove('opacity-0', 'translate-y-2')));
            arm(el);
            const items = live();
            if (items.length > MAX) dismiss(items[0]);
        };

        region.querySelectorAll('[data-toast]').forEach(enter);

        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            const items = live();
            if (items.length) dismiss(items[items.length - 1]);
        });

        // Dipakai halaman lain (mis. chat) untuk pesan tanpa reload. Teks diisi lewat textContent (aman XSS).
        window.showToast = (type, text) => {
            const tpl = document.querySelector(`template[data-toast-template="${type}"]`);
            if (!tpl || !text) return;
            const el = tpl.content.firstElementChild.cloneNode(true);
            el.querySelector('[data-toast-text]').textContent = String(text);
            region.appendChild(el);
            enter(el);
        };
    })();
</script>
