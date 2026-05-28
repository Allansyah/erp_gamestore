<?php

use App\Http\Controllers\AccountDetailController;
use App\Http\Controllers\AksesRoleController;
use App\Http\Controllers\AkunGameController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CacheController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomersController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\FrontAccountController;
use App\Http\Controllers\FrontBerandaController;
use App\Http\Controllers\JokiController;
use App\Http\Controllers\KategoriAkunController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\KategoriGameController;
use App\Http\Controllers\ListJokiController;
use App\Http\Controllers\MasterCharacterController;
use App\Http\Controllers\MasterSimpanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PerusahaanController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;




// frontend baru
// beranda
Route::get('/', [FrontBerandaController::class, 'index'])->name('beranda');
// halaman akun/accounts
// HANYA SATU route untuk halaman daftar akun
Route::get('/accounts', [FrontAccountController::class, 'index'])->name('accounts.index');
// Route untuk game detail
Route::get('/games/{code}', [FrontAccountController::class, 'gameDetail'])->name('game.detail');
Route::get('/games/{code}/filter', [FrontAccountController::class, 'filterGame'])->name('game.detail.filter');
// Route untuk detail akun
Route::get('/account/{id}', [FrontAccountController::class, 'accountDetail'])->name('account.detail');
// halaman joki
Route::prefix('joki')->name('joki.')->group(function () {
    Route::get('/', [JokiController::class, 'index'])->name('index');
    Route::get('/game/{code}', [JokiController::class, 'gameServices'])->name('game');
    Route::get('/service/{id}', [JokiController::class, 'serviceDetail'])->name('detail');
    Route::get('/filter', [JokiController::class, 'filterServices'])->name('filter');
});



Route::get('/topup', function () {
    return view('pages.top-up');
})->name('topup');


// halaman admin

Route::get('/dashboard', function () {
    $title = 'Dashboard';
    return view('dashboard', compact('title'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
require __DIR__ . '/auth.php';
Route::middleware(['auth'])->group(
    function () {
        Route::prefix('konfigurasi')->group(function () {
            Route::resource('/role', RoleController::class);
            Route::resource('/permissions', PermissionController::class);
            Route::resource('/menu', MenuController::class);
            Route::resource('/akses-role', AksesRoleController::class);
            Route::resource('/user', UserController::class);
        });
        Route::post('role/store', [RoleController::class, 'store']);
        Route::resource('/master/produk', ProdukController::class);
        Route::resource('/master/kategori-produk', KategoriController::class);
        //neww
        Route::resource('/game/kategori-game', KategoriGameController::class);
        Route::resource('/game/master-game-akun', KategoriAkunController::class);
        Route::resource('/game/master-server', ServerController::class);
        Route::resource('/game/master-character', MasterCharacterController::class);
        Route::resource('/game/master-profile-chrome', MasterSimpanController::class);

        // Route utama resource
        Route::resource('/jual/my-account', AkunGameController::class);
        Route::get('/jual/my-account/get-details/{game_id}', [AkunGameController::class, 'getGameDetails'])->name('my-account.get-details');
        Route::get('/jual/my-account/{id}', [AkunGameController::class, 'show'])->name('my-account.show');
        Route::post('/jual/my-account/sold/{id}', [AkunGameController::class, 'updateStatusSold'])->name('my-account.sold');

        // /joki/master-joki
        Route::get('/joki/master-joki/get-details/{gameId}', [ListJokiController::class, 'getGameDetails'])->name('joki.getDetails');
        Route::resource('/joki/master-joki', ListJokiController::class);
        Route::delete('joki/master-joki/{id}/image', [ListJokiController::class, 'deleteImage'])->name('joki.delete-image');

        Route::get('/produk/list', [ProdukController::class, 'listProduk'])->name('produk.list');

        // PAYMENT ROUTES - Tambahkan ini
    Route::get('payment/checkout/{akun}', [PaymentController::class, 'checkout'])->name('payment.checkout');
    Route::post('payment/create-invoice/{akun}', [PaymentController::class, 'createInvoice'])->name('payment.create');
    Route::get('payment/success/{transaction}', [PaymentController::class, 'success'])->name('payment.success');
    Route::get('payment/failed/{transaction}', [PaymentController::class, 'failed'])->name('payment.failed');
    Route::get('payment/history', [PaymentController::class, 'history'])->name('payment.history');
    Route::get('test-xendit', [PaymentController::class, 'testXendit'])->name('test.xendit');

    }
);

Route::post('api/xendit-webhook', [PaymentController::class, 'handleWebhook'])->name('xendit.webhook');

Route::get('clear-cache', [CacheController::class, 'index']);
