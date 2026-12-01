<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\Order;
use App\Models\Offer;
use App\Models\Chat;
use App\Models\OrderPriceAdjustment;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

class WebPushService
{
    protected ?WebPush $webPush = null;

    public function __construct()
    {
        $this->initWebPush();
    }

    /**
     * Inisialisasi client WebPush menggunakan VAPID keys.
     */
    protected function initWebPush(): void
    {
        $subject = config('webpush.vapid.subject', 'mailto:admin@jastipkuy.sambunginyuk.my.id');
        $publicKey = config('webpush.vapid.public_key');
        $privateKey = config('webpush.vapid.private_key');

        if (!$publicKey || !$privateKey) {
            Log::warning('[WebPushService] VAPID keys belum dikonfigurasi.');
            return;
        }

        try {
            $auth = [
                'VAPID' => [
                    'subject' => $subject,
                    'publicKey' => $publicKey,
                    'privateKey' => $privateKey,
                ],
            ];

            // minishlink/web-push memicu E_USER_WARNING saat GMP/BCMath belum terpasang di server.
            // Di Laravel, notice/warning tersebut dikonversi jadi ErrorException dan membatalkan inisialisasi.
            set_error_handler(static function (int $severity, string $message): bool {
                if (str_contains($message, 'GMP or BCMath')) {
                    return true;
                }

                return false;
            });

            try {
                $this->webPush = new WebPush($auth);
            } finally {
                restore_error_handler();
            }

            $this->webPush->setAutomaticPadding(false);
            $this->webPush->setReuseVAPIDHeaders(true);
        } catch (\Throwable $e) {
            Log::error('[WebPushService] Gagal inisialisasi WebPush: ' . $e->getMessage());
        }
    }

    /**
     * Dapatkan Public VAPID Key untuk pendaftaran di browser PWA.
     */
    public static function getPublicKey(): string
    {
        return (string) config('webpush.vapid.public_key', '');
    }

    /**
     * Kirim push notification ke satu user (Customer atau Jastiper).
     */
    public function sendToUser($user, string $title, string $body, ?string $url = null, array $extra = []): int
    {
        if (!$user) {
            return 0;
        }

        $subscriptions = $user->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            return 0;
        }

        return $this->sendToSubscriptions($subscriptions, $title, $body, $url, $extra);
    }

    /**
     * Kirim push notification ke banyak user (misal broadcast ke banyak jastiper).
     */
    public function sendToUsers($users, string $title, string $body, ?string $url = null, array $extra = []): int
    {
        $sentCount = 0;
        foreach ($users as $user) {
            $sentCount += $this->sendToUser($user, $title, $body, $url, $extra);
        }
        return $sentCount;
    }

    /**
     * Kirim notifikasi ke koleksi PushSubscription.
     */
    public function sendToSubscriptions($subscriptions, string $title, string $body, ?string $url = null, array $extra = []): int
    {
        if (!$this->webPush || $subscriptions->isEmpty()) {
            return 0;
        }

        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'url' => $url ?: '/',
            'icon' => config('webpush.defaults.icon', '/images/icons/icon-192x192.png'),
            'badge' => config('webpush.defaults.badge', '/images/icons/icon-192x192.png'),
            'vibrate' => config('webpush.defaults.vibrate', [100, 50, 100]),
            'data' => array_merge([
                'url' => $url ?: '/',
                'timestamp' => now()->timestamp,
            ], $extra),
        ]);

        $queued = 0;
        $subMap = [];

        foreach ($subscriptions as $sub) {
            try {
                $webPushSub = Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aesgcm',
                ]);

                $this->webPush->queueNotification($webPushSub, $payload);
                $subMap[$sub->endpoint] = $sub;
                $queued++;
            } catch (\Throwable $e) {
                Log::warning('[WebPushService] Invalid subscription ' . $sub->id . ': ' . $e->getMessage());
            }
        }

        if ($queued === 0) {
            return 0;
        }

        $successCount = 0;
        try {
            foreach ($this->webPush->flush() as $report) {
                $endpoint = $report->getEndpoint();
                if ($report->isSuccess()) {
                    $successCount++;
                } else {
                    $reason = $report->getReason();
                    Log::info("[WebPushService] Push failed for endpoint: {$reason}");

                    // Jika endpoint sudah 410 Gone atau 404 Not Found (unsubscribed/expired di browser), hapus dari DB
                    if ($report->isSubscriptionExpired() || in_array($report->getResponse()?->getStatusCode(), [404, 410])) {
                        if (isset($subMap[$endpoint])) {
                            $subMap[$endpoint]->delete();
                            Log::info("[WebPushService] Pruned expired push subscription #{$subMap[$endpoint]->id}");
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('[WebPushService] Flush error: ' . $e->getMessage());
        }

        return $successCount;
    }

    /**
     * =========================================================================
     * SHORTCUTS FOR COMMON NOTIFICATIONS
     * =========================================================================
     */

    /**
     * 1. Notifikasi pesanan baru / broadcast ke Jastiper di sekitar.
     */
    public function notifyNewNearbyOrder(Order $order, $jastipers): void
    {
        $desc = \Illuminate\Support\Str::limit($order->description, 50);
        $title = '🛍️ Pesanan Jastip Baru di Dekat Anda!';
        $body = "Ada pesanan baru di {$order->origin_address}: {$desc}. Klik untuk beri tawaran!";
        $url = route('jastiper.dashboard');

        $this->sendToUsers($jastipers, $title, $body, $url, [
            'type' => 'new_order',
            'order_id' => $order->id,
        ]);
    }

    /**
     * 2. Notifikasi booking langsung masuk ke Jastiper pilihan.
     */
    public function notifyDirectBookingReceived(Order $order): void
    {
        if (!$order->jastiper) {
            return;
        }

        $custName = $order->customer?->name ?: 'Customer';
        $title = '🎯 Booking Langsung Masuk!';
        $body = "{$custName} memilih Anda untuk pesanan: " . \Illuminate\Support\Str::limit($order->description, 40) . ". Buka untuk terima/tolak.";
        $url = route('jastiper.dashboard');

        $this->sendToUser($order->jastiper, $title, $body, $url, [
            'type' => 'direct_booking',
            'order_id' => $order->id,
        ]);
    }

    /**
     * 3. Notifikasi tawaran baru masuk ke Customer.
     */
    public function notifyOfferReceived(Order $order, Offer $offer): void
    {
        if (!$order->customer) {
            return;
        }

        $jastiperName = $offer->jastiper?->name ?: 'Jastiper';
        $priceFmt = 'Rp ' . number_format($offer->offered_price, 0, ',', '.');
        $title = '🏷️ Tawaran Baru Masuk!';
        $body = "{$jastiperName} menawarkan ongkir {$priceFmt} untuk pesanan #{$order->id}. Klik untuk cek!";
        $url = route('customer.dashboard');

        $this->sendToUser($order->customer, $title, $body, $url, [
            'type' => 'offer_received',
            'order_id' => $order->id,
            'offer_id' => $offer->id,
        ]);
    }

    /**
     * 4. Notifikasi tawaran disetujui (Deal) ke Jastiper terpilih.
     */
    public function notifyOfferAccepted(Order $order, Offer $offer): void
    {
        if (!$offer->jastiper) {
            return;
        }

        $custName = $order->customer?->name ?: 'Customer';
        $title = '🎉 Tawaran Anda Diterima (Deal)!';
        $body = "Selamat! {$custName} menerima tawaran Anda untuk pesanan #{$order->id}. Tunggu pembayaran & siapkan belanjaan.";
        $url = route('jastiper.dashboard');

        $this->sendToUser($offer->jastiper, $title, $body, $url, [
            'type' => 'deal',
            'order_id' => $order->id,
        ]);
    }

    /**
     * 5. Notifikasi perubahan status pesanan ke Customer.
     */
    public function notifyOrderStatusChanged(Order $order, string $status, ?string $customMessage = null): void
    {
        if (!$order->customer) {
            return;
        }

        $statusLabels = [
            'diproses' => ['title' => '🛒 Pesanan Sedang Diproses', 'desc' => 'Jastiper sedang menuju lokasi belanja / memproses barang Anda.'],
            'barang_diambil' => ['title' => '📦 Barang Telah Dibeli / Diambil', 'desc' => 'Jastiper telah mengambil barang pesanan Anda sesuai nota belanja.'],
            'sedang_diantar' => ['title' => '🛵 Pesanan Sedang Diantar', 'desc' => 'Jastiper sedang dalam perjalanan menuju alamat pengantaran Anda.'],
            'tiba_tujuan' => ['title' => '📍 Jastiper Tiba di Tujuan', 'desc' => 'Jastiper telah sampai di alamat tujuan Anda. Mohon konfirmasi penerimaan barang.'],
            'selesai' => ['title' => '✅ Pesanan Selesai', 'desc' => 'Pesanan #'.$order->id.' telah selesai. Terima kasih telah menggunakan JastipKuy!'],
            'dibatalkan' => ['title' => '❌ Pesanan Dibatalkan', 'desc' => $customMessage ?: "Pesanan #{$order->id} telah dibatalkan."],
        ];

        $info = $statusLabels[$status] ?? [
            'title' => '📢 Update Pesanan #' . $order->id,
            'desc' => $customMessage ?: "Status pesanan berubah menjadi {$status}.",
        ];

        $url = route('customer.dashboard');

        $this->sendToUser($order->customer, $info['title'], $info['desc'], $url, [
            'type' => 'status_change',
            'order_id' => $order->id,
            'status' => $status,
        ]);
    }

    /**
     * 6. Notifikasi pesan chat baru masuk.
     */
    public function notifyNewChat(Chat $chat, $recipient, string $senderName): void
    {
        if (!$recipient) {
            return;
        }

        $title = "💬 Pesan baru dari {$senderName}";
        $body = \Illuminate\Support\Str::limit($chat->message, 60);

        // Arahkan ke halaman chat / dashboard sesuai role
        $url = ($recipient instanceof \App\Models\Jastiper)
            ? route('jastiper.dashboard')
            : route('customer.chats');

        $this->sendToUser($recipient, $title, $body, $url, [
            'type' => 'chat',
            'order_id' => $chat->order_id,
            'chat_id' => $chat->id,
        ]);
    }

    /**
     * 7. Notifikasi penyesuaian harga (Price adjustment).
     */
    public function notifyPriceAdjustment(OrderPriceAdjustment $adj): void
    {
        $order = $adj->order;
        if (!$order || !$order->customer) {
            return;
        }

        $diff = $adj->additional_amount;
        $title = '⚖️ Ada Penyesuaian Harga Pesanan';
        $body = "Jastiper mengajukan penyesuaian nota belanja Rp " . number_format($diff, 0, ',', '.') . " untuk pesanan #{$order->id}. Klik untuk persetujuan.";
        $url = route('customer.dashboard');

        $this->sendToUser($order->customer, $title, $body, $url, [
            'type' => 'price_adjustment',
            'order_id' => $order->id,
            'adjustment_id' => $adj->id,
        ]);
    }
}

