<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingRequestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ServiceController;
use App\Http\Middleware\CachePublicPage;
use Illuminate\Support\Facades\Route;

// Public pages. They use no session and set no cookies: see bootstrap/app.php.
// Addresses end in a slash, as on WordPress; build links with App\Support\Link.

Route::get('/', HomeController::class)->name('home');

foreach (['about', 'contact', 'privacy-policy', 'accessibility'] as $slug) {
    Route::get("/{$slug}/", PageController::class)->defaults('slug', $slug)->name($slug);
}

// Booking. The form page is cached like any other (a ?service= choice skips the
// cache); the private request pages never are.
Route::get('/book-now/', [BookingController::class, 'create'])->name('book-now');
Route::post('/book-now/', [BookingController::class, 'store']);

Route::withoutMiddleware(CachePublicPage::class)->where(['token' => '[A-Za-z0-9]{40}'])->group(function (): void {
    Route::get('/book-now/request/{token}/', [BookingRequestController::class, 'show'])->name('booking-request');
    Route::post('/book-now/request/{token}/', [BookingRequestController::class, 'update']);
});

// Services (and, later, blog posts) share the top level. Keep this last.
Route::get('/{slug}/', ServiceController::class)->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('service');
