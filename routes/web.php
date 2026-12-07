<?php

use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\StripeCheckoutController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoicePageController;
use App\Http\Controllers\ManualPaymentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PlatformAdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TeamManagementController;
use App\Http\Controllers\Webhooks\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/locale', function (Request $request) {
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

    Route::get('/teams', [TeamManagementController::class, 'index'])
        ->name('teams.index');

    // Manual PayPal Payment
    Route::post('/subscriptions/manual-payment', [
        ManualPaymentController::class,
        'create',
    ])->name('subscriptions.manual-payment');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');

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

    // Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->name('audit-logs.index');

    // Stripe Billing Portal
    Route::get('/billing-portal', [SubscriptionController::class, 'customerPortal'])
        ->name('billing.portal');

    // Stripe Checkout
    Route::post('/subscriptions/checkout', [StripeCheckoutController::class, 'checkout'])
        ->name('subscriptions.checkout');

    // Invoices
    Route::get('/subscriptions/invoices', [InvoiceController::class, 'index'])
        ->name('subscriptions.invoices');
    Route::get('/invoices', [InvoicePageController::class, 'index'])
        ->name('invoices.index');

    Route::get('/invoices/{invoice}/download', [InvoicePageController::class, 'download'])
        ->name('invoices.download');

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

Route::middleware(['auth', 'platform.admin'])
    ->prefix('platform-admin')
    ->name('platform-admin.')
    ->group(function () {
        Route::get('/', [PlatformAdminController::class, 'index'])
            ->name('dashboard');
        // Manual PayPal Payment Requests
        Route::post('/manual-payments/{manualPaymentRequest}/approve', [
            ManualPaymentController::class,
            'approve',
        ])->name('manual-payments.approve');

        Route::post('/manual-payments/{manualPaymentRequest}/reject', [
            ManualPaymentController::class,
            'reject',
        ])->name('manual-payments.reject');
    });

// Stripe Webhook
Route::post('/stripe/webhook', [
    StripeWebhookController::class,
    'handleWebhook',
]);

require __DIR__.'/auth.php';
