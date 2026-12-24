<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CurriculumController;

// Route::get('/documents', function () {
//     return view('documents.index');
// })->name('documents.index');

Route::get('/', [CurriculumController::class, 'publicIndex'])
    ->name('public.curricula.index');

Route::view('/login', 'auth.login')
    ->name('login');

Route::get('/curricula', [CurriculumController::class, 'index'])
    ->name('curricula.index');

Route::get('/documents', function () {
    return view('documents.index');
})->name('documents.index');
