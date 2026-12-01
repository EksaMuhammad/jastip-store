<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\PushSubscription;
use App\Services\WebPushService;

class PushSubscriptionController extends Controller
{
    /**
     * Dapatkan Public VAPID Key untuk pendaftaran push di browser PWA.
     */
    public function getPublicKey()
    {
        return response()->json([
            'public_key' => WebPushService::getPublicKey(),
        ]);
    }

    /**
     * Daftarkan subscription push browser HP user.
     */
    public function subscribe(Request $request)
    {
        $request->validate([
            'endpoint' => 'required|url',
            'keys.p256dh' => 'required|string',
            'keys.auth' => 'required|string',
        ]);

        $user = $this->resolveCurrentUser();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu untuk mengaktifkan notifikasi.',
            ], 401);
        }

        $endpoint = trim($request->input('endpoint'));
        $hash = PushSubscription::hashEndpoint($endpoint);

        $subscription = PushSubscription::updateOrCreate(
            [
                'subscribable_type' => $user->getMorphClass(),
                'subscribable_id' => $user->id,
                'endpoint_hash' => $hash,
            ],
            [
                'endpoint' => $endpoint,
                'public_key' => $request->input('keys.p256dh'),
                'auth_token' => $request->input('keys.auth'),
                'content_encoding' => $request->input('content_encoding', 'aesgcm'),
                'user_agent' => $request->userAgent(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Perangkat HP Anda berhasil didaftarkan untuk notifikasi push!',
            'id' => $subscription->id,
        ]);
    }

    /**
     * Batalkan pendaftaran notifikasi push untuk perangkat ini.
     */
    public function unsubscribe(Request $request)
    {
        $request->validate([
            'endpoint' => 'required|string',
        ]);

        $endpoint = trim($request->input('endpoint'));
        $hash = PushSubscription::hashEndpoint($endpoint);

        $deleted = PushSubscription::where('endpoint_hash', $hash)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi push berhasil dinonaktifkan.',
            'deleted' => $deleted > 0,
        ]);
    }

    /**
     * Kirim notifikasi uji coba (test push) langsung ke HP pengguna saat ini.
     */
    public function testPush(Request $request, WebPushService $webPushService)
    {
        $user = $this->resolveCurrentUser();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu.',
            ], 401);
        }

        $title = '🔔 JastipKuy Test Notifikasi';
        $body = 'Halo ' . $user->name . '! Notifikasi HP PWA Anda telah aktif dan berfungsi sempurna.';
        $url = $user instanceof \App\Models\Jastiper ? route('jastiper.dashboard') : route('customer.dashboard');

        $sentCount = $webPushService->sendToUser($user, $title, $body, $url, [
            'type' => 'test',
        ]);

        if ($sentCount > 0) {
            return response()->json([
                'success' => true,
                'message' => "Notifikasi uji coba berhasil dikirim ke {$sentCount} perangkat Anda!",
                'sent_count' => $sentCount,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Belum ada perangkat terdaftar atau browser belum memberikan izin push.',
            'sent_count' => 0,
        ], 422);
    }

    /**
     * Deteksi user yang sedang login dari berbagai guard.
     */
    protected function resolveCurrentUser()
    {
        if (Auth::guard('customer')->check()) {
            return Auth::guard('customer')->user();
        }

        if (Auth::guard('jastiper')->check()) {
            return Auth::guard('jastiper')->user();
        }

        if (Auth::guard('admin')->check()) {
            return Auth::guard('admin')->user();
        }

        if (Auth::guard('merchant')->check()) {
            return Auth::guard('merchant')->user();
        }

        return Auth::user();
    }
}
