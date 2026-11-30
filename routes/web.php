<?php

use App\Http\Controllers\AccountDetailController;
use App\Http\Controllers\AksesRoleController;
use App\Http\Controllers\AkunGameController;
use App\Http\Controllers\StockImportController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomersController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\FrontAccountController;
use App\Http\Controllers\FrontBerandaController;
use App\Http\Controllers\JokiController;
use App\Http\Controllers\JokiOrderController;
use App\Http\Controllers\Admin\JokiOrderAdminController;
use App\Http\Controllers\Admin\JokiViolationController;
use App\Http\Controllers\Admin\RefundAdminController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Admin\ReviewAdminController;
use App\Http\Controllers\Admin\SystemStatusController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\KategoriAkunController;
use App\Http\Controllers\KategoriGameController;
use App\Http\Controllers\ListJokiController;
use App\Http\Controllers\MasterCharacterController;
use App\Http\Controllers\MasterSimpanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PerusahaanController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentPageController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\TopUpController;
use App\Http\Controllers\Admin\DitusiGameController;
use App\Http\Controllers\Admin\DitusiProductController;
use App\Http\Controllers\Admin\DitusiTransactionController;
use App\Http\Controllers\Admin\StoreSettingsController;
use App\Http\Middleware\EnsureDeveloperTools;
use App\Http\Middleware\EnsureStaffOwner;
use App\Http\Middleware\EnsureStoreSettingsOwner;
use App\Http\Middleware\StoreMaintenance;
use App\Services\DitusiService;
use Illuminate\Support\Facades\Route;




Route::middleware(StoreMaintenance::class)->group(function () {
    // frontend baru
    // beranda
    Route::get('/', [FrontBerandaController::class, 'index'])->name('beranda');
    // pencarian toko (game, akun tersedia, layanan joki)
    Route::get('/cari', [\App\Http\Controllers\SearchController::class, 'index'])->middleware('throttle:60,1')->name('search');
    // halaman akun/accounts
    // HANYA SATU route untuk halaman daftar akun
    Route::get('/accounts', [FrontAccountController::class, 'index'])->name('accounts.index');
    // Route untuk game detail
    Route::get('/games/{code}', [FrontAccountController::class, 'gameDetail'])->name('game.detail');
    Route::get('/games/{code}/filter', [FrontAccountController::class, 'filterGame'])->name('game.detail.filter');
    // Route untuk detail akun
    Route::get('/account/{id}', [FrontAccountController::class, 'accountDetail'])->name('account.detail');
    // Halaman kebijakan & bantuan (Phase 5, PRD §11 Trust dan kebijakan)
    Route::view('/bantuan', 'pages.policy.help')->name('policy.help');
    Route::view('/syarat-ketentuan', 'pages.policy.terms')->name('policy.terms');
    Route::view('/kebijakan-privasi', 'pages.policy.privacy')->name('policy.privacy');
    Route::view('/kebijakan-refund', 'pages.policy.refund')->name('policy.refund');
    Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

    // Ulasan publik (hanya yang published)
    Route::get('/ulasan', [ReviewController::class, 'index'])->name('reviews.index');

    Route::prefix('joki')->name('joki.')->group(function () {
        Route::get('/', [JokiController::class, 'index'])->name('index');
        Route::get('/game/{code}', [JokiController::class, 'gameServices'])->name('game');
        Route::get('/service/{id}', [JokiController::class, 'serviceDetail'])->name('detail');
        Route::get('/filter', [JokiController::class, 'filterServices'])->name('filter');
    });

    Route::get('/topup', [TopUpController::class, 'games'])->name('topup');
    Route::get('/topup/game/{gameCode}', [TopUpController::class, 'products'])->name('topup.products');
    Route::get('/topup/checkout/{productCode}', [TopUpController::class, 'checkout'])->name('topup.checkout');
});


// halaman admin

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'staff'])
    ->name('dashboard');

Route::middleware(['auth', StoreMaintenance::class])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/buat-password', [ProfileController::class, 'createPassword'])
        ->middleware('throttle:3,10')->name('profile.create-password');
    Route::post('/profile/kirim-link-reset', [ProfileController::class, 'sendResetLink'])
        ->middleware('throttle:3,10')->name('profile.reset-link');
    Route::post('/profile/keluar-perangkat-lain', [ProfileController::class, 'logoutOtherDevices'])
        ->middleware('throttle:5,1')->name('profile.logout-others');
});
require __DIR__ . '/auth.php';

Route::middleware(['auth', EnsureDeveloperTools::class])->group(function () {
    Route::prefix('konfigurasi')->group(function () {
        Route::resource('role', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('permissions/sinkronkan', [PermissionController::class, 'sync'])->name('permissions.sync');
        Route::resource('permissions', PermissionController::class)->only(['index', 'store', 'destroy']);
        Route::post('menu/urutan', [MenuController::class, 'reorder'])->name('menu.reorder');
        Route::resource('menu', MenuController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('akses-role', [AksesRoleController::class, 'index'])->name('akses-role.index');
        Route::post('akses-role/{role}/pratinjau', [AksesRoleController::class, 'preview'])->name('akses-role.preview');
        Route::put('akses-role/{role}', [AksesRoleController::class, 'update'])->name('akses-role.update');
    });
    Route::post('role/store', [RoleController::class, 'store']);
});

// AREA ADMIN: hanya staf (role selain Customer). Hak per aksi dicek Gate di controller.
Route::middleware(['auth', 'staff'])->group(
    function () {
        Route::prefix('konfigurasi')->group(function () {
            Route::middleware(EnsureStoreSettingsOwner::class)->controller(StoreSettingsController::class)->group(function () {
                Route::get('/pengaturan-toko', 'edit')->name('settings.edit');
                Route::put('/pengaturan-toko', 'update')->middleware('password.confirm')->name('settings.update');
            });
            Route::get('/status-sistem', [SystemStatusController::class, 'index'])->name('system.status');
            Route::post('/status-sistem/backup', [SystemStatusController::class, 'backup'])
                ->middleware('throttle:3,10')->name('system.backup');
            Route::prefix('user')->name('user.')->controller(UserController::class)
                ->middleware(EnsureStaffOwner::class)->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::middleware('password.confirm')->group(function () {
                        Route::get('konfirmasi', 'confirm')->name('confirm');
                        Route::post('/', 'store')->name('store');
                        Route::post('{user}/reset-password', 'sendResetLink')->name('reset-password');
                        Route::patch('{user}/role', 'updateRole')->name('role');
                        Route::delete('{user}', 'destroy')->name('destroy');
                        Route::patch('{user}/status', 'updateStatus')->name('status');
                        Route::post('{user}/reset-2fa', 'resetTwoFactor')->name('reset-two-factor');
                    });
                });
        });
        //neww
        Route::resource('/game/kategori-game', KategoriGameController::class);
        Route::resource('/game/master-game-akun', KategoriAkunController::class);
        Route::resource('/game/master-server', ServerController::class);    
        Route::resource('/game/master-character', MasterCharacterController::class);
        Route::resource('/game/master-profile-chrome', MasterSimpanController::class);

        Route::resource('/jual/my-account', AkunGameController::class)
            ->only(['index', 'store', 'edit', 'update', 'destroy'])->parameters(['my-account' => 'akun']);
        Route::prefix('stok')->name('stock.')->controller(AkunGameController::class)->group(function () {
            Route::get('opsi/{game}', 'options')->name('options');
            Route::post('{akun}/kredensial', 'credentials')->middleware('throttle:20,1')->name('credentials');
            Route::post('{akun}/duplikat', 'duplicate')->name('duplicate');
        });
        Route::prefix('stok/impor')->name('stock.import.')->controller(StockImportController::class)->middleware('can:create jual/my-account')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('template', 'template')->name('template');
            Route::post('pratinjau', 'preview')->name('preview');
            Route::post('simpan', 'store')->name('store');
            Route::get('gagal', 'failed')->name('failed');
        });

        // /joki/master-joki
        Route::get('/joki/master-joki/get-details/{gameId}', [ListJokiController::class, 'getGameDetails'])->name('joki.getDetails');
        Route::resource('/joki/master-joki', ListJokiController::class);
        Route::delete('joki/master-joki/{id}/image', [ListJokiController::class, 'deleteImage'])->name('joki.delete-image');

        // ORDER JOKI (Phase 3) — admin: semua order; penjoki: hanya yang ditugaskan (dicek di controller)
        Route::prefix('joki/orders')->name('admin.joki-orders.')->controller(JokiOrderAdminController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{order}', 'show')->name('show');
            Route::post('/{order}/assign', 'assign')->name('assign');
            Route::patch('/{order}/estimate', 'updateEstimate')->name('estimate');
            Route::post('/{order}/start', 'start')->name('start');
            Route::post('/{order}/release', 'release')->name('release');
            Route::post('/{order}/progress', 'progress')->name('progress');
            Route::post('/{order}/submit', 'submit')->name('submit');
            Route::post('/{order}/rework', 'rework')->name('rework');
            Route::post('/{order}/complete', 'complete')->name('complete');
            Route::post('/{order}/cancel', 'cancel')->name('cancel');
        });

        // PENCARIAN PESANAN (akun/joki/refund) — hak per bagian dicek di controller
        Route::get('/cari-pesanan', [\App\Http\Controllers\Admin\OrderSearchController::class, 'index'])->middleware('throttle:60,1')->name('admin.order-search');

        // PELANGGARAN & BAN PENJOKI — hanya Superuser/Administrator (permission dicek di controller)
        Route::prefix('joki/violations')->name('admin.joki-violations.')->controller(JokiViolationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/rules', 'storeRule')->name('rules.store');
            Route::put('/rules/{rule}', 'updateRule')->name('rules.update');
            Route::delete('/rules/{rule}', 'destroyRule')->name('rules.destroy');
            Route::post('/record', 'storeViolation')->name('store');
            Route::post('/users/{user}/ban', 'ban')->name('ban');
            Route::post('/users/{user}/unban', 'unban')->name('unban');
        });

        // LAYANAN PELANGGAN (Phase 4) — inbox chat admin (Superuser/Administrator)
        Route::get('cx/chat', [ChatController::class, 'inbox'])->name('admin.chat.index');
        Route::get('cx/reviews', [ReviewAdminController::class, 'index'])->name('admin.reviews.index');
        Route::post('cx/reviews/{review}/moderate', [ReviewAdminController::class, 'moderate'])->name('admin.reviews.moderate');
        Route::post('cx/reviews/{review}/reply', [ReviewAdminController::class, 'reply'])->name('admin.reviews.reply');

        // LOG AKTIVITAS — hanya Superuser/Administrator
        Route::get('konfigurasi/activity-log', [ActivityLogController::class, 'index'])
            ->middleware(EnsureDeveloperTools::class)->name('activity-log.index');


        // FINANCE ROUTES
        Route::prefix('finance')->name('finance.')->group(function () {
            Route::get('/', [FinanceController::class, 'index'])->name('index');
            Route::get('/export', [FinanceController::class, 'export'])->name('export');
            // Laporan gabungan akun + joki & KPI (Phase 5)
            Route::get('/report', [\App\Http\Controllers\FinanceReportController::class, 'index'])->name('report');
            Route::get('/report/export', [\App\Http\Controllers\FinanceReportController::class, 'export'])->name('report.export');
            Route::get('/detail/{transaction}', [FinanceController::class, 'detail'])->name('detail');
        });

        // REFUND (pengajuan customer & pembatalan admin) — joki dan pembelian akun
        Route::prefix('finance/refunds')->name('admin.refunds.')->controller(RefundAdminController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{refund}', 'show')->name('show');
            Route::post('/{refund}/approve', 'approve')->name('approve');
            Route::post('/{refund}/reject', 'reject')->name('reject');
            Route::post('/{refund}/bank', 'updateBank')->name('bank');
            Route::post('/{refund}/complete', 'complete')->name('complete');
        });

        Route::prefix('finance/refunds')->name('admin.refunds.')->controller(RefundAdminController::class)->group(function () {
            Route::post('/initiate/akun/{transaction}', 'initiate')->name('initiate');
            Route::post('/{refund}/claim', 'claim')->name('claim');
            Route::post('/{refund}/release', 'release')->name('release');
            Route::post('/{refund}/secure', 'secure')->name('secure');
        });

        // DITUSI ADMIN ROUTES
        Route::prefix('admin/ditusi')->name('admin.ditusi.')->group(function () {
            Route::get('/games', [DitusiGameController::class, 'index'])->name('games.index');
            Route::get('/games/{id}', [DitusiGameController::class, 'show'])->name('games.show');
            Route::post('/games/{id}/toggle', [DitusiGameController::class, 'toggleActive'])->name('games.toggle');

            Route::get('/products', [DitusiProductController::class, 'index'])->name('products.index');
            Route::get('/products/{id}', [DitusiProductController::class, 'show'])->name('products.show');
            Route::post('/products/{id}/toggle', [DitusiProductController::class, 'toggleActive'])->name('products.toggle');

            Route::get('/transactions', [DitusiTransactionController::class, 'index'])->name('transactions.index');
            Route::get('/transactions/{id}', [DitusiTransactionController::class, 'show'])->name('transactions.show');
            // Aksi yang memanggil API Ditusi hanya saat top-up aktif
            Route::post('/transactions/{id}/sync', [DitusiTransactionController::class, 'syncStatus'])
                ->middleware('topup.enabled')->name('transactions.sync');

            Route::get('/balance', function (DitusiService $ditusi) {
                \Illuminate\Support\Facades\Gate::authorize('read topup');
                try {
                    $response = $ditusi->getBalance();
                    return response()->json($response);
                } catch (\Exception $e) {
                    return response()->json(['error' => $e->getMessage()], 500);
                }
            })->middleware('topup.enabled')->name('balance');
        });
    }
);

// AREA CUSTOMER (login): pembayaran akun & riwayat. Kepemilikan dicek di controller.
Route::middleware(['auth', StoreMaintenance::class])->group(function () {
    Route::prefix('bayar/{kind}/{id}')->where(['kind' => 'akun|joki', 'id' => '[0-9]+'])
        ->controller(PaymentPageController::class)->group(function () {
            Route::get('/', 'show')->name('payment.pay');
            Route::get('/status', 'status')->middleware('throttle:30,1')->name('payment.pay.status');
            Route::post('/simulasi', 'simulate')->name('payment.pay.simulate');
        });

    // AUTH-03: checkout hanya untuk email terverifikasi
    Route::get('payment/checkout/{akun}', [PaymentController::class, 'checkout'])->middleware('verified')->name('payment.checkout');
    Route::post('payment/create-invoice/{akun}', [PaymentController::class, 'createInvoice'])->middleware('verified')->name('payment.create');
    Route::get('payment/success/{transaction}', [PaymentController::class, 'success'])->name('payment.success');
    Route::get('payment/failed/{transaction}', [PaymentController::class, 'failed'])->name('payment.failed');
    Route::get('payment/history', [PaymentController::class, 'history'])->name('payment.history');
    Route::post('payment/cancel/{transaction}', [PaymentController::class, 'cancel'])->name('payment.cancel');

    // PESANAN JOKI customer (Phase 3). Kepemilikan dicek di controller.
    Route::post('joki/service/{service}/order', [JokiOrderController::class, 'store'])
        ->middleware(['verified', 'throttle:10,1'])->name('joki-orders.store');
    Route::prefix('pesanan-joki')->name('joki-orders.')->controller(JokiOrderController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{order}', 'show')->name('show');
        Route::get('/{order}/pembayaran', 'paymentReturn')->name('return');
        Route::post('/{order}/batal', 'cancel')->name('cancel');
        Route::post('/{order}/konfirmasi', 'confirm')->name('confirm');
        Route::post('/{order}/komplain', 'complain')->name('complain');
        Route::get('/{order}/bukti/{event}', 'attachment')->name('attachment');
    });

    // REFUND customer: ajukan (kind = joki|akun), lengkapi rekening, pantau status
    Route::prefix('refund')->name('refunds.')->controller(RefundController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/ajukan/{kind}/{id}', 'create')->whereIn('kind', ['joki', 'akun'])->whereNumber('id')->name('create');
        Route::post('/ajukan/{kind}/{id}', 'store')->whereIn('kind', ['joki', 'akun'])->whereNumber('id')->middleware('throttle:10,1')->name('store');
        Route::post('/{refund}/rekening', 'updateBank')->name('bank');
        Route::get('/{refund}/bukti', 'proof')->name('proof');
        Route::get('/{refund}/bukti-pembeli/{index}', 'evidence')->whereNumber('index')->name('evidence');
    });

    // CHAT (Phase 4): customer, penjoki (order yang ditugaskan) & admin; keanggotaan dicek di controller
    Route::prefix('chat')->name('chat.')->controller(ChatController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/pesanan/{kind}/{id}', 'openSubject')->whereIn('kind', ['joki', 'akun'])->whereNumber('id')->name('subject');
        Route::get('/{conversation}', 'show')->name('show');
        Route::get('/{conversation}/pesan', 'messages')->name('messages');
        Route::post('/{conversation}/pesan', 'send')->middleware(['verified', 'throttle:20,1'])->name('send');
        Route::post('/{conversation}/diterima', 'delivered')->middleware('throttle:60,1')->name('delivered');
        Route::get('/{conversation}/lampiran/{message}', 'attachment')->name('attachment');
    });

    // CUSTOMER CENTER (CX-01): gabungan pesanan akun & joki
    Route::get('pesanan-saya', [\App\Http\Controllers\CustomerOrderController::class, 'index'])->name('customer.orders');

    // NOTA/BUKTI PEMBELIAN: milik pembeli atau staf berizin, hanya order yang sudah dibayar
    Route::get('pesanan/{kind}/{id}/nota', [ReceiptController::class, 'show'])->whereIn('kind', ['akun', 'joki'])->whereNumber('id')->name('receipts.show');

    // ULASAN (Phase 4): pembeli sah saja; kelayakan dihitung server
    Route::get('ulasan-saya', [ReviewController::class, 'mine'])->name('reviews.mine');
    Route::get('ulasan/tulis/{kind}/{id}', [ReviewController::class, 'create'])->whereIn('kind', ['joki', 'akun'])->whereNumber('id')->name('reviews.create');
    Route::post('ulasan/tulis/{kind}/{id}', [ReviewController::class, 'store'])->whereIn('kind', ['joki', 'akun'])->whereNumber('id')
        ->middleware(['verified', 'throttle:10,1'])->name('reviews.store');

    // NOTIFIKASI (semua user login)
    Route::prefix('notifikasi')->name('notifications.')->controller(NotificationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/jumlah', 'unreadCount')->name('count');
        Route::get('/ringkas', 'summary')->middleware('throttle:30,1')->name('summary');
        Route::post('/baca-semua', 'readAll')->name('read-all');
        Route::get('/{id}', 'open')->name('open');
    });

    // USER TOPUP PAYMENT ROUTES — diblokir selama TOPUP_ENABLED=false (riwayat tetap bisa dilihat)
    Route::post('/topup/order', [TopUpController::class, 'createOrder'])->middleware('topup.enabled')->name('topup.order');
    Route::get('/topup/success/{transaction}', [TopUpController::class, 'success'])->middleware('topup.enabled')->name('topup.success');
    Route::get('/topup/failed/{transaction}', [TopUpController::class, 'failed'])->middleware('topup.enabled')->name('topup.failed');
    Route::get('/topup/history', [TopUpController::class, 'history'])->name('topup.history');
});

// Webhook Xendit top-up (lama). Diblokir selama top-up nonaktif.
Route::post('api/ditusi-topup-webhook', [TopUpController::class, 'handleXenditWebhook'])
    ->middleware('topup.enabled')->name('ditusi.topup.webhook');

// Route uji `test-xendit` dan `clear-cache` publik dihapus (Phase 0 / SEC-04).
