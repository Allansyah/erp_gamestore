{{-- resources/views/components/account-list.blade.php --}}
@if ($accounts->count() > 0)
    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6" id="accountGrid">
        @foreach ($accounts as $account)
            <div class="account-item">
                <x-frontaccount-card :account="$account" />
            </div>
        @endforeach
    </div>

    <div class="mt-12">
        {{ $accounts->links() }}
    </div>
@else
    <div class="text-center py-12">
        <div class="text-6xl mb-4">🔍</div>
        <h3 class="text-xl font-bold text-white mb-2">Tidak Ada Akun</h3>
        <p class="text-slate-400">Tidak ada akun yang sesuai dengan filter yang dipilih.</p>
    </div>
@endif
