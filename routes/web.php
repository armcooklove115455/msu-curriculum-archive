<?php

use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\EmailLoginController;
// use App\Http\Controllers\Auth\RegisterController;
// use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\Route;




Route::get('/', function () {
    return view('login');
})->name('login');

Route::get('/welcome', function () {
    return view('welcome');
});

Route::get('/auth/google/redirect', [GoogleLoginController::class, 'redirect'])
    ->name('google.redirect');

Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])
    ->name('google.callback');

    
Route::post('/auth/email/send', [EmailLoginController::class, 'send'])
    ->middleware('throttle:5,1')
    ->name('email.send');

Route::get('/auth/email/waiting', [EmailLoginController::class, 'waiting'])
    ->name('email.waiting');

Route::get('/auth/email/status', [EmailLoginController::class, 'status'])
    ->name('email.status');

Route::get('/auth/email/verify/{token}', [EmailLoginController::class, 'verify'])
    ->middleware('signed')
    ->name('email.verify');

// Route::get('/register', [RegisterController::class, 'create'])
//     ->name('register');

// Route::post('/register', [RegisterController::class, 'store'])
//     ->name('register.store');


