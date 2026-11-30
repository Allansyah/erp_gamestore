// Realtime (Laravel Reverb via Echo) — hanya dimuat di layout untuk pengguna login.
// Echo dimuat saat browser senggang agar tidak memperlambat tampil halaman; halaman lain menunggu event 'echo:ready'.
function updateBadges(selector, value, limit) {
    const total = Number(value) || 0;
    document.querySelectorAll(selector).forEach(badge => {
        badge.textContent = total > limit ? limit + '+' : String(total);
        badge.hidden = total < 1;
        // Kelas display Tailwind dan Metronic bisa mengalahkan atribut hidden.
        badge.style.display = total < 1 ? 'none' : '';
        if (selector === '[data-notif-count]') {
            badge.closest('[data-notif-trigger]')?.setAttribute('aria-label', `Notifikasi (${total} belum dibaca)`);
        }
    });
}

function updateChat(e) {
    updateBadges('[data-chat-total]', e.total_unread, 9);

    const badge = document.querySelector('[data-conv-unread="' + e.conversation_id + '"]');
    if (badge) {
        const unread = Number(e.unread) || 0;
        badge.textContent = String(unread);
        badge.hidden = unread < 1;
        badge.style.display = unread < 1 ? 'none' : '';
    }

    // Pesan masuk di percakapan lain: beri tanda sampai + toast singkat.
    if (!document.querySelector('[data-conversation-id="' + e.conversation_id + '"]')) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        fetch('/chat/' + e.conversation_id + '/diterima', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ message_id: e.message_id })
        }).catch(() => { /* tanda sampai gagal pun tidak mengganggu UI */ });
        window.showToast?.('info', e.title + ' — ' + e.preview);
    }
}

const BELL_PATH = 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9';

function bellIcon() {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.8');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('h-4', 'w-4');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', BELL_PATH);
    svg.append(path);
    return svg;
}

function listVariant(list) {
    return list.closest('#admin-notifications') ? 'admin' : 'front';
}

function relativeTime(value) {
    const date = new Date(value);
    if (!value || Number.isNaN(date.getTime())) return '';

    const minutes = Math.max(0, Math.floor((Date.now() - date.getTime()) / 60000));
    if (minutes < 1) return 'baru saja';
    if (minutes < 60) return minutes + ' mnt lalu';
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return hours + ' jam lalu';
    const days = Math.floor(hours / 24);
    if (days === 1) return 'kemarin';
    if (days < 7) return days + ' hari lalu';
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

function emptyNotificationItem(variant) {
    const item = document.createElement('li');
    item.className = variant === 'admin' ? 'py-8 text-center text-muted' : 'px-4 py-10 text-center text-slate-400';

    const icon = document.createElement('span');
    icon.className = variant === 'admin'
        ? 'mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-light-primary text-primary'
        : 'mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-white/5 text-teal-400';
    icon.setAttribute('aria-hidden', 'true');
    icon.append(bellIcon());

    const text = document.createElement('span');
    text.className = variant === 'admin' ? 'd-block small' : 'block text-sm font-semibold';
    text.textContent = 'Belum ada notifikasi';

    item.append(icon, text);
    return item;
}

function loadingItems(variant) {
    return [0, 1, 2].map(() => {
        const item = document.createElement('li');
        item.dataset.notifSkeleton = 'true';
        item.className = variant === 'admin' ? 'd-flex gap-3 py-4 border-bottom' : 'flex gap-3 px-4 py-4';
        item.setAttribute('aria-hidden', 'true');

        const circle = document.createElement('span');
        circle.className = variant === 'admin' ? 'rounded-circle bg-light w-35px h-35px flex-shrink-0' : 'h-9 w-9 shrink-0 rounded-full bg-white/10';
        const lines = document.createElement('span');
        lines.className = variant === 'admin' ? 'flex-grow-1 py-1' : 'flex-1 space-y-2 py-1';
        ['w-2/3', 'w-full', 'w-4/5'].forEach(width => {
            const line = document.createElement('span');
            line.className = variant === 'admin' ? 'bg-light rounded mb-2 d-block' : 'block h-2.5 rounded bg-white/5 ' + width;
            if (variant === 'admin') line.style.height = '10px';
            lines.append(line);
        });
        item.append(circle, lines);
        return item;
    });
}

function showLoading(list) {
    if (list.querySelector('[data-notif-skeleton]')) return;
    list.replaceChildren(...loadingItems(listVariant(list)));
}

function notificationItem(notification, variant = 'front') {
    const admin = variant === 'admin';
    const unread = !notification.read;
    const item = document.createElement('li');
    item.dataset.notifId = String(notification.id ?? '');
    item.className = admin
        ? ('border-bottom border-gray-200 py-1 ' + (unread ? 'bg-light-primary' : ''))
        : ('border-b border-white/5 last:border-0 ' + (unread ? 'bg-teal-500/10' : ''));

    // Buka melalui route notifications.open agar notifikasi ditandai dibaca.
    const link = document.createElement('a');
    link.href = notification.id ? '/notifikasi/' + encodeURIComponent(String(notification.id)) : '/notifikasi';
    link.className = admin
        ? 'd-flex align-items-start gap-3 py-3 px-2 text-decoration-none text-dark hover:text-primary'
        : 'flex min-h-[72px] gap-3 px-4 py-3 transition hover:bg-white/5 focus-visible:bg-white/5 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-teal-400';

    const icon = document.createElement('span');
    icon.className = admin
        ? 'd-flex align-items-center justify-content-center rounded-circle bg-light-primary text-primary flex-shrink-0'
        : 'relative mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-teal-300';
    if (!admin) icon.style.width = icon.style.height = '2.25rem';
    icon.setAttribute('aria-hidden', 'true');
    icon.append(bellIcon());
    if (unread) {
        const dot = document.createElement('span');
        dot.dataset.notifDot = 'true';
        dot.className = admin
            ? 'badge badge-primary rounded-circle p-0'
            : 'absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full bg-teal-400 ring-2 ring-navy-900';
        if (admin) dot.style.cssText = 'width:8px;height:8px;position:absolute;top:0;right:0';
        icon.append(dot);
    }

    const content = document.createElement('span');
    content.className = admin ? 'min-w-0 flex-grow-1' : 'min-w-0 flex-1';

    const title = document.createElement('span');
    title.dataset.notifTitle = 'true';
    title.className = admin
        ? 'd-block fw-bold text-dark text-truncate'
        : 'block truncate text-sm font-bold text-white';
    title.textContent = notification.title ?? 'Notifikasi';

    const body = document.createElement('span');
    body.className = admin
        ? 'd-block text-muted small mt-1 text-truncate'
        : 'mt-0.5 line-clamp-2 block text-xs leading-relaxed text-slate-300';
    body.textContent = notification.body ?? '';

    const time = document.createElement('time');
    time.className = admin ? 'd-block text-muted fs-8 mt-1' : 'mt-1 block text-[11px] text-slate-400';
    const date = new Date(notification.created_at);
    if (notification.created_at && !Number.isNaN(date.getTime())) time.dateTime = date.toISOString();
    time.textContent = relativeTime(notification.created_at);

    content.append(title, body, time);
    link.append(icon, content);
    item.append(link);
    return item;
}

function renderList(list, items) {
    const variant = listVariant(list);
    list.replaceChildren(...(items.length ? items.map(item => notificationItem(item, variant)) : [emptyNotificationItem(variant)]));
}

let refreshSummary = () => {};

function setupNotificationPanels() {
    document.querySelectorAll('[data-notif-trigger]').forEach(trigger => {
        const panel = document.getElementById(trigger.getAttribute('aria-controls'));
        if (typeof panel?.togglePopover !== 'function') return;

        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'false');

        panel.addEventListener('toggle', event => {
            if (event.newState === 'open') {
                trigger.setAttribute('aria-expanded', 'true');
                const list = panel.querySelector('[data-notif-list]');
                if (list && !panel.dataset.notifLoaded) showLoading(list);
                // Setiap dibuka ambil ringkasan terbaru (juga saat Echo tidak tersedia).
                refreshSummary();
            } else {
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        trigger.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.defaultPrevented) return;
            event.preventDefault();

            const rect = trigger.getBoundingClientRect();
            Object.assign(panel.style, {
                position: 'fixed', inset: 'auto', top: rect.bottom + 8 + 'px', right: '0.5rem',
                width: 'min(22.5rem, calc(100vw - 1rem))', maxHeight: 'min(70vh, 32rem)',
                overflow: 'hidden', overflowWrap: 'anywhere',
            });
            panel.togglePopover();
        });
    });
}

function markAllReadLocally() {
    document.querySelectorAll('[data-notif-list]').forEach(list => {
        list.querySelectorAll('[data-notif-id]').forEach(row => {
            row.classList.remove('bg-teal-500/10', 'bg-light-primary');
            row.querySelector('[data-notif-dot]')?.remove();
            row.querySelector('[data-notif-title]')?.classList.remove('font-bold', 'fw-bold');
        });
    });
}

function setupReadAllAction() {
    document.addEventListener('click', async event => {
        const button = event.target.closest?.('[data-notif-read-all]');
        if (!button || button.disabled) return;

        const url = button.dataset.readAllUrl || '/notifikasi/baca-semua';
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        button.disabled = true;
        try {
            const response = await fetch(url, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
            });
            if (!response.ok) throw new Error('Gagal menandai notifikasi');

            updateBadges('[data-notif-count]', 0, 99);
            markAllReadLocally();
            button.hidden = true;
            button.style.display = 'none'; // Mengalahkan kelas inline-flex Tailwind.
            window.dispatchEvent(new Event('notifications:read-all'));
            window.showToast?.('success', 'Semua notifikasi ditandai dibaca.');
            refreshSummary();
        } catch {
            window.showToast?.('error', 'Gagal menandai notifikasi. Coba lagi.');
        } finally {
            button.disabled = false;
        }
    });
}

let notificationToast;
function showNotificationToast(notification) {
    const text = [notification.title ?? 'Notifikasi', notification.body].filter(Boolean).join(' — ');
    if (typeof window.showToast === 'function') {
        window.showToast('info', text);
        return;
    }

    notificationToast?.remove();

    const toast = document.createElement('div');
    Object.assign(toast.style, {
        position: 'fixed', right: '1rem', bottom: '1rem', zIndex: '1100',
        maxWidth: 'min(22rem, calc(100vw - 2rem))', padding: '0.75rem 1rem',
        borderRadius: '0.75rem', background: '#0A2540', color: '#fff',
        border: '1px solid rgba(63,176,161,.4)',
        boxShadow: '0 4px 16px #0004', display: 'flex', gap: '0.75rem', overflowWrap: 'anywhere',
    });

    const message = document.createElement('div');
    message.setAttribute('role', 'status');
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = '×';
    close.setAttribute('aria-label', 'Tutup notifikasi');
    Object.assign(close.style, {
        border: '0', background: 'transparent', color: '#62C2B5', alignSelf: 'flex-start',
    });
    close.addEventListener('click', () => toast.remove());

    toast.append(message, close);
    document.body.append(toast);
    notificationToast = toast;
    message.textContent = text;
    setTimeout(() => toast.remove(), 4000);
}

function setupInboxChannel() {
    const uid = document.querySelector('meta[name="user-id"]')?.content;
    if (!uid) return;

    setupNotificationPanels();
    const lists = document.querySelectorAll('[data-notif-list]');
    let fallback = false;
    let timer;
    let pending = false;
    let refreshOnVisible = false;
    let notificationRevision = 0;
    let chatRevision = 0;

    async function syncSummary() {
        if (pending || document.hidden) return;

        pending = true;
        const lastNotification = notificationRevision;
        const lastChat = chatRevision;
        try {
            const response = await fetch('/notifikasi/ringkas', {
                credentials: 'same-origin', headers: { Accept: 'application/json' },
            });
            if (!response.ok) return;

            const summary = await response.json();
            // Abaikan snapshot yang didahului event baru ketika request sedang berjalan.
            if (lastNotification === notificationRevision) {
                const items = Array.isArray(summary.items) ? summary.items : [];
                updateBadges('[data-notif-count]', summary.unread_count, 99);
                lists.forEach(list => renderList(list, items));
                document.querySelectorAll('[popover]').forEach(panel => {
                    if (panel.querySelector('[data-notif-list]')) panel.dataset.notifLoaded = 'true';
                });
            }
            if (lastChat === chatRevision) updateBadges('[data-chat-total]', summary.chat_unread_total, 9);
        } catch {
            // Coba lagi pada siklus polling, saat panel dibuka, atau reconnect berikutnya.
        } finally {
            pending = false;
        }
    }
    refreshSummary = syncSummary;

    function updatePolling() {
        clearInterval(timer);
        if (fallback && !document.hidden) {
            syncSummary();
            timer = setInterval(syncSummary, 45000);
        }
    }

    function setFallback(active) {
        if (fallback === active) return;
        fallback = active;
        updatePolling();
    }

    document.addEventListener('visibilitychange', () => {
        updatePolling();
        if (!document.hidden && refreshOnVisible) {
            refreshOnVisible = false;
            syncSummary();
        }
    });

    try {
        if (!window.Echo) {
            setFallback(true);
            return;
        }

        const channel = window.Echo.private('App.Models.User.' + uid);
        channel.notification(notification => {
            notificationRevision++;
            updateBadges('[data-notif-count]', notification.unread_count, 99);
            lists.forEach(list => {
                const variant = listVariant(list);
                [...list.children].find(item => item.dataset.notifId === String(notification.id))?.remove();
                list.prepend(notificationItem(notification, variant));
                while (list.children.length > 10) list.lastElementChild.remove();
            });
            showNotificationToast(notification);
        }).listen('.chat.inbox', e => {
            chatRevision++;
            updateChat(e);
        }).subscribed(() => {
            setFallback(false);
            refreshOnVisible = document.hidden;
            syncSummary();
        }).error(() => setFallback(true));

        const connection = window.Echo.connector.pusher.connection;
        const checkConnection = state => {
            if (['unavailable', 'failed', 'disconnected'].includes(state)) setFallback(true);
        };
        connection.bind('state_change', ({ current }) => checkConnection(current));
        checkConnection(connection.state);
    } catch {
        setFallback(true);
    }
}

setupReadAllAction();

const start = async () => {
    try {
        if (!window.Echo) await import('./echo');
    } catch {
        // Ringkasan HTTP tetap dipasang saat Echo gagal dimuat.
    }

    try {
        setupInboxChannel();
    } finally {
        window.dispatchEvent(new Event('echo:ready'));
    }
};

if ('requestIdleCallback' in window) {
    requestIdleCallback(start, { timeout: 1500 });
} else {
    setTimeout(start, 200);
}
