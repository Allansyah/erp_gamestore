@push('js')
<script>
    (() => {
        const form = document.querySelector('#access-matrix');
        const groups = [...form.querySelectorAll('[data-access-group]')];
        const search = document.querySelector('#module-search');
        const notice = document.querySelector('#access-notice');
        const permissionBoxes = (element) => [...element.querySelectorAll('[data-action]:not(:disabled)')];
        const visibleRows = (group) => [...group.querySelectorAll('[data-module]:not([hidden])')];
        const markToggle = (toggle, boxes) => {
            if (!toggle) return;
            const count = boxes.filter((box) => box.checked).length;
            toggle.disabled = !boxes.length;
            toggle.checked = boxes.length > 0 && count === boxes.length;
            toggle.indeterminate = count > 0 && count < boxes.length;
        };
        const refreshToggles = () => {
            for (const group of groups) {
                const rows = visibleRows(group);
                markToggle(group.querySelector('[data-toggle-group]'), rows.flatMap(permissionBoxes));
                for (const row of rows) markToggle(row.querySelector('[data-toggle-row]'), permissionBoxes(row));
            }
        };
        const showNotice = (message) => {
            notice.textContent = message;
            notice.hidden = !message;
        };

        search.addEventListener('input', () => {
            const query = search.value.trim().toLowerCase();
            for (const group of groups) {
                for (const row of group.querySelectorAll('[data-module]')) {
                    row.hidden = !row.dataset.module.toLowerCase().includes(query);
                }
                group.hidden = !visibleRows(group).length;
            }
            document.querySelector('#access-no-results').hidden = groups.some((group) => !group.hidden);
            refreshToggles();
        });

        form.addEventListener('change', (event) => {
            const box = event.target;
            if (box.matches('[data-toggle-group]')) {
                visibleRows(box.closest('[data-access-group]')).flatMap(permissionBoxes)
                    .forEach((permission) => permission.checked = box.checked);
            } else if (box.matches('[data-toggle-row]')) {
                permissionBoxes(box.closest('[data-module]')).forEach((permission) => permission.checked = box.checked);
            } else if (box.matches('[data-action]')) {
                const row = box.closest('[data-module]');
                const read = row.querySelector('[data-action="read"]');
                if (box === read && !box.checked) {
                    const other = permissionBoxes(row).filter((permission) => ['create', 'update', 'delete'].includes(permission.dataset.action) && permission.checked);
                    other.forEach((permission) => permission.checked = false);
                    if (other.length) showNotice('Tambah, Ubah, dan Hapus pada modul ini ikut dicabut karena Lihat dinonaktifkan.');
                } else if (read && box.checked && ['create', 'update', 'delete'].includes(box.dataset.action)) {
                    read.checked = true;
                }
            }
            refreshToggles();
        });
        refreshToggles();

        const summary = document.querySelector('#access-summary');
        const body = summary.querySelector('[data-preview-body]');
        const save = summary.querySelector('[data-save-access]');
        const submit = form.querySelector('button[type="submit"]');
        if (!submit) return;

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (submit.disabled) return;
            submit.disabled = true;
            const data = new FormData(form);
            try {
                const response = await fetch(form.dataset.preview, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': data.get('_token') },
                    body: JSON.stringify({ permissions: data.getAll('permissions[]') }),
                });
                const changes = await response.json();
                if (!response.ok) throw new Error(changes.message || 'Ringkasan belum tersedia.');

                body.replaceChildren();
                save.hidden = !changes.granted.length && !changes.revoked.length;
                if (save.hidden) body.textContent = 'Belum ada perubahan akses.';
                for (const [key, label] of [['granted', 'Diberikan'], ['revoked', 'Dicabut'], ['automatic', 'Dicabut otomatis karena Lihat tidak dipilih']]) {
                    if (!changes[key].length) continue;
                    const heading = document.createElement('h3');
                    heading.className = 'fs-5';
                    heading.textContent = label;
                    const list = document.createElement('ul');
                    const modules = new Map();
                    for (const change of changes[key]) {
                        if (!modules.has(change.module)) modules.set(change.module, []);
                        modules.get(change.module).push(change.action);
                    }
                    for (const [module, actions] of modules) {
                        const item = document.createElement('li');
                        item.textContent = module + ' · ' + actions.join(', ');
                        list.append(item);
                    }
                    body.append(heading, list);
                }
                form.elements.preview.value = changes.preview;
                bootstrap.Modal.getOrCreateInstance(summary).show();
            } catch (error) {
                showNotice(error.message || 'Ringkasan gagal dimuat. Coba lagi.');
            } finally {
                submit.disabled = false;
            }
        });

        save.addEventListener('click', () => {
            save.disabled = true;
            form.submit();
        });
    })();
</script>
@endpush
