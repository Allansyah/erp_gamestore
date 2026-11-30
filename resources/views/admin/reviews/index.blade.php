@extends('layouts.main')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row g-5 mb-5">
        <div class="col-md-3">
            <div class="card card-body">
                <div class="fs-1 fw-bold">{{ $summary['average'] ? number_format($summary['average'], 1) . '★' : '-' }}</div>
                <div class="text-muted">Rata-rata ({{ $summary['count'] }} ulasan tampil)</div>
            </div>
        </div>
        <div class="col-md-9">
            <div class="card card-body d-flex flex-row flex-wrap gap-4 align-items-center">
                @foreach ($summary['distribution'] as $star => $total)
                    <a href="{{ route('admin.reviews.index', ['rating' => $star]) }}" class="text-gray-800"><strong>{{ $star }}★</strong> {{ $total }}</a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-3 mb-5">
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua status</option>
                        <option value="published" @selected(request('status') === 'published')>Tampil</option>
                        <option value="hidden" @selected(request('status') === 'hidden')>Disembunyikan</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="rating" class="form-select form-select-sm">
                        <option value="">Semua bintang</option>
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected((string) request('rating') === (string) $i)>{{ $i }}★</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="jenis" class="form-select form-select-sm">
                        <option value="">Semua jenis</option>
                        <option value="akun" @selected(request('jenis') === 'akun')>Pembelian Akun</option>
                        <option value="joki" @selected(request('jenis') === 'joki')>Jasa Joki</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Komentar, nama atau email">
                </div>
                <div class="col-md-1 d-flex align-items-center">
                    <div class="form-check">
                        <input type="checkbox" name="unreplied" value="1" id="unreplied" class="form-check-input" @checked(request()->boolean('unreplied'))>
                        <label for="unreplied" class="form-check-label small">Belum dibalas</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-sm btn-primary flex-grow-1">Filter</button>
                    <a href="{{ route('admin.reviews.index') }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>

            @forelse ($reviews as $review)
                <div class="border rounded p-4 mb-4 {{ $review->status === 'hidden' ? 'bg-light' : '' }}">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <strong class="text-warning fs-5">{{ str_repeat('★', $review->rating) }}</strong><span class="text-muted">{{ str_repeat('★', 5 - $review->rating) }}</span>
                            <span class="ms-2 fw-bold">{{ $review->user?->name }}</span> <small class="text-muted">{{ $review->user?->email }}</small>
                            @if ($review->status === 'hidden')
                                <span class="badge badge-light-danger ms-2">Disembunyikan</span>
                            @endif
                        </div>
                        <small class="text-muted">{{ $review->created_at->format('d M Y H:i') }} · {{ $review->kindLabel() }}: {{ $review->itemLabel() }}</small>
                    </div>
                    @if ($review->comment)
                        <p class="mt-2 mb-2">{{ $review->comment }}</p>
                    @endif
                    @if ($review->moderation_reason)
                        <p class="small text-muted mb-2">Moderasi terakhir: {{ $review->moderation_reason }} ({{ $review->moderated_at?->format('d M Y H:i') }})</p>
                    @endif
                    @if ($review->reply)
                        <p class="small mb-2 ps-3 border-start border-3 border-primary"><strong>Balasan ({{ $review->replier?->name }}):</strong> {{ $review->reply }}</p>
                    @endif

                    @can('update cx/reviews')
                        <div class="row g-3 mt-1">
                            <form method="POST" action="{{ route('admin.reviews.reply', $review) }}" class="col-md-7 d-flex gap-2">
                                @csrf
                                <input name="reply" class="form-control form-control-sm" required maxlength="1000" value="{{ $review->reply }}" placeholder="Balas ulasan (tampil publik)">
                                <button class="btn btn-sm btn-light-primary text-nowrap">{{ $review->reply ? 'Ubah balasan' : 'Balas' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.reviews.moderate', $review) }}" class="col-md-5 d-flex gap-2">
                                @csrf
                                <input type="hidden" name="status" value="{{ $review->status === 'hidden' ? 'published' : 'hidden' }}">
                                <input name="reason" class="form-control form-control-sm" required minlength="5" maxlength="500" placeholder="Alasan (wajib, tercatat)">
                                <button class="btn btn-sm {{ $review->status === 'hidden' ? 'btn-light-success' : 'btn-light-danger' }} text-nowrap">{{ $review->status === 'hidden' ? 'Tampilkan' : 'Sembunyikan' }}</button>
                            </form>
                        </div>
                    @endcan
                </div>
            @empty
                <div class="text-center text-muted py-10">Belum ada ulasan.</div>
            @endforelse

            {{ $reviews->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
