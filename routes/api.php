<?php

use App\Http\Controllers\Api\V1\ResourceController;
use App\Http\Middleware\BindCurrentTeam;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('tokens', [ResourceController::class, 'token'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'throttle:60,1', BindCurrentTeam::class, EnsureTeamMembership::class])
        ->prefix('{team}')
        ->group(function () {
            Route::get('clients', [ResourceController::class, 'clients']);
            Route::post('clients', [ResourceController::class, 'storeClient']);
            Route::get('projects', [ResourceController::class, 'projects']);
            Route::get('tasks', [ResourceController::class, 'tasks']);
            Route::get('invoices', [ResourceController::class, 'invoices']);
            Route::post('invoices', [ResourceController::class, 'storeInvoice']);
            Route::post('invoices/{invoice}/payments', [ResourceController::class, 'storePayment']);
        });
});
