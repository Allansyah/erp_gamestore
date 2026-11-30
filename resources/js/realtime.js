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

function safeNotificationUrl(value) {
    if (typeof value !== 'string' || !/^(?:\/(?![\/\\])|https?:\/\/)/i.test(value)) return null;

    try {
        const url = new URL(value, window.location.origin);
        return ['http:', 'https:'].includes(url.protocol) && url.origin === window.location.origin
            ? url.href : null;
    } catch {
        return null;
    }
}

function notificationItem(notification) {
    const item = document.createElement('li');
    item.dataset.notifId = notification.id;
    item.style.padding = '0.5rem 0';

    const url = safeNotificationUrl(notification.url);
    const title = document.createElement(url ? 'a' : 'span');
    if (url) title.href = url;
    title.textContent = notification.title ?? 'Notifikasi';
    title.style.fontWeight = notification.read ? 'normal' : 'bold';

    const body = document.createElement('div');
    body.textContent = notification.body ?? '';
    item.append(title, body);

    const date = new Date(notification.created_at);
    if (notification.created_at && !Number.isNaN(date.getTime())) {
        const time = document.createElement('time');
        time.dateTime = date.toISOString();
        time.textContent = date.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
        item.append(time);
    }

    return item;
}

function setupNotificationPanels() {
    document.querySelectorAll('[data-notif-trigger]').forEach(trigger => {
        const panel = document.getElementById(trigger.getAttribute('aria-controls'));
        if (typeof panel?.togglePopover !== 'function') return;

        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'false');
        panel.addEventListener('toggle', event => {
            if (event.newState === 'closed') trigger.setAttribute('aria-expanded', 'false');
        });
        trigger.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.defaultPrevented
                || !panel.querySelector('[data-notif-id]')) return;

            event.preventDefault();
            Object.assign(panel.style, {
                position: 'fixed', inset: 'auto', top: trigger.getBoundingClientRect().bottom + 8 + 'px',
                right: '0.75rem', width: 'min(22rem, calc(100vw - 1.5rem))',
                maxHeight: 'min(60vh, 28rem)', overflowY: 'auto', overflowWrap: 'anywhere',
            });
            trigger.setAttribute('aria-expanded', String(panel.togglePopover()));
        });
    });
}

let notificationToast;
function showNotificationToast(notification) {
    notificationToast?.remove();

    const toast = document.createElement('div');
    Object.assign(toast.style, {
        position: 'fixed', right: '1rem', bottom: '1rem', zIndex: '1100',
        maxWidth: 'min(22rem, calc(100vw - 2rem))', padding: '0.75rem 1rem',
        borderRadius: '0.5rem', background: '#0f172a', color: '#fff',
        boxShadow: '0 4px 16px #0004', display: 'flex', gap: '0.75rem', overflowWrap: 'anywhere',
    });

    const message = document.createElement('div');
    message.setAttribute('role', 'status');
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = '×';
    close.setAttribute('aria-label', 'Tutup notifikasi');
    Object.assign(close.style, {
        border: '0', background: 'transparent', color: 'inherit', alignSelf: 'flex-start',
    });
    close.addEventListener('click', () => toast.remove());

    toast.append(message, close);
    document.body.append(toast);
    notificationToast = toast;
    message.textContent = [notification.title ?? 'Notifikasi', notification.body].filter(Boolean).join(' — ');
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
                updateBadges('[data-notif-count]', summary.unread_count, 99);
                lists.forEach(list => list.replaceChildren(...summary.items.map(notificationItem)));
            }
            if (lastChat === chatRevision) updateBadges('[data-chat-total]', summary.chat_unread_total, 9);
        } catch {
            // Coba lagi pada siklus polling atau reconnect berikutnya.
        } finally {
            pending = false;
        }
    }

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
                [...list.children].find(item => item.dataset.notifId === notification.id)?.remove();
                list.prepend(notificationItem(notification));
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
