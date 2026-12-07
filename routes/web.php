<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\LinksController;
use App\Http\Controllers\RootController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use App\Support\Site;
use Illuminate\Support\Facades\Route;

Route::get('/', RootController::class)->name('root');
Route::get('/links', [LinksController::class, 'auto'])->name('links');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Admin\AuthController::class, 'show'])->name('login');
        Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.attempt');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/status', [Admin\BookingController::class, 'status'])->name('bookings.status');
        Route::post('/bookings/{booking}/resend', [Admin\BookingController::class, 'resend'])->name('bookings.resend');

        Route::post('/reviews/{review}/status', [Admin\ReviewController::class, 'status'])->name('reviews.status');
        Route::resource('reviews', Admin\ReviewController::class)->except('show');

        Route::get('/gallery', [Admin\GalleryController::class, 'index'])->name('gallery.index');
        Route::post('/gallery', [Admin\GalleryController::class, 'store'])->name('gallery.store');
        Route::put('/gallery/{image}', [Admin\GalleryController::class, 'update'])->name('gallery.update');
        Route::post('/gallery/{image}/move', [Admin\GalleryController::class, 'move'])->name('gallery.move');
        Route::delete('/gallery/{image}', [Admin\GalleryController::class, 'destroy'])->name('gallery.destroy');

        Route::resource('games', Admin\BoardGameController::class)->except('show');
    });
});

Route::prefix('{locale}')
    ->where(['locale' => Site::routePattern()])
    ->middleware('locale')
    ->name('site.')
    ->group(function () {
        Route::get('/', [SiteController::class, 'home'])->name('home');
        Route::get('/privacy', [SiteController::class, 'privacy'])->name('privacy');
        Route::get('/rules', [SiteController::class, 'rules'])->name('rules');
        Route::get('/links', [LinksController::class, 'show'])->name('links');
    });
