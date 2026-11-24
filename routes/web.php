<?php

use App\Http\Controllers\AdminPageController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FoodController;
use Illuminate\Support\Facades\Route;

// Food
Route::get('/foods', [FoodController::class, 'index']);
Route::get('/foods/{id}', [FoodController::class, 'showDetail']);

// Login
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::get('/logout', [AuthController::class, 'logout']);

Route::middleware('admin')->group(function () {
    Route::get('/admin/dashboard', [AdminPageController::class, 'dashboard'])
        ->name('admin.dashboard');
    Route::get('/admin/customers', [AdminPageController::class, 'customers'])
        ->name('admin.customers.index');
    Route::post('/admin/customers/{id}/toggle-status', [AdminPageController::class, 'toggleCustomerStatus'])
        ->name('admin.customers.toggle-status');
    Route::get('/admin/orders', [AdminPageController::class, 'orders'])
        ->name('admin.orders.index');
    Route::get('/admin/orders/{id}', [AdminPageController::class, 'showOrder'])
        ->name('admin.orders.show');
    Route::post('/admin/orders/{id}/status', [AdminPageController::class, 'updateStatus'])
        ->name('admin.orders.update-status');
    Route::get('/admin/users', [AdminUserController::class, 'index'])
        ->name('admin.users.index');
    Route::get('/admin/users/create', [AdminUserController::class, 'create'])
        ->name('admin.users.create');
    Route::get('/admin/users/{id}/edit', [AdminUserController::class, 'edit'])
        ->name('admin.users.edit');
    Route::post('/admin/users', [AdminUserController::class, 'store'])
        ->name('admin.users.store');
    Route::put('/admin/users/{id}', [AdminUserController::class, 'update'])
        ->name('admin.users.update');
    Route::post('/admin/users/{id}/toggle-status', [AdminUserController::class, 'toggleStatus'])
        ->name('admin.users.toggle-status');
});
