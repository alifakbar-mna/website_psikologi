<?php

use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix('setup')
    ->name('setup.')
    ->group(function () {
        Route::get('/', [SetupController::class, 'index'])
            ->name('index');

        Route::post('/preview', [SetupController::class, 'preview'])
            ->name('preview');

        Route::post('/{batch}/archive', [SetupController::class, 'archive'])
            ->whereUuid('batch')
            ->name('archive');

        Route::post('/{batch}/restore', [SetupController::class, 'restore'])
            ->whereUuid('batch')
            ->name('restore');
    });