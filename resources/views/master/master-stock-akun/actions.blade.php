<div class="d-flex flex-wrap gap-1">
    @can('update jual/my-account')
        <button type="button" class="btn btn-sm btn-light-primary px-3" data-stock-action="edit" data-id="{{ $akun->id }}">Edit</button>
        @can('create jual/my-account')
            <button type="button" class="btn btn-sm btn-light px-3" data-stock-action="duplicate" data-id="{{ $akun->id }}">Duplikat</button>
        @endcan
        <button type="button" class="btn btn-sm btn-light px-3" data-stock-action="credentials" data-id="{{ $akun->id }}">Lihat kredensial</button>
    @endcan
    @can('delete jual/my-account')
        @unless($akun->stockValuesLocked())
            <button type="button" class="btn btn-sm btn-light-danger px-3" data-stock-action="delete" data-id="{{ $akun->id }}">Hapus</button>
        @endunless
    @endcan
</div>
