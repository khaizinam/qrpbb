<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\PublicOrderController;
use App\Http\Controllers\ReconcileController;
use App\Http\Controllers\UserSettingController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // User settings & Access Password verification
    Route::get('/settings', [UserSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [UserSettingController::class, 'update'])->name('settings.update');
    Route::get('/access/verify', [UserSettingController::class, 'showAccessChallenge'])->name('access.verify');
    Route::post('/access/verify', [UserSettingController::class, 'verifyAccessPassword'])->name('access.verify.post');

    // Menu & Item management
    Route::get('/menu-bank', [MenuController::class, 'bankPage'])->name('menu-bank.index');
    Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
    Route::get('/menus/bank', [MenuController::class, 'bank'])->name('menus.bank');
    Route::get('/menus/bank/{menu}/items', [MenuController::class, 'bankItems'])->name('menus.bank.items');
    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');
    Route::post('/menus/{menu}/clone', [MenuController::class, 'clone'])->name('menus.clone');
    Route::post('/menus/{menu}/new-bill', [MenuController::class, 'newBill'])->name('menus.new-bill');
    Route::post('/menus/{menu}/toggle-star', [MenuController::class, 'toggleStar'])->name('menus.toggle-star');
    Route::post('/menus/{menu}/toggle-status', [MenuController::class, 'toggleStatus'])
        ->middleware('access.password')
        ->name('menus.toggle-status');

    // Menu Items (Name + VND Price, single & bulk text)
    Route::post('/menus/{menu}/items', [MenuItemController::class, 'store'])->name('menus.items.store');
    Route::post('/menus/{menu}/items/bulk', [MenuItemController::class, 'bulkStore'])->name('menus.items.bulk');
    Route::put('/menus/{menu}/items/{item}', [MenuItemController::class, 'update'])->name('menus.items.update');
    Route::delete('/menus/{menu}/items/{item}', [MenuItemController::class, 'destroy'])->name('menus.items.destroy');

    // Reconciliation & Multi-bill Management
    Route::middleware('access.password')->group(function () {
        Route::get('/menus/{menu}/reconcile', [ReconcileController::class, 'show'])->name('menus.reconcile');
        Route::patch('/menus/{menu}/orders/{order}/payment', [ReconcileController::class, 'updatePayment'])->name('menus.orders.payment');
        Route::delete('/menus/{menu}/orders/{order}', [ReconcileController::class, 'destroyDraft'])->name('menus.orders.destroy');
        Route::post('/menus/{menu}/transactions/{transaction}/match', [ReconcileController::class, 'matchTransaction'])->name('menus.transactions.match');
        Route::put('/menus/{menu}/group-bill', [ReconcileController::class, 'upsertGroupBill'])->name('menus.group-bill.update');
    });

    // Superadmin Management (role = 0 only)
    Route::prefix('admin')->name('admin.')->middleware('superadmin')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}/password', [AdminController::class, 'updateUserPassword'])->name('users.password');
        Route::post('/users/{user}/toggle-freeze', [AdminController::class, 'toggleFreezeUser'])->name('users.toggle-freeze');
        Route::get('/menus', [AdminController::class, 'menus'])->name('menus.index');
    });
});

// Public Guest Ordering & QR Payment Flow
Route::prefix('m/{shareToken}')->group(function () {
    Route::get('/', [PublicOrderController::class, 'show'])->name('public.menu.show');
    Route::post('/draft', [PublicOrderController::class, 'saveDraft'])->name('public.menu.draft');
    Route::get('/orders/{orderCode}/pay', [PublicOrderController::class, 'showPayment'])->name('public.menu.orders.pay');
    Route::get('/orders/{orderCode}/qr-download', [PublicOrderController::class, 'downloadQr'])->name('public.menu.orders.qr-download');
    Route::post('/orders/{orderCode}/cancel', [PublicOrderController::class, 'cancelDraft'])->name('public.menu.orders.cancel');
    Route::get('/orders/{orderCode}/status', [PublicOrderController::class, 'pollStatus'])->name('public.menu.orders.status');
    Route::get('/orders/{orderCode}', [PublicOrderController::class, 'showOrder'])->name('public.menu.orders.show');
});
