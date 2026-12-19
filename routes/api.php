<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SiteContentController;
use App\Http\Controllers\Api\WishlistController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::get('/home', [HomeController::class, 'index']);
Route::get('/site-content', [SiteContentController::class, 'show']);
Route::get('/products/for-you', [ProductController::class, 'forYou']);
Route::apiResource('products', ProductController::class)->only(['index', 'show']);
Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::apiResource('brands', BrandController::class)->only(['index', 'show']);
Route::get('/search', [SearchController::class, 'index'])->middleware('throttle:60,1');
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])->middleware('throttle:60,1');
Route::post('/coupons/validate', [CouponController::class, 'validateCode'])->middleware('throttle:30,1');

Route::get('/cart', [CartController::class, 'index']);
Route::post('/cart', [CartController::class, 'store']);
Route::patch('/cart/{cartItem}', [CartController::class, 'update']);
Route::delete('/cart/{cartItem}', [CartController::class, 'destroy']);
Route::delete('/cart', [CartController::class, 'clear']);
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:20,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/account/dashboard', [AccountController::class, 'dashboard']);
    Route::patch('/account/profile', [AccountController::class, 'profile']);
    Route::patch('/account/password', [AccountController::class, 'password']);
    Route::apiResource('account/addresses', AccountController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('wishlist', WishlistController::class)->only(['index', 'store', 'destroy']);
    Route::post('/wishlist/{wishlist}/move-to-cart', [WishlistController::class, 'moveToCart']);
    Route::apiResource('reviews', ReviewController::class)->only(['store', 'destroy']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);

    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\Admin\DashboardController::class, 'index']);
        Route::post('/uploads/images', [\App\Http\Controllers\Api\Admin\UploadController::class, 'image']);
        Route::get('/page-builder', [\App\Http\Controllers\Api\Admin\PageBuilderController::class, 'show']);
        Route::put('/page-builder', [\App\Http\Controllers\Api\Admin\PageBuilderController::class, 'update']);
        Route::apiResource('products', \App\Http\Controllers\Api\Admin\ProductController::class);
        Route::apiResource('categories', \App\Http\Controllers\Api\Admin\CategoryController::class);
        Route::apiResource('brands', \App\Http\Controllers\Api\Admin\BrandController::class);
        Route::apiResource('orders', \App\Http\Controllers\Api\Admin\OrderController::class)->only(['index', 'show', 'update']);
        Route::apiResource('coupons', \App\Http\Controllers\Api\Admin\CouponController::class);
        Route::get('/pos/products', [\App\Http\Controllers\Api\Admin\PosController::class, 'products']);
        Route::get('/pos/clients', [\App\Http\Controllers\Api\Admin\PosController::class, 'clients']);
        Route::post('/pos/clients', [\App\Http\Controllers\Api\Admin\PosController::class, 'storeClient']);
        Route::patch('/pos/clients/{client}', [\App\Http\Controllers\Api\Admin\PosController::class, 'updateClient']);
        Route::delete('/pos/clients/{client}', [\App\Http\Controllers\Api\Admin\PosController::class, 'deleteClient']);
        Route::post('/pos/documents', [\App\Http\Controllers\Api\Admin\PosController::class, 'createDocument']);
        Route::post('/pos/checkout', [\App\Http\Controllers\Api\Admin\PosController::class, 'checkout']);
        Route::get('/pos/invoices/{order}', [\App\Http\Controllers\Api\Admin\PosController::class, 'invoice']);
        Route::post('/pos/invoices/{order}/email', [\App\Http\Controllers\Api\Admin\PosController::class, 'emailInvoice']);
        Route::get('/customers', [\App\Http\Controllers\Api\Admin\DashboardController::class, 'customers']);
        Route::apiResource('flash-sales', \App\Http\Controllers\Api\Admin\FlashSaleController::class);
        Route::apiResource('promotional-posters', \App\Http\Controllers\Api\Admin\PromotionalPosterController::class);
        Route::apiResource('banners', \App\Http\Controllers\Api\Admin\CmsController::class)->parameters(['banners' => 'banner']);
        Route::apiResource('testimonials', \App\Http\Controllers\Api\Admin\CmsController::class)->parameters(['testimonials' => 'testimonial']);
        Route::apiResource('pages', \App\Http\Controllers\Api\Admin\CmsController::class)->parameters(['pages' => 'page']);
        Route::apiResource('blog-posts', \App\Http\Controllers\Api\Admin\CmsController::class)->parameters(['blog-posts' => 'blogPost']);
    });
});
