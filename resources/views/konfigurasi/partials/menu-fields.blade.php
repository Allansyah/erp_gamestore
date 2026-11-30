@php($field = 'menu-'.($entry?->id ?? 'baru'))
<form method="POST" action="{{ $entry ? route('menu.update', $entry) : route('menu.store') }}" class="row g-3" data-menu-form>
    @csrf
    @if ($entry) @method('PATCH') @endif
    <div class="col-md-6">
        <label class="form-label" for="{{ $field }}-name">Nama menu</label>
        <input class="form-control" id="{{ $field }}-name" name="name" value="{{ $entry?->name }}" maxlength="255" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $field }}-url">URL internal</label>
        <input class="form-control" id="{{ $field }}-url" name="url" value="{{ $entry?->url }}" placeholder="/game/kategori-game" maxlength="255">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $field }}-route">Nama rute <span class="text-muted fw-normal">(opsional)</span></label>
        <input class="form-control" id="{{ $field }}-route" name="route_name" placeholder="settings.edit" maxlength="255">
        <div class="form-text">Jika diisi, tautan mengikuti rute ini.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $field }}-icon">Ikon</label>
        <div class="input-group">
            <span class="input-group-text"><i class="{{ $entry?->icon ?? 'fas fa-folder' }}" data-icon-preview aria-hidden="true"></i></span>
            <input id="{{ $field }}-icon" name="icon" class="form-control" list="menu-icon-options" value="{{ $entry?->icon }}" maxlength="255" data-icon-input placeholder="fas fa-folder">
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <label class="form-label" for="{{ $field }}-parent">Induk</label>
        <select class="form-select" id="{{ $field }}-parent" name="main_menu">
            <option value="">Menu tingkat atas</option>
            @foreach ($roots as $root)
                @continue($root->is($entry))
                <option value="{{ $root->id }}" @selected($entry?->main_menu == $root->id)>{{ $root->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-6 col-lg-4">
        <label class="form-label" for="{{ $field }}-sort">Urutan</label>
        <input type="number" min="0" max="9999" class="form-control" id="{{ $field }}-sort" name="sort" value="{{ $entry?->sort ?? 0 }}" required>
    </div>
    <div class="col-sm-6 col-lg-4">
        <label class="form-label" for="{{ $field }}-hidden">Tampilan</label>
        <select class="form-select" id="{{ $field }}-hidden" name="is_hidden">
            <option value="0">Tampil</option>
            <option value="1" @selected($entry?->is_hidden)>Sembunyikan</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $field }}-permission">Izin yang dibutuhkan</label>
        <select class="form-select" id="{{ $field }}-permission" name="required_permission">
            <option value="">Ikuti izin Lihat pada URL</option>
            @foreach ($permissions as $permission)
                @php($details = \App\Support\AccessCatalog::describe($permission))
                <option value="{{ $permission }}" @selected($entry?->required_permission === $permission)>{{ $details['module'] }} · {{ $details['action'] }}</option>
            @endforeach
        </select>
        <div class="form-text">Syarat tambahan agar tautan tampil di sidebar.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $field }}-heading">Judul kelompok <span class="text-muted fw-normal">(opsional)</span></label>
        <input class="form-control" id="{{ $field }}-heading" name="menu_heading" value="{{ $entry?->menu_heading }}" maxlength="255">
    </div>
    <div class="col-12"><button class="btn btn-sm btn-primary">{{ $entry ? 'Simpan menu' : 'Tambah menu' }}</button></div>
</form>
