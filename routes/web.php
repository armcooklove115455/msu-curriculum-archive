<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\GoogleLoginController;
// use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('login');
});

Route::get('/welcome', function () {
    return view('welcome');
});

Route::get('/auth/google/redirect', [GoogleLoginController::class, 'redirect'])
    ->name('google.redirect');

Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])
    ->name('google.callback');