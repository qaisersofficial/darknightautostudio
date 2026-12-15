<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

// Public pages. They use no session and set no cookies: see bootstrap/app.php.
// Addresses end in a slash, as on WordPress; build links with App\Support\Link.

Route::get('/', HomeController::class)->name('home');

foreach (['about', 'contact', 'privacy-policy', 'accessibility'] as $slug) {
    Route::get("/{$slug}/", PageController::class)->defaults('slug', $slug)->name($slug);
}

// Services (and, later, blog posts) share the top level. Keep this last.
Route::get('/{slug}/', ServiceController::class)->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('service');
