<?php

use App\Http\Controllers\AksesRoleController;
use App\Http\Controllers\AkunGameController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CacheController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomersController;
use App\Http\Controllers\DriverController;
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
use Illuminate\Support\Facades\Route;

Route::get('/tes', function () {
    return view('welcome');
});






// baru 
Route::get('/', function () {
    return view('pages.beranda', [
        'title' => 'Beranda'
    ]);
})->name('beranda');

Route::get('/topup', function () {
    return view('pages.top-up');
})->name('topup');

Route::get('/accounts', function () {
    return view('pages.accounts');
})->name('jualbeliakun');

Route::get('/joki', function () {
    return view('pages.joki');
})->name('joki');

// Route::get('/loginn', function () {
//     return view('pages.loginn');
// })->name('loginn');

// Route::get('/registerr', function () {
//     return view('pages.registerr');
// })->name('registerr');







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
        // Custom routes untuk logic tambahan
        Route::get('/jual/my-account/get-details/{game_id}', [AkunGameController::class, 'getGameDetails'])->name('my-account.get-details');
        Route::post('/jual/my-account/sold/{id}', [AkunGameController::class, 'updateStatusSold'])->name('my-account.sold');



        // /joki/master-joki
        Route::get('/joki/master-joki/get-details/{gameId}', [ListJokiController::class, 'getGameDetails'])->name('joki.getDetails');
        Route::resource('/joki/master-joki', ListJokiController::class);






        //Route::resource('/pembelian/pesanan', PesananController::class);
        Route::get('/produk/list', [ProdukController::class, 'listProduk'])->name('produk.list');
    }
);

Route::get('clear-cache', [CacheController::class, 'index']);
