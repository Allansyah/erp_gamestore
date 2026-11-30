@extends('layouts.main')

@section('content')
    @php
        $tabs = [
            'contact' => 'Toko & Kontak',
            'rules' => 'Aturan',
            'orders' => 'Pemesanan & Banner',
            'payments' => 'Pembayaran',
            'maintenance' => 'Perawatan',
        ];
        $fields = [
            'contact' => [
                'contact.whatsapp' => ['WhatsApp', 'Nomor layanan pelanggan, 10–15 digit. Gunakan kode negara tanpa tanda +.'],
                'contact.email' => ['Email kontak', 'Alamat email yang tampil di halaman Bantuan. Boleh dikosongkan.'],
                'contact.chat_hours' => ['Jam layanan chat', 'Jam aktif admin yang ditampilkan ke pelanggan.'],
            ],
            'rules' => [
                'rules.account_complaint_days' => ['Batas komplain akun (hari)', 'Dihitung sejak pembayaran diterima.'],
                'rules.joki_refund_started_percent' => ['Refund joki setelah pengerjaan dimulai (%)', 'Persentase dari nominal yang dibayar. Kesalahan toko tetap direfund penuh.'],
                'rules.refund_review_hours' => ['Batas tinjau refund (jam)', 'Dihitung sejak pembeli mengajukan permintaan refund.'],
                'rules.refund_transfer_hours' => ['Batas transfer refund (jam)', 'Dihitung sejak pengajuan disetujui dan data rekening lengkap.'],
                'rules.joki_auto_complete_days' => ['Pesanan joki selesai otomatis (hari)', 'Dihitung sejak bukti selesai dikirim. Batas ini juga berlaku pada pesanan yang sedang menunggu konfirmasi.'],
            ],
            'orders' => [
                'orders.akun_paused' => ['Jeda pesanan akun baru', 'Tagihan yang sudah terbit tetap bisa dibayar.'],
                'orders.joki_paused' => ['Jeda pesanan joki baru', 'Penjoki dan pembeli tetap bisa memproses pesanan yang sedang berjalan.'],
                'banner.enabled' => ['Tampilkan banner', 'Tampilkan pengumuman di atas konten toko saat teks terisi.'],
                'banner.text' => ['Teks banner', 'Tulis pengumuman untuk pelanggan, maksimal 200 karakter.'],
            ],
        ];
        $groups = ['qris' => 'QRIS', 'va' => 'Virtual Account', 'ewallet' => 'E-wallet', 'other' => 'Lainnya'];
        $channels = collect(config('xendit.channels', []))->groupBy(fn ($channel) => $channel['group'] ?? 'other', preserveKeys: true);
        $selectedChannels = old('payments_present') ? old('payments.enabled_channels', []) : $settings['payments.enabled_channels'];
        $activeTab = old('_tab', request('tab', 'contact'));
        $activeTab = is_string($activeTab) && isset($tabs[$activeTab]) ? $activeTab : 'contact';
        $until = $settings['maintenance.until'] ? \Illuminate\Support\Carbon::parse($settings['maintenance.until']) : null;
        $maintenanceActive = $until?->isFuture() ?? false;
    @endphp

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @unless ($passwordConfirmed)
        <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-3">
            <span>Konfirmasikan kata sandi untuk menyimpan perubahan pengaturan toko.</span>
            <a class="btn btn-sm btn-light-primary" href="{{ route('settings.edit', ['konfirmasi' => 1]) }}">Konfirmasi kata sandi</a>
        </div>
    @endunless

    <div class="card">
        <div class="card-header">
            <h1 class="card-title fs-2">Pengaturan Toko</h1>
        </div>
        <div class="card-body">
            <ul class="nav nav-tabs mb-6 flex-wrap" role="tablist" aria-label="Bagian pengaturan toko">
                @foreach ($tabs as $tab => $label)
                    <li class="nav-item" role="presentation">
                        <button @class(['nav-link', 'active' => $activeTab === $tab]) id="tab-{{ $tab }}"
                            type="button" role="tab" data-bs-toggle="tab" data-bs-target="#panel-{{ $tab }}"
                            aria-controls="panel-{{ $tab }}" aria-selected="{{ $activeTab === $tab ? 'true' : 'false' }}">
                            {{ $label }}
                        </button>
                    </li>
                @endforeach
            </ul>

            <div class="tab-content">
                @foreach ($fields as $tab => $tabFields)
                    <section @class(['tab-pane', 'fade', 'show active' => $activeTab === $tab]) id="panel-{{ $tab }}"
                        role="tabpanel" aria-labelledby="tab-{{ $tab }}">
                        @if ($tab === 'contact')
                            <p class="mb-5">Nama toko <strong>{{ config('store.name') }}</strong></p>
                        @elseif ($tab === 'rules')
                            <p class="alert alert-warning">Perubahan aturan hanya berlaku untuk pesanan baru. Pesanan tanpa snapshot memakai aturan terkini.</p>
                        @endif
                        <form method="POST" action="{{ route('settings.update') }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_tab" value="{{ $tab }}">
                            <div class="row g-5">
                                @foreach ($tabFields as $key => [$label, $description])
                                    @php
                                        [$section, $field] = explode('.', $key);
                                        $definition = $definitions[$key];
                                        $value = old($key, $settings[$key]);
                                        $value = is_scalar($value) ? $value : '';
                                        $default = $definition['default'];
                                        $default = is_bool($default) ? ($default ? 'Aktif' : 'Nonaktif') : ((filled($default) ? $default : 'Kosong'));
                                    @endphp
                                    <div class="col-md-6">
                                        @if ($definition['type'] === 'bool')
                                            <input type="hidden" name="{{ $section }}[{{ $field }}]" value="0">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="{{ $section }}[{{ $field }}]"
                                                    id="{{ $field }}" aria-describedby="{{ $field }}-help" value="1" @checked($value)>
                                                <label class="form-check-label fw-semibold" for="{{ $field }}">{{ $label }}</label>
                                            </div>
                                        @else
                                            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                            <input class="form-control" name="{{ $section }}[{{ $field }}]" id="{{ $field }}"
                                                aria-describedby="{{ $field }}-help" value="{{ $value }}"
                                                @if ($definition['type'] === 'int')
                                                    type="number" min="{{ $definition['min'] }}" max="{{ $definition['max'] }}" step="1" required
                                                @elseif ($field === 'email')
                                                    type="email" maxlength="255"
                                                @elseif ($field === 'whatsapp')
                                                    type="tel" inputmode="numeric" pattern="[0-9]{10,15}" maxlength="15" required
                                                @elseif ($field === 'chat_hours')
                                                    type="text" maxlength="40" required
                                                @else
                                                    type="text" maxlength="200"
                                                @endif>
                                        @endif
                                        <div class="form-text" id="{{ $field }}-help">{{ $description }} Bawaan <strong>{{ $default }}</strong>.</div>
                                    </div>
                                @endforeach
                            </div>
                            <button class="btn btn-primary mt-6" @disabled(!$passwordConfirmed)>Simpan perubahan</button>
                        </form>
                    </section>
                @endforeach

                <section @class(['tab-pane', 'fade', 'show active' => $activeTab === 'payments']) id="panel-payments"
                    role="tabpanel" aria-labelledby="tab-payments">
                    <p>Pilih kanal yang aktif untuk tagihan baru. Pertahankan minimal satu kanal. Bawaan semua kanal aktif.</p>
                    <form method="POST" action="{{ route('settings.update') }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_tab" value="payments">
                        <input type="hidden" name="payments_present" value="1">
                        <div class="row g-5">
                            @foreach ($groups as $group => $label)
                                @if ($channels->has($group))
                                    <fieldset class="col-md-6">
                                        <legend class="fs-5 fw-semibold">{{ $label }}</legend>
                                        @foreach ($channels[$group] as $code => $channel)
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" name="payments[enabled_channels][]"
                                                    value="{{ $code }}" id="channel-{{ $code }}"
                                                    @checked(in_array($code, (array) $selectedChannels, true))>
                                                <label class="form-check-label" for="channel-{{ $code }}">
                                                    {{ $channel['label'] }} <span class="text-muted">(min. Rp{{ number_format($channel['min'], 0, ',', '.') }})</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </fieldset>
                                @endif
                            @endforeach
                        </div>
                        <button class="btn btn-primary mt-6" @disabled(!$passwordConfirmed)>Simpan kanal pembayaran</button>
                    </form>
                </section>

                <section @class(['tab-pane', 'fade', 'show active' => $activeTab === 'maintenance']) id="panel-maintenance"
                    role="tabpanel" aria-labelledby="tab-maintenance">
                    <p>Pengunjung akan melihat halaman perawatan sampai durasi berakhir. Staf tetap dapat membuka toko dan webhook pembayaran tetap diproses.</p>
                    <p>
                        @if ($maintenanceActive)
                            <span class="badge badge-light-warning">Aktif</span>
                            hingga {{ $until->timezone(config('app.timezone'))->format('d M Y H:i T') }}
                        @else
                            <span class="badge badge-light-success">Nonaktif</span>
                        @endif
                    </p>
                    <form method="POST" action="{{ route('settings.update') }}"
                        onsubmit="return confirm('Aktifkan mode perawatan untuk durasi yang dipilih?')">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_tab" value="maintenance">
                        <label for="maintenance-duration" class="form-label">Durasi perawatan</label>
                        <select class="form-select w-auto" name="maintenance_duration" id="maintenance-duration" aria-describedby="maintenance-help">
                            @foreach ([15, 30, 60] as $minutes)
                                <option value="{{ $minutes }}" @selected(old('maintenance_duration') == $minutes)>{{ $minutes }} menit</option>
                            @endforeach
                        </select>
                        <div class="form-text" id="maintenance-help">Perawatan berakhir otomatis. Bawaan nonaktif.</div>
                        <button class="btn btn-warning mt-4" @disabled(!$passwordConfirmed)>Aktifkan perawatan</button>
                    </form>
                    @if ($maintenanceActive)
                        <form method="POST" action="{{ route('settings.update') }}" class="mt-3"
                            onsubmit="return confirm('Nonaktifkan mode perawatan sekarang?')">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_tab" value="maintenance">
                            <button class="btn btn-light" name="maintenance_duration" value="0" @disabled(!$passwordConfirmed)>Nonaktifkan perawatan</button>
                        </form>
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection
