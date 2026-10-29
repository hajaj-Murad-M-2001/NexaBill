<?php

use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\StripeCheckoutController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\Webhooks\StripeWebhookController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;

Route::post('/locale', function (\Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'locale' => ['required', 'in:en,ar'],
    ]);

    $request->session()->put('locale', $validated['locale']);

    return redirect()->back();
})->name('locale.switch');

Route::get('/', function () {
    return view('welcome');
});


Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');


Route::middleware('auth')->group(function () {

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    // Plans & Subscriptions
    Route::get('/plans', [PlanController::class, 'index'])
        ->name('plans.index');

    Route::get('/subscriptions', [SubscriptionController::class, 'index'])
        ->name('subscriptions.index');

    Route::post('/subscriptions', [SubscriptionController::class, 'subscribe'])
        ->name('subscriptions.subscribe');

    Route::post('/subscriptions/cancel', [SubscriptionController::class, 'cancel'])
        ->name('subscriptions.cancel');

    Route::post('/subscriptions/resume', [SubscriptionController::class, 'resume'])
        ->name('subscriptions.resume');

    // Stripe Billing Portal
    Route::get('/billing-portal', [SubscriptionController::class, 'customerPortal'])
        ->name('billing.portal');

    // Stripe Checkout
    Route::post('/subscriptions/checkout', [StripeCheckoutController::class, 'checkout'])
        ->name('subscriptions.checkout');

    // Invoices
    Route::get('/subscriptions/invoices', [InvoiceController::class, 'index'])
        ->name('subscriptions.invoices');

    // Projects
    Route::middleware('subscribed')->group(function () {

        Route::get('/projects', [ProjectController::class, 'index'])
            ->name('projects.index');

        Route::post('/projects', [ProjectController::class, 'store'])
            ->middleware('feature.limit:projects_limit')
            ->name('projects.store');

        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])
            ->name('projects.destroy');
    });
});

// Stripe Webhook
Route::post('/stripe/webhook', [
    StripeWebhookController::class,
    'handleWebhook',
]);

require __DIR__.'/auth.php';