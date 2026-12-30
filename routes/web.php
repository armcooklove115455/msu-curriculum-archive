<?php

use App\Http\Controllers\Auth\EmailLoginController;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\CurriculumController;
use App\Http\Controllers\Workspace\GoogleDriveConnectionController;
use App\Http\Controllers\ValidateDataController;
use App\Http\Controllers\Workspace\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('public.curricula.index');
})->name('home');

Route::get('/curricula', [CurriculumController::class, 'publicIndex'])
    ->name('public.curricula.index');

Route::view('/documents', 'documents.index', [
    'isWorkspace' => false,
])->name('public.documents.index');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::get('/login', function () {
    // ผู้ใช้ที่เข้าสู่ระบบแล้วให้ไป Workspace
    if (auth()->check()) {
        return redirect()->route('workspace.curricula.index');
    }

    return view('auth.login');
})->name('login');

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

Route::post('/auth/email/confirm', [EmailLoginController::class, 'confirm'])
    ->name('auth.email.confirm');

Route::post('/auth/email/status', [EmailLoginController::class, 'status'])
    ->name('auth.email.status');

/*
|--------------------------------------------------------------------------
| Workspace Routes
|--------------------------------------------------------------------------
*/

Route::prefix('workspace')
    ->name('workspace.')
    ->middleware(['auth', 'active'])
    ->group(function (): void {

        // Logout
        Route::post('/logout', LogoutController::class)
            ->name('logout');

        Route::get('/', function () {
            return redirect()->route('workspace.curricula.index');
        })->name('index');

        Route::get('/', function () {
            return redirect()->route('workspace.curricula.index');
        })->name('index');

        Route::get('/curricula', [CurriculumController::class, 'index'])
            ->name('curricula.index');

        Route::view('/documents', 'documents.index', [
            'isWorkspace' => true,
        ])->name('documents.index');

        Route::prefix('users')
            ->name('users.')
            ->middleware('can:manage-users')
            ->group(function (): void {

                Route::get('/', [UserController::class, 'index'])
                    ->name('index');

        });
        

        /*
        |--------------------------------------------------------------------------
        | Google Drive Settings Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('settings/google-drive')
            ->name('settings.google-drive.')
            ->middleware('can:manage-google-drive')
            ->group(function (): void {

                Route::get('/', [GoogleDriveConnectionController::class, 'index'])
                    ->name('index');

                Route::get('/connect', [GoogleDriveConnectionController::class, 'redirect'])
                    ->name('connect');

                Route::get('/callback', [GoogleDriveConnectionController::class, 'callback'])
                    ->name('callback');

                Route::delete('/disconnect', [GoogleDriveConnectionController::class, 'disconnect'])
                    ->name('disconnect');

                Route::get('/picker-token', [GoogleDriveConnectionController::class, 'pickerToken'])
                    ->name('picker-token');

                Route::put('/folder', [GoogleDriveConnectionController::class, 'saveFolder'])
                    ->name('folder.update');

                Route::post('/test', [GoogleDriveConnectionController::class, 'test'])
                    ->name('test');
            });

                /*
        |--------------------------------------------------------------------------
        | Validate Data Routes
        |--------------------------------------------------------------------------
        */

        Route::prefix('validate-data')
            ->name('validate-data.')
            ->group(function (): void {

                Route::get('/', [ValidateDataController::class, 'index'])
                    ->name('index');

                Route::post('/resync', [ValidateDataController::class, 'resync'])
                    ->name('resync');

            });
    });
