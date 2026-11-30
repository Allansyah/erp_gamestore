{{--
    Toast global admin + perapian alert flash lama.

    Pesan diambil dari session success|error|warning|info|status dan $errors->any().
    Alert lama di konten utama hanya disentuh bila teksnya persis sama dengan pesan flash
    (termasuk error validasi); alert permanen/panduan dibiarkan. Tandai dengan
    data-alert-static atau .alert-permanent. Yang berada di form/.modal/.card-body juga dilewati.
--}}
@php
    $adminToastStyles = [
        'success' => ['Berhasil', 'bi-check-circle-fill', 'bg-light-success text-success', 5000],
        'danger' => ['Gagal', 'bi-exclamation-circle-fill', 'bg-light-danger text-danger', 8000],
        'warning' => ['Perhatian', 'bi-exclamation-triangle-fill', 'bg-light-warning text-warning', 5000],
        'info' => ['Info', 'bi-info-circle-fill', 'bg-light-primary text-primary', 5000],
    ];
    $adminToasts = [];
    $adminFlashTexts = [];
    foreach (['success', 'error', 'warning', 'info', 'status'] as $adminKey) {
        if (! is_string($adminMessage = session($adminKey)) || trim($adminMessage) === '') {
            continue;
        }
        if (in_array($adminMessage, $adminFlashTexts, true)) {
            continue;
        }
        $adminType = $adminKey === 'error' ? 'danger' : ($adminKey === 'success' || $adminKey === 'warning' ? $adminKey : 'info');
        $adminToasts[] = ['type' => $adminType, 'message' => $adminMessage];
        $adminFlashTexts[] = $adminMessage;
    }
    if ($errors->any()) {
        $adminToasts[] = ['type' => 'danger', 'message' => 'Periksa kembali isian Anda'];
        foreach ($errors->all() as $adminError) {
            $adminFlashTexts[] = $adminError;
        }
    }
@endphp

<div id="admin-toast-region" role="status" aria-live="polite" aria-atomic="false" aria-label="Notifikasi">
    @foreach ($adminToasts as $adminToast)
        @php $adminStyle = $adminToastStyles[$adminToast['type']]; @endphp
        <div class="admin-toast {{ $adminStyle[2] }}" data-admin-toast data-timeout="{{ $adminStyle[3] }}">
            <i class="bi {{ $adminStyle[1] }} fs-2" aria-hidden="true"></i>
            <div class="flex-grow-1 min-w-0">
                <div class="fw-bold fs-6">{{ $adminStyle[0] }}</div>
                <div class="fs-7 text-dark" data-admin-toast-text>{{ $adminToast['message'] }}</div>
            </div>
            <button type="button" class="btn btn-icon btn-sm" data-admin-toast-close aria-label="Tutup notifikasi">
                <i class="bi bi-x-lg fs-8" aria-hidden="true"></i>
            </button>
        </div>
    @endforeach
</div>

{{-- Daftar teks flash untuk mencocokkan alert lama; tidak ditampilkan. --}}
<div id="admin-flash-texts" hidden>
    @foreach ($adminFlashTexts as $adminFlashText)
        <span data-admin-flash-text>{{ $adminFlashText }}</span>
    @endforeach
</div>

<style>
    #admin-toast-region {
        position: fixed;
        z-index: 1090;
        top: calc(var(--kt-app-header-height, 70px) + .75rem);
        left: 50%;
        transform: translateX(-50%);
        width: min(22rem, calc(100vw - 2rem));
        display: flex;
        flex-direction: column;
        gap: .5rem;
        pointer-events: none;
    }

    @media (min-width: 992px) {
        #admin-toast-region {
            left: auto;
            right: 1.5rem;
            transform: none;
            width: 22rem;
        }
    }

    :where(.admin-toast) {
        pointer-events: auto;
        display: flex;
        align-items: flex-start;
        gap: .625rem;
        padding: .75rem .875rem;
        border: 1px solid rgba(0, 0, 0, .06);
        border-radius: .5rem;
        background-color: #fff;
        color: #181c32;
        box-shadow: 0 .5rem 1.5rem rgba(0, 0, 0, .14);
        transition: opacity .22s ease, transform .22s ease;
    }

    .admin-toast[data-closing] { opacity: 0; transform: translateY(-.5rem); }
    .admin-toast [data-admin-toast-close] { border: 0; background: transparent; color: inherit; opacity: .6; }
    .admin-toast [data-admin-toast-close]:hover { opacity: 1; }

    .admin-alert-closing {
        overflow: hidden;
        transition: opacity .25s ease, max-height .35s ease, margin .35s ease, padding .35s ease, border-width .35s ease;
    }

    @media (prefers-reduced-motion: reduce) {
        .admin-toast, .admin-alert-closing { transition: none !important; }
    }
</style>

<script>
    (() => {
        const region = document.getElementById('admin-toast-region');
        if (!region) return;

        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const norm = (text) => (text || '').replace(/\s+/g, ' ').trim();
        const texts = (selector) => [...document.querySelectorAll(selector)].map((el) => norm(el.textContent));
        const toastTexts = texts('#admin-toast-region [data-admin-toast-text]');
        const flashTexts = texts('#admin-flash-texts [data-admin-flash-text]');

        const dismiss = (el) => {
            if (el.dataset.closing) return;
            el.dataset.closing = '1';
            clearTimeout(el._adminTimer);
            setTimeout(() => el.remove(), reduceMotion ? 0 : 230);
        };

        const arm = (el) => {
            let left = Number(el.dataset.timeout || 0);
            if (!left) return;
            let startedAt = 0;
            const run = () => {
                clearTimeout(el._adminTimer);
                startedAt = Date.now();
                el._adminTimer = setTimeout(() => dismiss(el), left);
            };
            const pause = () => {
                clearTimeout(el._adminTimer);
                if (startedAt) left = Math.max(1000, left - (Date.now() - startedAt));
                startedAt = 0;
            };
            ['mouseenter', 'focusin'].forEach((ev) => el.addEventListener(ev, pause));
            ['mouseleave', 'focusout'].forEach((ev) => el.addEventListener(ev, run));
            run();
        };

        region.querySelectorAll('[data-admin-toast]').forEach((el) => {
            el.querySelector('[data-admin-toast-close]')?.addEventListener('click', () => dismiss(el));
            arm(el);
        });

        const content = document.getElementById('kt_app_content_container');
        if (!content) return;

        const hideAlert = (alert) => {
            if (alert.dataset.adminClosing) return;
            alert.dataset.adminClosing = '1';
            alert.style.maxHeight = `${alert.scrollHeight}px`;
            alert.classList.add('admin-alert-closing');
            requestAnimationFrame(() => {
                alert.style.opacity = '0';
                alert.style.maxHeight = '0';
                alert.style.marginTop = '0';
                alert.style.marginBottom = '0';
                alert.style.paddingTop = '0';
                alert.style.paddingBottom = '0';
                alert.style.borderWidth = '0';
            });
            setTimeout(() => alert.remove(), reduceMotion ? 0 : 400);
        };

        const selector = '.alert.alert-success, .alert.alert-danger, .alert.alert-warning, .alert.alert-info, .alert.alert-primary';
        content.querySelectorAll(selector).forEach((alert) => {
            if (alert.hasAttribute('data-alert-static') || alert.classList.contains('alert-permanent')) return;
            if (alert.closest('form, .modal, .card-body')) return;

            const text = norm(alert.textContent);
            if (!text || !flashTexts.includes(text)) return;

            // Toast sudah menampilkan pesan yang sama persis: alert lama disembunyikan segera.
            if (toastTexts.includes(text)) {
                alert.classList.add('d-none');
                return;
            }

            const close = document.createElement('button');
            close.type = 'button';
            close.className = 'btn-close';
            close.setAttribute('aria-label', 'Tutup notifikasi');
            alert.classList.add('alert-dismissible');
            alert.appendChild(close);
            close.addEventListener('click', () => hideAlert(alert));
            setTimeout(() => hideAlert(alert), 6000);
        });
    })();
</script>
