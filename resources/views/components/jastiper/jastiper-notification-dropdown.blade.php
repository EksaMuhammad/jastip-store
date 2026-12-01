@props(['isDark' => false])

@php
    $currentJastiper = Auth::guard('jastiper')->user();
    $currentJastiperId = $currentJastiper?->id;

    if ($currentJastiperId) {
        // 1. Pesan Chat Masuk Belum Dibaca dari Customer
        $unreadChats = \App\Models\Chat::whereHas('order', fn($q) => $q->where('jastiper_id', $currentJastiperId))
            ->unreadFor('jastiper')
            ->with(['order.customer'])
            ->latest()
            ->take(6)
            ->get();
        $unreadChatCount = \App\Models\Chat::whereHas('order', fn($q) => $q->where('jastiper_id', $currentJastiperId))
            ->unreadFor('jastiper')
            ->count();

        // 2. Booking Langsung Masuk Menunggu Respon Jastiper (Perlu Tindakan Terima/Tolak)
        $directBookings = \App\Models\Order::where('jastiper_id', $currentJastiperId)
            ->where('status', 'menunggu_tawaran')
            ->with('customer')
            ->latest()
            ->take(3)
            ->get();

        // 3. Pesanan Aktif Berjalan (Diproses, Diambil, Diantar)
        $activeJastipOrders = \App\Models\Order::where('jastiper_id', $currentJastiperId)
            ->whereIn('status', ['diproses', 'barang_diambil', 'sedang_diantar', 'diantar', 'tiba_tujuan'])
            ->with('customer')
            ->latest('updated_at')
            ->take(4)
            ->get();

        // 4. Tawaran Diterima Customer (Order Deal / Baru Disetujui 2 Hari Terakhir)
        $acceptedOffers = \App\Models\Offer::where('jastiper_id', $currentJastiperId)
            ->where('status', 'accepted')
            ->where('updated_at', '>=', now()->subDays(2))
            ->with(['order.customer'])
            ->latest('updated_at')
            ->take(3)
            ->get();

        // 5. Penyesuaian Harga Belum Disetujui Customer
        $jastiperAdjustments = \App\Models\OrderPriceAdjustment::whereHas('order', fn($q) => $q->where('jastiper_id', $currentJastiperId))
            ->where('status', 'pending')
            ->with('order')
            ->latest()
            ->take(3)
            ->get();

        // 6. Pesanan Dalam Investigasi Sengketa / Komplain
        $jastiperDisputes = \App\Models\Order::where('jastiper_id', $currentJastiperId)
            ->where('status', 'bermasalah')
            ->latest('updated_at')
            ->take(2)
            ->get();

        $actionableCount = $directBookings->count() + ($unreadChatCount > 0 ? $unreadChatCount : 0) + $jastiperDisputes->count();
        $staticOtherCount = $directBookings->count()
            + $activeJastipOrders->count()
            + $acceptedOffers->count()
            + $jastiperAdjustments->count()
            + $jastiperDisputes->count();
        $totalNotificationCount = ($unreadChatCount > 0 ? $unreadChatCount : 0) + $staticOtherCount;
        $initialUnreadChatsData = $unreadChats->map(function ($chat) {
            $desc = $chat->order?->description ?? ('Pesanan #' . $chat->order_id);
            return [
                'id' => $chat->id,
                'order_id' => $chat->order_id,
                'customer_name' => $chat->order?->customer?->name ?? 'Customer',
                'order_description' => $desc,
                'order_description_short' => \Illuminate\Support\Str::limit($desc, 25),
                'message' => $chat->message,
                'created_at_human' => $chat->created_at->diffForHumans(),
            ];
        })->values();
    } else {
        $unreadChats = collect();
        $unreadChatCount = 0;
        $directBookings = collect();
        $activeJastipOrders = collect();
        $acceptedOffers = collect();
        $jastiperAdjustments = collect();
        $jastiperDisputes = collect();
        $actionableCount = 0;
        $staticOtherCount = 0;
        $totalNotificationCount = 0;
        $initialUnreadChatsData = collect();
    }
@endphp

@once
<script>
    window.__jastiperNotifPollUrl = '{{ route('jastiper.notifications.live', [], false) }}';
    window.__fetchJastiperNotifs = async function(force = false) {
        if (!force && document.hidden) return;
        try {
            const res = await fetch(window.__jastiperNotifPollUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            if (!data || !data.success) return;

            // Toast notifikasi chat baru (aman tidak dobel berkat localStorage)
            if (Array.isArray(data.unread_chats) && data.unread_chats.length > 0 && typeof window.jastiperNotify === 'function') {
                let notifiedChatIds = JSON.parse(localStorage.getItem('jastiper_notified_chats') || '[]');
                data.unread_chats.forEach(c => {
                    if (!notifiedChatIds.includes(c.id)) {
                        window.jastiperNotify(`💬 Chat baru dari ${c.customer_name}: "${c.message}"`, true);
                        notifiedChatIds.push(c.id);
                    }
                });
                if (notifiedChatIds.length > 50) {
                    notifiedChatIds = notifiedChatIds.slice(notifiedChatIds.length - 50);
                }
                localStorage.setItem('jastiper_notified_chats', JSON.stringify(notifiedChatIds));
            }

            window.dispatchEvent(new CustomEvent('jastiper-notif-updated', { detail: data }));
        } catch (e) {}
    };

    if (!window.__jastiperNotifPollerStarted) {
        window.__jastiperNotifPollerStarted = true;
        setInterval(() => window.__fetchJastiperNotifs(false), 5000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) window.__fetchJastiperNotifs(true);
        });
        window.addEventListener('chat-read', () => window.__fetchJastiperNotifs(true));
    }

    window.jastiperNotifBell = function() {
        return {
            openNotifications: false,
            liveSynced: false,
            badgeDismissed: false,
            unreadChatCount: {{ (int) $unreadChatCount }},
            unreadChats: @json($initialUnreadChatsData),
            actionableCount: {{ (int) $actionableCount }},
            staticOtherCount: {{ (int) $staticOtherCount }},
            init() {
                window.addEventListener('jastiper-notif-updated', (e) => {
                    const d = e.detail || {};
                    const prevUnread = this.unreadChatCount;
                    this.unreadChatCount = d.unread_chat_count ?? 0;
                    this.unreadChats = Array.isArray(d.unread_chats) ? d.unread_chats : [];
                    this.actionableCount = d.actionable_count ?? 0;
                    this.liveSynced = true;
                    if (this.unreadChatCount > prevUnread || this.actionableCount === 0) {
                        this.badgeDismissed = false;
                    }
                });
            },
            openChatItem(orderId, label) {
                this.openNotifications = false;
                if (typeof window.openOrderChat === 'function') {
                    window.openOrderChat(orderId, label);
                } else if (window.location.pathname.includes('/jastiper/dashboard')) {
                    window.dispatchEvent(new CustomEvent('open-chat', {
                        detail: { orderId: orderId, orderLabel: label }
                    }));
                } else {
                    window.location.href = '{{ route('jastiper.dashboard', [], false) }}?open_chat=' + orderId;
                }
            },
            dismissBadge() {
                this.badgeDismissed = true;
            }
        };
    };
</script>
@endonce

<div class="relative" x-data="jastiperNotifBell()" @click.outside="openNotifications = false">
    <!-- Trigger Button -->
    <button type="button" 
            @click="openNotifications = !openNotifications; if (openNotifications && typeof window.__fetchJastiperNotifs === 'function') window.__fetchJastiperNotifs(true);"
            class="relative {{ $isDark ? 'p-2.5 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700' : 'p-2 rounded-full bg-slate-100 hover:bg-amber-50 text-slate-700 hover:text-amber-600' }} transition shrink-0 focus:outline-none cursor-pointer"
            title="Notifikasi & Pembaruan Jastiper">
        <svg class="{{ $isDark ? 'w-4 h-4' : 'w-5 h-5' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
        </svg>
        
        <span x-show="actionableCount > 0 && !badgeDismissed"
              x-cloak
              x-text="actionableCount > 9 ? '9+' : actionableCount"
              class="jastiper-notif-badge absolute -top-1 -right-1 bg-rose-600 text-white text-[10px] font-black min-w-[20px] h-5 px-1.5 rounded-full flex items-center justify-center leading-none border-2 {{ $isDark ? 'border-slate-950' : 'border-white' }} shadow-xs">
            {{ $actionableCount > 9 ? '9+' : ($actionableCount > 0 ? $actionableCount : '') }}
        </span>
    </button>

    <!-- Mobile Backdrop Overlay -->
    <div x-show="openNotifications" 
         x-cloak 
         style="display: none;"
         @click="openNotifications = false" 
         :class="{ 'pointer-events-none': !openNotifications }"
         class="fixed inset-0 bg-slate-900/40 backdrop-blur-2xs z-40 sm:hidden"></div>

    <!-- Dropdown Notifikasi -->
    <div x-show="openNotifications" 
         x-cloak
         style="display: none;"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
         class="fixed left-3 right-3 top-16 mx-auto max-w-md sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:mx-0 sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-200 z-50 overflow-hidden text-left">
        
        <!-- Header Dropdown -->
        <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-base">🔔</span>
                <span class="font-extrabold text-xs tracking-tight">Notifikasi Jastiper</span>
            </div>
            <div class="flex items-center gap-2">
                <span x-show="actionableCount > 0" x-cloak class="bg-rose-500 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full" x-text="actionableCount + ' Perlu Tindakan'"></span>
                <button type="button" @click="dismissBadge(); openNotifications = false;" class="text-[10px] text-slate-400 hover:text-white underline px-1 py-0.5 transition cursor-pointer">
                    Tandai Dibaca
                </button>
                <button type="button" @click="openNotifications = false" class="text-slate-400 hover:text-white p-1 rounded-lg sm:hidden" title="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </div>

        <!-- List Notifikasi -->
        <div class="max-h-[calc(100vh-10rem)] sm:max-h-[420px] overflow-y-auto divide-y divide-slate-100 p-2 space-y-1.5">
            
            <!-- 1. Pesan Chat Masuk dari Customer (Initial SSR + Live Polling Update) -->
            <div x-show="!liveSynced" class="space-y-1.5">
                @foreach($unreadChats as $chat)
                    <div @click="openChatItem({{ $chat->order_id }}, @js($chat->order?->description ?? 'Pesanan #' . $chat->order_id))"
                         class="p-3 bg-rose-50/80 hover:bg-rose-100/90 rounded-xl border border-rose-200 transition cursor-pointer space-y-1 shadow-2xs">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5 text-rose-700 font-extrabold text-xs">
                                <span>💬</span>
                                <span>Chat Baru: {{ $chat->order?->customer?->name ?? 'Customer' }}</span>
                            </div>
                            <span class="text-[9px] bg-rose-600 text-white font-black px-1.5 py-0.2 rounded-full animate-pulse">
                                Baru
                            </span>
                        </div>
                        <p class="text-xs font-semibold text-slate-800 line-clamp-2">"{{ $chat->message }}"</p>
                        <div class="pt-0.5 flex items-center justify-between text-[10px] text-slate-400">
                            <span>Pesanan #{{ $chat->order_id }} ({{ Str::limit($chat->order?->description ?? 'Jastip', 25) }})</span>
                            <span class="text-rose-600 font-extrabold flex items-center gap-0.5">Balas Chat →</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div x-show="liveSynced && unreadChats.length > 0" x-cloak class="space-y-1.5">
                <template x-for="chat in unreadChats" :key="'j-chat-' + chat.id">
                    <div @click="openChatItem(chat.order_id, chat.order_description)"
                         class="p-3 bg-rose-50/80 hover:bg-rose-100/90 rounded-xl border border-rose-200 transition cursor-pointer space-y-1 shadow-2xs">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5 text-rose-700 font-extrabold text-xs">
                                <span>💬</span>
                                <span x-text="'Chat Baru: ' + chat.customer_name"></span>
                            </div>
                            <span class="text-[9px] bg-rose-600 text-white font-black px-1.5 py-0.2 rounded-full animate-pulse">
                                Baru
                            </span>
                        </div>
                        <p class="text-xs font-semibold text-slate-800 line-clamp-2" x-text="'\u201C' + chat.message + '\u201D'"></p>
                        <div class="pt-0.5 flex items-center justify-between text-[10px] text-slate-400">
                            <span x-text="'Pesanan #' + chat.order_id + ' (' + chat.order_description_short + ')'"></span>
                            <span class="text-rose-600 font-extrabold flex items-center gap-0.5">Balas Chat →</span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- 2. Booking Langsung Masuk (Perlu Respon Terima/Tolak) -->
            @foreach($directBookings as $dOrder)
                <div @click="openNotifications = false; if (window.location.pathname.includes('/jastiper/dashboard')) { const el = document.getElementById('direct-orders-section'); if(el) el.scrollIntoView({behavior:'smooth'}); } else { window.location.href = '{{ route('jastiper.dashboard') }}#direct-orders-section'; }"
                     class="p-3 bg-amber-50 hover:bg-amber-100/90 rounded-xl border border-amber-200 transition cursor-pointer space-y-1.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-1.5 text-amber-900 font-extrabold text-xs">
                            <span>🚨</span>
                            <span>Booking Langsung Masuk</span>
                        </div>
                        <span class="text-[9px] font-black text-rose-700 bg-rose-100 px-2 py-0.5 rounded-md uppercase tracking-wider animate-pulse">
                            Perlu Respon
                        </span>
                    </div>
                    <p class="text-xs font-bold text-slate-800 truncate">
                        {{ $dOrder->description }}
                    </p>
                    <p class="text-[10px] text-amber-800 leading-tight">
                        Customer <b>{{ $dOrder->customer?->name ?? 'Customer' }}</b> memilih Anda secara langsung. Ongkir: <b>Rp{{ number_format($dOrder->estimated_fare, 0, ',', '.') }}</b>.
                    </p>
                    <div class="pt-1 flex items-center justify-between text-[10px] text-slate-500 font-medium border-t border-amber-200/60">
                        <span>Pesanan #{{ $dOrder->id }}</span>
                        <span class="text-rose-600 font-extrabold flex items-center gap-0.5">Buka & Respon →</span>
                    </div>
                </div>
            @endforeach

            <!-- 3. Tawaran Disetujui Customer -->
            @foreach($acceptedOffers as $accOffer)
                <div @click="openNotifications = false; if (window.location.pathname.includes('/jastiper/dashboard')) { const el = document.getElementById('active-orders-section'); if(el) el.scrollIntoView({behavior:'smooth'}); } else { window.location.href = '{{ route('jastiper.dashboard') }}#active-orders-section'; }"
                     class="p-3 bg-emerald-50/80 hover:bg-emerald-100/90 rounded-xl border border-emerald-200 transition cursor-pointer space-y-1 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5 text-emerald-800 font-extrabold text-xs">
                            <span>🎉</span>
                            <span>Tawaran Disetujui Customer!</span>
                        </div>
                        <span class="text-[9px] bg-emerald-600 text-white font-black px-1.5 py-0.2 rounded-md">
                            Deal
                        </span>
                    </div>
                    <p class="text-xs font-bold text-slate-800 truncate">{{ $accOffer->order?->description }}</p>
                    <p class="text-[10px] text-emerald-800">Tawaran Anda telah diterima oleh customer. Pesanan kini siap dibelanjakan & diantar.</p>
                    <div class="pt-0.5 flex items-center justify-between text-[10px] text-emerald-700 font-semibold">
                        <span>Pesanan #{{ $accOffer->order_id }}</span>
                        <span class="underline">Lihat Pesanan Aktif →</span>
                    </div>
                </div>
            @endforeach

            <!-- 4. Pesanan Aktif Sedang Berjalan -->
            @foreach($activeJastipOrders as $actOrder)
                <div @click="openNotifications = false; if (window.location.pathname.includes('/jastiper/dashboard')) { const el = document.getElementById('active-orders-section'); if(el) el.scrollIntoView({behavior:'smooth'}); } else { window.location.href = '{{ route('jastiper.dashboard') }}#active-orders-section'; }"
                     class="p-3 bg-white hover:bg-slate-50 rounded-xl border border-slate-200 transition cursor-pointer space-y-1 shadow-2xs">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-900">
                        <span class="truncate flex items-center gap-1.5">
                            <span>📦</span>
                            <span class="truncate">{{ $actOrder->description }}</span>
                        </span>
                        <span class="text-[9px] text-slate-400 font-normal shrink-0">{{ $actOrder->updated_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-[10px] font-bold text-rose-600 leading-tight">
                        Status: {{ ucfirst(str_replace('_', ' ', $actOrder->status)) }}
                    </p>
                    <div class="pt-0.5 flex items-center justify-between text-[9px] text-slate-500">
                        <span>Customer: {{ $actOrder->customer?->name ?? 'Customer' }}</span>
                        <span class="text-rose-600 font-bold">Update Status Pesanan →</span>
                    </div>
                </div>
            @endforeach

            <!-- 5. Penyesuaian Harga Menunggu Respon Customer -->
            @foreach($jastiperAdjustments as $adj)
                <div @click="openNotifications = false; if (window.location.pathname.includes('/jastiper/dashboard')) { const el = document.getElementById('active-orders-section'); if(el) el.scrollIntoView({behavior:'smooth'}); } else { window.location.href = '{{ route('jastiper.dashboard') }}#active-orders-section'; }"
                     class="p-3 bg-amber-50/70 hover:bg-amber-100/80 rounded-xl border border-amber-200 transition cursor-pointer space-y-1">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5 text-amber-900 font-extrabold text-xs">
                            <span>🏷️</span>
                            <span>Pengajuan Selisih Harga Kasir</span>
                        </div>
                        <span class="text-[9px] bg-amber-500 text-white font-bold px-1.5 py-0.2 rounded-md">
                            Pending
                        </span>
                    </div>
                    <p class="text-xs font-bold text-slate-800 truncate">{{ $adj->item_name }} (+Rp{{ number_format($adj->difference, 0, ',', '.') }})</p>
                    <p class="text-[10px] text-amber-800">Menunggu persetujuan customer sebelum belanja dilanjutkan.</p>
                </div>
            @endforeach

            <!-- 6. Komplain / Sengketa -->
            @foreach($jastiperDisputes as $jDisp)
                <div @click="openNotifications = false; if (window.location.pathname.includes('/jastiper/dashboard')) { const el = document.getElementById('disputed-orders-section'); if(el) el.scrollIntoView({behavior:'smooth'}); } else { window.location.href = '{{ route('jastiper.dashboard') }}#disputed-orders-section'; }"
                     class="p-3 bg-rose-50/70 hover:bg-rose-100/80 rounded-xl border border-rose-200 transition cursor-pointer space-y-1">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5 text-rose-900 font-extrabold text-xs">
                            <span>⚖️</span>
                            <span>Komplain Sengketa Pesanan</span>
                        </div>
                        <span class="text-[9px] bg-rose-600 text-white font-bold px-1.5 py-0.2 rounded-md">
                            Investigasi CS
                        </span>
                    </div>
                    <p class="text-xs font-bold text-slate-800 truncate">{{ $jDisp->description }}</p>
                    <p class="text-[10px] text-slate-600">Pesanan ini sedang dalam peninjauan admin/CS. Cek bukti serah terima.</p>
                </div>
            @endforeach

            <!-- Empty State -->
            <div x-show="unreadChatCount === 0 && staticOtherCount === 0" x-cloak class="py-8 text-center space-y-2">
                <span class="text-3xl block">✨</span>
                <p class="text-xs font-bold text-slate-700">Tidak ada notifikasi baru</p>
                <p class="text-[10px] text-slate-400">Pesan chat customer, info booking baru, dan tawaran akan muncul di sini.</p>
            </div>

        </div>

        <!-- Push Notification Toggle / Test -->
        <div class="px-3 py-2 bg-slate-100/90 border-t border-slate-200 flex items-center justify-between text-[10px]">
            <span class="font-bold text-slate-700 flex items-center gap-1.5">
                <span>📱</span>
                <span>Notifikasi Pop-up HP</span>
            </span>
            <button type="button" 
                    @click="if (window.jastipPushManager) { window.jastipPushManager.requestPermissionAndSubscribe(); } else { alert('PWA Push siap.'); }"
                    class="bg-slate-900 hover:bg-slate-800 text-white font-extrabold px-2.5 py-1 rounded-lg transition text-[9px] cursor-pointer shadow-xs">
                Aktifkan / Uji Coba
            </button>
        </div>

        <!-- Footer -->
        <div class="p-2.5 bg-slate-50 border-t border-slate-100 text-center">
            <a href="{{ route('jastiper.dashboard') }}" class="text-[11px] font-extrabold text-rose-600 hover:text-rose-700 block">
                Buka Dashboard Jastiper Utama →
            </a>
        </div>
    </div>
</div>

