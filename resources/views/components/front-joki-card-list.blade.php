@if ($services->count() > 0)
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @foreach ($services as $service)
            <x-front-joki-card :service="$service" />
        @endforeach
    </div>

    <div class="mt-8">
        {{ $services->links() }}
    </div>
@else
    <div class="text-center py-12">
        <div class="text-6xl mb-4">🎮</div>
        <h3 class="text-xl font-bold text-white mb-2">Tidak Ada Layanan</h3>
        <p class="text-slate-400">Tidak ada layanan yang sesuai dengan filter.</p>
    </div>
@endif
