{{--
    CHAT-02: thread percakapan dengan polling ringan + realtime (Reverb via Echo).
    Vanilla JS agar bisa dipakai di layout toko (Tailwind/Alpine) maupun admin (Metronic).
    Teks pesan selalu dirender lewat textContent (anti-XSS).
    Parameter: $conversation, $dark (bool), $backUrl (nullable), $presence (array|null)
--}}
<div class="mjchat {{ ($dark ?? false) ? 'mjchat--dark' : '' }}" id="mjchat-{{ $conversation->id }}"
    data-conversation-id="{{ $conversation->id }}"
    data-messages-url="{{ route('chat.messages', $conversation) }}"
    data-send-url="{{ route('chat.send', $conversation) }}"
    data-delivered-url="{{ route('chat.delivered', $conversation) }}"
    data-csrf="{{ csrf_token() }}">
    <div class="mjchat-head">
        <div>
            <div class="mjchat-title">{{ $conversation->title() }}</div>
            <div class="mjchat-presence" data-online="{{ ($presence['online'] ?? false) ? '1' : '0' }}">
                <span class="mjchat-presence-dot" aria-hidden="true"></span>
                <span class="mjchat-presence-label">{{ $presence['label'] ?? '' }}</span>
            </div>
            @if ($conversation->type === 'support')
                <div class="mjchat-hours">Admin aktif {{ \App\Support\StoreSettings::get('contact.chat_hours') }} dan akan segera membalas.</div>
            @else
                <div class="mjchat-sub">Percakapan khusus pesanan ini.</div>
            @endif
            <div class="mjchat-typing" hidden>sedang mengetik…</div>
        </div>
        @if (! empty($backUrl))
            <a href="{{ $backUrl }}" class="mjchat-link">Detail pesanan &rarr;</a>
        @endif
    </div>

    <div class="mjchat-body" role="log" aria-live="polite" aria-label="Riwayat pesan">
        <button type="button" class="mjchat-more" hidden>Muat pesan sebelumnya</button>
        <div class="mjchat-list"></div>
        <p class="mjchat-empty" hidden>Belum ada pesan. Mulai percakapan di bawah.</p>
        <p class="mjchat-loading">Memuat pesan…</p>
    </div>

    <div class="mjchat-offline" role="status" hidden>Koneksi terputus. Pesan akan dimuat ulang otomatis saat tersambung.</div>
    <div class="mjchat-error" role="alert" hidden></div>

    <form class="mjchat-form" enctype="multipart/form-data">
        <label class="sr-only" for="mjchat-input-{{ $conversation->id }}">Pesan</label>
        <textarea id="mjchat-input-{{ $conversation->id }}" name="body" rows="2" maxlength="2000"
            placeholder="Tulis pesan… (jangan kirim password/OTP)"></textarea>
        <div class="mjchat-actions">
            <label class="mjchat-file" title="Lampirkan gambar (JPG/PNG/WEBP, maks. 5 MB)">
                <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp">
                <span>📎 Gambar</span>
            </label>
            <span class="mjchat-filename"></span>
            <button type="submit" class="mjchat-send">Kirim</button>
        </div>
    </form>

    {{-- Tiga versi centang: dipilih lewat data-status pada .mjchat-foot --}}
    <template data-mjchat-tick="sent">
        <svg class="mjchat-tick" data-status="sent" viewBox="0 0 18 14" fill="none" role="img" aria-label="Terkirim">
            <path d="M1 8l4 4L11 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </template>
    <template data-mjchat-tick="delivered">
        <svg class="mjchat-tick" data-status="delivered" viewBox="0 0 18 14" fill="none" role="img" aria-label="Sampai">
            <path d="M1 8l4 4L11 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M7 8l4 4L17 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </template>
    <template data-mjchat-tick="read">
        <svg class="mjchat-tick" data-status="read" viewBox="0 0 18 14" fill="none" role="img" aria-label="Dibaca">
            <path d="M1 8l4 4L11 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M7 8l4 4L17 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </template>
</div>

<style>
    .mjchat { --bg:#fff; --fg:#1e2129; --muted:#7e8299; --line:#e4e6ef; --mine:#1F7D72; --mine-fg:#fff; --other:#f1f3f9; --other-fg:#1e2129;
        display:flex; flex-direction:column; height:min(70vh, 640px); background:var(--bg); color:var(--fg); border:1px solid var(--line); border-radius:12px; overflow:hidden; }
    .mjchat--dark { --bg:rgba(15,23,42,.7); --fg:#f1f5f9; --muted:#94a3b8; --line:rgba(255,255,255,.1); --other:rgba(255,255,255,.07); --other-fg:#e2e8f0; }
    .mjchat-head { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:14px 16px; border-bottom:1px solid var(--line); }
    .mjchat-title { font-weight:800; }
    .mjchat-presence { display:flex; align-items:center; gap:6px; font-size:12px; color:var(--muted); }
    .mjchat-presence-dot { width:8px; height:8px; border-radius:50%; background:#9ca3af; flex:none; }
    .mjchat-presence[data-online="1"] .mjchat-presence-dot { background:#22c55e; }
    .mjchat-hours { font-size:11px; color:var(--muted); }
    .mjchat-typing { font-size:11px; font-style:italic; color:#22c55e; }
    .mjchat-sub { font-size:12px; color:var(--muted); }
    .mjchat-link { font-size:13px; font-weight:700; color:#3FB0A1; text-decoration:none; white-space:nowrap; }
    .mjchat-body { flex:1; overflow-y:auto; padding:16px; display:flex; flex-direction:column; gap:8px; }
    .mjchat-list { display:flex; flex-direction:column; gap:10px; }
    .mjchat-msg { max-width:78%; padding:8px 12px 6px; border-radius:12px; background:var(--other); color:var(--other-fg); align-self:flex-start; word-wrap:break-word; white-space:pre-wrap; }
    .mjchat-msg.mine { background:var(--mine); color:var(--mine-fg); align-self:flex-end; }
    .mjchat-meta { font-size:11px; font-weight:700; opacity:.75; margin-bottom:2px; }
    .mjchat-foot { display:flex; align-items:center; justify-content:flex-end; gap:2px; font-size:10px; line-height:1; opacity:.8; margin-top:4px; }
    .mjchat-tick { width:16px; height:14px; display:none; color:#9ca3af; }
    .mjchat-tick[data-status="read"] { color:#53bdeb; }
    .mjchat-foot[data-status="sent"] .mjchat-tick[data-status="sent"],
    .mjchat-foot[data-status="delivered"] .mjchat-tick[data-status="delivered"],
    .mjchat-foot[data-status="read"] .mjchat-tick[data-status="read"] { display:inline; }
    .mjchat-msg img { display:block; max-width:220px; max-height:220px; border-radius:8px; margin-top:6px; }
    .mjchat-more, .mjchat-send { border:0; border-radius:8px; font-weight:700; cursor:pointer; }
    .mjchat-more { align-self:center; background:transparent; color:#3FB0A1; padding:4px 8px; }
    .mjchat-empty, .mjchat-loading { text-align:center; color:var(--muted); font-size:14px; margin:auto; }
    .mjchat-offline, .mjchat-error { padding:8px 16px; font-size:13px; font-weight:600; }
    .mjchat-offline { background:#fef3c7; color:#92400e; }
    .mjchat-error { background:#fee2e2; color:#991b1b; }
    .mjchat-form { border-top:1px solid var(--line); padding:12px; display:flex; flex-direction:column; gap:8px; }
    .mjchat-form textarea { width:100%; resize:none; border:1px solid var(--line); border-radius:8px; padding:8px 10px; background:transparent; color:var(--fg); font:inherit; }
    .mjchat-actions { display:flex; align-items:center; gap:10px; }
    .mjchat-file { cursor:pointer; font-size:13px; color:var(--muted); }
    .mjchat-file input { display:none; }
    .mjchat-filename { flex:1; font-size:12px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .mjchat-send { background:var(--mine); color:#fff; padding:8px 18px; }
    .mjchat-send:disabled { opacity:.6; cursor:wait; }
    .mjchat .sr-only { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0,0,0,0); }
</style>

<script>
    (function () {
        const root = document.getElementById('mjchat-{{ $conversation->id }}');
        const id = Number(root.dataset.conversationId || 0);
        const body = root.querySelector('.mjchat-body');
        const list = root.querySelector('.mjchat-list');
        const more = root.querySelector('.mjchat-more');
        const empty = root.querySelector('.mjchat-empty');
        const loading = root.querySelector('.mjchat-loading');
        const offline = root.querySelector('.mjchat-offline');
        const error = root.querySelector('.mjchat-error');
        const form = root.querySelector('.mjchat-form');
        const input = form.querySelector('textarea');
        const file = form.querySelector('input[type=file]');
        const fileName = form.querySelector('.mjchat-filename');
        const sendBtn = form.querySelector('.mjchat-send');
        const presenceEl = root.querySelector('.mjchat-presence');
        const presenceLabel = root.querySelector('.mjchat-presence-label');
        const typingEl = root.querySelector('.mjchat-typing');
        const tickTemplates = {
            sent: root.querySelector('template[data-mjchat-tick="sent"]'),
            delivered: root.querySelector('template[data-mjchat-tick="delivered"]'),
            read: root.querySelector('template[data-mjchat-tick="read"]')
        };
        const deliveredUrl = root.dataset.deliveredUrl;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || root.dataset.csrf;
        const myId = Number(document.querySelector('meta[name="user-id"]')?.content || 0);
        const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        let firstId = null, lastId = 0, timer = null;
        let othersRead = 0, othersDelivered = 0;
        let wsConnected = false, setupDone = false, channel = null;
        let typingTimer = null, lastTypingWhisper = 0;
        let ackMax = 0, ackTimer = null;
        const seen = new Set();

        function render(m) {
            if (seen.has(m.id)) return null;
            seen.add(m.id);
            const el = document.createElement('div');
            el.className = 'mjchat-msg' + (m.mine ? ' mine' : '');
            el.dataset.id = m.id;
            // Nama pengirim hanya untuk pesan orang lain (gaya WhatsApp)
            if (!m.mine) {
                const meta = document.createElement('div');
                meta.className = 'mjchat-meta';
                meta.textContent = m.sender + ' · ' + m.role;
                el.appendChild(meta);
            }
            if (m.body) el.appendChild(document.createTextNode(m.body));
            if (m.attachment_url) {
                const a = document.createElement('a');
                a.href = m.attachment_url; a.target = '_blank'; a.rel = 'noopener';
                const img = document.createElement('img');
                img.src = m.attachment_url; img.alt = 'Lampiran gambar'; img.loading = 'lazy';
                a.appendChild(img); el.appendChild(a);
            }
            const foot = document.createElement('div');
            foot.className = 'mjchat-foot';
            foot.dataset.status = m.mine ? (m.status || 'sent') : '';
            const time = document.createElement('span');
            time.textContent = m.time || '';
            foot.appendChild(time);
            if (m.mine) {
                Object.keys(tickTemplates).forEach(status => {
                    const tpl = tickTemplates[status];
                    if (tpl) foot.appendChild(tpl.content.firstElementChild.cloneNode(true));
                });
            }
            el.appendChild(foot);
            return el;
        }

        function append(messages) {
            const nearBottom = body.scrollHeight - body.scrollTop - body.clientHeight < 80;
            messages.forEach(m => { const el = render(m); if (el) list.appendChild(el); lastId = Math.max(lastId, Number(m.id) || 0); if (firstId === null || m.id < firstId) firstId = m.id; });
            if (messages.length && nearBottom) body.scrollTop = body.scrollHeight;
            empty.hidden = list.children.length > 0;
        }

        function updateTicks() {
            list.querySelectorAll('.mjchat-msg.mine').forEach(el => {
                const msgId = Number(el.dataset.id);
                const status = msgId <= othersRead ? 'read' : msgId <= othersDelivered ? 'delivered' : 'sent';
                const foot = el.querySelector('.mjchat-foot');
                if (foot) foot.dataset.status = status;
            });
        }

        function applyState(data) {
            if (!data) return;
            othersRead = Number(data.others_read) || 0;
            othersDelivered = Math.max(othersRead, Number(data.others_delivered) || 0);
            updateTicks();
            if (data.presence && presenceEl) {
                presenceEl.dataset.online = data.presence.online ? '1' : '0';
                if (presenceLabel) presenceLabel.textContent = data.presence.label ?? '';
            }
        }

        function showTyping() {
            typingEl.hidden = false;
            clearTimeout(typingTimer);
            typingTimer = setTimeout(() => { typingEl.hidden = true; }, 3000);
        }

        function ackDelivered(messageId) {
            ackMax = Math.max(ackMax, Number(messageId) || 0);
            if (ackTimer) return;
            ackTimer = setTimeout(() => {
                ackTimer = null;
                const maxId = ackMax;
                ackMax = 0;
                if (!maxId) return;
                fetch(deliveredUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { ...headers, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ message_id: maxId })
                }).catch(() => { /* tanda sampai bukan hal yang fatal */ });
            }, 300);
        }

        async function get(params) {
            const res = await fetch(root.dataset.messagesUrl + '?' + new URLSearchParams(params), { headers, credentials: 'same-origin' });
            if (!res.ok) throw new Error(res.status);
            return res.json();
        }

        async function loadInitial() {
            try {
                const data = await get(document.hidden ? { peek: 1 } : {});
                loading.hidden = true;
                append(data.messages);
                more.hidden = !data.has_more;
                body.scrollTop = body.scrollHeight;
                applyState(data);
                offline.hidden = true;
            } catch (e) {
                loading.textContent = 'Gagal memuat pesan. Mencoba lagi…';
                offline.hidden = false;
            }
            schedule();
        }

        async function poll(options) {
            try {
                // includeLast: pesan terakhir diambil lagi agar GET menandai dibaca (centang biru pengirim)
                const back = options && options.includeLast ? 1 : 0;
                const params = lastId ? { after: Math.max(0, lastId - back) } : {};
                // Tab tidak sedang dilihat: hanya "mengintip" → pengirim dapat ✓✓ abu (sampai), bukan biru
                if (document.hidden) params.peek = 1;
                const data = await get(params);
                loading.hidden = true;
                append(data.messages);
                applyState(data);
                offline.hidden = true;
            } catch (e) {
                offline.hidden = false;
            }
            schedule();
        }

        function schedule() {
            clearTimeout(timer);
            const hidden = document.hidden;
            const delay = wsConnected ? (hidden ? 60000 : 30000) : (hidden ? 15000 : 4000);
            timer = setTimeout(() => poll(), delay);
        }

        function setup() {
            if (setupDone || !window.Echo) return;
            setupDone = true;
            channel = window.Echo.private('conversation.' + id);

            channel.listen('.message.created', e => {
                const m = { ...e.message, mine: Number(e.message.sender_id) === myId };
                append([m]);
                if (!m.mine) {
                    ackDelivered(m.id);
                    if (!document.hidden) setTimeout(() => poll({ includeLast: true }), 400);
                }
            });

            channel.listen('.receipt.updated', e => {
                if (Number(e.user_id) === myId) return;
                const messageId = Number(e.message_id) || 0;
                if (e.type === 'read') {
                    othersRead = Math.max(othersRead, messageId);
                    othersDelivered = Math.max(othersDelivered, messageId);
                } else if (e.type === 'delivered') {
                    othersDelivered = Math.max(othersDelivered, messageId);
                } else {
                    return;
                }
                updateTicks();
            });

            channel.listenForWhisper('typing', e => { if (Number(e.user_id) !== myId) showTyping(); });

            const connection = window.Echo.connector?.pusher?.connection;
            if (connection) {
                wsConnected = connection.state === 'connected';
                connection.bind('state_change', s => { wsConnected = s.current === 'connected'; schedule(); });
            }
            schedule();
        }

        if (window.Echo) setup();
        else window.addEventListener('echo:ready', setup, { once: true });

        more.addEventListener('click', async () => {
            more.disabled = true;
            try {
                const data = await get({ before: firstId });
                const height = body.scrollHeight;
                data.messages.slice().reverse().forEach(m => { const el = render(m); if (el) { list.insertBefore(el, list.firstChild); firstId = Math.min(firstId, m.id); } });
                body.scrollTop = body.scrollHeight - height;
                more.hidden = !data.has_more;
            } catch (e) { error.textContent = 'Gagal memuat pesan sebelumnya.'; error.hidden = false; }
            more.disabled = false;
        });

        file.addEventListener('change', () => { fileName.textContent = file.files[0] ? file.files[0].name : ''; });

        input.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });

        input.addEventListener('input', () => {
            if (!channel) return;
            const now = Date.now();
            if (now - lastTypingWhisper < 2500) return;
            lastTypingWhisper = now;
            try { channel.whisper('typing', { user_id: myId }); } catch (e) { /* WS putus: tetap bisa kirim */ }
        });

        form.addEventListener('submit', async e => {
            e.preventDefault();
            if (!input.value.trim() && !file.files.length) return;
            sendBtn.disabled = true;
            error.hidden = true;
            const fd = new FormData(form);
            try {
                const res = await fetch(root.dataset.sendUrl, { method: 'POST', body: fd, credentials: 'same-origin', headers: { ...headers, 'X-CSRF-TOKEN': root.dataset.csrf } });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    error.textContent = data.message || (data.errors && Object.values(data.errors)[0][0]) || 'Pesan gagal dikirim. Coba lagi.';
                    error.hidden = false;
                } else {
                    form.reset(); fileName.textContent = '';
                    append([data.message]);
                    body.scrollTop = body.scrollHeight;
                }
            } catch (err) {
                error.textContent = 'Tidak ada koneksi. Pesan belum terkirim; coba lagi.';
                error.hidden = false;
            }
            sendBtn.disabled = false;
            input.focus();
        });

        // Kembali ke tab: ambil ulang pesan terakhir agar ditandai dibaca (pengirim dapat centang biru)
        document.addEventListener('visibilitychange', () => { if (!document.hidden) poll({ includeLast: true }); else schedule(); });
        loadInitial();
    })();
</script>
