<script>
(() => {
    const routes = {{ Illuminate\Support\Js::from([
        'index' => route('my-account.index'),
        'store' => route('my-account.store'),
        'edit' => route('my-account.edit', ['akun' => '__ID__']),
        'update' => route('my-account.update', ['akun' => '__ID__']),
        'delete' => route('my-account.destroy', ['akun' => '__ID__']),
        'options' => route('stock.options', ['game' => '__ID__']),
        'duplicate' => route('stock.duplicate', ['akun' => '__ID__']),
        'credentials' => route('stock.credentials', ['akun' => '__ID__']),
    ]) }};
    const endpoint = (name, id) => routes[name].replace('__ID__', encodeURIComponent(id));
    const formatter = new Intl.NumberFormat('id-ID');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const filters = document.querySelector('#stock-filters');
    const filterPanel = document.querySelector('#stock-filter-panel');
    const desktop = window.matchMedia('(min-width: 992px)');
    filterPanel.open = desktop.matches;
    desktop.addEventListener('change', () => { filterPanel.open = desktop.matches; });

    const announce = (container, message, tone = 'danger') => {
        container.replaceChildren();
        if (!message) return;
        const alert = document.createElement('div');
        alert.className = 'alert alert-' + tone;
        alert.setAttribute('role', tone === 'danger' ? 'alert' : 'status');
        alert.textContent = message;
        container.append(alert);
    };
    const feedback = document.querySelector('#stock-feedback');
    const formFeedback = document.querySelector('#stock-form-feedback');

    $.fn.dataTable.ext.errMode = 'none';
    const table = $('#akun-game-table').on('xhr.dt', (event, settings, response) => {
        if (!response || !response.summary) {
            announce(feedback, 'Daftar stok gagal dimuat. Coba terapkan filter lagi.');
            return;
        }
        document.querySelectorAll('[data-stock-summary]').forEach(item => {
            const key = item.dataset.stockSummary;
            const value = String(response.summary[key]);
            item.textContent = (key === 'ready_value' ? 'Rp ' : '') + formatter.format(BigInt(value));
        });
    }).DataTable({
        serverSide: true,
        processing: true,
        dom: 'rt<"d-flex flex-wrap justify-content-between gap-2 mt-4"ip>',
        pageLength: 15,
        order: [[1, 'desc']],
        ajax: {
            url: routes.index,
            data: data => {
                for (const [field, value] of new FormData(filters)) data[field] = value;
                data.search.value = document.querySelector('#stock-search').value.trim();
            },
        },
        columns: [
            {data: 'image_display', orderable: false, searchable: false},
            {data: 'unique_code', className: 'text-nowrap'},
            {data: 'judul_display', name: 'judul'},
            {data: 'game_name', orderable: false, searchable: false},
            {data: 'harga_jual_format', name: 'harga_jual', searchable: false, className: 'text-nowrap'},
            {data: 'profit_display', orderable: false, searchable: false, className: 'text-nowrap'},
            {data: 'status_display', orderable: false, searchable: false},
            {data: 'location', orderable: false, searchable: false},
            {data: 'action', orderable: false, searchable: false},
        ],
        language: {
            processing: 'Memuat stok…', emptyTable: 'Belum ada stok.', zeroRecords: 'Tidak ada stok yang cocok.',
            info: '_START_–_END_ dari _TOTAL_ akun', infoEmpty: '0 akun',
            infoFiltered: '(dari _MAX_ akun)', paginate: {previous: 'Sebelumnya', next: 'Berikutnya'},
        },
    });

    function filterServers() {
        const selection = filters.elements.server_id;
        const game = filters.elements.game_id.value;
        for (const option of selection.options) {
            option.hidden = Boolean(game && option.dataset.game && option.dataset.game !== game);
        }
        if (selection.selectedOptions[0]?.hidden) selection.value = '';
    }
    filters.elements.game_id.addEventListener('change', filterServers);
    filters.addEventListener('submit', event => { event.preventDefault(); table.ajax.reload(); });
    filters.addEventListener('reset', () => setTimeout(() => { filterServers(); table.ajax.reload(); }));

    const request = async (url, method = 'GET', body = undefined, signal = undefined) => {
        const response = await fetch(url, {
            method, body, signal,
            headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
        });
        const result = await response.json().catch(() => null);
        if (!response.ok || !result) {
            const errors = Object.values(result?.errors ?? {}).flat();
            throw new Error(errors.join(' ') || result?.message || 'Permintaan gagal. Coba lagi.');
        }
        return result;
    };

    const form = document.querySelector('#stock-form');
    const fields = form.elements;
    const modalEl = document.querySelector('#stock-modal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const credentialsEl = document.querySelector('#stock-credentials');
    const credentialsModal = bootstrap.Modal.getOrCreateInstance(credentialsEl);
    const secretFields = credentialsEl.querySelectorAll('[data-secret]');
    const credentialsState = document.querySelector('#stock-credentials-state');
    const credentialValues = document.querySelector('#stock-credentials-values');
    const loginHint = document.querySelector('#stock-credential-hint');
    const characterSelect = document.querySelector('#stock-characters');
    const gallery = document.querySelector('#stock-gallery');
    const galleryEmpty = document.querySelector('#stock-gallery-empty');
    const imageDeletes = document.querySelector('#stock-image-deletes');
    let draggedImage = null;
    const addAnother = document.querySelector('#stock-add-another');
    const lockedFields = ['email', 'password', 'email_password', 'harga_beli', 'harga_jual'];
    const edits = ['judul', 'level', 'gender', 'tanggal_beli', 'harga_beli', 'harga_jual', 'deskripsi', 'catatan',
        'game_id', 'kategori_akun_id', 'server_id', 'simpan_id'];
    let editing = null;
    let optionsRequest;
    let credentialsRequest;
    let loadingOptions = false;
    let optionsFailed = false;
    let saving = false;
    let editRequest;
    let original = {};
    const selectedCharacters = () => [...characterSelect.selectedOptions].map(option => option.value).sort().join(',');

    if ($.fn.select2) {
        $(characterSelect).select2({
            dropdownParent: $(modalEl), width: '100%', placeholder: 'Cari dan pilih karakter',
            language: {noResults: () => 'Karakter tidak ditemukan'},
        });
        document.querySelector('#stock-character-help').textContent = 'Cari dan pilih satu atau beberapa karakter.';
    }

    function buttons() {
        form.querySelectorAll('[type="submit"]').forEach(button => {
            button.disabled = loadingOptions || saving || optionsFailed;
        });
    }

    function refreshGallery() {
        [...gallery.children].forEach((item, index) => {
            const badge = item.querySelector('[data-badge]');
            if (badge) badge.textContent = index === 0 ? 'Sampul' : String(index + 1);
            const order = item.querySelector('input[name="image_order[]"]');
            if (order) order.value = item.dataset.id;
        });
        galleryEmpty.hidden = gallery.children.length > 0;
    }

    function galleryItem(item) {
        const wrap = document.createElement('div');
        wrap.className = 'stock-gallery-item position-relative border rounded p-1 bg-light';
        wrap.draggable = true;
        wrap.dataset.id = item.id;
        wrap.style.cssText = 'width:104px;cursor:grab';
        wrap.innerHTML = `
            <img src="${item.url}" alt="Foto akun" class="w-100 rounded" style="height:72px;object-fit:cover">
            <span data-badge class="badge bg-dark position-absolute top-0 start-0 m-1" style="font-size:10px"></span>
            <button type="button" class="btn btn-danger position-absolute top-0 end-0 m-1 py-0 px-1" data-remove title="Hapus foto">&times;</button>
            <input type="hidden" name="image_order[]" value="${item.id}">`;
        wrap.querySelector('[data-remove]').addEventListener('click', () => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'delete_images[]';
            input.value = item.id;
            imageDeletes.append(input);
            wrap.remove();
            refreshGallery();
        });

        return wrap;
    }

    function renderGallery(items) {
        gallery.replaceChildren();
        imageDeletes.replaceChildren();
        items.forEach(item => gallery.append(galleryItem(item)));
        refreshGallery();
    }

    gallery.addEventListener('dragstart', event => {
        const item = event.target.closest('.stock-gallery-item');
        if (!item) return;
        draggedImage = item;
        event.dataTransfer.effectAllowed = 'move';
    });
    gallery.addEventListener('dragover', event => {
        event.preventDefault();
        const target = event.target.closest('.stock-gallery-item');
        if (!target || !draggedImage || target === draggedImage) return;
        const rect = target.getBoundingClientRect();
        gallery.insertBefore(draggedImage, (event.clientX - rect.left) > rect.width / 2 ? target.nextSibling : target);
    });
    gallery.addEventListener('dragend', () => {
        draggedImage = null;
        refreshGallery();
    });

    function renderOptions(select, items, key, placeholder, selected, fallback) {
        select.replaceChildren();
        if (!select.multiple) select.add(new Option(placeholder, ''));
        const ids = (Array.isArray(selected) ? selected : [selected]).map(String);
        const extra = (fallback || []).filter(item => item && !items.some(existing => existing.id === item.id));
        for (const item of [...items, ...extra]) {
            select.add(new Option(item[key], item.id, false, ids.includes(String(item.id))));
        }
        if (select.multiple) $(select).trigger('change');
    }

    async function loadOptions(game, account = null) {
        optionsRequest?.abort();
        const controller = new AbortController();
        optionsRequest = controller;
        const types = fields.kategori_akun_id;
        const servers = fields.server_id;
        const render = (data = {}) => {
            renderOptions(types, data.types ?? [], 'nama_tipe', game ? 'Pilih jenis akun' : 'Pilih game dahulu', account?.kategori_akun_id, [account?.type]);
            renderOptions(servers, data.servers ?? [], 'name', game ? 'Pilih server' : 'Pilih game dahulu', account?.server_id, [account?.server]);
            renderOptions(characterSelect, data.characters ?? [], 'name', '', account?.characters.map(item => item.id) ?? [], account?.characters);
        };
        render();
        const shouldLoad = Boolean(game && !fields.game_id.selectedOptions[0]?.disabled);
        loadingOptions = shouldLoad;
        optionsFailed = false;
        [types, servers, characterSelect].forEach(select => { select.disabled = shouldLoad; });
        buttons();
        if (!shouldLoad) return;

        try {
            const data = await request(endpoint('options', game), 'GET', undefined, controller.signal);
            if (!controller.signal.aborted) render(data);
        } catch (error) {
            if (!controller.signal.aborted) {
                optionsFailed = true;
                announce(formFeedback, 'Opsi game gagal dimuat. Pilih game lagi atau buka kembali form.');
            }
        } finally {
            if (!controller.signal.aborted) {
                loadingOptions = false;
                [types, servers, characterSelect].forEach(select => { select.disabled = false; });
                buttons();
            }
        }
    }

    function profit() {
        const output = document.querySelector('#stock-profit');
        const whole = /^\d+$/;
        const buy = fields.harga_beli.value;
        const sell = fields.harga_jual.value;
        output.classList.remove('text-danger', 'text-success');
        if (!whole.test(buy) || !whole.test(sell) || BigInt(sell) === 0n) {
            output.textContent = 'Isi harga untuk menghitung laba dan margin.';
            return;
        }
        const sale = BigInt(sell);
        const amount = sale - BigInt(buy);
        const magnitude = (amount < 0n ? -amount : amount) * 1000n;
        const tenths = (magnitude * 2n + sale) / (sale * 2n);
        const margin = (amount < 0n && tenths > 0n ? '−' : '') + formatter.format(tenths / 10n) + ',' + tenths % 10n;
        output.classList.add(amount < 0n ? 'text-danger' : 'text-success');
        output.textContent = (amount < 0n ? 'Rugi ' : 'Laba ') + 'Rp ' + formatter.format(amount < 0n ? -amount : amount) + ' · Margin ' + margin + '%';
    }

    function openForm(account = null, game = '', message = '', show = true) {
        form.reset();
        editing = account?.id ?? null;
        addAnother.hidden = Boolean(editing);
        document.querySelector('#stock-modal-title').textContent = account
            ? 'Edit Akun · ' + (account.unique_code ?? '') : 'Tambah Akun';
        announce(formFeedback, message, 'success');
        for (const field of edits) fields[field].value = account?.[field] ?? (field === 'harga_beli' ? '0' : '');
        fields.game_id.value = String(account?.game_id ?? game);
        fields.game_id.required = !account;
        fields.judul.required = !account;
        fields.harga_beli.required = !account;
        fields.harga_jual.required = !account;
        fields.harga_beli.min = account ? Math.min(0, Number(account.harga_beli)) : 0;
        fields.harga_jual.min = account ? Math.min(1, Number(account.harga_jual)) : 1;
        fields.is_active.checked = Boolean(account?.is_active);
        lockedFields.forEach(field => { fields[field].disabled = Boolean(account?.values_locked); });
        renderGallery(account?.images ?? []);
        loginHint.textContent = account
            ? 'Email ' + (account.email_masked ?? 'belum tersimpan') +
                ' · Password akun ' + (account.has_password ? 'tersimpan' : 'belum tersimpan') +
                ' · Password email ' + (account.has_email_password ? 'tersimpan' : 'belum tersimpan') +
                (account.values_locked ? '. Kredensial dan harga dikunci selama akun dipesan, terjual, atau dikarantina.' : '. Biarkan kosong untuk mempertahankan nilai yang tersimpan.')
            : 'Data login tersimpan terenkripsi dan hanya terlihat saat dibuka oleh staf berizin.';
        profit();
        if (show) modal.show();
        const options = loadOptions(fields.game_id.value, account);
        original = Object.fromEntries(edits.map(field => [field, fields[field].value]));
        original.characters = selectedCharacters();

        return options;
    }

    async function openEdit(id, message = '') {
        editRequest?.abort();
        const controller = new AbortController();
        editRequest = controller;
        try {
            const account = await request(endpoint('edit', id), 'GET', undefined, controller.signal);
            if (!controller.signal.aborted) await openForm(account, '', message);
        } catch (error) {
            if (!controller.signal.aborted) announce(feedback, error.message);
        }
    }

    document.querySelector('#stock-add')?.addEventListener('click', () => {
        editRequest?.abort();
        openForm();
    });
    fields.game_id.addEventListener('change', () => {
        announce(formFeedback, '');
        loadOptions(fields.game_id.value);
    });
    fields.harga_beli.addEventListener('input', profit);
    fields.harga_jual.addEventListener('input', profit);
    modalEl.addEventListener('hide.bs.modal', event => { if (saving) event.preventDefault(); });
    modalEl.addEventListener('hidden.bs.modal', () => {
        optionsRequest?.abort();
        form.reset();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || loadingOptions || optionsFailed) return;
        const payload = new FormData(form);
        const game = fields.game_id.value;
        payload.set('is_active', fields.is_active.checked ? '1' : '0');
        payload.set('add_another', event.submitter === addAnother ? '1' : '0');
        if (editing) {
            payload.set('_method', 'PATCH');
            for (const field of edits) {
                if (fields[field].value === original[field]) payload.delete(field);
            }
            const current = selectedCharacters();
            if (original.characters === current) payload.delete('character_ids[]');
            else if (current === '') payload.set('character_ids', '');
        }

        saving = true;
        buttons();
        try {
            const result = await request(editing ? endpoint('update', editing) : routes.store, 'POST', payload);
            table.ajax.reload(null, false);
            saving = false;
            if (result.add_another) {
                await openForm(null, game, result.message, false);
                fields.judul.focus();
            } else {
                modal.hide();
                announce(feedback, result.message, 'success');
            }
        } catch (error) {
            announce(formFeedback, error.message);
        } finally {
            saving = false;
            buttons();
        }
    });

    credentialsEl.addEventListener('hide.bs.modal', () => {
        credentialsRequest?.abort();
        credentialValues.hidden = true;
        secretFields.forEach(field => { field.textContent = ''; });
    });

    async function viewCredentials(id) {
        credentialsRequest?.abort();
        const controller = new AbortController();
        credentialsRequest = controller;
        credentialsState.textContent = 'Membuka kredensial…';
        credentialValues.hidden = true;
        credentialsModal.show();
        try {
            const result = await request(endpoint('credentials', id), 'POST', undefined, controller.signal);
            if (controller.signal.aborted) return;
            secretFields.forEach(field => { field.textContent = result[field.dataset.secret] || 'Belum diisi'; });
            credentialValues.hidden = false;
            credentialsState.textContent = 'Akses ini dicatat di Log Aktivitas.';
        } catch (error) {
            if (!controller.signal.aborted) credentialsState.textContent = error.message;
        }
    }

    document.querySelector('#akun-game-table').addEventListener('click', async event => {
        const button = event.target.closest('[data-stock-action]');
        if (!button) return;
        const {stockAction: action, id} = button.dataset;
        if (action === 'edit') { await openEdit(id); return; }
        if (action === 'credentials') { await viewCredentials(id); return; }
        if (action === 'delete' && !window.confirm('Arsipkan akun ini dari stok?')) return;

        button.disabled = true;
        try {
            const result = await request(endpoint(action, id), action === 'delete' ? 'DELETE' : 'POST');
            announce(feedback, result.message, 'success');
            table.ajax.reload(null, false);
            if (action === 'duplicate') await openEdit(result.id, result.message);
        } catch (error) {
            announce(feedback, error.message);
        } finally {
            button.disabled = false;
        }
    });

    const initialEdit = new URLSearchParams(location.search).get('id');
    if (/^\d+$/.test(initialEdit ?? '')) openEdit(initialEdit);
})();
</script>
