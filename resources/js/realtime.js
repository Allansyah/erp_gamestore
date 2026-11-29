// Realtime (Laravel Reverb via Echo) — hanya dimuat di layout untuk pengguna login.
// Echo dimuat saat browser senggang agar tidak memperlambat tampil halaman; halaman lain menunggu event 'echo:ready'.
function setupInboxChannel() {
    const uid = document.querySelector('meta[name="user-id"]')?.content;
    if (!uid || !window.Echo) return;

    window.Echo.private('App.Models.User.' + uid).listen('.chat.inbox', (e) => {
        const total = Number(e.total_unread) || 0;
        document.querySelectorAll('[data-chat-total]').forEach(el => {
            el.textContent = total > 9 ? '9+' : String(total);
            el.hidden = total < 1;
            // Kelas utility Tailwind bisa mengalahkan atribut hidden → samakan display-nya.
            el.style.display = total < 1 ? 'none' : '';
        });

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
    });
}

const start = () => import('./echo')
    .then(() => {
        try {
            setupInboxChannel();
        } finally {
            // Tetap beri tahu halaman walaupun kanal privat gagal dipasang (polling cadangan).
            window.dispatchEvent(new Event('echo:ready'));
        }
    })
    .catch(() => { /* gagal memuat: chat tetap jalan lewat polling cadangan */ });

if ('requestIdleCallback' in window) {
    requestIdleCallback(start, { timeout: 1500 });
} else {
    setTimeout(start, 200);
}
