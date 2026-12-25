<?php

use App\Http\Controllers\Auth\EmailLoginController;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\CurriculumController;
use Illuminate\Support\Facades\Route;

// Route::get('/documents', function () {
//     return view('documents.index');
// })->name('documents.index');

Route::get('/', [CurriculumController::class, 'publicIndex'])
    ->name('public.curricula.index');

Route::get('/curricula', [CurriculumController::class, 'index'])
    ->name('curricula.index');

Route::get('/documents', function () {
    return view('documents.index');
})->name('documents.index');

Route::view('/login', 'auth.login')
    ->name('login');

Route::get('/auth/google/redirect', [GoogleLoginController::class, 'redirect'])
    ->name('google.redirect');

Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])
    ->name('google.callback');

Route::post('/auth/email/send', [EmailLoginController::class, 'send'])
    ->middleware('throttle:5,1')
    ->name('auth.email.send');

Route::get('/auth/email/verify', [EmailLoginController::class, 'verify'])
    ->middleware('signed')
    ->name('auth.email.verify');

Route::get('/auth/email/status', [EmailLoginController::class, 'status'])
    ->name('auth.email.status');
