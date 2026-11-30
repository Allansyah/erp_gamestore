<li data-menu-node="{{ $menu->id }}" class="mb-3">
    <div class="rounded border p-3">
        <div class="d-flex flex-wrap align-items-center gap-3">
            @if ($canReorder)
                <span draggable="true" data-menu-handle class="text-muted px-1" style="cursor:grab" title="Seret {{ $menu->name }}">
                    <i class="fas fa-grip-vertical" aria-hidden="true"></i>
                </span>
            @endif
            <i class="{{ $menu->icon }} text-primary" aria-hidden="true"></i>
            <div class="flex-grow-1">
                <span class="fw-semibold">{{ $menu->name }}</span>
                <span class="badge {{ $menu->is_hidden ? 'badge-light-secondary' : 'badge-light-success' }}">{{ $menu->is_hidden ? 'Disembunyikan' : 'Tampil' }}</span>
                <small class="d-block text-muted text-break">{{ $menu->url }}</small>
                @if (! isset($catalog[trim($menu->url, '/')]) && ($menu->getRelations()['subMenu'] ?? collect())->isEmpty())
                    <small class="text-warning d-block"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i> URL ini belum terpetakan di katalog izin.</small>
                @endif
            </div>
            @if ($canReorder)
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-icon btn-light" data-menu-move="-1" aria-label="Naikkan {{ $menu->name }}"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-sm btn-icon btn-light" data-menu-move="1" aria-label="Turunkan {{ $menu->name }}"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>
                </div>
            @endif
        </div>
        @if ($canReorder || \Illuminate\Support\Facades\Gate::allows('delete konfigurasi/menu'))
            <details class="border-top mt-3 pt-2">
                <summary class="text-primary fw-semibold">Kelola {{ $menu->name }}</summary>
                <div class="pt-4">
                    @if ($canReorder)
                        @include('konfigurasi.partials.menu-fields', ['entry' => $menu])
                    @endif
                    @can('delete konfigurasi/menu')
                        <form method="POST" action="{{ route('menu.destroy', $menu) }}" class="mt-3"
                            data-access-confirm="Hapus {{ $menu->name }} dari sidebar?" data-confirm-label="Hapus menu">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-light-danger">Hapus menu</button>
                        </form>
                    @endcan
                </div>
            </details>
        @endif
    </div>
    <ul class="list-unstyled ms-3 ms-md-6 border-start ps-3 mt-2 mb-0" data-menu-list data-parent="{{ $menu->id }}" @if ($menu->main_menu) hidden @endif>
        @if ($canReorder)
            <li class="rounded small text-primary p-2 mb-2" data-menu-drop>Letakkan sebagai submenu {{ $menu->name }}</li>
        @endif
        @foreach ($menu->getRelations()['subMenu'] ?? [] as $child)
            @include('konfigurasi.partials.menu-node', ['menu' => $child])
        @endforeach
    </ul>
</li>
