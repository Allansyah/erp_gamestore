@extends('layouts.main')

@section('content')
    <div class="container-fluid px-0">
        <div class="card border-0 shadow-lg rounded-4">
            <div class="card-header bg-gradient-primary text-white">
                <h5 class="mb-0"><i class="fas fa-gamepad me-2"></i>{{ $game->title }}</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr><th width="150">Game Code</th><td>: {{ $game->game_code }}</td></tr>
                            <tr><th>Title</th><td>: {{ $game->title }}</td></tr>
                            <tr><th>Jumlah Produk</th><td>: {{ $game->product_amount }}</td></tr>
                            <tr><th>Status</th><td>: {!! $game->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>' !!}</td></tr>
                            <tr><th>User Info Fields</th><td>:
                                @if($game->user_information && isset($game->user_information['forms']))
                                    @foreach($game->user_information['forms'] as $form)
                                        <span class="badge bg-info">{{ $form['name'] }} ({{ $form['type'] }})</span>
                                    @endforeach
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td></tr>
                        </table>
                    </div>
                </div>
                <hr>
                <h6 class="fw-bold mb-3">Produk dari Game Ini</h6>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Product Code</th>
                            <th>Nama</th>
                            <th>Harga</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($game->products as $product)
                        <tr>
                            <td>{{ $product->product_code }}</td>
                            <td>{{ $product->name }}</td>
                            <td>Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                            <td>{!! $product->status === 'available' ? '<span class="badge bg-success">Available</span>' : '<span class="badge bg-warning">Out of Stock</span>' !!}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada produk</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <a href="{{ route('admin.ditusi.games.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
            </div>
        </div>
    </div>
@endsection
