<?php

use App\Http\Controllers\CommissionReportController;
use App\Http\Controllers\CommissionReceiptController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanyPaymentController;
use App\Http\Controllers\CompanyAccountReportController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StorefrontController;
use App\Http\Middleware\RestrictDeletionToAdmins;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/shop', [StorefrontController::class, 'index'])->name('store.index');
Route::get('/shop/{product}', [StorefrontController::class, 'show'])->name('store.show');
Route::get('/order-inquiry', [StorefrontController::class, 'inquiry'])->name('store.inquiry');

$changeLanguage = function (Request $request) {
    $data = $request->validate(['locale' => ['required', Rule::in(['bn', 'en'])]]);
    $key = $request->routeIs('store.*') ? 'store_locale' : 'locale';
    $request->session()->put($key, $data['locale']);

    return back();
};
Route::post('/language', $changeLanguage)->name('language.update');
Route::post('/store/language', $changeLanguage)->name('store.language.update');


Route::middleware(['auth', RestrictDeletionToAdmins::class])->group(function () {
    Route::controller(HomeController::class)->group(function () {
        Route::get('/dashboard', 'dashboard')->name('dashboard');
    });
    Route::view('/nirdeshika', 'backend.guide')->name('guide');

    Route::controller(CompanyController::class)->prefix('companies')->name('companies.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/update/{id}', 'update')->name('update');
        Route::delete('/destroy/{id}', 'destroy')->name('destroy');
        Route::get('/trashed', 'trashed')->name('trashed');
        Route::put('/restore/{id}', 'restore')->name('restore');
        Route::delete('/force-delete/{id}', 'forceDelete')->name('forceDelete');
        Route::get('/{company}', 'show')->name('show');
    });

    Route::controller(PurchaseInvoiceController::class)->prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::get('/products', 'products')->name('products');
        Route::get('/trashed', 'trashed')->name('trashed');
        Route::put('/restore/{id}', 'restore')->name('restore');
        Route::delete('/force-delete/{id}', 'forceDelete')->name('forceDelete');
        Route::post('/', 'store')->name('store');
        Route::get('/{purchaseInvoice}', 'show')->name('show');
        Route::get('/edit/{purchaseInvoice}', 'edit')->name('edit');
        Route::put('/update/{purchaseInvoice}', 'update')->name('update');
        Route::delete('/{purchaseInvoice}', 'destroy')->name('destroy');
    });

    Route::get('/company-payments', [CompanyPaymentController::class, 'index'])->name('company-payments.index');
    Route::get('/company-payments/available', [CompanyPaymentController::class, 'available'])->name('company-payments.available');
    Route::post('/company-payments', [CompanyPaymentController::class, 'store'])->name('company-payments.store');
    Route::get('/company-reports', [CompanyAccountReportController::class, 'index'])->name('company-reports.index');
    Route::get('/commission-reports', [CommissionReportController::class, 'index'])->name('commission-reports.index');
    Route::get('/commission-receipts', [CommissionReceiptController::class, 'index'])->name('commission-receipts.index');
    Route::get('/commission-receipts/available', [CommissionReceiptController::class, 'available'])->name('commission-receipts.available');
    Route::post('/commission-receipts', [CommissionReceiptController::class, 'store'])->name('commission-receipts.store');

    // Extra Routes of resource controllers can be defined here
    // Profile Routes
    Route::controller(ProfileController::class)->name('profile.')->prefix('profile')->group(function () {
        Route::post('/profile_password/{profile}', 'profile_password')->name('password');
    });

    // Group Routes
    Route::controller(GroupController::class)->prefix('groups')->name('groups.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/update/{id}', 'update')->name('update');
        Route::delete('/destroy/{id}', 'destroy')->name('destroy');
        Route::get('/trashed', 'trashed')->name('trashed');
        Route::put('/restore/{id}', 'restore')->name('restore');
        Route::delete('/force-delete/{id}', 'forceDelete')->name('forceDelete');
    });

    // Product Routes
    Route::controller(ProductController::class)->prefix('products')->name('products.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/update/{id}', 'update')->name('update');
        Route::delete('/destroy/{id}', 'destroy')->name('destroy');
        Route::get('/trashed', 'trashed')->name('trashed');
        Route::put('/restore/{id}', 'restore')->name('restore');
        Route::delete('/force-delete/{id}', 'forceDelete')->name('forceDelete');
        Route::get('/{id}', 'show')->name('show');
    });


    // User Routes
    Route::controller(UserController::class)->middleware('can:manage-users')->prefix('users')->name('users.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/update/{id}', 'update')->name('update');
        Route::delete('/destroy/{id}', 'destroy')->name('destroy');
    });




    // Resource Controller
    Route::resources([
        'profile' => ProfileController::class,
    ]);
});

require __DIR__ . '/auth.php';