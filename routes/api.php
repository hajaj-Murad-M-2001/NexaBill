<?php

use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\StripeCheckoutController;
use App\Http\Controllers\Api\SubscriptionDashboardController;
use App\Http\Controllers\Api\TeamMemberController;
use App\Http\Controllers\Webhooks\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by(
        $request->user()?->id ?: $request->ip()
    );
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
           Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/subscriptions/dashboard', [
        SubscriptionDashboardController::class,
        'index',
    ]);

    Route::post('/subscriptions/cancel', [
        SubscriptionDashboardController::class,
        'cancel',
    ]);

    Route::post('/subscriptions/resume', [
        SubscriptionDashboardController::class,
        'resume',
    ]);

    Route::post('/subscriptions/checkout', [
        StripeCheckoutController::class,
        'checkout',
    ]);

    Route::get('/subscriptions/invoices', [
        InvoiceController::class,
        'index',
    ]);

    Route::prefix('teams/{team}')->group(function () {
        Route::get('/members', [
            TeamMemberController::class,
            'index',
        ]);

        Route::post('/members', [
            TeamMemberController::class,
            'store',
        ]);

        Route::patch('/members/{user}', [
            TeamMemberController::class,
            'update',
        ]);

        Route::delete('/members/{user}', [
            TeamMemberController::class,
            'destroy',
        ]);
    });

    Route::post('/teams/{team}/transfer-ownership', [
        TeamMemberController::class,
        'transferOwnership',
    ]);

    
});
