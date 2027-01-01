<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FleetController as AdminFleetController;
use App\Http\Controllers\Admin\ForumController as AdminForumController;
use App\Http\Controllers\Admin\LicenseController as AdminLicenseController;
use App\Http\Controllers\Admin\NoticeController as AdminNoticeController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\SupportTicketController as AdminSupportTicketController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\WebhookController as AdminWebhookController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DeployController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallScriptController;
use App\Http\Controllers\LicenseLookupController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PanelSourceController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\Webhooks\PolarWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/panel.tar.gz', PanelSourceController::class)->name('panel.source');

Route::get('/install.sh', InstallScriptController::class)->name('install.script');

Route::get('/pricing', [PricingController::class, 'index'])->name('pricing');

Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
Route::get('/docs/{page}', [DocsController::class, 'show'])->name('docs.show');

Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/refund-policy', [PageController::class, 'refund'])->name('refund');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');

Route::get('/forum', [ForumController::class, 'index'])->name('forum.index');
Route::get('/forum/create', [ForumController::class, 'create'])->middleware('auth')->name('forum.create');
Route::get('/forum/{thread}', [ForumController::class, 'show'])->name('forum.show');

Route::get('/checkout/{plan:slug}', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout/{plan:slug}', [CheckoutController::class, 'store'])->name('checkout.store');

Route::get('/orders/{orderNumber}', [CheckoutController::class, 'show'])->name('orders.show');
Route::post('/orders/{orderNumber}/pay', [CheckoutController::class, 'pay'])->name('orders.pay');

Route::get('/licenses', [LicenseLookupController::class, 'index'])->name('licenses.index');
Route::get('/licenses/view', [LicenseLookupController::class, 'view'])->name('licenses.view');
Route::post('/licenses', [LicenseLookupController::class, 'show'])->name('licenses.show');
Route::post('/licenses/change-ip', [LicenseLookupController::class, 'changeIp'])->name('licenses.change-ip');
Route::post('/licenses/switch-cycle', [LicenseLookupController::class, 'switchCycle'])->name('licenses.switch-cycle');

Route::post('/webhooks/polar', [PolarWebhookController::class, 'handle'])->name('webhooks.polar');

Route::post('/deploy/run', DeployController::class)->middleware('throttle:10,1')->name('deploy.run');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Forum posting needs a logged-in account. The forum is inside the public
// routes for reading, and the create/reply routes live below.
Route::middleware('auth')->group(function () {
    Route::post('/forum', [ForumController::class, 'store'])->name('forum.store');
    Route::post('/forum/{thread}/replies', [ForumController::class, 'reply'])->name('forum.reply');
});

Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('index');
    Route::get('/licenses', [AccountController::class, 'licenses'])->name('licenses');
    Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
    Route::get('/billing', [AccountController::class, 'billing'])->name('billing');
    Route::post('/billing/portal', [AccountController::class, 'billingPortal'])->name('billing.portal');
    Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
    Route::put('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [AccountController::class, 'updatePassword'])->name('password.update');

    Route::get('/tickets', [SupportTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [SupportTicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [SupportTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [SupportTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/close', [SupportTicketController::class, 'close'])->name('tickets.close');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/export', [AdminOrderController::class, 'export'])->name('orders.export');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/pay', [AdminOrderController::class, 'markPaid'])->name('orders.pay');
        Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/refund', [AdminOrderController::class, 'refund'])->name('orders.refund');
        Route::post('/orders/{order}/sync-polar', [AdminOrderController::class, 'refreshPolar'])->name('orders.sync-polar');
        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('/fleet', [AdminFleetController::class, 'index'])->name('fleet.index');

        Route::get('/notices', [AdminNoticeController::class, 'index'])->name('notices.index');
        Route::post('/notices', [AdminNoticeController::class, 'store'])->name('notices.store');
        Route::post('/notices/{notice}/toggle', [AdminNoticeController::class, 'toggle'])->name('notices.toggle');
        Route::delete('/notices/{notice}', [AdminNoticeController::class, 'destroy'])->name('notices.destroy');

        Route::get('/licenses', [AdminLicenseController::class, 'index'])->name('licenses.index');
        Route::get('/licenses/export', [AdminLicenseController::class, 'export'])->name('licenses.export');
        Route::post('/licenses/sync-subscriptions', [AdminLicenseController::class, 'syncSubscriptions'])->name('licenses.sync-subscriptions');
        Route::get('/licenses/create', [AdminLicenseController::class, 'create'])->name('licenses.create');
        Route::post('/licenses', [AdminLicenseController::class, 'store'])->name('licenses.store');
        Route::get('/licenses/{license}', [AdminLicenseController::class, 'show'])->name('licenses.show');
        Route::post('/licenses/{license}/revoke', [AdminLicenseController::class, 'revoke'])->name('licenses.revoke');
        Route::post('/licenses/{license}/reactivate', [AdminLicenseController::class, 'reactivate'])->name('licenses.reactivate');
        Route::post('/licenses/{license}/extend', [AdminLicenseController::class, 'extend'])->name('licenses.extend');
        Route::post('/licenses/{license}/activations/{activation}/ip', [AdminLicenseController::class, 'changeActivationIp'])->name('licenses.activations.ip');
        Route::delete('/licenses/{license}/activations/{activation}', [AdminLicenseController::class, 'removeActivation'])->name('licenses.activations.destroy');

        Route::get('/plans', [AdminPlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/create', [AdminPlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [AdminPlanController::class, 'store'])->name('plans.store');
        Route::get('/plans/{plan}/edit', [AdminPlanController::class, 'edit'])->name('plans.edit');
        Route::put('/plans/{plan}', [AdminPlanController::class, 'update'])->name('plans.update');
        Route::delete('/plans/{plan}', [AdminPlanController::class, 'destroy'])->name('plans.destroy');
        Route::post('/plans/{plan}/sync-polar', [AdminPlanController::class, 'syncPolar'])->name('plans.sync-polar');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('/forum', [AdminForumController::class, 'index'])->name('forum.index');
        Route::get('/forum/{thread}', [AdminForumController::class, 'show'])->name('forum.show');
        Route::put('/forum/{thread}', [AdminForumController::class, 'update'])->name('forum.update');
        Route::delete('/forum/{thread}', [AdminForumController::class, 'destroy'])->name('forum.destroy');
        Route::delete('/forum/{thread}/replies/{reply}', [AdminForumController::class, 'destroyReply'])->name('forum.replies.destroy');

        Route::get('/tickets', [AdminSupportTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [AdminSupportTicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/reply', [AdminSupportTicketController::class, 'reply'])->name('tickets.reply');
        Route::put('/tickets/{ticket}', [AdminSupportTicketController::class, 'update'])->name('tickets.update');

        Route::get('/settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-email', [AdminSettingController::class, 'sendTestEmail'])->name('settings.test-email');
        Route::post('/settings/test-polar', [AdminSettingController::class, 'testPolar'])->name('settings.test-polar');
        Route::post('/settings/migrate', [AdminSettingController::class, 'runMigrations'])->name('settings.migrate');

        Route::get('/webhooks', [AdminWebhookController::class, 'index'])->name('webhooks.index');
        Route::post('/webhooks/{event}/retry', [AdminWebhookController::class, 'retry'])->name('webhooks.retry');
    });
});
