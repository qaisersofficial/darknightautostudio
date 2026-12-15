<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Public pages. They use no session and set no cookies: see bootstrap/app.php.

Route::get('/', HomeController::class)->name('home');
