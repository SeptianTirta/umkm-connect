<?php

use App\Http\Controllers\Admin\AdminBusinessVerificationController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Business\BusinessProfileController;
use App\Http\Controllers\Business\BusinessOrderController;
use App\Http\Controllers\Business\AiAssistantController;
use App\Http\Controllers\Business\DashboardController;
use App\Http\Controllers\Business\FinanceController;
use App\Http\Controllers\Business\InventoryController;
use App\Http\Controllers\Business\PosController;
use App\Http\Controllers\Business\PurchaseOrderController;
use App\Http\Controllers\Business\ProductController;
use App\Http\Controllers\Business\SupplierController;
use App\Http\Controllers\Public\CartController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\CustomerOrderController;
use App\Http\Controllers\Public\MarketplaceController;
use App\Http\Controllers\Public\RegionalDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MarketplaceController::class, 'home'])->name('home');
Route::get('/catalog', [MarketplaceController::class, 'catalog'])->name('marketplace.catalog');
Route::get('/creative-services', [MarketplaceController::class, 'creativeServices'])->name('marketplace.creative');
Route::get('/regional', [RegionalDashboardController::class, 'index'])->name('marketplace.regional');
Route::get('/stores/{business:slug}/items/{productSlug}', [MarketplaceController::class, 'showItem'])
    ->name('marketplace.item.show');
Route::get('/stores/{business:slug}', [MarketplaceController::class, 'showStore'])
    ->name('marketplace.store.show');

Route::middleware(['auth', 'role:customer,umkm_owner,creative_partner'])
    ->get('/cart', [CartController::class, 'index'])
    ->name('cart.index');

Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
    Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name('cart.items.destroy');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/payment', [CustomerOrderController::class, 'storePayment'])->name('orders.payment.store');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/businesses', [AdminBusinessVerificationController::class, 'index'])->name('businesses.index');
        Route::patch('/businesses/{business}/verify', [AdminBusinessVerificationController::class, 'verify'])->name('businesses.verify');
    });

Route::middleware(['auth', 'role:umkm_owner,creative_partner'])->group(function () {
    Route::get('/dashboard/business', [BusinessProfileController::class, 'edit'])->name('dashboard.business.edit');
    Route::put('/dashboard/business', [BusinessProfileController::class, 'update'])->name('dashboard.business.update');
});

Route::middleware(['auth', 'role:umkm_owner,creative_partner', 'business.approved'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/ai-assistant', [AiAssistantController::class, 'index'])->name('dashboard.ai.index');
    Route::post('/dashboard/ai-assistant/generate', [AiAssistantController::class, 'generate'])
        ->name('dashboard.ai.generate');
    Route::patch('/dashboard/ai-assistant/{recommendation}/dismiss', [AiAssistantController::class, 'dismiss'])
        ->name('dashboard.ai.dismiss');

    Route::get('/dashboard/finance', [FinanceController::class, 'index'])->name('dashboard.finance.index');
    Route::post('/dashboard/finance', [FinanceController::class, 'store'])->name('dashboard.finance.store');

    Route::get('/dashboard/orders', [BusinessOrderController::class, 'index'])->name('dashboard.orders.index');
    Route::get('/dashboard/orders/{order}', [BusinessOrderController::class, 'show'])->name('dashboard.orders.show');
    Route::patch('/dashboard/orders/{order}/verify-payment', [BusinessOrderController::class, 'verifyPayment'])
        ->name('dashboard.orders.verify-payment');
    Route::patch('/dashboard/orders/{order}/status', [BusinessOrderController::class, 'updateStatus'])
        ->name('dashboard.orders.update-status');
    Route::get('/dashboard/pos', [PosController::class, 'create'])->name('dashboard.pos.create');
    Route::post('/dashboard/pos', [PosController::class, 'store'])->name('dashboard.pos.store');

    Route::get('/dashboard/inventories', [InventoryController::class, 'index'])
        ->name('dashboard.inventories.index');
    Route::post('/dashboard/inventories/adjust', [InventoryController::class, 'adjust'])
        ->name('dashboard.inventories.adjust');

    Route::resource('dashboard/suppliers', SupplierController::class)
        ->except(['create', 'show'])
        ->names('dashboard.suppliers');
    Route::resource('dashboard/purchase-orders', PurchaseOrderController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->names('dashboard.purchase-orders');
    Route::patch('/dashboard/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])
        ->name('dashboard.purchase-orders.receive');
    Route::patch('/dashboard/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])
        ->name('dashboard.purchase-orders.cancel');

    Route::resource('dashboard/products', ProductController::class)
        ->except(['show'])
        ->names('dashboard.products');
});
