<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\OrderCancellationController;
use App\Http\Controllers\OrderAddonController;
use App\Http\Controllers\EarningsController;
use App\Http\Controllers\AdminWithdrawController;
use App\Http\Controllers\RatingController;

Route::get('/', function () {
    return view('welcome');
})->name('landing');

Route::view('/faq', 'faq')->name('faq');
Route::view('/syarat-ketentuan', 'terms')->name('terms');
Route::view('/kebijakan-privasi', 'privacy')->name('privacy');
Route::view('/tentang-kami', 'about')->name('about');

// Live Autocomplete Place, Merchant, and Product Search
Route::get('/api/search-places', [\App\Http\Controllers\Customer\SearchController::class, 'searchPlaces'])->name('api.search.places');
Route::get('/api/search-products', [\App\Http\Controllers\Customer\SearchController::class, 'searchProducts'])->name('api.search.products');

// CSRF Token refresh endpoint untuk SPA / AJAX polling & auto-retry
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()]);
})->name('csrf.token');

// Web Push Notifications API (PWA Mobile Push)
Route::get('/api/push/public-key', [\App\Http\Controllers\PushSubscriptionController::class, 'getPublicKey'])->name('api.push.public_key');
Route::post('/api/push/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'subscribe'])->name('api.push.subscribe');
Route::post('/api/push/unsubscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'unsubscribe'])->name('api.push.unsubscribe');
Route::post('/api/push/test', [\App\Http\Controllers\PushSubscriptionController::class, 'testPush'])->name('api.push.test');

// Public Read-Only Receipt / Nota Transaksi (Dapat diakses penerima tanpa login melalui token)
Route::get('/orders/receipt/{order}', [DashboardController::class, 'publicOrderReceipt'])->name('orders.public_receipt');

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Admin Auth Routes
Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// Dashboard Routes (protected by role-based auth middleware)
Route::middleware('auth:customer')->group(function () {
    Route::get('/customer/dashboard', [DashboardController::class, 'customerDashboard'])->name('customer.dashboard');
    Route::get('/customer/orders/create', [DashboardController::class, 'customerCreateOrder'])->name('customer.orders.create');
    Route::get('/customer/booking', [DashboardController::class, 'customerBookingView'])->name('customer.booking');
    Route::post('/customer/jastiper/{id}/favorite', [DashboardController::class, 'customerToggleFavorite'])->name('customer.jastiper.favorite');
    Route::get('/customer/jastiper/{id}/availability', [DashboardController::class, 'customerJastiperAvailability'])->name('customer.jastiper.availability');
    Route::get('/customer/activity', [DashboardController::class, 'customerActivity'])->name('customer.activity');
    Route::get('/customer/chats', [DashboardController::class, 'customerChats'])->name('customer.chats');
    Route::post('/customer/chats/mark-all-read', [DashboardController::class, 'customerMarkAllChatsRead'])->name('customer.chats.mark-all-read');
    Route::get('/customer/profile', [DashboardController::class, 'customerProfile'])->name('customer.profile');
    Route::put('/customer/profile', [DashboardController::class, 'updateCustomerProfile'])->name('customer.profile.update');
    Route::get('/customer/address', [DashboardController::class, 'customerAddress'])->name('customer.address');
    Route::post('/customer/address', [DashboardController::class, 'saveCustomerAddress'])->name('customer.address.save');
    Route::post('/customer/address/delete/{id}', [DashboardController::class, 'deleteCustomerAddress'])->name('customer.address.delete');
    Route::delete('/customer/address/{id}', [DashboardController::class, 'deleteCustomerAddress'])->name('customer.address.destroy');
    Route::get('/customer/security', [DashboardController::class, 'customerSecurity'])->name('customer.security');
    Route::put('/customer/security/password', [DashboardController::class, 'updateCustomerPassword'])->name('customer.security.password');
    Route::post('/customer/location', [\App\Http\Controllers\Customer\LocationController::class, 'update'])->name('customer.location.update');

    // ===== Bidding & Deal (Halaman Tawaran & Deal) =====
    // Catalog / GoFood & GoMart Routes
    Route::get('/customer/search', [\App\Http\Controllers\Customer\SearchController::class, 'index'])->name('customer.search');
    Route::get('/customer/search/live', [\App\Http\Controllers\Customer\SearchController::class, 'liveSearch'])->name('customer.search.live');
    Route::get('/customer/food', [\App\Http\Controllers\Customer\MerchantController::class, 'food'])->name('customer.food');
    Route::get('/customer/food/index', [\App\Http\Controllers\Customer\MerchantController::class, 'food'])->name('customer.food.index');
    Route::get('/customer/food/sekitarmu', [\App\Http\Controllers\Customer\MerchantController::class, 'nearby'])->name('customer.food.nearby');
    Route::get('/customer/mart', [\App\Http\Controllers\Customer\MerchantController::class, 'mart'])->name('customer.mart');
    Route::get('/customer/merchant/{merchant}', [\App\Http\Controllers\Customer\MerchantController::class, 'show'])->name('customer.merchant.show');
    
    // Cart Routes
    Route::get('/customer/cart', [\App\Http\Controllers\Customer\CartController::class, 'index'])->name('customer.cart.index');
    Route::match(['get', 'post'], '/customer/cart/add/{product}', [\App\Http\Controllers\Customer\CartController::class, 'add'])->name('customer.cart.add');
    Route::post('/customer/cart/checkout', [\App\Http\Controllers\Customer\CartController::class, 'checkout'])->name('customer.cart.checkout');
    Route::post('/customer/cart/calculate-route', [\App\Http\Controllers\Customer\CartController::class, 'calculateRoute'])->name('customer.cart.calculate-route');
    Route::post('/customer/cart/update-qty/{cartItem}', [\App\Http\Controllers\Customer\CartController::class, 'updateQuantity'])->name('customer.cart.update-qty');
    Route::delete('/customer/cart/remove/{cartItem}', [\App\Http\Controllers\Customer\CartController::class, 'remove'])->name('customer.cart.remove');
    Route::delete('/customer/cart/clear', [\App\Http\Controllers\Customer\CartController::class, 'clear'])->name('customer.cart.clear');
    
    Route::get('/customer/orders/active-feed', [DashboardController::class, 'customerActiveOrdersFeed'])->name('customer.orders.active-feed');
    Route::get('/customer/notifications/live', [DashboardController::class, 'customerLiveNotifications'])->name('customer.notifications.live');
    Route::get('/customer/orders/{id}', [DashboardController::class, 'customerOrderDetail'])->name('customer.orders.show');
    Route::get('/customer/orders/{id}/invoice', [DashboardController::class, 'customerOrderInvoice'])->name('customer.orders.invoice');
    Route::post('/customer/offers/{id}/accept', [DashboardController::class, 'customerAcceptOffer'])->name('customer.offers.accept');
    Route::post('/customer/orders/{id}/expand-radius', [DashboardController::class, 'customerExpandOrderRadius'])->name('customer.orders.expand-radius');
    Route::post('/customer/orders/{id}/cancel', [OrderCancellationController::class, 'cancelOrder'])->name('customer.orders.cancel');
    Route::post('/customer/orders/{id}/confirm', [DashboardController::class, 'customerConfirmDelivery'])->name('customer.orders.confirmation');
    Route::get('/customer/orders/{id}/report', [\App\Http\Controllers\OrderReportController::class, 'create'])->name('customer.orders.report');
    Route::get('/customer/orders/{id}/report-status', [\App\Http\Controllers\OrderReportController::class, 'status'])->name('customer.orders.report.status');
    Route::post('/customer/orders/{id}/report', [\App\Http\Controllers\OrderReportController::class, 'store'])->name('customer.orders.report.store');

    // ===== Chat Personal per Order =====
    Route::post('/customer/orders/{id}/chat', [ChatController::class, 'send'])->name('customer.orders.chat.send');
    Route::get('/customer/orders/{id}/chat', [ChatController::class, 'history'])->name('customer.orders.chat.history');
    Route::post('/customer/orders/{id}/addon', [OrderAddonController::class, 'requestAddon'])->name('customer.orders.addon.request');
    Route::post('/customer/orders/{id}/addon/{addon_id}/pay', [OrderAddonController::class, 'payAddon'])->name('customer.orders.addon.pay');
    Route::get('/customer/price-adjustments/{id}', [\App\Http\Controllers\OrderPriceAdjustmentController::class, 'show'])->name('customer.price-adjustments.show');
    Route::post('/customer/price-adjustments/{id}/respond', [\App\Http\Controllers\OrderPriceAdjustmentController::class, 'respond'])->name('customer.price-adjustments.respond');

    // ===== Live Chat Bantuan Admin (Customer Support) =====
    Route::get('/customer/support-chat', [\App\Http\Controllers\Customer\CustomerSupportChatController::class, 'index'])->name('customer.support.chat');
    Route::get('/customer/support-chat/messages', [\App\Http\Controllers\Customer\CustomerSupportChatController::class, 'fetchMessages'])->name('customer.support.messages');
    Route::post('/customer/support-chat/send', [\App\Http\Controllers\Customer\CustomerSupportChatController::class, 'sendMessage'])->name('customer.support.send');

    // ===== Pembayaran Wajib (Virtual Escrow) — Tahap 3 & 5 =====
    Route::get('/customer/orders/{id}/payment', [PaymentController::class, 'page'])->name('customer.orders.payment.page');
    Route::post('/customer/orders/{id}/payment/method', [PaymentController::class, 'selectMethod'])->name('customer.orders.payment.method');
    Route::post('/customer/orders/{id}/payment/wallet-pay', [PaymentController::class, 'payWithWallet'])->name('customer.orders.payment.wallet-pay');
    Route::post('/customer/orders/{id}/payment/upload-proof', [PaymentController::class, 'uploadProof'])->name('customer.orders.payment.upload-proof');
    Route::post('/customer/orders/{id}/payment/cancel', [PaymentController::class, 'cancel'])->name('customer.orders.payment.cancel');
    Route::get('/customer/orders/{id}/payment/status', [PaymentController::class, 'status'])->name('customer.orders.payment.status');

    // ===== E-Wallet =====
    Route::get('/customer/wallet', function() {
        return view('customer.wallet');
    })->name('customer.wallet');
    Route::get('/customer/wallet/topup/{id}/invoice', [DashboardController::class, 'customerTopupInvoice'])->name('customer.wallet.topup.invoice');
    Route::get('/customer/wallet/pay-topup/{id}', function($id) {
        $topup = \App\Models\Topup::findOrFail($id);
        if ($topup->wallet->owner_id !== auth()->guard('customer')->id()) {
            abort(403);
        }
        return view('customer.pay-topup', compact('topup'));
    })->name('customer.wallet.pay_topup');

    // ===== Rating & Review (Sprint 8 Bagian 1) =====
    Route::get('/customer/orders/{id}/rating', [RatingController::class, 'showForm'])->name('customer.orders.rating.form');
    Route::post('/customer/orders/{id}/rating', [RatingController::class, 'store'])->name('customer.orders.rating.store');
});

Route::middleware('auth:jastiper')->group(function () {
    Route::get('/jastiper/dashboard', [DashboardController::class, 'jastiperDashboard'])->name('jastiper.dashboard');
    Route::get('/jastiper/verification', [DashboardController::class, 'jastiperVerification'])->name('jastiper.verification');
    Route::get('/jastiper/area', [DashboardController::class, 'jastiperArea'])->name('jastiper.area');
    Route::post('/jastiper/checkin', [DashboardController::class, 'jastiperCheckin'])->name('jastiper.checkin');
    Route::post('/jastiper/location', [DashboardController::class, 'jastiperUpdateLocation'])->name('jastiper.location.update');
    Route::post('/jastiper/gps-status', [DashboardController::class, 'jastiperUpdateGpsStatus'])->name('jastiper.gps-status.update');
    Route::post('/jastiper/orders/{id}/direct-accept', [DashboardController::class, 'jastiperDirectAccept'])->name('jastiper.orders.direct-accept');
    Route::post('/jastiper/orders/{id}/direct-reject', [DashboardController::class, 'jastiperDirectReject'])->name('jastiper.orders.direct-reject');
    Route::post('/jastiper/toggle-status', [DashboardController::class, 'jastiperToggleStatus'])->name('jastiper.toggle-status');

    // ===== Bagian 3: Halaman Feed Request (radius + kategori + multi-order) =====
    Route::post('/jastiper/work-status', [DashboardController::class, 'jastiperUpdateWorkStatus'])->name('jastiper.work-status.update');
    Route::get('/jastiper/orders/feed', [DashboardController::class, 'jastiperOrderFeed'])->name('jastiper.orders.feed');

    // ===== Bidding & Deal (Halaman Tawaran & Deal) =====
    Route::post('/jastiper/orders/{id}/offer', [DashboardController::class, 'jastiperSubmitOffer'])->name('jastiper.orders.offer');
    Route::post('/jastiper/orders/multi-offer', [DashboardController::class, 'jastiperMultiSubmitOffer'])->name('jastiper.orders.multi-offer');
    Route::post('/jastiper/orders/{id}/start-process', [DashboardController::class, 'jastiperStartProcessOrder'])->name('jastiper.orders.start-process');
    Route::post('/jastiper/orders/{id}/start-pickup', [DashboardController::class, 'jastiperStartPickup'])->name('jastiper.orders.start-pickup');
    Route::post('/jastiper/orders/{id}/stops/{stop_number}/start', [DashboardController::class, 'jastiperStartStop'])->name('jastiper.orders.stop.start');
    Route::post('/jastiper/orders/{id}/stops/{stop_number}/complete', [DashboardController::class, 'jastiperCompleteStop'])->name('jastiper.orders.stop.complete');
    Route::post('/jastiper/orders/{id}/update-status', [DashboardController::class, 'jastiperUpdateOrderStatus'])->name('jastiper.orders.update-status');
    Route::post('/jastiper/orders/{id}/complete', [DashboardController::class, 'jastiperCompleteOrder'])->name('jastiper.orders.complete');

    // ===== Chat Personal per Order =====
    Route::post('/jastiper/orders/{id}/chat', [ChatController::class, 'send'])->name('jastiper.orders.chat.send');
    Route::get('/jastiper/orders/{id}/chat', [ChatController::class, 'history'])->name('jastiper.orders.chat.history');
    Route::post('/jastiper/addons/{id}/respond', [OrderAddonController::class, 'respondAddon'])->name('jastiper.addons.respond');
    Route::get('/jastiper/orders/{id}/adjustment-items', [\App\Http\Controllers\OrderPriceAdjustmentController::class, 'getItemsForAdjustment'])->name('jastiper.orders.adjustment-items');
    Route::post('/jastiper/orders/{id}/price-adjustments', [\App\Http\Controllers\OrderPriceAdjustmentController::class, 'store'])->name('jastiper.orders.price-adjustments.store');
    Route::get('/jastiper/price-adjustments/{id}', [\App\Http\Controllers\OrderPriceAdjustmentController::class, 'show'])->name('jastiper.price-adjustments.show');

    // ===== Rekap Pendapatan & Withdraw (Sprint 8 Bagian 3) =====
    Route::get('/jastiper/earnings', [EarningsController::class, 'recap'])->name('jastiper.earnings');
    Route::get('/jastiper/earnings/data', [EarningsController::class, 'recapData'])->name('jastiper.earnings.data');
    Route::post('/jastiper/earnings/withdraw', [EarningsController::class, 'requestWithdraw'])->name('jastiper.earnings.withdraw');

    // ===== Profil & Riwayat Jastiper =====
    Route::get('/jastiper/history', [DashboardController::class, 'jastiperHistory'])->name('jastiper.history');
    Route::get('/jastiper/profile', [DashboardController::class, 'jastiperProfile'])->name('jastiper.profile');
    Route::get('/jastiper/reviews', [DashboardController::class, 'jastiperReviews'])->name('jastiper.reviews');
    Route::get('/jastiper/notifications/live', [DashboardController::class, 'jastiperLiveNotifications'])->name('jastiper.notifications.live');
});

// Admin Dashboard Routes
Route::middleware('auth:admin')->group(function () {
    Route::get('/admin', function () {
        return redirect()->route('admin.dashboard');
    });
    Route::get('/admin/dashboard', [DashboardController::class, 'adminDashboard'])->name('admin.dashboard');
    Route::post('/admin/reset-transactions-and-balances', [\App\Http\Controllers\Admin\AdminDataResetController::class, 'resetTransactionsAndBalances'])->name('admin.reset-transactions');
    
    Route::get('/admin/verification', [DashboardController::class, 'adminVerification'])->name('admin.verification');
    // Admin endpoint for updating verification status (simulation/actual)
    Route::post('/admin/verification/{id}/update', [DashboardController::class, 'adminVerificationUpdate'])->name('admin.verification.update');

    // ===== Pembayaran Wajib (Virtual Escrow) — verifikasi manual bukti transfer =====
    Route::get('/admin/payments', [PaymentController::class, 'adminPage'])->name('admin.payments');
    Route::post('/admin/payments/{id}/verify', [PaymentController::class, 'adminVerify'])->name('admin.payments.verify');

    // ===== Withdraw Jastiper — approval admin (Sprint 8 Bagian 3) =====
    Route::get('/admin/withdraws', [AdminWithdrawController::class, 'index'])->name('admin.withdraws');
    Route::post('/admin/withdraws/{id}/approve', [AdminWithdrawController::class, 'approve'])->name('admin.withdraws.approve');
    Route::post('/admin/withdraws/{id}/reject', [AdminWithdrawController::class, 'reject'])->name('admin.withdraws.reject');

    // ===== Master Data Mutasi Keseluruhan (Arus Kas & Ledger Saldo) =====
    Route::get('/admin/mutations/print', [\App\Http\Controllers\AdminMutationController::class, 'print'])->name('admin.mutations.print');
    Route::get('/admin/mutations', [\App\Http\Controllers\AdminMutationController::class, 'index'])->name('admin.mutations.index');

    // ===== Log & Monitoring Aktivitas Seluruh Pengguna (Audit Trail) =====
    Route::get('/admin/activity-logs', [\App\Http\Controllers\Admin\AdminActivityLogController::class, 'index'])->name('admin.activities.index');
    Route::get('/admin/activity-logs/order/{orderId}', [\App\Http\Controllers\Admin\AdminActivityLogController::class, 'orderTimeline'])->name('admin.activities.order-timeline');

    // ===== Pengaturan Tarif & Ketentuan Jastip (Admin Portal) =====
    Route::get('/admin/settings', fn() => redirect()->route('admin.settings.tariffs'))->name('admin.settings');
    Route::get('/admin/settings/tariffs', [\App\Http\Controllers\Admin\AdminTariffSettingController::class, 'index'])->name('admin.settings.tariffs');
    Route::post('/admin/settings/tariffs', [\App\Http\Controllers\Admin\AdminTariffSettingController::class, 'update'])->name('admin.settings.tariffs.update');
    Route::post('/admin/settings/tariffs/reset', [\App\Http\Controllers\Admin\AdminTariffSettingController::class, 'reset'])->name('admin.settings.tariffs.reset');

    // ===== Pengaturan Payment Gateway Midtrans (Admin Portal) =====
    Route::get('/admin/settings/midtrans', [\App\Http\Controllers\AdminMidtransSettingController::class, 'index'])->name('admin.settings.midtrans');
    Route::post('/admin/settings/midtrans', [\App\Http\Controllers\AdminMidtransSettingController::class, 'update'])->name('admin.settings.midtrans.update');
    Route::post('/admin/settings/midtrans/test', [\App\Http\Controllers\AdminMidtransSettingController::class, 'testConnection'])->name('admin.settings.midtrans.test');

    // ===== Manajemen Promo (Admin) =====
    Route::resource('admin/promos', \App\Http\Controllers\AdminPromoController::class)->names([
        'index' => 'admin.promos.index',
        'create' => 'admin.promos.create',
        'store' => 'admin.promos.store',
        'show' => 'admin.promos.show',
        'edit' => 'admin.promos.edit',
        'update' => 'admin.promos.update',
        'destroy' => 'admin.promos.destroy',
    ]);

    // ===== Manajemen Merchant dan Produk (Admin) =====
    Route::get('admin/merchants/{merchant}/transactions', [\App\Http\Controllers\AdminMerchantController::class, 'transactions'])->name('admin.merchants.transactions');
    Route::resource('admin/merchants', \App\Http\Controllers\AdminMerchantController::class)->names([
        'index' => 'admin.merchants.index',
        'create' => 'admin.merchants.create',
        'store' => 'admin.merchants.store',
        'show' => 'admin.merchants.show',
        'edit' => 'admin.merchants.edit',
        'update' => 'admin.merchants.update',
        'destroy' => 'admin.merchants.destroy',
    ]);
    Route::resource('admin/merchants.products', \App\Http\Controllers\AdminProductController::class)->shallow()->names([
        'index' => 'admin.products.index',
        'create' => 'admin.products.create',
        'store' => 'admin.products.store',
        'show' => 'admin.products.show',
        'edit' => 'admin.products.edit',
        'update' => 'admin.products.update',
        'destroy' => 'admin.products.destroy',
    ]);

    // ===== Daftar Pelanggan (Customer) & Mitra Jastiper (Admin) =====
    Route::get('/admin/customers/print', [\App\Http\Controllers\AdminCustomerController::class, 'print'])->name('admin.customers.print');
    Route::get('/admin/customers/import-template', [\App\Http\Controllers\AdminCustomerController::class, 'downloadTemplate'])->name('admin.customers.import.template');
    Route::post('/admin/customers/import', [\App\Http\Controllers\AdminCustomerController::class, 'importCsv'])->name('admin.customers.import');
    Route::get('/admin/customers', [\App\Http\Controllers\AdminCustomerController::class, 'index'])->name('admin.customers.index');

    Route::get('/admin/jastipers/print', [\App\Http\Controllers\AdminJastiperController::class, 'print'])->name('admin.jastipers.print');
    Route::get('/admin/jastipers/import-template', [\App\Http\Controllers\AdminJastiperController::class, 'downloadTemplate'])->name('admin.jastipers.import.template');
    Route::post('/admin/jastipers/import', [\App\Http\Controllers\AdminJastiperController::class, 'importCsv'])->name('admin.jastipers.import');
    Route::get('/admin/jastipers', [\App\Http\Controllers\AdminJastiperController::class, 'index'])->name('admin.jastipers.index');

    // ===== Tim & Monitor Customer Service (CS Management & Live Queue) =====
    Route::get('/admin/cs-officers', [\App\Http\Controllers\Admin\AdminCsOfficerController::class, 'index'])->name('admin.cs.index');
    Route::post('/admin/cs-officers', [\App\Http\Controllers\Admin\AdminCsOfficerController::class, 'store'])->name('admin.cs.store');
    Route::put('/admin/cs-officers/{id}', [\App\Http\Controllers\Admin\AdminCsOfficerController::class, 'update'])->name('admin.cs.update');
    Route::delete('/admin/cs-officers/{id}', [\App\Http\Controllers\Admin\AdminCsOfficerController::class, 'destroy'])->name('admin.cs.destroy');
    Route::post('/admin/cs-officers/{id}/toggle-status', [\App\Http\Controllers\Admin\AdminCsOfficerController::class, 'toggleActive'])->name('admin.cs.toggle-status');
    Route::get('/admin/cs-officers/monitoring', [\App\Http\Controllers\Admin\AdminCsOfficerController::class, 'monitoringApi'])->name('admin.cs.monitoring');

    // ===== Pengaduan & Sengketa Pesanan (Dispute Resolution) =====
    Route::get('/admin/reports', [\App\Http\Controllers\Admin\AdminReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/admin/reports/{id}', [\App\Http\Controllers\Admin\AdminReportController::class, 'show'])->name('admin.reports.show');
    Route::get('/admin/reports/{id}/status', [\App\Http\Controllers\Admin\AdminReportController::class, 'status'])->name('admin.reports.status');
    Route::post('/admin/reports/{id}/resolve', [\App\Http\Controllers\Admin\AdminReportController::class, 'resolve'])->name('admin.reports.resolve');

    // ===== Live Chat Bantuan & Customer Support (Admin Desk) =====
    Route::get('/admin/support-chats', [\App\Http\Controllers\Admin\AdminSupportChatController::class, 'index'])->name('admin.support.index');
    Route::get('/admin/support-chats/conversations', [\App\Http\Controllers\Admin\AdminSupportChatController::class, 'fetchConversations'])->name('admin.support.conversations');
    Route::get('/admin/support-chats/{customer_id}/messages', [\App\Http\Controllers\Admin\AdminSupportChatController::class, 'fetchMessages'])->name('admin.support.messages');
    Route::post('/admin/support-chats/{customer_id}/send', [\App\Http\Controllers\Admin\AdminSupportChatController::class, 'sendMessage'])->name('admin.support.send');
});

// ===== PORTAL MITRA MERCHANT (Self-Service Partner Portal) =====
Route::prefix('merchant')->name('merchant.')->group(function () {
    // Guest Routes
    Route::get('/login', [\App\Http\Controllers\Merchant\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Merchant\AuthController::class, 'login'])->name('login.submit');

    // Authenticated Routes
    Route::middleware('auth:merchant')->group(function () {
        Route::post('/logout', [\App\Http\Controllers\Merchant\AuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [\App\Http\Controllers\Merchant\MerchantDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [\App\Http\Controllers\Merchant\MerchantDashboardController::class, 'profile'])->name('profile');
        Route::put('/profile', [\App\Http\Controllers\Merchant\MerchantDashboardController::class, 'updateProfile'])->name('profile.update');

        // Manajemen Produk Toko Mandiri
        Route::get('/products/import-template', [\App\Http\Controllers\Merchant\MerchantProductController::class, 'downloadTemplate'])->name('products.import.template');
        Route::post('/products/import', [\App\Http\Controllers\Merchant\MerchantProductController::class, 'importCsv'])->name('products.import');
        Route::get('/products', [\App\Http\Controllers\Merchant\MerchantProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [\App\Http\Controllers\Merchant\MerchantProductController::class, 'create'])->name('products.create');
        Route::post('/products', [\App\Http\Controllers\Merchant\MerchantProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [\App\Http\Controllers\Merchant\MerchantProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [\App\Http\Controllers\Merchant\MerchantProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/toggle', [\App\Http\Controllers\Merchant\MerchantProductController::class, 'toggleStatus'])->name('products.toggle');
        Route::delete('/products/{product}', [\App\Http\Controllers\Merchant\MerchantProductController::class, 'destroy'])->name('products.destroy');

        // Manajemen Kategori Toko Mandiri
        Route::get('/categories', [\App\Http\Controllers\Merchant\MerchantCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [\App\Http\Controllers\Merchant\MerchantCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [\App\Http\Controllers\Merchant\MerchantCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [\App\Http\Controllers\Merchant\MerchantCategoryController::class, 'destroy'])->name('categories.destroy');
    });
});

// ===== PORTAL PETUGAS CUSTOMER SERVICE (CS Workspace & Support Desk) =====
Route::prefix('cs')->name('cs.')->group(function () {
    // Guest Routes (Login CS)
    Route::get('/login', [\App\Http\Controllers\Cs\CsAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Cs\CsAuthController::class, 'login'])->name('login.submit');

    // Authenticated CS Routes
    Route::middleware('auth:cs')->group(function () {
        Route::post('/logout', [\App\Http\Controllers\Cs\CsAuthController::class, 'logout'])->name('logout');

        // Dashboard & Status Ketersediaan
        Route::get('/dashboard', [\App\Http\Controllers\Cs\CsDashboardController::class, 'index'])->name('dashboard');
        Route::post('/status/update', [\App\Http\Controllers\Cs\CsDashboardController::class, 'updateStatus'])->name('status.update');
        Route::post('/heartbeat', [\App\Http\Controllers\Cs\CsDashboardController::class, 'heartbeat'])->name('heartbeat');

        // Live Chat Bantuan & Tiket Pelanggan
        Route::get('/chats', [\App\Http\Controllers\Cs\CsSupportChatController::class, 'index'])->name('chats.index');
        Route::get('/chats/conversations', [\App\Http\Controllers\Cs\CsSupportChatController::class, 'fetchConversations'])->name('chats.conversations');
        Route::get('/chats/{customer_id}/messages', [\App\Http\Controllers\Cs\CsSupportChatController::class, 'fetchMessages'])->name('chats.messages');
        Route::post('/chats/{customer_id}/send', [\App\Http\Controllers\Cs\CsSupportChatController::class, 'sendMessage'])->name('chats.send');
        Route::post('/chats/{customer_id}/claim', [\App\Http\Controllers\Cs\CsSupportChatController::class, 'claim'])->name('chats.claim');
        Route::post('/chats/{customer_id}/close', [\App\Http\Controllers\Cs\CsSupportChatController::class, 'close'])->name('chats.close');

        // Tiket Pengaduan & Sengketa Pesanan
        Route::get('/reports', [\App\Http\Controllers\Cs\CsReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{id}', [\App\Http\Controllers\Cs\CsReportController::class, 'show'])->name('reports.show');
        Route::get('/reports/{id}/status', [\App\Http\Controllers\Cs\CsReportController::class, 'status'])->name('reports.status');
        Route::post('/reports/{id}/claim', [\App\Http\Controllers\Cs\CsReportController::class, 'claim'])->name('reports.claim');
        Route::post('/reports/{id}/resolve', [\App\Http\Controllers\Cs\CsReportController::class, 'resolve'])->name('reports.resolve');
    });
});

// Webhook Midtrans — publik, TANPA middleware auth:*. Validitas payload
// divalidasi via signature di dalam PaymentService::handleWebhook(), dan
// route ini dikecualikan dari validasi CSRF di bootstrap/app.php.
Route::post('/webhooks/midtrans', [PaymentController::class, 'webhook'])->name('webhooks.midtrans');