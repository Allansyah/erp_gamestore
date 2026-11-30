@extends('layouts.main')

@section('btnTambah')
    <a href="{{ route('my-account.index') }}" class="btn btn-sm btn-light">Kembali ke stok</a>
@endsection

@section('content')
    @include('master.master-stock-akun.flash')
    <div class="row g-4 mb-5">
        <div class="col-lg-4">
            <section class="card h-100">
                <div class="card-body p-5">
                    <h2 class="fs-4">1. Unduh template</h2>
                    <p class="text-muted">Isi sheet Stok. Lihat pilihan game dan data lain di sheet Referensi. Hapus baris contoh sebelum mengunggah.</p>
                    <a href="{{ route('stock.import.template') }}" class="btn btn-light-primary btn-sm">Unduh Template Excel</a>
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="card h-100">
                <div class="card-body p-5">
                    <h2 class="fs-4">2. Unggah file</h2>
                    <p class="text-muted">Gunakan Excel (.xlsx) atau CSV UTF-8, maksimal 5 MB dan 1.000 baris.</p>
                    <form method="post" action="{{ route('stock.import.preview') }}" enctype="multipart/form-data">
                        @csrf
                        <label for="stock-import-file" class="visually-hidden">File stok</label>
                        <input id="stock-import-file" type="file" class="form-control form-control-sm mb-3" name="file" accept=".xlsx,.csv" required>
                        <button type="submit" class="btn btn-primary btn-sm">Buat Pratinjau</button>
                    </form>
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="card h-100">
                <div class="card-body p-5">
                    <h2 class="fs-4">3. Pratinjau &amp; simpan</h2>
                    <p class="text-muted mb-0">Periksa setiap baris dalam 30 menit. Baris valid bisa disimpan sebagai draf atau langsung ditampilkan di katalog.</p>
                </div>
            </section>
        </div>
    </div>

    @if ($token)
        <section class="card mb-5" aria-labelledby="stock-preview-title">
            <div class="card-body p-5">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
                    <div>
                        <h2 class="fs-4" id="stock-preview-title">Pratinjau stok</h2>
                        <span class="badge badge-light me-1">{{ count($rows) }} total</span>
                        <span class="badge badge-light-success me-1">{{ count($rows) - $failed }} valid</span>
                        <span class="badge badge-light-danger">{{ $failed }} galat</span>
                    </div>
                    @if ($saved === null && count($rows) > $failed)
                        <form method="post" action="{{ route('stock.import.store') }}" class="d-flex flex-wrap gap-3 align-items-center">
                            @csrf
                            <input type="hidden" name="preview" value="{{ $token }}">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1">
                                Langsung tampil di katalog
                            </label>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan {{ count($rows) - $failed }} Baris Valid</button>
                        </form>
                    @elseif ($saved !== null)
                        <span class="badge badge-light-success">{{ $saved }} akun tersimpan</span>
                    @endif
                </div>

                @if ($failed > 0)
                    @if (! $downloaded)
                        <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <span>CSV galat berisi email dan password asli. Unduhan hanya tersedia sekali. Simpan file di lokasi terbatas.</span>
                            <a href="{{ route('stock.import.failed', ['preview' => $token]) }}" class="btn btn-sm btn-light-warning"
                                onclick="const link = this; setTimeout(() => link.replaceWith(document.createTextNode('Unduhan CSV telah diminta.')), 150);">Unduh Baris Galat</a>
                        </div>
                    @else
                        <p class="text-muted">Unduhan CSV baris galat sudah digunakan.</p>
                    @endif
                @endif

                <div class="table-responsive" style="max-height: 65vh">
                    <table class="table table-row-dashed align-middle gy-3">
                        <thead class="text-muted"><tr>
                            <th>Baris</th><th>Judul</th><th>Game</th><th>Harga jual (Rp)</th>
                            <th>Email login</th><th>Password akun / email</th><th>Hasil pemeriksaan</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>{{ $row['number'] }}</td>
                                    <td class="text-break">{{ \Illuminate\Support\Str::limit($row['judul'] ?? '—', 100) }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($row['game'] ?? '—', 80) }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($row['harga_jual'] ?? '—', 30) }}</td>
                                    <td class="text-break">{{ $row['email_masked'] ?? '—' }}</td>
                                    <td>{{ $row['has_password'] ? '••••' : '—' }} / {{ $row['has_email_password'] ? '••••' : '—' }}</td>
                                    <td>
                                        @if ($row['errors'])
                                            <span class="badge badge-light-danger">✕ Galat</span>
                                            <ul class="mb-0 mt-1 ps-4 text-danger">
                                                @foreach ($row['errors'] as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="badge badge-light-success">✓ Valid</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
@endsection
