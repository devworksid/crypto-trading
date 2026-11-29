<?php

use App\Http\Controllers\Admin\AdjustmentHistoryController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DepositController;
use App\Http\Controllers\Admin\FastTradeController as AdminFastTradeController;
use App\Http\Controllers\Admin\KycController as AdminKycController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\PaymentMethodController as AdminPaymentMethodController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WithdrawalController as AdminWithdrawalController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ChatAttachmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StorageFileController;
use App\Http\Controllers\User\ChatController as UserChatController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\DepositController as UserDepositController;
use App\Http\Controllers\User\FastTradeController;
use App\Http\Controllers\User\KycController;
use App\Http\Controllers\User\MarketController;
use App\Http\Controllers\User\NotificationController;
use App\Http\Controllers\User\TradeController;
use App\Http\Controllers\User\WalletController;
use App\Http\Controllers\User\WithdrawalController as UserWithdrawalController;
use App\Http\Controllers\User\SettingsController as UserSettingsController;
use App\Http\Controllers\User\WithdrawalPasswordController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

// Uploaded files from storage/app/public. Both /storage/ and /files/ are kept
// (production blocks /storage/); see StorageFileController for the path and
// privacy rules. KYC, deposit, withdrawal and chat files only go through
// /secure-files/, which AdminSessionFallback authenticates for both the user
// and the /admin session cookie.
Route::get('/storage/{path}', [StorageFileController::class, 'public'])->where('path', '.*')->name('storage.file');
Route::get('/files/{path}', [StorageFileController::class, 'public'])->where('path', '.*')->name('files.serve');
Route::middleware('chat.attachment.auth')
    ->get('/secure-files/{path}', [StorageFileController::class, 'secure'])
    ->where('path', '.*')
    ->name('files.secure');

Route::get('/', function () {
    return view('landing');
})->name('landing');

// Public market page, reached from the landing page's "Pasar" nav item and
// CTAs. Deliberately separate from the authenticated /market dashboard
// below (role:user only) — guests get real-time prices via the same
// TradingView widgets already used on the landing page, no auth required.
Route::get('/pasar', function () {
    return view('pasar');
})->name('pasar');

// Public trading showcase — trading-focused content (chart, order book
// preview, trading panel preview) for guests. Distinct from the
// authenticated /trade flow (role:user, TradeController) below: no real
// orders are placed here, it only previews the experience and funnels
// guests toward registration.
Route::get('/trading', function () {
    return view('trading');
})->name('trading');

// Public feature showcase — explains what the platform offers before a
// guest registers. Purely presentational (no user-scoped data), same
// pattern as /pasar and /trading above.
Route::get('/fitur', function () {
    return view('fitur');
})->name('fitur');

// Public step-by-step walkthrough of how the platform is used, from
// account creation to monitoring a portfolio. Same guest-page pattern as
// /pasar, /trading, and /fitur above.
Route::get('/cara-kerja', function () {
    return view('cara-kerja');
})->name('cara-kerja');

// Market quotes are the same public-style data for every role (not
// user-specific), so they live outside the role:user group — the topbar
// price ticker polls these from both the admin and user layouts.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/market/quotes', [MarketController::class, 'quotes'])->name('market.quotes');
    Route::get('/market/{symbol}/quote', [MarketController::class, 'quote'])->name('market.quote');
    Route::get('/market/{symbol}/order-book', [MarketController::class, 'orderBook'])->name('market.order-book');
});

// Mirrors the routes above, under /admin so SwitchAdminSessionCookie
// (bootstrap/app.php) routes the ticker's poll requests to 'admin-session'
// on admin pages — without this, the topbar ticker on /admin/* pages would
// poll the plain /market/quotes above using the regular 'laravel-session'
// cookie, which has no admin auth in it, so every poll 401s and
// window.startPolling's 401-handling reloads the whole page every second.
Route::middleware(['auth', 'verified'])->prefix('admin')->group(function () {
    Route::get('/market/quotes', [MarketController::class, 'quotes'])->name('admin.market.quotes');
    Route::get('/market/{symbol}/quote', [MarketController::class, 'quote'])->name('admin.market.quote');
});

// Same story as the market quotes mirror above: Echo's private-channel
// subscriptions on /admin/* pages POST to this auth endpoint using the
// 'admin-session' cookie (SwitchAdminSessionCookie, bootstrap/app.php), so
// the default /broadcasting/auth (regular 'laravel-session' cookie) would
// never see an authenticated admin. Both mirrors share routes/channels.php.
Broadcast::routes(['prefix' => 'admin', 'middleware' => ['web']]);

Route::middleware('chat.attachment.auth')->get('/chat/attachments/{chatMessage}', [ChatAttachmentController::class, 'stream'])->name('chat.attachments.stream');

Route::middleware(['auth', 'verified', 'role:user', 'account.active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/kyc', [KycController::class, 'show'])->name('kyc.show');
    Route::post('/kyc', [KycController::class, 'store'])->name('kyc.store');

    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::get('/wallet/value', [WalletController::class, 'value'])->name('wallet.value');
    Route::get('/wallet/chart', [WalletController::class, 'chart'])->name('wallet.chart');

    Route::get('/deposits', [UserDepositController::class, 'index'])->name('deposits.index');
    Route::post('/deposits', [UserDepositController::class, 'store'])
        ->middleware('kyc.verified:deposit')
        ->name('deposits.store');

    Route::get('/market', [MarketController::class, 'index'])->name('market.index');
    Route::get('/market/{symbol}', [MarketController::class, 'show'])->name('market.show');
    Route::get('/market/{symbol}/candles', [MarketController::class, 'candles'])->name('market.candles');

    Route::get('/trades', [TradeController::class, 'index'])->name('trades.index');
    Route::post('/trade', [TradeController::class, 'store'])
        ->middleware('kyc.verified:trading')
        ->name('trade.store');

    Route::get('/withdrawals', [UserWithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::post('/withdrawals', [UserWithdrawalController::class, 'store'])
        ->middleware('kyc.verified:withdrawal')
        ->name('withdrawals.store');

    Route::get('/fast-trading', [FastTradeController::class, 'index'])->name('fast-trading.index');
    Route::post('/fast-trading', [FastTradeController::class, 'store'])
        ->middleware('kyc.verified:trading')
        ->name('fast-trading.store');
    Route::get('/fast-trading/payouts/pending', [FastTradeController::class, 'pendingPayouts'])->name('fast-trading.payouts.pending');
    Route::get('/fast-trading/statuses', [FastTradeController::class, 'statuses'])->name('fast-trading.statuses');
    Route::get('/fast-trading/candles/{symbol}', [FastTradeController::class, 'candles'])
        ->where('symbol', '[A-Za-z0-9]{1,15}')
        ->name('fast-trading.candles');
    Route::get('/fast-trading/{fastTrade}/status', [FastTradeController::class, 'status'])->name('fast-trading.status');

    // Polled by the floating chat widget (layouts/users.blade.php) — not
    // tied to /deposits specifically, any page can open it.
    Route::get('/chat', [UserChatController::class, 'show'])->name('chat.show');
    Route::get('/chat/unread', [UserChatController::class, 'unread'])->name('chat.unread');
    Route::post('/chat', [UserChatController::class, 'store'])->name('chat.store');
    Route::put('/chat/{chatMessage}', [UserChatController::class, 'update'])->name('chat.update');
    Route::delete('/chat/{chatMessage}', [UserChatController::class, 'destroy'])->name('chat.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/settings', [UserSettingsController::class, 'index'])->name('settings.index');
    Route::patch('/settings/profile', [UserSettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/password', [UserSettingsController::class, 'updatePassword'])->name('settings.password.update');
    Route::put('/settings/withdrawal-password', [UserSettingsController::class, 'updateWithdrawalPassword'])->name('settings.withdrawal-password.update');
});

// Admin logs in through the same /login page as everyone else —
// AuthenticatedSessionController::store() detects the admin role after
// authenticating and migrates that login onto its own 'admin-session'
// cookie, so it needs its own logout route (scoped to /admin/*, which
// SwitchAdminSessionCookie — bootstrap/app.php — routes to that cookie).
Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('admin.logout');

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('admin.notifications.index');
        Route::post('/notifications/read-all', [AdminNotificationController::class, 'readAll'])->name('admin.notifications.readAll');
        Route::post('/notifications/{notification}/read', [AdminNotificationController::class, 'read'])->name('admin.notifications.read');

        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('admin.users.show');
        Route::post('/users/{user}/freeze', [UserController::class, 'freeze'])->name('admin.users.freeze');
        Route::post('/users/{user}/unfreeze', [UserController::class, 'unfreeze'])->name('admin.users.unfreeze');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('admin.users.reset-password');
        Route::post('/users/{user}/reset-withdrawal-password', [UserController::class, 'resetWithdrawalPassword'])->name('admin.users.reset-withdrawal-password');
        Route::post('/users/{user}/adjust-balance', [UserController::class, 'adjustBalance'])->name('admin.users.adjust-balance');

        Route::get('/adjustment-history', [AdjustmentHistoryController::class, 'index'])->name('admin.adjustment-history.index');

        Route::get('/deposits', [DepositController::class, 'index'])->name('admin.deposits.index');
        Route::get('/deposits/{deposit}', [DepositController::class, 'show'])->name('admin.deposits.show');
        Route::post('/deposits/{deposit}/approve', [DepositController::class, 'approve'])->name('admin.deposits.approve');
        Route::post('/deposits/{deposit}/reject', [DepositController::class, 'reject'])->name('admin.deposits.reject');

        Route::get('/kyc', [AdminKycController::class, 'index'])->name('admin.kyc.index');
        Route::get('/kyc/{kyc}', [AdminKycController::class, 'show'])->name('admin.kyc.show');
        Route::post('/kyc/{kyc}/approve', [AdminKycController::class, 'approve'])->name('admin.kyc.approve');
        Route::post('/kyc/{kyc}/reject', [AdminKycController::class, 'reject'])->name('admin.kyc.reject');

        Route::get('/withdrawals', [AdminWithdrawalController::class, 'index'])->name('admin.withdrawals.index');
        Route::get('/withdrawals/{withdrawal}', [AdminWithdrawalController::class, 'show'])->name('admin.withdrawals.show');
        Route::post('/withdrawals/{withdrawal}/approve', [AdminWithdrawalController::class, 'approve'])->name('admin.withdrawals.approve');
        Route::post('/withdrawals/{withdrawal}/reject', [AdminWithdrawalController::class, 'reject'])->name('admin.withdrawals.reject');
        Route::post('/withdrawals/{withdrawal}/complete', [AdminWithdrawalController::class, 'complete'])->name('admin.withdrawals.complete');

        Route::get('/fast-trades', [AdminFastTradeController::class, 'index'])->name('admin.fast-trades.index');
        Route::get('/fast-trades/{fastTrade}', [AdminFastTradeController::class, 'show'])->name('admin.fast-trades.show');
        Route::post('/fast-trades/{fastTrade}/confirm-payout', [AdminFastTradeController::class, 'confirmPayout'])->name('admin.fast-trades.confirm-payout');
        Route::post('/fast-trades/{fastTrade}/reject-payout', [AdminFastTradeController::class, 'rejectPayout'])->name('admin.fast-trades.reject-payout');

        Route::get('/payment-methods', [AdminPaymentMethodController::class, 'index'])->name('admin.payment-methods.index');
        Route::get('/payment-methods/create', [AdminPaymentMethodController::class, 'create'])->name('admin.payment-methods.create');
        Route::post('/payment-methods', [AdminPaymentMethodController::class, 'store'])->name('admin.payment-methods.store');
        Route::get('/payment-methods/{paymentMethod}/edit', [AdminPaymentMethodController::class, 'edit'])->name('admin.payment-methods.edit');
        Route::put('/payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'update'])->name('admin.payment-methods.update');
        Route::delete('/payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'destroy'])->name('admin.payment-methods.destroy');

        Route::get('/chat', [AdminChatController::class, 'index'])->name('admin.chat.index');
        Route::get('/chat-list', [AdminChatController::class, 'list'])->name('admin.chat.list');
        Route::get('/chat/{conversation}', [AdminChatController::class, 'show'])->name('admin.chat.show');
        Route::get('/chat/{conversation}/messages', [AdminChatController::class, 'messages'])->name('admin.chat.messages');
        Route::post('/chat/{conversation}/messages', [AdminChatController::class, 'store'])->name('admin.chat.messages.store');
        Route::put('/chat/{conversation}/messages/{chatMessage}', [AdminChatController::class, 'update'])->name('admin.chat.messages.update');
        Route::delete('/chat/{conversation}/messages/{chatMessage}', [AdminChatController::class, 'destroy'])->name('admin.chat.messages.destroy');
        Route::post('/chat/{conversation}/close', [AdminChatController::class, 'close'])->name('admin.chat.close');
        Route::get('/users/{user}/chat', [AdminChatController::class, 'byUser'])->name('admin.chat.by-user');

        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('admin.settings.index');
        Route::put('/settings', [AdminSettingsController::class, 'update'])->name('admin.settings.update');
        Route::get('/settings/profile', [AdminSettingsController::class, 'profile'])->name('admin.settings.profile');
        Route::patch('/settings/profile', [AdminSettingsController::class, 'updateProfile'])->name('admin.settings.profile.update');
        Route::get('/settings/password', [AdminSettingsController::class, 'password'])->name('admin.settings.password');
        Route::put('/settings/password', [AdminSettingsController::class, 'updatePassword'])->name('admin.settings.password.update');
        Route::get('/settings/sidebar', [AdminSettingsController::class, 'sidebar'])->name('admin.settings.sidebar');
        Route::put('/settings/sidebar', [AdminSettingsController::class, 'updateSidebar'])->name('admin.settings.sidebar.update');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::put('/withdrawal-password', [WithdrawalPasswordController::class, 'update'])->name('withdrawal-password.update');
});

require __DIR__.'/auth.php';
