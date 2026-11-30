<datalist id="menu-icon-options">
    @foreach ($icons as $icon)<option value="{{ $icon }}"></option>@endforeach
</datalist>
@push('js')
<script>
    (() => {
        document.querySelectorAll('[data-icon-input]').forEach((input) => {
            input.addEventListener('input', () => {
                input.closest('[data-menu-form]').querySelector('[data-icon-preview]').className =
                    /^[a-zA-Z0-9 -]+$/.test(input.value) ? input.value : 'fas fa-folder';
            });
        });

        const tree = document.querySelector('#menu-tree');
        const save = document.querySelector('#menu-save-order');
        if (!tree || !save) return;
        const status = document.querySelector('#menu-order-status');
        let dragged = null;
        let dirty = false;
        let saving = false;

        const nodes = (list) => [...list.children].filter((child) => child.matches('[data-menu-node]'));
        const childrenOf = (node) => node.querySelector(':scope > [data-menu-list]');
        const showStatus = (text, error = false) => {
            status.textContent = text;
            status.hidden = !text;
            status.classList.toggle('text-danger', error);
        };
        const refresh = () => {
            for (const node of tree.querySelectorAll('[data-menu-node]')) {
                childrenOf(node).hidden = node.parentElement !== tree;
                const siblings = nodes(node.parentElement);
                const index = siblings.indexOf(node);
                node.querySelector('[data-menu-move="-1"]').disabled = saving || index === 0;
                node.querySelector('[data-menu-move="1"]').disabled = saving || index === siblings.length - 1;
            }
            save.disabled = saving || !dirty;
        };
        const move = (node, list, before = null) => {
            if (saving || (list !== tree && (node.contains(list) || nodes(childrenOf(node)).length))) {
                showStatus('Menu yang punya submenu harus tetap di tingkat atas.', true);
                return;
            }
            list.insertBefore(node, before);
            dirty = true;
            showStatus('Urutan berubah. Pilih Simpan urutan untuk menerapkan perubahan.');
            refresh();
        };

        tree.addEventListener('click', (event) => {
            const button = event.target.closest('[data-menu-move]');
            if (!button) return;
            const node = button.closest('[data-menu-node]');
            const list = node.parentElement;
            const siblings = nodes(list);
            const index = siblings.indexOf(node);
            const up = button.dataset.menuMove === '-1';
            move(node, list, siblings[index + (up ? -1 : 2)] ?? null);
            const focus = button.disabled ? node.querySelector('button[data-menu-move]:not(:disabled)') : button;
            focus?.focus();
        });

        tree.addEventListener('dragstart', (event) => {
            const handle = event.target.closest('[data-menu-handle]');
            if (!handle || saving) return;
            dragged = handle.closest('[data-menu-node]');
            event.dataTransfer.setData('text/plain', dragged.dataset.menuNode);
            event.dataTransfer.effectAllowed = 'move';
            dragged.classList.add('opacity-50');
            tree.classList.add('is-dragging');
        });
        tree.addEventListener('dragover', (event) => {
            if (dragged) event.preventDefault();
        });
        tree.addEventListener('drop', (event) => {
            if (!dragged) return;
            event.preventDefault();

            const zone = event.target.closest('[data-menu-drop]');
            const target = event.target.closest('[data-menu-node]');
            if (zone) {
                move(dragged, zone.parentElement);
            } else if (target && target !== dragged) {
                const list = target.parentElement;
                const bounds = target.firstElementChild.getBoundingClientRect();
                const before = event.clientY < bounds.top + bounds.height / 2 ? target : target.nextElementSibling;
                move(dragged, list, before);
            } else if (!target) {
                move(dragged, tree);
            }
            dragged.classList.remove('opacity-50');
            dragged = null;
            tree.classList.remove('is-dragging');
        });
        tree.addEventListener('dragend', () => {
            dragged?.classList.remove('opacity-50');
            dragged = null;
            tree.classList.remove('is-dragging');
        });
        refresh();

        save.addEventListener('click', async () => {
            saving = true;
            refresh();
            const items = [...tree.querySelectorAll('[data-menu-list]'), tree].flatMap((list) =>
                nodes(list).map((node, sort) => ({
                    id: Number(node.dataset.menuNode),
                    main_menu: list.dataset.parent ? Number(list.dataset.parent) : null,
                    sort: sort + 1,
                }))
            );

            try {
                const response = await fetch(@js(route('menu.reorder')), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': @js(csrf_token()), 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ items }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Urutan belum tersimpan.');
                location.reload();
            } catch (error) {
                saving = false;
                showStatus(error.message || 'Urutan gagal disimpan. Coba lagi.', true);
                refresh();
            }
        });
    })();
</script>
@endpush
