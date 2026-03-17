<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\StoreController as AdminStoreController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboard;
use App\Http\Controllers\Vendor\StoreController as VendorStoreController;
use App\Http\Controllers\Buyer\DashboardController as BuyerDashboard;

Route::get('/', function () {
    return view('welcome');
});

// Public store routes (no auth required)
Route::prefix('shop')->name('shop.')->group(function () {
    Route::get('/{slug}', function ($slug) {
        $store = \App\Models\VendorStore::where('slug', $slug)
            ->approved()
            ->with('user')
            ->firstOrFail();
        
        return inertia('Public/Store/Show', [
            'store' => $store
        ]);
    })->name('show');
});

// Admin routes
Route::prefix('admin')->middleware(['auth', 'admin'])->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');
    
    // Store management
    Route::prefix('stores')->name('stores.')->group(function () {
        Route::get('/', [AdminStoreController::class, 'index'])->name('index');
        Route::get('/{store}', [AdminStoreController::class, 'show'])->name('show');
        Route::post('/{store}/approve', [AdminStoreController::class, 'approve'])->name('approve');
        Route::post('/{store}/reject', [AdminStoreController::class, 'reject'])->name('reject');
        Route::delete('/{store}', [AdminStoreController::class, 'destroy'])->name('destroy');
        Route::get('/stats', [AdminStoreController::class, 'stats'])->name('stats');
    });
});

// Vendor routes
Route::prefix('vendor')->middleware(['auth', 'vendor'])->name('vendor.')->group(function () {
    Route::get('/dashboard', [VendorDashboard::class, 'index'])->name('dashboard');
    
    // Store management
    Route::prefix('store')->name('store.')->group(function () {
        Route::get('/', [VendorStoreController::class, 'index'])->name('index');
        Route::get('/create', [VendorStoreController::class, 'create'])->name('create');
        Route::post('/', [VendorStoreController::class, 'store'])->name('store');
        Route::get('/{store}/edit', [VendorStoreController::class, 'edit'])->name('edit');
        Route::put('/{store}', [VendorStoreController::class, 'update'])->name('update');
    });
});

// Buyer routes
Route::prefix('buyer')->middleware(['auth', 'buyer'])->name('buyer.')->group(function () {
    Route::get('/dashboard', [BuyerDashboard::class, 'index'])->name('dashboard');
});
