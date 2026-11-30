<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\DashboardAccessController;
use App\Http\Controllers\PermissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::middleware('permission:manage_permissions')
        ->group(function () {
            Route::post(
                '/admin/roles',
                [PermissionController::class, 'createRole']
            )->name('roles.store');

            Route::delete(
                '/admin/roles/{id}',
                [PermissionController::class, 'archiveRole']
            )->name('roles.destroy');

            Route::post(
                '/admin/roles/{id}/restore',
                [PermissionController::class, 'restoreRole']
            )->name('roles.restore');
        });

    Route::middleware('permission:dashboard')
        ->group(function () {
            Route::get(
                '/admin/dashboard/details/{metric}',
                [AdminController::class, 'details']
            )
                ->whereIn('metric', [
                    'visitor',
                    'visits',
                    'reads',
                    'documents',
                ])
                ->name('admin.dashboard.details');

            Route::get(
                '/admin/dashboard/access',
                [DashboardAccessController::class, 'index']
            )->name('admin.dashboard.access');

            Route::middleware('permission:grant_access')
                ->group(function () {
                    Route::put(
                        '/admin/dashboard/access/{id}',
                        [DashboardAccessController::class, 'update']
                    )
                        ->whereNumber('id')
                        ->name('admin.dashboard.access.update');

                    Route::delete(
                        '/admin/dashboard/access/{id}',
                        [DashboardAccessController::class, 'destroy']
                    )
                        ->whereNumber('id')
                        ->name('admin.dashboard.access.destroy');
                });
        });
});