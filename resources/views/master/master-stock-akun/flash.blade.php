@foreach (['success' => 'success', 'error' => 'danger'] as $key => $color)
    @if (session($key))
        <div class="alert alert-{{ $color }}" role="status">{{ session($key) }}</div>
    @endif
@endforeach
