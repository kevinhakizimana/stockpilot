<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PurchasingController;
use App\Http\Controllers\SalesController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginPage'])->name('login');
    Route::get('/register', [AuthController::class, 'loginPage'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => view('stockpilot'))->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('/api')->name('api.')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index']);
        Route::post('/expenses', [ExpenseController::class, 'store']);
        Route::patch('/expenses/{expense}', [ExpenseController::class, 'update'])->whereNumber('expense');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->whereNumber('expense');
        Route::get('/dashboard', [InventoryController::class, 'dashboard']);
        Route::post('/products', [InventoryController::class, 'products']);
        Route::patch('/products/{product}', [InventoryController::class, 'updateProduct']);
        Route::post('/locations', [InventoryController::class, 'locations']);
        Route::post('/stock/adjust', [InventoryController::class, 'adjust']);
        Route::post('/stock/transfer', [InventoryController::class, 'transfer']);
        Route::get('/purchasing', [PurchasingController::class, 'index']);
        Route::post('/suppliers', [PurchasingController::class, 'supplier']);
        Route::post('/purchase-orders', [PurchasingController::class, 'order']);
        Route::patch('/purchase-orders/{order}', [PurchasingController::class, 'transition'])->whereNumber('order');
        Route::get('/sales', [SalesController::class, 'index']);
        Route::get('/sales-report', [SalesController::class, 'report']);
        Route::post('/customers', [SalesController::class, 'customer']);
        Route::post('/sales', [SalesController::class, 'create']);
        Route::post('/sales/{sale}/payments', [SalesController::class, 'payment'])->whereNumber('sale');
        Route::post('/sales/{sale}/returns', [SalesController::class, 'returnLine'])->whereNumber('sale');
        Route::post('/sales/{sale}/refunds', [SalesController::class, 'refund'])->whereNumber('sale');
    });
});
