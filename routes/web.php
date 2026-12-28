<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\ClientDashboardController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', ['plans' => \App\Models\Plan::where('is_active', true)->get()]);
});

Route::get('/dashboard', [ClientDashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'servers.lock'])->group(function () {
    Route::get('/invoices', [\App\Http\Controllers\InvoiceController::class, 'mine'])->name('client.invoices');
    Route::get('/invoices/{invoice}', [\App\Http\Controllers\InvoiceController::class, 'mineShow'])->name('client.invoices.show');
    Route::post('/invoices/{invoice}/paypal', [\App\Http\Controllers\InvoiceController::class, 'pay'])->name('client.invoices.pay');
    Route::get('/invoices/{invoice}/paypal', [\App\Http\Controllers\InvoiceController::class, 'paid'])->name('client.invoices.paid');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/checkout/{plan}', [ClientDashboardController::class, 'checkout'])->name('client.checkout');
    Route::get('/checkout', function () { return redirect()->route('dashboard'); })->name('client.checkout.redirect');
    Route::post('/checkout', [ClientDashboardController::class, 'processCheckout'])->middleware('throttle:10,1')->name('client.checkout.process');
    Route::get('/subscription/{subscription}', [ClientDashboardController::class, 'show'])->name('client.subscription.show');
    Route::get('/subscription/{subscription}/progress', function (\App\Models\Subscription $subscription) {
        abort_unless(auth()->user()->is_admin || $subscription->user_id === auth()->id(), 404);

        return response()->json(\App\Support\Provisioning::progress($subscription));
    })->name('subscription.progress');
    Route::post('/subscription/{subscription}/change-password', [ClientDashboardController::class, 'changePassword'])->name('client.subscription.changePassword');
    Route::post('/subscription/{subscription}/change-db-password', [ClientDashboardController::class, 'changeDbPassword'])->name('client.subscription.changeDbPassword');
    Route::post('/subscription/{subscription}/change-wp-password', [ClientDashboardController::class, 'changeWpPassword'])->name('client.subscription.changeWpPassword');
    Route::post('/subscription/{subscription}/request-delete', [ClientDashboardController::class, 'requestDelete'])->name('client.subscription.requestDelete');
});

// Admin Routes
Route::prefix('admin')->middleware(['auth', 'admin', 'servers.lock'])->name('admin.')->group(function () {
    Route::get('search', \App\Http\Controllers\GlobalSearchController::class)->name('search');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/mrr', [DashboardController::class, 'mrr'])->name('mrr');
    Route::post('servers/zones', [ServerController::class, 'zones'])->name('servers.zones');
    Route::post('servers/{server}/test', [ServerController::class, 'test'])->name('servers.test');
    Route::post('servers/{server}/wildcard', [ServerController::class, 'wildcard'])->name('servers.wildcard');
    Route::resource('servers', ServerController::class);
    Route::post('servers/{server}/make-default', [ServerController::class, 'makeDefault'])->name('servers.makeDefault');
    Route::resource('plans', PlanController::class);
    Route::get('subscriptions/create', [SubscriptionController::class, 'create'])->name('subscriptions.create');
    Route::post('subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('subscriptions/{subscription}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::get('subscriptions/{subscription}/edit', [SubscriptionController::class, 'edit'])->name('subscriptions.edit');
    Route::put('subscriptions/{subscription}', [SubscriptionController::class, 'update'])->name('subscriptions.update');
    Route::delete('subscriptions/{subscription}', [SubscriptionController::class, 'destroy'])->name('subscriptions.destroy');
    Route::post('subscriptions/{subscription}/password', [SubscriptionController::class, 'password'])->name('subscriptions.password');
    Route::post('subscriptions/{subscription}/suspend', [SubscriptionController::class, 'suspend'])->name('subscriptions.suspend');
    Route::post('subscriptions/{subscription}/unsuspend', [SubscriptionController::class, 'unsuspend'])->name('subscriptions.unsuspend');
    Route::post('subscriptions/bulk-delete', [SubscriptionController::class, 'bulkDestroy'])->name('subscriptions.bulkDestroy');
    Route::post('clients/bulk-delete', [ClientController::class, 'bulkDestroy'])->name('clients.bulkDestroy');
    Route::post('clients/store-ajax', [ClientController::class, 'storeAjax'])->name('clients.store.ajax');
    Route::get('clients/search', [ClientController::class, 'search'])->name('clients.search');
    Route::get('api/servers/{server}', [SubscriptionController::class, 'getServerDetails'])->name('api.servers.details');
    Route::get('api/servers/{server}/clients', [SubscriptionController::class, 'getClientsByServer'])->name('api.servers.clients');
    Route::resource('clients', ClientController::class);
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('license', [\App\Http\Controllers\LicenseController::class, 'index'])->name('license');
        Route::post('license', [\App\Http\Controllers\LicenseController::class, 'activate'])->name('license.activate');
        Route::post('license/check', [\App\Http\Controllers\LicenseController::class, 'refresh'])->name('license.refresh');
        Route::post('license/remove', [\App\Http\Controllers\LicenseController::class, 'remove'])->name('license.remove');
        Route::get('updates', [\App\Http\Controllers\UpdateController::class, 'index'])->name('updates');
        Route::post('updates', [\App\Http\Controllers\UpdateController::class, 'save'])->name('updates.save');
        Route::post('updates/run', [\App\Http\Controllers\UpdateController::class, 'run'])->name('updates.run');
        Route::get('general', [SettingController::class, 'general'])->name('general');
        Route::get('automation', [\App\Http\Controllers\AutomationController::class, 'index'])->name('automation');
        Route::get('automation/preview', [\App\Http\Controllers\AutomationController::class, 'preview'])->name('automation.preview');
        Route::post('automation', [\App\Http\Controllers\AutomationController::class, 'save'])->name('automation.save');
        Route::post('automation/{notice}/resend', [\App\Http\Controllers\AutomationController::class, 'resend'])->name('automation.resend');
        Route::get('smtp', [SettingController::class, 'smtp'])->name('smtp');
        Route::get('cloudflare', [SettingController::class, 'cloudflare'])->name('cloudflare');
        Route::get('payments', [SettingController::class, 'payments'])->name('payments');
        Route::get('templates', [SettingController::class, 'templates'])->name('templates');
        Route::post('update', [SettingController::class, 'update'])->name('update');
        Route::post('smtp/test', [SettingController::class, 'testSmtp'])->name('smtp.test');
        Route::post('homepage', [SettingController::class, 'updateHomepage'])->name('updateHomepage');
        Route::post('suspended', [SettingController::class, 'updateSuspended'])->name('updateSuspended');
    });
    Route::get('invoices', [\App\Http\Controllers\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/create', [\App\Http\Controllers\InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('invoices', [\App\Http\Controllers\InvoiceController::class, 'store'])->name('invoices.store');
    Route::post('invoices/generate', [\App\Http\Controllers\InvoiceController::class, 'generate'])->name('invoices.generate');
    Route::get('invoices/{invoice}', [\App\Http\Controllers\InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('invoices/{invoice}/remind', [\App\Http\Controllers\InvoiceController::class, 'remind'])->name('invoices.remind');
    Route::post('invoices/{invoice}/status', [\App\Http\Controllers\InvoiceController::class, 'status'])->name('invoices.status');
    Route::get('sync-hosts', [SubscriptionController::class, 'syncForm'])->name('subscriptions.sync');
    Route::post('sync-hosts', [SubscriptionController::class, 'syncAction'])->name('subscriptions.sync.action');
    Route::post('sync-hosts/all', [SubscriptionController::class, 'syncAll'])->name('subscriptions.sync.all');
});


// Payment Gateway Webhooks (no CSRF, no auth required)
Route::post('/webhooks/clientspace', function (\Illuminate\Http\Request $request) {
    abort_unless(config('clientspace.gifts') && ! config('clientspace.demo'), 404);
    try {
        $result = \App\Support\License::receive((string) $request->input('token'));
    } catch (\Throwable $e) {
        report($e);
        $result = 'failed';
    }

    return response()->json(['result' => $result], in_array($result, ['active', 'removed'], true) ? 200 : 422);
})->middleware('throttle:10,1');
Route::post('/webhooks/paypal',      [App\Http\Controllers\SettingController::class, 'webhookPaypal']);
require __DIR__.'/auth.php';


