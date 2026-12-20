<?php

use App\Http\Controllers\AccessibilityController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingRequestController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SubscribeController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Middleware\CachePublicPage;
use App\Support\Link;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

// Public pages. They use no session and set no cookies: see bootstrap/app.php.
// Addresses end in a slash, as on WordPress; build links with App\Support\Link.

Route::get('/', HomeController::class)->name('home');

foreach (['about', 'contact', 'privacy-policy'] as $slug) {
    Route::get("/{$slug}/", PageController::class)->defaults('slug', $slug)->name($slug);
}

// The accessibility statement has a feedback form.
Route::get('/accessibility/', [AccessibilityController::class, 'show'])->name('accessibility');
Route::post('/accessibility/', [AccessibilityController::class, 'store']);

// The blog. Posts themselves are at the top level, below.
Route::get('/diy-blog/', [BlogController::class, 'index'])->name('blog');
Route::get('/category/{slug}/', [BlogController::class, 'category'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('category');
Route::get('/feed/', FeedController::class)->withoutMiddleware(CachePublicPage::class)->name('feed');
Route::get('/search/', SearchController::class)->name('search');

// An old WordPress address that already redirected to a post. A plain path:
// redirect() would strip the ending slash.
Route::get('/top-rated-auto-detailing-near-you/', fn (): RedirectResponse => new RedirectResponse(Link::to('top-rated-auto-detailing-near-you-dark-knight-auto-studio'), 301));

// Offers and news. Sign-up is cached like any page; the pages behind email links never are.
Route::get('/subscribe/', [SubscribeController::class, 'create'])->name('subscribe');
Route::post('/subscribe/', [SubscribeController::class, 'store']);

Route::withoutMiddleware(CachePublicPage::class)->where(['token' => '[A-Za-z0-9]{40}'])->group(function (): void {
    Route::get('/subscribe/confirm/{token}/', [SubscriptionController::class, 'showConfirm'])->name('subscribe.confirm');
    Route::post('/subscribe/confirm/{token}/', [SubscriptionController::class, 'confirm']);
    Route::get('/unsubscribe/{token}/', [SubscriptionController::class, 'showUnsubscribe'])->name('unsubscribe');
    Route::post('/unsubscribe/{token}/', [SubscriptionController::class, 'unsubscribe']);
});

// Booking. The form page is cached like any other (a ?service= choice skips the
// cache); the private request pages never are.
Route::get('/book-now/', [BookingController::class, 'create'])->name('book-now');
Route::post('/book-now/', [BookingController::class, 'store']);

Route::withoutMiddleware(CachePublicPage::class)->where(['token' => '[A-Za-z0-9]{40}'])->group(function (): void {
    Route::get('/book-now/request/{token}/', [BookingRequestController::class, 'show'])->name('booking-request');
    Route::post('/book-now/request/{token}/', [BookingRequestController::class, 'update']);
});

// Services and blog posts share the top level. Keep this last.
Route::get('/{slug}/', ServiceController::class)->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('service');
