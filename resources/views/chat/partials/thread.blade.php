{{--
    CHAT-02: thread percakapan dengan polling ringan (tanpa WebSocket — keputusan owner).
    Vanilla JS agar bisa dipakai di layout toko (Tailwind/Alpine) maupun admin (Metronic).
    Teks pesan selalu dirender lewat textContent (anti-XSS).
    Parameter: $conversation, $dark (bool), $backUrl (nullable)
--}}
<div class="mjchat {{ ($dark ?? false) ? 'mjchat--dark' : '' }}" id="mjchat-{{ $conversation->id }}"
    data-messages-url="{{ route('chat.messages', $conversation) }}"
    data-send-url="{{ route('chat.send', $conversation) }}"
    data-csrf="{{ csrf_token() }}">
    <div class="mjchat-head">
        <div>
            <div class="mjchat-title">{{ $conversation->title() }}</div>
            <div class="mjchat-sub">{{ $conversation->type === 'support' ? 'Admin aktif ' . config('store.chat_hours') . ' dan akan segera membalas.' : 'Percakapan khusus pesanan ini.' }}</div>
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
</div>

<style>
    .mjchat { --bg:#fff; --fg:#1e2129; --muted:#7e8299; --line:#e4e6ef; --mine:#4f46e5; --mine-fg:#fff; --other:#f1f3f9; --other-fg:#1e2129;
        display:flex; flex-direction:column; height:min(70vh, 640px); background:var(--bg); color:var(--fg); border:1px solid var(--line); border-radius:12px; overflow:hidden; }
    .mjchat--dark { --bg:rgba(15,23,42,.7); --fg:#f1f5f9; --muted:#94a3b8; --line:rgba(255,255,255,.1); --other:rgba(255,255,255,.07); --other-fg:#e2e8f0; }
    .mjchat-head { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:14px 16px; border-bottom:1px solid var(--line); }
    .mjchat-title { font-weight:800; }
    .mjchat-sub { font-size:12px; color:var(--muted); }
    .mjchat-link { font-size:13px; font-weight:700; color:#818cf8; text-decoration:none; white-space:nowrap; }
    .mjchat-body { flex:1; overflow-y:auto; padding:16px; display:flex; flex-direction:column; gap:8px; }
    .mjchat-list { display:flex; flex-direction:column; gap:10px; }
    .mjchat-msg { max-width:78%; padding:8px 12px; border-radius:12px; background:var(--other); color:var(--other-fg); align-self:flex-start; word-wrap:break-word; white-space:pre-wrap; }
    .mjchat-msg.mine { background:var(--mine); color:var(--mine-fg); align-self:flex-end; }
    .mjchat-meta { font-size:11px; opacity:.75; margin-bottom:2px; }
    .mjchat-msg img { display:block; max-width:220px; max-height:220px; border-radius:8px; margin-top:6px; }
    .mjchat-more, .mjchat-send { border:0; border-radius:8px; font-weight:700; cursor:pointer; }
    .mjchat-more { align-self:center; background:transparent; color:#818cf8; padding:4px 8px; }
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
        const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        let firstId = null, lastId = 0, timer = null;
        const seen = new Set();

        function render(m) {
            if (seen.has(m.id)) return null;
            seen.add(m.id);
            const el = document.createElement('div');
            el.className = 'mjchat-msg' + (m.mine ? ' mine' : '');
            el.dataset.id = m.id;
            const meta = document.createElement('div');
            meta.className = 'mjchat-meta';
            meta.textContent = (m.mine ? 'Anda' : m.sender + ' · ' + m.role) + ' · ' + m.time + (m.mine && m.read ? ' · Dibaca' : '');
            el.appendChild(meta);
            if (m.body) el.appendChild(document.createTextNode(m.body));
            if (m.attachment_url) {
                const a = document.createElement('a');
                a.href = m.attachment_url; a.target = '_blank'; a.rel = 'noopener';
                const img = document.createElement('img');
                img.src = m.attachment_url; img.alt = 'Lampiran gambar'; img.loading = 'lazy';
                a.appendChild(img); el.appendChild(a);
            }
            return el;
        }

        function append(messages) {
            const nearBottom = body.scrollHeight - body.scrollTop - body.clientHeight < 80;
            messages.forEach(m => { const el = render(m); if (el) list.appendChild(el); lastId = Math.max(lastId, m.id); if (firstId === null || m.id < firstId) firstId = m.id; });
            if (messages.length && nearBottom) body.scrollTop = body.scrollHeight;
            empty.hidden = list.children.length > 0;
        }

        function markRead(othersRead) {
            list.querySelectorAll('.mjchat-msg.mine').forEach(el => {
                const meta = el.querySelector('.mjchat-meta');
                if (Number(el.dataset.id) <= othersRead && !meta.textContent.endsWith('Dibaca')) meta.textContent += ' · Dibaca';
            });
        }

        async function get(params) {
            const res = await fetch(root.dataset.messagesUrl + '?' + new URLSearchParams(params), { headers, credentials: 'same-origin' });
            if (!res.ok) throw new Error(res.status);
            return res.json();
        }

        async function loadInitial() {
            try {
                const data = await get({});
                loading.hidden = true;
                append(data.messages);
                more.hidden = !data.has_more;
                body.scrollTop = body.scrollHeight;
                markRead(data.others_read);
                offline.hidden = true;
            } catch (e) {
                loading.textContent = 'Gagal memuat pesan. Mencoba lagi…';
                offline.hidden = false;
            }
            schedule();
        }

        async function poll() {
            try {
                // Mengambil pesan setelah id terakhir → pesan yang terlewat saat offline ikut termuat
                const data = await get(lastId ? { after: lastId } : {});
                loading.hidden = true;
                append(data.messages);
                markRead(data.others_read);
                offline.hidden = true;
            } catch (e) {
                offline.hidden = false;
            }
            schedule();
        }

        function schedule() {
            clearTimeout(timer);
            timer = setTimeout(poll, document.hidden ? 15000 : 4000);
        }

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

        document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
        loadInitial();
    })();
</script>
