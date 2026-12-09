<?php

use App\Http\Controllers\DashboardHomeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/dashboard', [DashboardHomeController::class, 'index'])->middleware(['auth', 'user-access:admin'])->name('dashboard');
Route::put('/dashboard/order/{order}/status', [OrderController::class, 'updateStatus'])->middleware(['auth', 'user-access:admin'])->name('update.order.status');
Route::get('/dashboard/orders', [DashboardHomeController::class, 'indexOrder'])->middleware(['auth', 'user-access:admin'])->name('dashboard.order');
Route::delete('/dashboard/orders/{id}/delete', [DashboardHomeController::class, 'deleteOrder'])->middleware(['auth', 'user-access:admin'])->name('dashboard.order.delete');

Route::get('/dashboard/sales', [SaleController::class, 'index'])->middleware(['auth', 'user-access:admin'])->name('dashboard.sale');
Route::get('/products/export/pdf', [SaleController::class, 'exportPdf'])->name('products.export.pdf');

Route::get('/dashboard/products', [DashboardHomeController::class, 'indexProduct'])->middleware(['auth', 'user-access:admin'])->name('dashboard.product');
Route::get('/dashboard/products/add', [DashboardHomeController::class, 'indexStoreProduct'])->middleware(['auth', 'user-access:admin'])->name('dashboard.product.add');
Route::post('/dashboard/products/add', [DashboardHomeController::class, 'storeProduct'])->middleware(['auth', 'user-access:admin'])->name('dashboard.product.post');
Route::get('/dashboard/products/{id}/update', [DashboardHomeController::class, 'indexUpdateProduct'])->middleware(['auth', 'user-access:admin'])->name('dashboard.product.update');
Route::put('/dashboard/products/{id}/update', [DashboardHomeController::class, 'updateProduct'])->middleware(['auth', 'user-access:admin'])->name('dashboard.product.put');
Route::delete('/dashboard/products/{id}/delete', [DashboardHomeController::class, 'deleteProduct'])->middleware(['auth', 'user-access:admin'])->name('dashboard.product.delete');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'store'])->name('login.store');
    Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');

    Route::middleware(['auth', 'user-access:admin'])->prefix('menu')->name('menu.')->group(function () {
        Route::get('/', [AdminMenuController::class, 'index'])->name('index');
        Route::get('/create', [AdminMenuController::class, 'create'])->name('create');
        Route::post('/', [AdminMenuController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [AdminMenuController::class, 'edit'])->name('edit');
        Route::put('/{id}', [AdminMenuController::class, 'update'])->name('update');
        Route::post('/{id}/toggle-hidden', [AdminMenuController::class, 'toggleHidden'])->name('toggle-hidden');
        Route::delete('/{id}', [AdminMenuController::class, 'destroy'])->name('destroy');
    });
});

Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/menu/{category}', [MenuController::class, 'indexByCategory'])->name('menu.category');

Route::get('/order', [OrderController::class, 'index'])->name('order');
Route::post('/order', [OrderController::class, 'store'])->middleware(['auth', 'user-access:user'])->name('order.store');
Route::patch('/order/{order}/cancel', [OrderController::class, 'cancel'])->middleware(['auth', 'user-access:user'])->name('order.cancel');

Route::get('/history', [HistoryController::class, 'index'])->middleware(['auth', 'user-access:user'])->name('order.history');

Route::get('/balance', [BalanceController::class, 'show'])->middleware(['auth', 'user-access:user'])->name('balance.show');
Route::post('/balance/topup', [BalanceController::class, 'topup'])->middleware(['auth', 'user-access:user'])->name('balance.topup');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/confirm-password', [ProfileController::class, 'confirm']);
});

require __DIR__ . '/auth.php';
