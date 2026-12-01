<?php

use Illuminate\Console\Scheduling\Schedule;
use App\Services\PaymentService;
use App\Services\OrderExpirationService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule) {
        // Tahap 4 — brief §1.3 & §3: cek tiap menit payment yang 'menunggu' dan
        // sudah lewat payment_deadline, lalu auto-cancel order terkait (lepas
        $schedule->call(function (PaymentService $paymentService) {
            $paymentService->expireOverdue();
        })
            ->everyMinute()
            ->name('payments:expire-overdue')
            ->withoutOverlapping();

        // Auto-cancel pesanan yang mencari jastiper dan sudah lewat batas waktu (default 1 jam)
        $schedule->call(function (OrderExpirationService $orderExpirationService) {
            $orderExpirationService->expireUnmatchedSearchingOrders();
        })
            ->everyMinute()
            ->name('orders:expire-unmatched')
            ->withoutOverlapping();

        // Auto-cancel pesanan diproses yang tidak ada update status dari jastiper selama 1 jam
        $schedule->call(function (OrderExpirationService $orderExpirationService) {
            $orderExpirationService->expireStaleProcessingOrders();
        })
            ->everyMinute()
            ->name('orders:expire-stale-processing')
            ->withoutOverlapping();

        // Auto-complete pesanan tiba di tujuan jika customer tidak konfirmasi dalam 24 jam
        $schedule->call(function (OrderExpirationService $orderExpirationService) {
            $orderExpirationService->autoCompleteDeliveredOrders();
        })
            ->everyMinute()
            ->name('orders:auto-complete-delivered')
            ->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\UpdateCustomerActivity::class,
        ]);

        // Percayai header dari reverse proxy (cloudflared tunnel) supaya Laravel
        // tahu request aslinya HTTPS dan generate URL asset dengan skema yang benar.
        $middleware->trustProxies(at: '*');

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            // Jika user adalah jastiper yang sedang aktif, arahkan ke portal jastiper alih-alih form login
            if (\Illuminate\Support\Facades\Auth::guard('jastiper')->check()) {
                if ($request->is('customer/profile*')) {
                    return route('jastiper.profile');
                }
                return route('jastiper.dashboard');
            }

            // Jika user adalah customer yang sedang aktif, arahkan ke portal customer alih-alih form login
            if (\Illuminate\Support\Facades\Auth::guard('customer')->check()) {
                if ($request->is('jastiper/profile*')) {
                    return route('customer.profile');
                }
                return route('customer.dashboard');
            }

            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }
            if ($request->is('merchant') || $request->is('merchant/*')) {
                return route('merchant.login');
            }
            if ($request->is('cs') || $request->is('cs/*')) {
                return route('cs.login');
            }
            return route('login');
        });

        // Endpoint webhook dan aksi real-time AJAX / PWA yang diproteksi oleh guard auth
        // dikecualikan dari pengecekan ketat CSRF token statis untuk mencegah 'Token Mismatch'
        // saat aplikasi berjalan lama di latar belakang smartphone (PWA/mobile browser).
        $middleware->validateCsrfTokens(except: [
            'webhooks/midtrans',
            'api/*',
            'livewire/*',
            'livewire-*/*',
            'jastiper/orders/*',
            'jastiper/checkin',
            'jastiper/checkout',
            'jastiper/work-status',
            'jastiper/location*',
            'jastiper/gps-status',
            'jastiper/addons/*',
            'customer/offers/*',
            'customer/orders/*',
            'customer/chats/*',
            'customer/location*',
            'customer/cart/calculate-route',
            'customer/support-chat/*',
            'customer/price-adjustments/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            \Illuminate\Support\Facades\Log::warning('CSRF Token Mismatch Details', [
                'uri' => $request->getRequestUri(),
                'method' => $request->getMethod(),
                'host' => $request->getHost(),
                'header_csrf' => $request->header('X-CSRF-TOKEN'),
                'input_token' => $request->input('_token'),
                'session_token' => $request->hasSession() ? $request->session()->token() : 'NO_SESSION',
                'session_id' => $request->hasSession() ? $request->session()->getId() : 'NO_SESSION_ID',
            ]);

            if ($request->expectsJson() || $request->isXmlHttpRequest() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi halaman Anda telah kedaluwarsa. Sistem telah menyegarkan sesi secara otomatis.',
                    'session_expired' => true,
                    'csrf_token' => csrf_token(),
                ], 419);
            }

            return redirect()->back()->with('error', 'Sesi halaman Anda telah berakhir karena tidak aktif cukup lama. Silakan klik kembali.');
        });
    })->create();