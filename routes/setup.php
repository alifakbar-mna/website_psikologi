<?php

use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix('setup')
    ->name('setup.')
    ->group(function () {
        Route::get(
            '/',
            [SetupController::class, 'index']
        )->name('index');

        Route::post(
            '/clean',
            [SetupController::class, 'clean']
        )->name('clean');
    });