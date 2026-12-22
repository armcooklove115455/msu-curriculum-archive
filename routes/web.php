<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CurriculumController;


Route::get('/', function () {
    return view('welcome');
});

Route::get(
    '/curricula',
    [CurriculumController::class, 'index']
)->name('curricula.index');