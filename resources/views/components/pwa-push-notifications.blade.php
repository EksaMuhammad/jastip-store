<!-- Component: PWA Mobile Push Notifications -->
@php
    $isPushUser = Auth::guard('customer')->check() || Auth::guard('jastiper')->check() || Auth::guard('admin')->check();
    $vapidPublicKey = config('webpush.vapid.public_key');
@endphp

@if($isPushUser && $vapidPublicKey)
<div id="pwa-push-container" x-data="pwaPushManager()" x-init="initPush()" x-cloak>
    <!-- Floating Banner Prompt Permintaan Izin Notifikasi HP -->
    <div x-show="showBanner"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-8"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-8"
         class="fixed bottom-20 md:bottom-6 left-4 right-4 md:left-auto md:right-6 md:max-w-md z-50 bg-slate-900/95 backdrop-blur-md text-white p-4 rounded-2xl shadow-2xl border border-rose-500/30 flex flex-col gap-3">
        
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-rose-600 to-amber-500 flex items-center justify-center text-white shrink-0 shadow-md">
                <svg class="w-5 h-5 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                </svg>
            </div>
            <div class="flex-1">
                <h4 class="text-sm font-black text-white tracking-wide">Aktifkan Notifikasi di HP</h4>
                <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                    Dapatkan pop-up pemberitahuan pesanan & pesan chat seketika di HP Anda, bahkan saat aplikasi sedang ditutup.
                </p>
            </div>
            <button type="button" @click="dismissBanner()" class="text-slate-400 hover:text-white p-1 text-xs">
                ✕
            </button>
        </div>

        <div class="flex items-center gap-2 pt-1">
            <button type="button"
                    @click="requestPermissionAndSubscribe()"
                    :disabled="subscribing"
                    class="flex-1 bg-gradient-to-r from-rose-600 to-rose-700 hover:from-rose-500 hover:to-rose-600 text-white text-xs font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-rose-600/30 transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                <span x-show="!subscribing">🔔 Ya, Aktifkan Sekarang</span>
                <span x-show="subscribing" class="flex items-center gap-1.5">
                    <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    Mendaftarkan HP...
                </span>
            </button>
            <button type="button"
                    @click="dismissBanner()"
                    class="bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold py-2.5 px-3 rounded-xl transition cursor-pointer">
                Nanti Saja
            </button>
        </div>
    </div>
</div>

<script>
    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding)
            .replace(/\-/g, '+')
            .replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function pwaPushManager() {
        return {
            supported: false,
            permission: 'default',
            isSubscribed: false,
            subscribing: false,
            showBanner: false,
            vapidPublicKey: @json($vapidPublicKey),

            async initPush() {
                if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                    console.log('[PWA Push] Web Push is not supported on this browser/environment.');
                    return;
                }

                this.supported = true;
                this.permission = Notification.permission;

                // Daftarkan Service Worker jika belum aktif
                let registration;
                try {
                    registration = await navigator.serviceWorker.ready;
                } catch (e) {
                    console.warn('[PWA Push] Waiting for service worker ready failed:', e);
                }

                if (!registration) return;

                // Cek status subscription yang sudah ada
                const existingSub = await registration.pushManager.getSubscription();
                if (existingSub) {
                    this.isSubscribed = true;
                    // Sinkronisasi subscription ke server secara berkala
                    this.syncSubscriptionToServer(existingSub);
                } else if (this.permission === 'granted') {
                    // Izin sudah granted tapi belum terdaftar di pushManager, daftarkan otomatis
                    this.subscribeDevice(registration);
                } else if (this.permission === 'default') {
                    // Belum pernah ditanya, tampilkan banner setelah delay 3 detik jika belum di-dismiss baru-baru ini
                    const dismissedAt = localStorage.getItem('jastipkuy_push_dismissed');
                    const cooldown = 3 * 24 * 60 * 60 * 1000; // 3 hari cooldown jika ditekan nanti
                    if (!dismissedAt || (Date.now() - parseInt(dismissedAt, 10)) > cooldown) {
                        setTimeout(() => {
                            this.showBanner = true;
                        }, 2500);
                    }
                }

                // Global reference agar bisa dipanggil dari tombol pengaturan profil / test button
                window.jastipPushManager = this;
            },

            dismissBanner() {
                this.showBanner = false;
                localStorage.setItem('jastipkuy_push_dismissed', Date.now().toString());
            },

            async requestPermissionAndSubscribe() {
                if (this.subscribing) return;
                this.subscribing = true;

                try {
                    const permission = await Notification.requestPermission();
                    this.permission = permission;

                    if (permission === 'granted') {
                        const registration = await navigator.serviceWorker.ready;
                        await this.subscribeDevice(registration);
                        this.showBanner = false;
                        
                        const msg = '✅ Notifikasi HP berhasil diaktifkan! Pesanan & chat akan muncul langsung di layar HP.';
                        if (typeof window.jastiperNotify === 'function') {
                            window.jastiperNotify(msg, true);
                        } else if (typeof window.customerNotify === 'function') {
                            window.customerNotify(msg, true);
                        } else {
                            alert(msg);
                        }

                        // Kirim notifikasi uji coba ke HP langsung
                        setTimeout(() => this.sendTestNotification(), 1200);
                    } else if (permission === 'denied') {
                        this.showBanner = false;
                        alert('Izin notifikasi ditolak di browser. Anda dapat mengaktifkannya sewaktu-waktu melalui Pengaturan Situs di browser.');
                    }
                } catch (err) {
                    console.error('[PWA Push] Error requesting push permission:', err);
                } finally {
                    this.subscribing = false;
                }
            },

            async subscribeDevice(registration) {
                if (!registration || !this.vapidPublicKey) return null;

                try {
                    const convertedKey = urlBase64ToUint8Array(this.vapidPublicKey);
                    const subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: convertedKey
                    });

                    await this.syncSubscriptionToServer(subscription);
                    this.isSubscribed = true;
                    return subscription;
                } catch (err) {
                    console.error('[PWA Push] Failed to subscribe device to pushManager:', err);
                    return null;
                }
            },

            async syncSubscriptionToServer(subscription) {
                try {
                    const subJson = subscription.toJSON();
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                    const res = await fetch('{{ route('api.push.subscribe') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken || '',
                        },
                        body: JSON.stringify({
                            endpoint: subJson.endpoint,
                            keys: subJson.keys,
                            content_encoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0] || 'aesgcm'
                        })
                    });

                    const data = await res.json();
                    return data.success;
                } catch (err) {
                    console.warn('[PWA Push] Sync subscription error:', err);
                    return false;
                }
            },

            async sendTestNotification() {
                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const res = await fetch('{{ route('api.push.test') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken || '',
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        console.log('[PWA Push] Test notification sent successfully:', data);
                    }
                } catch (e) {
                    console.warn('[PWA Push] Test push error:', e);
                }
            }
        };
    }
</script>
@endif

