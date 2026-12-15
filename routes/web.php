
<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\AdminSupplierController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\GroupOfferController;
use App\Http\Controllers\AdminGroupOfferController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ParticipationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\DashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// PAGINA PRINCIPAL
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});


// CATALOGO PUBLICO
Route::prefix('catalog')->name('catalog.')->group(function () {

    Route::get('/', [CatalogController::class, 'index'])
        ->name('index');

    Route::get('/{offer}', [CatalogController::class, 'show'])
        ->name('show');
});


// DASHBOARD
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');


// RUTAS PROTEGIDAS
Route::middleware('auth')->group(function () {

    // PERFIL
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');


    // PROVEEDORES
    Route::prefix('supplier')->name('supplier.')->group(function () {

        Route::get('/', [SupplierController::class, 'index'])
            ->name('index');

        Route::post('/', [SupplierController::class, 'store'])
            ->name('store');
    });


    // PRODUCTOS
    Route::prefix('products')->name('products.')->group(function () {

        Route::get('/', [ProductController::class, 'index'])
            ->name('index');

        Route::get('/create', [ProductController::class, 'create'])
            ->name('create');

        Route::post('/', [ProductController::class, 'store'])
            ->name('store');

        Route::get('/{product}/edit', [ProductController::class, 'edit'])
            ->name('edit');

        Route::patch('/{product}', [ProductController::class, 'update'])
            ->name('update');

        Route::patch('/{product}/activate', [ProductController::class, 'activate'])
            ->name('activate');

        Route::patch('/{product}/deactivate', [ProductController::class, 'deactivate'])
            ->name('deactivate');
    });


    // OFERTAS DEL PROVEEDOR
    Route::prefix('offers')->name('offers.')->group(function () {

        Route::get('/', [GroupOfferController::class, 'index'])
            ->name('index');

        Route::get('/create', [GroupOfferController::class, 'create'])
            ->name('create');

        Route::post('/', [GroupOfferController::class, 'store'])
            ->name('store');

        Route::get('/{offer}', [GroupOfferController::class, 'show'])
            ->name('show');

        Route::get('/{offer}/edit', [GroupOfferController::class, 'edit'])
            ->name('edit');

        Route::patch('/{offer}', [GroupOfferController::class, 'update'])
            ->name('update');

        Route::patch('/{offer}/submit', [GroupOfferController::class, 'submit'])
            ->name('submit');

        Route::patch('/{offer}/cancel', [GroupOfferController::class, 'cancel'])
            ->name('cancel');
    });


    // PARTICIPACIONES
    Route::prefix('participations')->name('participations.')->group(function () {

        Route::get('/', [ParticipationController::class, 'index'])
            ->name('index');

        Route::post('/offer/{offer}', [ParticipationController::class, 'store'])
            ->name('store');

        Route::get('/{participation}', [ParticipationController::class, 'show'])
            ->name('show');

        Route::patch('/{participation}/cancel', [ParticipationController::class, 'cancel'])
            ->name('cancel');
    });


    // PAGOS SIMULADOS
    Route::prefix('payments')->name('payments.')->group(function () {

        Route::post('/participation/{participation}', [PaymentController::class, 'store'])
            ->name('store');

        Route::get('/{payment}', [PaymentController::class, 'show'])
            ->name('show');

        Route::patch('/{payment}/confirm', [PaymentController::class, 'confirm'])
            ->name('confirm');

        Route::patch('/{payment}/fail', [PaymentController::class, 'fail'])
            ->name('fail');
    });


    // REEMBOLSOS
    Route::prefix('refunds')->name('refunds.')->group(function () {

        Route::get('/', [RefundController::class, 'index'])
            ->name('index');

        Route::get('/{refund}', [RefundController::class, 'show'])
            ->name('show');
    });


    // ADMINISTRADOR
    Route::prefix('admin')->name('admin.')->group(function () {

        // ADMINISTRAR PROVEEDORES
        Route::get('/suppliers', [AdminSupplierController::class, 'index'])
            ->name('suppliers.index');

        Route::get('/suppliers/{supplier}', [AdminSupplierController::class, 'show'])
            ->name('suppliers.show');

        Route::patch('/suppliers/{supplier}/approve', [AdminSupplierController::class, 'approve'])
            ->name('suppliers.approve');

        Route::patch('/suppliers/{supplier}/reject', [AdminSupplierController::class, 'reject'])
            ->name('suppliers.reject');


        // ADMINISTRAR OFERTAS
        Route::get('/offers', [AdminGroupOfferController::class, 'index'])
            ->name('offers.index');

        Route::get('/offers/{offer}', [AdminGroupOfferController::class, 'show'])
            ->name('offers.show');

        Route::patch('/offers/{offer}/approve', [AdminGroupOfferController::class, 'approve'])
            ->name('offers.approve');

        Route::patch('/offers/{offer}/reject', [AdminGroupOfferController::class, 'reject'])
            ->name('offers.reject');

        Route::patch('/offers/{offer}/cancel', [AdminGroupOfferController::class, 'cancel'])
            ->name('offers.cancel');
    });
});


// AUTENTICACION
require __DIR__.'/auth.php';
