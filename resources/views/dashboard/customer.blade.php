@extends('layouts.support')

@section('title', 'Dashboard Customer')

@section('content')

<script>
    // Helper toast ringan, konsisten dengan pola yang dipakai di dashboard jastiper.
    function customerNotify(message, success = true) {
        const container = document.getElementById('toast-container');
        if (!container) { alert(message); return; }

        const isSuccess = (success === true);
        let safeMessage = String(message || '');
        if (safeMessage.toLowerCase().includes('csrf') || safeMessage.toLowerCase().includes('token mismatch')) {
            safeMessage = 'Sesi Anda telah kedaluwarsa. Silakan muat ulang halaman.';
        }

        const toast = document.createElement('div');
        toast.className = "pointer-events-auto bg-slate-900 text-white border-2 border-slate-900 p-4 rounded-sm flex items-center gap-3 animate-toast-slide-in text-xs font-bold tracking-wide transform transition-all duration-300"
            + (isSuccess ? " shadow-[4px_4px_0px_0px_rgba(16,185,129,1)]" : " shadow-[4px_4px_0px_0px_rgba(244,63,94,1)]");
        toast.innerHTML = `
            <span class="text-base">${isSuccess ? '✅' : '⚠️'}</span>
            <div><p class="font-sans font-semibold text-slate-100 normal-case">${safeMessage}</p></div>
        `;
        container.appendChild(toast);
        setTimeout(() => {
            toast.classList.add('translate-y-2', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    // Alpine component untuk dashboard customer: polling order aktif + tawaran masuk,
    // pilih tawaran (deal), perluas radius, dan batalkan pesanan.
    function customerDashboard(config) {
        return {
            csrfToken: config.csrfToken,
            activeFeedUrl: config.activeFeedUrl,
            acceptOfferUrlTemplate: config.acceptOfferUrlTemplate,
            expandRadiusUrlTemplate: config.expandRadiusUrlTemplate,
            cancelOrderUrlTemplate: config.cancelOrderUrlTemplate,
            paymentPageUrlTemplate: config.paymentPageUrlTemplate,
            orders: [],
            checkinJastipers: config.initialCheckinJastipers || [],
            customerLat: null,
            customerLng: null,
            actionLoading: false,
            initialLoaded: false,
            pollHandle: null,

            searchQuery: '',
            searchResults: [],
            searchLoading: false,
            searchFocused: false,
            searchTimeout: null,

            onSearchInput() {
                if (this.searchTimeout) clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(() => this.performSearch(), 350);
            },

            async performSearch() {
                const query = this.searchQuery.trim();
                if (query.length < 3) {
                    this.searchResults = [];
                    return;
                }
                this.searchLoading = true;
                try {
                    const url = `https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(query)}&format=json&addressdetails=1&limit=5&countrycodes=id`;
                    const res = await fetch(url, {
                        headers: {
                            'Accept-Language': 'id-ID,id;q=0.9'
                        }
                    });
                    const data = await res.json();
                    this.searchResults = data.map(item => {
                        const name = item.address.amenity || item.address.shop || item.address.restaurant || item.address.cafe || item.address.fast_food || item.address.supermarket || item.address.mall || item.address.office || item.name || item.display_name.split(',')[0];
                        return {
                            name: name,
                            display_name: item.display_name,
                            lat: item.lat,
                            lon: item.lon
                        };
                    });
                } catch (e) {
                    // silent fail
                } finally {
                    this.searchLoading = false;
                }
            },

            selectSearchItem(item) {
                const createUrl = new URL('{{ route("customer.orders.create") }}', window.location.origin);
                createUrl.searchParams.set('cat', 'beli-antar');
                createUrl.searchParams.set('origin_address', item.name + ', ' + item.display_name.split(',')[0]);
                createUrl.searchParams.set('origin_lat', item.lat);
                createUrl.searchParams.set('origin_lng', item.lon);
                window.location.href = createUrl.toString();
            },

            init() {
                this.fetchOrders();
                this.detectCustomerGps();

                this.pollHandle = setInterval(() => {
                    if (document.hidden) return;
                    this.fetchOrders(true);
                }, 5000);

                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) {
                        this.fetchOrders(true);
                    }
                });
            },

            detectCustomerGps() {
                if (!navigator.geolocation) return;
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.customerLat = pos.coords.latitude;
                        this.customerLng = pos.coords.longitude;
                        this.fetchOrders(true);
                    },
                    () => {},
                    { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 }
                );
            },

            async fetchOrders(silent = false) {
                try {
                    const url = new URL(new URL(this.activeFeedUrl, window.location.origin).pathname, window.location.origin);
                    if (this.customerLat !== null && this.customerLng !== null) {
                        url.searchParams.set('lat', this.customerLat);
                        url.searchParams.set('lng', this.customerLng);
                    }
                    const res = await fetch(url.pathname + url.search, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.csrf_token) {
                        this.csrfToken = data.csrf_token;
                        const metaCsrf = document.querySelector('meta[name="csrf-token"]');
                        if (metaCsrf) metaCsrf.setAttribute('content', data.csrf_token);
                    }
                    this.orders = data.orders || [];
                    if (Array.isArray(data.checkin_jastipers)) {
                        this.checkinJastipers = data.checkin_jastipers;
                    }
                } catch (e) {
                    // Polling diam-diam gagal (mis. koneksi putus sesaat) — jangan ganggu UI,
                    // biarkan coba lagi di siklus polling berikutnya.
                } finally {
                    this.initialLoaded = true;
                }
            },

            isSearching(order) {
                return order.status === 'menunggu_tawaran' || order.status === 'ada_tawaran';
            },

            getStatusLabel(status) {
                const labels = {
                    'menunggu_tawaran': 'Sedang Mencari Jastiper Terdekat...',
                    'ada_tawaran': 'Ada Tawaran Masuk',
                    'menunggu_pembayaran': 'Menunggu Pembayaran',
                    'deal': 'Deal Terbentuk',
                    'diproses': 'Sedang Diproses',
                    'barang_diambil': 'Barang Telah Diambil',
                    'sedang_diantar': 'Sedang Diantar',
                    'tiba_tujuan': 'Tiba di Tujuan'
                };
                return labels[status] || status.replace('_', ' ');
            },

            needsPayment(order) {
                return order.status === 'menunggu_pembayaran' && !order.has_uploaded_proof;
            },

            paymentUrl(order) {
                return new URL(this.paymentPageUrlTemplate.replace('__ID__', order.id), window.location.origin).pathname;
            },

            isTimeout(order) {
                return this.isSearching(order) && order.seconds_since_created > 120;
            },

            elapsedLabel(order) {
                const mins = Math.floor(order.seconds_since_created / 60);
                return mins < 1 ? 'Baru saja' : `${mins} menit lalu`;
            },

            async acceptOffer(offerId) {
                if (this.actionLoading) return;
                this.actionLoading = true;
                try {
                    const path = new URL(this.acceptOfferUrlTemplate.replace('__ID__', offerId), window.location.origin).pathname;
                    let res = await fetch(path, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ _token: this.csrfToken }),
                    });

                    if (res.status === 419) {
                        try {
                            const tr = await fetch('/csrf-token', { headers: { 'Accept': 'application/json' } });
                            if (tr.ok) {
                                const td = await tr.json();
                                if (td && td.token) {
                                    this.csrfToken = td.token;
                                    res = await fetch(path, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-Requested-With': 'XMLHttpRequest',
                                            'X-CSRF-TOKEN': this.csrfToken,
                                        },
                                        body: JSON.stringify({ _token: this.csrfToken }),
                                    });
                                }
                            }
                        } catch (reErr) {
                            console.warn('Auto-refresh CSRF token failed:', reErr);
                        }
                    }

                    const data = await res.json().catch(() => null);
                    const isSuccess = !!(data && data.success === true);
                    customerNotify(data?.message || (isSuccess ? 'Tawaran jastiper berhasil dipilih!' : 'Gagal memilih tawaran.'), isSuccess);
                    if (isSuccess) await this.fetchOrders(true);
                } catch (e) {
                    customerNotify('Gagal memilih tawaran. Coba lagi.', false);
                } finally {
                    this.actionLoading = false;
                }
            },

            async expandRadius(orderId) {
                if (this.actionLoading) return;
                this.actionLoading = true;
                try {
                    const path = new URL(this.expandRadiusUrlTemplate.replace('__ID__', orderId), window.location.origin).pathname;
                    let res = await fetch(path, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ _token: this.csrfToken }),
                    });

                    if (res.status === 419) {
                        try {
                            const tr = await fetch('/csrf-token', { headers: { 'Accept': 'application/json' } });
                            if (tr.ok) {
                                const td = await tr.json();
                                if (td && td.token) {
                                    this.csrfToken = td.token;
                                    res = await fetch(path, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-Requested-With': 'XMLHttpRequest',
                                            'X-CSRF-TOKEN': this.csrfToken,
                                        },
                                        body: JSON.stringify({ _token: this.csrfToken }),
                                    });
                                }
                            }
                        } catch (reErr) {
                            console.warn('Auto-refresh CSRF token failed:', reErr);
                        }
                    }

                    const data = await res.json().catch(() => null);
                    const isSuccess = !!(data && data.success === true);
                    customerNotify(data?.message || (isSuccess ? 'Radius berhasil diperluas!' : 'Gagal memperluas radius.'), isSuccess);
                    if (isSuccess) await this.fetchOrders(true);
                } catch (e) {
                    customerNotify('Gagal memperluas radius. Coba lagi.', false);
                } finally {
                    this.actionLoading = false;
                }
            },

            async cancelOrder(orderId) {
                if (this.actionLoading) return;
                if (!confirm('Yakin ingin membatalkan pesanan ini?')) return;

                this.actionLoading = true;
                try {
                    const path = new URL(this.cancelOrderUrlTemplate.replace('__ID__', orderId), window.location.origin).pathname;
                    let res = await fetch(path, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ _token: this.csrfToken }),
                    });

                    if (res.status === 419) {
                        try {
                            const tr = await fetch('/csrf-token', { headers: { 'Accept': 'application/json' } });
                            if (tr.ok) {
                                const td = await tr.json();
                                if (td && td.token) {
                                    this.csrfToken = td.token;
                                    res = await fetch(path, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-Requested-With': 'XMLHttpRequest',
                                            'X-CSRF-TOKEN': this.csrfToken,
                                        },
                                        body: JSON.stringify({ _token: this.csrfToken }),
                                    });
                                }
                            }
                        } catch (reErr) {
                            console.warn('Auto-refresh CSRF token failed:', reErr);
                        }
                    }

                    const data = await res.json().catch(() => null);
                    const isSuccess = !!(data && data.success === true);
                    customerNotify(data?.message || (isSuccess ? 'Pesanan berhasil dibatalkan.' : 'Gagal membatalkan pesanan.'), isSuccess);
                    if (isSuccess) await this.fetchOrders(true);
                } catch (e) {
                    customerNotify('Gagal membatalkan pesanan. Coba lagi.', false);
                } finally {
                    this.actionLoading = false;
                }
            },

            // Addon Modal State
            addonModalOpen: false,
            addonOrderId: null,
            addonDescription: '',
            addonLoading: false,

            openAddonModal(orderId) {
                this.addonOrderId = orderId;
                this.addonDescription = '';
                this.addonModalOpen = true;
            },

            closeAddonModal() {
                this.addonModalOpen = false;
                this.addonOrderId = null;
            },

            async submitAddon() {
                if (!this.addonDescription.trim() || this.addonLoading || !this.addonOrderId) return;
                this.addonLoading = true;
                try {
                    const path = `/customer/orders/${this.addonOrderId}/addon`;
                    const res = await fetch(path, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ description: this.addonDescription })
                    });
                    const data = await res.json();
                    customerNotify(data.message || (data.success ? 'Berhasil mengajukan tambahan item!' : 'Gagal'), data.success);
                    if (data.success) {
                        this.closeAddonModal();
                        await this.fetchOrders(true);
                    }
                } catch (e) {
                    customerNotify('Terjadi kesalahan koneksi.', false);
                } finally {
                    this.addonLoading = false;
                }
            },

            async submitAddonPayment(orderId, addonId, method) {
                if (this.actionLoading) return;
                this.actionLoading = true;
                try {
                    const res = await fetch(`/customer/orders/${orderId}/addon/${addonId}/pay`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ payment_method: method })
                    });
                    const data = await res.json();
                    customerNotify(data.message, data.success);
                    if (data.success) {
                        await this.fetchOrders(true);
                    }
                } catch (e) {
                    customerNotify('Gagal memproses pembayaran tambahan.', false);
                } finally {
                    this.actionLoading = false;
                }
            },
        };
    }
</script>

@php
    $initialCheckinJastipers = isset($checkinJastipers)
        ? $checkinJastipers->take(4)->map(function ($cj) {
            return [
                'id' => $cj->id,
                'name' => $cj->name,
                'initials' => strtoupper(substr($cj->name, 0, 2)),
                'rating' => $cj->badge ? number_format($cj->badge->avg_rating, 1) : '5.0',
                'checkin_location' => $cj->checkin_location,
                'booking_url' => route('customer.orders.create', [
                    'jastiper_id' => $cj->id,
                    'location' => $cj->checkin_location,
                ]),
            ];
        })->values()
        : collect([]);
@endphp

<div class="min-h-screen bg-[#F3F4F6] pb-16"
    x-data='customerDashboard({
        csrfToken: @json(csrf_token()),
        activeFeedUrl: @json(route("customer.orders.active-feed")),
        acceptOfferUrlTemplate: @json(route("customer.offers.accept", ["id" => "__ID__"])),
        expandRadiusUrlTemplate: @json(route("customer.orders.expand-radius", ["id" => "__ID__"])),
        cancelOrderUrlTemplate: @json(route("customer.orders.cancel", ["id" => "__ID__"])),
        paymentPageUrlTemplate: @json(route("customer.orders.payment.page", ["id" => "__ID__"])),
        initialCheckinJastipers: @json($initialCheckinJastipers),
    })'
>
    <!-- Desktop Search Header & Chat (Gojek App Bar Style) -->
    <div class="bg-white border-b border-slate-200/80 sticky top-16 sm:static z-40 sm:z-auto px-4 py-3.5 shadow-sm sm:shadow-none">
        <div class="max-w-4xl mx-auto flex items-center justify-between gap-4">
            
            <!-- Search Bar dengan Live Autocomplete Dropdown (Gojek Instant Search) -->
            <div x-data="searchAutocomplete({ endpoint: '{{ route('customer.search.live') }}', searchUrl: '{{ route('customer.search') }}' })" 
                 @click.outside="open = false" 
                 class="relative flex-grow block">
                <form action="{{ route('customer.search') }}" method="GET" @submit="handleSubmit($event)">
                    <div class="relative">
                        <input type="text" 
                               name="q" 
                               x-model="query" 
                               @input.debounce.250ms="performSearch()"
                               @focus="if(results && results.total > 0) open = true"
                               @keydown.escape="open = false"
                               placeholder="Cari layanan, makanan, toko, atau ekspedisi..." 
                               autocomplete="off"
                               class="w-full bg-[#F3F4F6] border border-slate-200 text-slate-700 placeholder-slate-400 pl-11 pr-8 py-2.5 rounded-full text-xs font-semibold focus:outline-none focus:bg-white focus:border-rose-500 transition duration-150 h-[38px]">
                        
                        <button type="submit" class="absolute left-4 top-2.5 text-slate-400 hover:text-slate-600" title="Cari">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </button>

                        <!-- Tombol Hapus Input -->
                        <button type="button" 
                                x-show="query && query.length > 0" 
                                @click="query = ''; results = null; open = false;"
                                class="absolute right-3.5 top-2.5 text-slate-400 hover:text-slate-600 text-xs font-bold" 
                                style="display: none;" 
                                title="Hapus">
                            ✕
                        </button>

                        <!-- Loading Spinner -->
                        <div x-show="loading" class="absolute right-8 top-3" style="display: none;">
                            <svg class="animate-spin w-3.5 h-3.5 text-rose-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        </div>
                    </div>
                </form>

                <!-- Floating Dropdown Hasil Pencarian Langsung -->
                <div x-show="open && query && query.trim().length > 0" 
                     x-cloak 
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                     class="absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl shadow-2xl border border-slate-200 z-50 overflow-hidden text-left divide-y divide-slate-100 max-h-[460px] overflow-y-auto">
                    
                    <!-- 1. Layanan Jastip -->
                    <template x-if="results && results.services && results.services.length > 0">
                        <div>
                            <div class="px-3.5 py-1.5 bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center justify-between">
                                <span>🚀 Layanan Jastip</span>
                                <span class="text-[9px] text-rose-600 font-bold" x-text="results.services.length + ' Ditemukan'"></span>
                            </div>
                            <div class="divide-y divide-slate-50">
                                <template x-for="svc in results.services" :key="'svc-' + svc.id">
                                    <a :href="svc.url" class="flex items-center gap-3 p-2.5 hover:bg-rose-50/60 transition group">
                                        <div class="w-9 h-9 rounded-xl bg-slate-100 p-1 flex items-center justify-center shrink-0 border border-slate-200 group-hover:scale-105 transition-transform">
                                            <img :src="svc.image" :alt="svc.name" class="w-7 h-7 object-contain">
                                        </div>
                                        <div class="min-w-0 flex-grow">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-extrabold text-xs text-slate-900 group-hover:text-rose-600 transition" x-text="svc.name"></span>
                                                <span class="text-[8px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded border" :class="svc.badge_color" x-text="svc.subtitle"></span>
                                            </div>
                                            <p class="text-[10px] text-slate-500 line-clamp-1 mt-0.5 leading-snug" x-text="svc.description"></p>
                                        </div>
                                        <span class="text-slate-400 group-hover:text-rose-600 text-xs font-bold">→</span>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- 2. Toko & Restoran -->
                    <template x-if="results && results.merchants && results.merchants.length > 0">
                        <div>
                            <div class="px-3.5 py-1.5 bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center justify-between">
                                <span>🏪 Toko & Restoran</span>
                                <span class="text-[9px] text-amber-600 font-bold" x-text="results.merchants.length + ' Mitra'"></span>
                            </div>
                            <div class="divide-y divide-slate-50">
                                <template x-for="m in results.merchants" :key="'m-' + m.id">
                                    <a :href="m.url" class="flex items-center gap-3 p-2.5 hover:bg-amber-50/60 transition group">
                                        <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200/80 flex items-center justify-center shrink-0 text-base">
                                            <span x-text="m.type === 'mart' ? '🛒' : '🏪'"></span>
                                        </div>
                                        <div class="min-w-0 flex-grow">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-extrabold text-xs text-slate-900 group-hover:text-amber-700 transition truncate" x-text="m.name"></span>
                                                <span class="text-[8px] font-bold text-amber-700 bg-amber-100/70 px-1 rounded" x-text="m.type_label"></span>
                                            </div>
                                            <p class="text-[10px] text-slate-400 truncate mt-0.5" x-text="m.address"></p>
                                        </div>
                                        <span class="text-slate-400 group-hover:text-amber-700 text-xs font-bold">→</span>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- 3. Produk / Menu Makanan -->
                    <template x-if="results && results.products && results.products.length > 0">
                        <div>
                            <div class="px-3.5 py-1.5 bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center justify-between">
                                <span>🍔 Menu & Produk</span>
                                <span class="text-[9px] text-rose-600 font-bold" x-text="results.products.length + ' Produk'"></span>
                            </div>
                            <div class="divide-y divide-slate-50">
                                <template x-for="p in results.products" :key="'p-' + p.id">
                                    <a :href="p.url" class="flex items-center gap-3 p-2.5 hover:bg-rose-50/60 transition group">
                                        <div class="w-9 h-9 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0 overflow-hidden text-base">
                                            <template x-if="p.image">
                                                <img :src="p.image" :alt="p.name" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!p.image">
                                                <span class="text-[10px] font-bold text-slate-400" x-text="p.initials"></span>
                                            </template>
                                        </div>
                                        <div class="min-w-0 flex-grow">
                                            <div class="flex items-center justify-between gap-1">
                                                <span class="font-bold text-xs text-slate-900 group-hover:text-rose-600 transition truncate" x-text="p.name"></span>
                                                <span class="font-black text-xs text-rose-600 shrink-0" x-text="p.formatted_price"></span>
                                            </div>
                                            <p class="text-[10px] text-slate-400 truncate mt-0.5" x-text="p.merchant_name"></p>
                                        </div>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Tidak Ada Hasil Instan -->
                    <template x-if="!loading && results && results.total === 0">
                        <div class="p-4 text-center space-y-1">
                            <p class="text-xs font-semibold text-slate-700">Tidak ada layanan, produk, atau toko yang cocok</p>
                            <p class="text-[10px] text-slate-400">Tekan Enter atau ketuk di bawah untuk mencari di seluruh database.</p>
                        </div>
                    </template>

                    <!-- Tombol Lihat Semua Hasil (Enter) -->
                    <a :href="results?.search_all_url || (searchUrl + '?q=' + encodeURIComponent(query))" 
                       class="flex items-center justify-between px-3.5 py-2.5 bg-rose-50/70 hover:bg-rose-100/90 text-rose-700 font-bold text-xs transition">
                        <span class="flex items-center gap-2 truncate">
                            <span>🔍</span>
                            <span class="truncate">Lihat semua hasil untuk "<span class="font-black text-rose-800" x-text="query"></span>"</span>
                        </span>
                        <span class="text-[9px] font-black uppercase tracking-wider bg-rose-600 text-white px-2 py-0.5 rounded-full shrink-0 flex items-center gap-1 shadow-2xs">
                            <span>Cari</span>
                            <span>↵</span>
                        </span>
                    </a>
                </div>
            </div>

            <!-- Chat Action Button (Swapped with Profile - Gojek Top Bar Style) -->
            @php
                $topUnreadChatCount = \App\Models\Chat::whereHas('order', fn($q) => $q->where('customer_id', $customer->id))
                    ->where('sender_role', '!=', 'customer')
                    ->where('is_read', false)
                    ->count();
            @endphp
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('customer.chats') }}" 
                   class="relative group p-2 rounded-full bg-slate-100 hover:bg-rose-50 text-slate-700 hover:text-rose-600 transition shadow-xs flex items-center justify-center w-9 h-9 border border-slate-200/80" 
                   title="Pesan Chat">
                    <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                    </svg>
                    @if($topUnreadChatCount > 0)
                        <span class="absolute -top-1 -right-1 bg-rose-600 text-white text-[9px] font-black min-w-[18px] h-4.5 px-1 rounded-full flex items-center justify-center border-2 border-white shadow-xs">
                            {{ $topUnreadChatCount > 9 ? '9+' : $topUnreadChatCount }}
                        </span>
                    @endif
                </a>
            </div>

        </div>
    </div>

    <!-- Main Container -->
    <div class="max-w-md mx-auto px-4 mt-6 space-y-6">
        
        <!-- Welcome Greeting -->
        <div>
            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Selamat Datang</span>
            <h2 class="font-display font-black text-xl text-slate-900 leading-none mt-1">{{ $customer->name }}</h2>
        </div>

        <!-- Peringatan Mendesak: Konfirmasi Perubahan Harga Toko (Jika Ada) -->
        @if(isset($pendingPriceAdjustments) && $pendingPriceAdjustments->isNotEmpty())
            <div class="space-y-2">
                @foreach($pendingPriceAdjustments as $adj)
                    <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white rounded-2xl p-4 shadow-lg border border-amber-400/40 space-y-2.5 animate-pulse">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <span class="text-2xl shrink-0">🏷️</span>
                                <div class="min-w-0 text-left">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[9px] font-black uppercase tracking-wider bg-white/20 text-white px-2 py-0.5 rounded-full backdrop-blur-xs">
                                            Perlu Konfirmasi
                                        </span>
                                        <span class="text-[10px] font-bold text-amber-100">Pesanan #{{ $adj->order_id }}</span>
                                    </div>
                                    <h4 class="font-black text-sm text-white mt-1 leading-snug">
                                        Harga Toko Berubah: {{ $adj->item_name }}
                                    </h4>
                                    <p class="text-xs text-amber-100 mt-0.5 font-medium leading-relaxed">
                                        Harga asli toko: <strong>Rp {{ number_format($adj->proposed_price, 0, ',', '.') }}</strong> (<span class="font-extrabold text-white">+Rp {{ number_format($adj->difference, 0, ',', '.') }}</span>).
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-white/20 flex items-center justify-between gap-2">
                            <span class="text-[10px] text-amber-100 font-medium text-left">Konfirmasi agar jastiper dapat melanjutkan belanja</span>
                            <a href="{{ route('customer.orders.show', $adj->order_id) }}" 
                               class="bg-white text-amber-900 hover:bg-amber-50 active:scale-95 font-black text-xs px-4 py-2 rounded-xl transition shadow-md shrink-0 flex items-center gap-1">
                                <span>Tinjau</span>
                                <span>→</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Gopay Card Layout (JastipKuy Pay) -->
        <div class="-mx-4 px-4 pt-1 pb-2.5 !mt-2">
            <div class="bg-telkomsel-pattern-card text-white rounded-3xl p-4 shadow-lg border border-rose-500/20 relative overflow-hidden">
                <!-- Background Banner from Mobile scaled to hide white margins -->
                <img src="{{ asset('images/jkpay_banner.png') }}" class="absolute inset-0 w-full h-full object-cover scale-[1.3] origin-center pointer-events-none z-0">
                
                <div class="flex items-center justify-between relative z-10 gap-2">
                    <!-- Left Section: Balance & Brand -->
                    <a href="{{ route('customer.wallet') }}" class="group flex flex-col justify-center space-y-2 pr-3 border-r border-white/20 shrink-0 hover:opacity-90 transition">
                        <div class="flex items-center gap-1.5">
                            <!-- Tiny GoPay-style Logo -->
                            <span class="text-[9px] font-black tracking-tighter bg-white text-rose-600 px-1.5 py-0.5 rounded-sm uppercase">JK PAY</span>
                        </div>
                        <div>
                            <div class="text-xl font-black font-display tracking-tight leading-none">Rp {{ number_format($balance, 0, ',', '.') }}</div>
                            <span class="text-[7px] text-rose-100 font-semibold block mt-1 group-hover:underline">Tap untuk riwayat</span>
                        </div>
                    </a>

                    <!-- Right Section: Quick Action Buttons (Top Up & Riwayat) -->
                    <div class="flex-grow flex justify-end gap-6 items-center pr-2 text-center">
                        
                        <!-- Top Up -->
                        <a href="{{ route('customer.wallet') }}" class="group flex flex-col items-center gap-1.5 focus:outline-none">
                            <div class="w-8 h-8 bg-white/15 group-hover:bg-white/25 rounded-xl flex items-center justify-center transition">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            </div>
                            <span class="text-[9px] font-bold text-white tracking-wide">Top Up</span>
                        </a>

                        <!-- Riwayat -->
                        <a href="{{ route('customer.wallet') }}" class="group flex flex-col items-center gap-1.5 focus:outline-none">
                            <div class="w-8 h-8 bg-white/15 group-hover:bg-white/25 rounded-xl flex items-center justify-center transition">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                            </div>
                            <span class="text-[9px] font-bold text-white tracking-wide">Riwayat</span>
                        </a>

                    </div>
                </div>
            </div>
        </div>

        <!-- Promo Flyer Banner Card (Dinamis dari admin) -->
        @php
            $flyerPromos = $promos->where('type', 'flyer');
            $adsPromos = $promos->where('type', 'ads');
        @endphp

        @foreach($flyerPromos as $promo)
        <div class="block bg-slate-950 border border-slate-800 text-white rounded-3xl p-4 shadow-md hover:scale-[1.01] transition duration-150 relative overflow-hidden group cursor-pointer mb-3" onclick="showMaintenanceToast(event)">
            <div class="absolute -right-6 -bottom-6 w-24 h-24 bg-rose-600/25 rounded-full blur-xl"></div>
            <div class="flex justify-between items-center gap-3 relative z-10">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-rose-500 to-rose-700 rounded-2xl flex items-center justify-center shrink-0 shadow-md shadow-rose-600/30">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5 mb-0.5">
                            @if($promo->badge_1)
                            <span class="text-[9px] bg-rose-600 text-white font-black px-2 py-0.5 rounded-md uppercase tracking-wider">{{ $promo->badge_1 }}</span>
                            @endif
                            @if($promo->badge_2)
                            <span class="text-[9px] text-amber-400 font-bold">{{ $promo->badge_2 }}</span>
                            @endif
                        </div>
                        <h4 class="font-display font-black text-xs uppercase tracking-wider text-white">{{ $promo->title }}</h4>
                        @if($promo->description)
                        <p class="text-[10px] text-slate-300 font-medium mt-0.5 leading-tight">{{ $promo->description }}</p>
                        @endif
                    </div>
                </div>
                @if($promo->button_text)
                <span class="text-xs bg-rose-600 hover:bg-rose-700 text-white font-extrabold px-3.5 py-1.5 rounded-full uppercase tracking-wider shrink-0 shadow-sm">
                    {{ $promo->button_text }}
                </span>
                @endif
            </div>
        </div>
        @endforeach

        <!-- JastipKuy Services Row (Menu Grid: 4 Layanan Utama) -->
        <div id="layanan-jastip" class="bg-white border border-slate-200/80 p-4 sm:p-5 rounded-3xl shadow-sm space-y-3.5">
            <h3 class="font-display font-black text-xs text-slate-800 uppercase tracking-wider">Layanan Belanja Jastip</h3>
            
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3.5">
                
                <!-- 1. Beli-Antar (GoFood Style) -->
                <a href="{{ route('customer.food') }}" class="group bg-white border border-slate-200 hover:border-rose-400 hover:shadow-md hover:shadow-rose-500/10 rounded-2xl p-2.5 sm:p-3.5 flex flex-col items-center justify-center text-center transition duration-200 focus:outline-none">
                    <img src="{{ asset('images/services/beli-antar.png') }}" alt="Beli-Antar" class="w-14 h-12 sm:w-16 sm:h-14 object-contain mb-1.5 group-hover:scale-105 transition-transform drop-shadow-xs rounded-xl">
                    <span class="text-[11px] sm:text-xs font-bold text-slate-800 leading-tight mb-0.5">Beli-Antar</span>
                    <span class="text-[8px] sm:text-[9px] text-slate-500 font-medium leading-tight">Jastip Kuliner</span>
                </a>

                <!-- 2. Belanja Retail (Minimarket / Pasar) -->
                <a href="{{ route('customer.mart') }}" class="group bg-white border border-slate-200 hover:border-amber-400 hover:shadow-md hover:shadow-amber-500/10 rounded-2xl p-2.5 sm:p-3.5 flex flex-col items-center justify-center text-center transition duration-200 focus:outline-none">
                    <img src="{{ asset('images/services/toko-kirim.png') }}" alt="Belanja Retail" class="w-14 h-12 sm:w-16 sm:h-14 object-contain mb-1.5 group-hover:scale-105 transition-transform drop-shadow-xs rounded-xl">
                    <span class="text-[11px] sm:text-xs font-bold text-slate-800 leading-tight mb-0.5">Belanja Retail</span>
                    <span class="text-[8px] sm:text-[9px] text-slate-500 font-medium leading-tight">Minimarket/Pasar</span>
                </a>

                <!-- 3. Ambil & Antar (Barang & Dokumen) -->
                <a href="{{ route('customer.orders.create') }}?cat=ambil-antar" class="group bg-white border border-slate-200 hover:border-sky-400 hover:shadow-md hover:shadow-sky-500/10 rounded-2xl p-2.5 sm:p-3.5 flex flex-col items-center justify-center text-center transition duration-200 focus:outline-none">
                    <img src="{{ asset('images/services/ambil-antar.png') }}" alt="Ambil & Antar" class="w-14 h-12 sm:w-16 sm:h-14 object-contain mb-1.5 group-hover:scale-105 transition-transform drop-shadow-xs rounded-xl">
                    <span class="text-[11px] sm:text-xs font-bold text-slate-800 leading-tight mb-0.5">Ambil & Antar</span>
                    <span class="text-[8px] sm:text-[9px] text-slate-500 font-medium leading-tight">Barang & Dokumen</span>
                </a>

                <!-- 4. Pihak Ketiga -->
                <a href="{{ route('customer.orders.create') }}?cat=kirim-pihak-ketiga" class="group bg-white border border-slate-200 hover:border-indigo-400 hover:shadow-md hover:shadow-indigo-500/10 rounded-2xl p-2.5 sm:p-3.5 flex flex-col items-center justify-center text-center transition duration-200 focus:outline-none">
                    <img src="{{ asset('images/services/kirim-pihak-ketiga.png') }}" alt="Pihak Ketiga" class="w-14 h-12 sm:w-16 sm:h-14 object-contain mb-1.5 group-hover:scale-105 transition-transform drop-shadow-xs rounded-xl">
                    <span class="text-[11px] sm:text-xs font-bold text-slate-800 leading-tight mb-0.5">Pihak Ketiga</span>
                    <span class="text-[8px] sm:text-[9px] text-slate-500 font-medium leading-tight">Ekspedisi/Agen</span>
                </a>

            </div>
        </div>

        <!-- Jastiper Check-in Siaga di Lokasi (Booking Langsung — Live Real-time Tanpa Refresh) -->
        <div x-show="checkinJastipers.length > 0"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             x-cloak
             class="bg-white border border-slate-200/80 p-4 sm:p-5 rounded-3xl shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <h3 class="font-display font-black text-xs text-slate-800 uppercase tracking-wider">Jastiper Sedang di Lokasi Belanja</h3>
                </div>
                <a href="{{ route('customer.booking') }}" class="text-[10px] font-bold text-rose-600 hover:text-rose-700 flex items-center gap-0.5">
                    <span>Lihat Semua</span>
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <p class="text-[10px] text-slate-500 leading-relaxed -mt-1">
                Jastiper berikut sedang berada di lokasi belanja & siap membelikan titipan Anda langsung tanpa antre.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <template x-for="cj in checkinJastipers" :key="cj.id">
                    <div class="bg-slate-50 border border-slate-200/80 hover:border-rose-300 rounded-2xl p-3 flex items-center justify-between gap-3 transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-slate-900 text-rose-500 font-black text-xs flex items-center justify-center shrink-0 border border-slate-800 shadow-xs" x-text="cj.initials"></div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-xs text-slate-800 truncate" x-text="cj.name"></span>
                                    <span class="text-[9px] text-amber-500 font-bold shrink-0" x-text="'⭐ ' + cj.rating"></span>
                                </div>
                                <span class="text-[10px] text-emerald-700 font-bold flex items-center gap-1 truncate mt-0.5" x-text="'📍 ' + cj.checkin_location"></span>
                            </div>
                        </div>
                        <a :href="cj.booking_url" class="shrink-0 bg-rose-600 hover:bg-rose-700 text-white font-black text-[9px] px-3 py-2 rounded-xl uppercase tracking-wider shadow-xs transition">
                            Titip Sini
                        </a>
                    </div>
                </template>
            </div>
        </div>

        <!-- Promos Ads Banner Carousel -->
        @if($adsPromos->count() > 0)
        <div class="space-y-3">
            <h3 class="font-display font-black text-xs text-slate-800 uppercase tracking-wider">Promo Rekomendasi</h3>
            
            @foreach($adsPromos as $promo)
            <div class="w-full {{ $promo->image_path ? '' : 'bg-telkomsel-pattern-promo' }} text-white rounded-3xl p-5 shadow-sm relative overflow-hidden border border-rose-400/20 mb-3">
                @if($promo->image_path)
                <!-- Custom Background Banner -->
                <img src="{{ asset('storage/'.$promo->image_path) }}" class="absolute inset-0 w-full h-full object-cover pointer-events-none z-0">
                <div class="absolute inset-0 bg-black/40 z-0"></div> <!-- Overlay biar text tetep kebaca -->
                @else
                <!-- Default Background Banner -->
                <img src="{{ asset('images/promo_banner.png') }}" class="absolute inset-0 w-full h-full object-cover scale-[1.12] origin-center pointer-events-none z-0">
                @endif
                <div class="relative z-10 space-y-3">
                    @if($promo->badge_1)
                    <span class="text-[8px] bg-white text-rose-600 px-2 py-0.5 rounded-full font-black uppercase tracking-wider">{{ $promo->badge_1 }}</span>
                    @endif
                    <div>
                        <h4 class="font-display font-black text-sm">{{ $promo->title }}</h4>
                        @if($promo->description)
                        <p class="text-[9px] text-rose-100 mt-1 max-w-[240px]">{{ $promo->description }}</p>
                        @endif
                    </div>
                    @if($promo->terms)
                    <div class="text-[8px] text-rose-200/90 font-mono">{{ $promo->terms }}</div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <!-- Pelacakan Pesanan Aktif (Active Order Tracker + Bidding List) -->
        <div class="bg-white border border-slate-200/80 p-5 rounded-3xl shadow-sm space-y-4">
            <h3 class="font-display font-black text-xs text-slate-800 uppercase tracking-wider">Pesanan Aktif Anda</h3>

            <!-- Loading skeleton saat pertama kali load -->
            <div x-show="!initialLoaded" class="space-y-3">
                <div class="h-20 bg-slate-100 rounded-2xl animate-pulse"></div>
            </div>

            <!-- Empty state -->
            <div x-show="initialLoaded && orders.length === 0" x-cloak>
                <div class="bg-slate-50 border border-slate-200 p-4 rounded-2xl flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 text-left">
                        <div class="w-10 h-10 bg-slate-200/50 rounded-full flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-[11px] text-slate-700">Belum Ada Belanjaan Aktif</h4>
                            <p class="text-[9px] text-slate-400 leading-normal mt-0.5">Riwayat & posisi kurir akan muncul di sini setelah memesan.</p>
                        </div>
                    </div>

                    <a href="#layanan-jastip" class="inline-flex items-center justify-center bg-rose-600 hover:bg-rose-700 text-white font-bold text-[9px] px-4 py-2.5 rounded-full transition uppercase tracking-wider whitespace-nowrap shadow-sm">
                        Pilih Layanan
                    </a>
                </div>
            </div>

            <!-- Daftar order aktif (real-time via polling) -->
            <div class="space-y-3">
                <template x-for="order in orders" :key="order.id">
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-3">

                        <!-- Header: deskripsi + estimasi/agreed fare -->
                        <div class="flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3 text-left min-w-0">
                                <div class="w-10 h-10 bg-rose-50 rounded-full flex items-center justify-center shrink-0 border border-rose-100">
                                    <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                                </div>
                                <div class="min-w-0">
                                    <a :href="'/customer/orders/' + order.id" class="group block">
                                        <h4 class="font-bold text-[11px] text-slate-800 line-clamp-2 leading-tight group-hover:text-rose-600 transition-colors" x-text="order.description"></h4>
                                    </a>
                                    <!-- Preview Daftar Belanjaan / Makanan -->
                                    <template x-if="order.items && order.items.length > 0">
                                        <div class="flex flex-wrap gap-1 mt-1.5">
                                            <template x-for="(item, idx) in order.items.slice(0, 3)" :key="idx">
                                                <span class="inline-flex items-center gap-1 bg-white border border-slate-200 text-slate-750 text-[8px] font-bold px-2 py-0.5 rounded-md shadow-2xs">
                                                    <span class="text-rose-600 font-extrabold" x-text="item.quantity + 'x'"></span>
                                                    <span class="truncate max-w-[130px]" x-text="item.name_clean"></span>
                                                </span>
                                            </template>
                                            <span x-show="order.items.length > 3" class="text-[8px] text-slate-400 font-bold self-center" x-text="'+' + (order.items.length - 3) + ' lagi'"></span>
                                        </div>
                                    </template>
                                    <div class="flex items-center gap-2 mt-1">
                                        <p class="text-[9px] text-slate-400 leading-normal">
                                            Status:
                                            <span class="font-extrabold uppercase"
                                                :class="order.status === 'menunggu_pembayaran' ? 'text-rose-500' : (['deal', 'diproses', 'barang_diambil', 'sedang_diantar', 'tiba_tujuan'].includes(order.status) ? 'text-emerald-500' : 'text-amber-500')"
                                                x-text="getStatusLabel(order.status)"></span>
                                        </p>
                                        <span class="text-slate-300">•</span>
                                        <a :href="'/customer/orders/' + order.id" class="text-[9px] font-bold text-rose-600 hover:underline">Rincian &rarr;</a>
                                    </div>
                                    <p x-show="order.jastiper" x-cloak class="text-[8px] text-slate-500 mt-0.5">
                                        Mitra Jastiper: <b x-text="order.jastiper?.name"></b> (<span x-text="order.jastiper?.phone_number"></span>)
                                    </p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-[8px] uppercase font-bold text-slate-400 block tracking-wide" x-text="order.status === 'deal' ? 'Ongkos Disepakati' : 'Estimasi Ongkir'"></span>
                                <span class="text-xs font-black text-rose-600" x-text="order.status === 'deal' ? order.agreed_fare_formatted : order.estimated_fare_formatted"></span>
                            </div>
                        </div>

                        <!-- Banner Perlu Konfirmasi Perubahan Harga Toko (Realtime Polling) -->
                        <template x-if="order.has_pending_adjustment">
                            <div class="bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded-xl p-3 flex items-center justify-between gap-2 shadow-xs animate-pulse text-left">
                                <div class="min-w-0 flex items-center gap-2">
                                    <span class="text-base shrink-0">🏷️</span>
                                    <div class="min-w-0">
                                        <p class="text-[9px] font-black uppercase tracking-wider leading-tight text-amber-100">Harga Toko Berubah</p>
                                        <p class="text-[11px] font-bold text-white truncate mt-0.5" x-text="order.pending_adjustment?.item_name + ' (' + order.pending_adjustment?.difference_formatted + ')'"></p>
                                    </div>
                                </div>
                                <a :href="'/customer/orders/' + order.id" 
                                   class="bg-white text-amber-900 font-extrabold text-[10px] px-3 py-1.5 rounded-lg shrink-0 shadow-xs hover:bg-amber-50 cursor-pointer">
                                    Konfirmasi →
                                </a>
                            </div>
                        </template>

                        <!-- Banner Bayar Sekarang: muncul begitu order 'menunggu_pembayaran' -->
                        <template x-if="needsPayment(order)">
                            <div class="space-y-1.5 w-full">
                                <a :href="paymentUrl(order)"
                                    class="w-full bg-rose-600 hover:bg-rose-700 text-white font-bold text-[9px] py-2.5 rounded-xl transition uppercase tracking-wide flex items-center justify-center gap-1.5 shadow-xs">
                                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                    <span>Bayar Sekarang</span>
                                </a>
                                <button type="button" @click="cancelOrder(order.id)" :disabled="actionLoading"
                                    class="w-full bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-slate-200 hover:border-rose-200 font-bold text-[9px] py-2 rounded-xl transition uppercase tracking-wide flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    <span>Batalkan Pesanan</span>
                                </button>
                            </div>
                        </template>

                        <!-- Banner Menunggu Verifikasi Admin -->
                        <template x-if="order.status === 'menunggu_pembayaran' && order.has_uploaded_proof">
                            <div class="space-y-1.5 w-full">
                                <a :href="paymentUrl(order)"
                                    class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold text-[9px] py-2.5 rounded-xl transition uppercase tracking-wide flex items-center justify-center gap-1.5 shadow-xs">
                                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span>Menunggu Verifikasi Admin</span>
                                </a>
                                <button type="button" @click="cancelOrder(order.id)" :disabled="actionLoading"
                                    class="w-full bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-slate-200 hover:border-rose-200 font-bold text-[9px] py-2 rounded-xl transition uppercase tracking-wide flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    <span>Batalkan Pesanan</span>
                                </button>
                            </div>
                        </template>

                        <!-- Konfirmasi Terima Barang & Verifikasi Nota Akhir: muncul saat order 'tiba_tujuan' -->
                        <template x-if="order.status === 'tiba_tujuan'">
                            <div class="space-y-2">
                                <template x-if="order.settlement_summary">
                                    <div class="bg-amber-50/80 border border-amber-200 rounded-xl p-3 space-y-2 text-[10px]">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-amber-900 uppercase tracking-wide">🧾 Verifikasi Nota Akhir Toko</span>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-white border border-amber-200 text-amber-800" x-text="order.settlement_summary.status_label"></span>
                                        </div>

                                        <div class="grid grid-cols-2 gap-2" x-show="order.delivery_photo_url || order.receipt_photo_url">
                                            <a x-show="order.delivery_photo_url" :href="order.delivery_photo_url" target="_blank" class="block rounded-lg overflow-hidden border border-slate-200 bg-white">
                                                <img :src="order.delivery_photo_url" class="w-full h-20 object-cover" alt="Foto Pesanan Diantar">
                                                <span class="block text-[9px] font-bold text-center text-slate-700 py-1">Foto Diantar</span>
                                            </a>
                                            <a x-show="order.receipt_photo_url" :href="order.receipt_photo_url" target="_blank" class="block rounded-lg overflow-hidden border border-amber-200 bg-white">
                                                <img :src="order.receipt_photo_url" class="w-full h-20 object-cover" alt="Foto Nota Akhir">
                                                <span class="block text-[9px] font-bold text-center text-amber-800 py-1">Foto Nota Akhir</span>
                                            </a>
                                        </div>

                                        <div class="bg-white rounded-lg p-2 border border-amber-100 space-y-1">
                                            <div class="flex justify-between text-slate-600">
                                                <span>Estimasi Dibayar Awal:</span>
                                                <span class="font-bold text-slate-800" x-text="'Rp ' + Number(order.settlement_summary.prepaid_items_total).toLocaleString('id-ID')"></span>
                                            </div>
                                            <div class="flex justify-between text-slate-600">
                                                <span>Total Nota Akhir:</span>
                                                <span class="font-black text-slate-900" x-text="'Rp ' + Number(order.settlement_summary.actual_items_total).toLocaleString('id-ID')"></span>
                                            </div>
                                            <div class="pt-1 border-t border-slate-100 flex justify-between font-black"
                                                 :class="order.settlement_summary.type === 'cash_addition' ? 'text-rose-600' : (order.settlement_summary.type === 'refund' ? 'text-emerald-600' : 'text-slate-700')">
                                                <span x-text="order.settlement_summary.type_label + ':'"></span>
                                                <span x-text="(order.settlement_summary.difference > 0 ? '+' : (order.settlement_summary.difference < 0 ? '-' : '')) + 'Rp ' + Number(order.settlement_summary.abs_difference).toLocaleString('id-ID')"></span>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <div class="flex gap-2">
                                    <form :action="`/customer/orders/${order.id}/confirm`" method="POST" class="w-full">
                                        @csrf
                                        <input type="hidden" name="settlement_action" value="approve">
                                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[9px] py-2.5 rounded-xl transition uppercase tracking-wide shadow-sm text-center block focus:outline-none cursor-pointer">
                                            <span x-text="order.settlement_summary ? '✓ ACC Nota & Selesai' : 'Konfirmasi Diterima'"></span>
                                        </button>
                                    </form>
                                    <template x-if="order.settlement_summary">
                                        <form :action="`/customer/orders/${order.id}/confirm`" method="POST" class="w-full">
                                            @csrf
                                            <input type="hidden" name="settlement_action" value="reject">
                                            <button type="submit" class="w-full bg-white border border-rose-500 hover:bg-rose-50 text-rose-600 font-bold text-[9px] py-2.5 rounded-xl transition uppercase tracking-wide shadow-sm text-center block cursor-pointer">
                                                Nominal Tidak Sesuai
                                            </button>
                                        </form>
                                    </template>
                                    <template x-if="!order.settlement_summary">
                                        <a :href="`/customer/orders/${order.id}/report`" class="w-full bg-white border border-amber-500 hover:bg-amber-50 text-amber-600 font-bold text-[9px] py-2.5 rounded-xl transition uppercase tracking-wide shadow-sm text-center block flex items-center justify-center">
                                            Barang Tidak Sesuai
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Tombol Chat: hanya muncul begitu order sudah deal (jastiper terkunci) atau punya jastiper (direct booking) -->
                        <template x-if="!isSearching(order) && order.jastiper">
                            <button type="button"
                                @click="window.dispatchEvent(new CustomEvent('open-chat', { detail: { orderId: order.id, orderLabel: order.description } }))"
                                class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold text-[9px] py-2.5 rounded-xl transition uppercase tracking-wide flex items-center justify-center gap-1.5 shadow-xs">
                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                                <span>Chat dengan <span x-text="order.jastiper?.name || 'Jastiper'"></span></span>
                            </button>
                        </template>

                        <!-- Tambahan Item (Addon) UI untuk Customer -->
                        <template x-if="['diproses', 'barang_diambil'].includes(order.status)">
                            <div class="mt-1.5">
                                <button type="button" @click="openAddonModal(order.id)" class="w-full bg-white border border-rose-500 text-rose-600 hover:bg-rose-50 font-bold text-[9px] py-2.5 rounded-xl transition uppercase tracking-wide flex items-center justify-center gap-1.5 shadow-sm">
                                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    <span>Minta Tambahan Item</span>
                                </button>
                            </div>
                        </template>

                        <!-- Riwayat Tambahan Item -->
                        <template x-if="order.addons && order.addons.length > 0">
                            <div class="mt-3 bg-white border border-slate-200 rounded-xl p-3 shadow-sm">
                                <h4 class="text-[9px] font-black text-slate-600 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                    <svg class="w-3 h-3 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                    Riwayat Tambahan
                                </h4>
                                <div class="space-y-2">
                                    <template x-for="addon in order.addons" :key="addon.id">
                                        <div class="flex flex-col bg-slate-50 border border-slate-100 p-2.5 rounded-lg gap-2">
                                            <div class="flex justify-between items-start">
                                                <div class="min-w-0 pr-2 flex-1">
                                                    <p class="text-[10px] font-bold text-slate-800 line-clamp-2" x-text="addon.description"></p>
                                                </div>
                                                <div class="shrink-0 text-right">
                                                    <template x-if="addon.payment_status === 'pending_jastiper'">
                                                        <span class="text-[8px] bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full font-bold">Menunggu Jastiper</span>
                                                    </template>
                                                    <template x-if="addon.payment_status === 'rejected'">
                                                        <span class="text-[8px] bg-slate-200 text-slate-500 px-2 py-0.5 rounded-full font-bold line-through">Ditolak</span>
                                                    </template>
                                                    <template x-if="['pending_payment', 'paid_transfer', 'paid_cod'].includes(addon.payment_status)">
                                                        <div class="flex flex-col items-end">
                                                            <template x-if="addon.payment_status === 'pending_payment'">
                                                                <span class="text-[8px] bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full font-bold mb-1">Pilih Pembayaran</span>
                                                            </template>
                                                            <template x-if="addon.payment_status === 'paid_transfer'">
                                                                <span class="text-[8px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-bold mb-1">Lunas (TF)</span>
                                                            </template>
                                                            <template x-if="addon.payment_status === 'paid_cod'">
                                                                <span class="text-[8px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-bold mb-1">Bayar COD</span>
                                                            </template>
                                                            <span class="text-[9px] font-black text-rose-600" x-text="'+ Rp ' + new Intl.NumberFormat('id-ID').format(addon.additional_fare)"></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            
                                            <!-- Action Buttons for pending payment -->
                                            <template x-if="addon.payment_status === 'pending_payment'">
                                                <div class="grid grid-cols-2 gap-2 mt-1 border-t border-slate-100 pt-2">
                                                    <button type="button" @click="submitAddonPayment(order.id, addon.id, 'transfer')" class="bg-rose-600 hover:bg-rose-700 text-white text-[9px] font-bold py-1.5 rounded-md uppercase tracking-wider transition">Transfer</button>
                                                    <button type="button" @click="submitAddonPayment(order.id, addon.id, 'cod')" class="bg-slate-800 hover:bg-slate-900 text-white text-[9px] font-bold py-1.5 rounded-md uppercase tracking-wider transition">Bayar COD</button>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>


                        <!-- Widget Timeout: muncul kalau masih mencari & sudah lewat 2 menit -->
                        <template x-if="isSearching(order)">
                            <div>
                                <div class="flex items-center gap-1.5 px-1">
                                    <span class="flex gap-0.5">
                                        <span class="w-1 h-1 bg-amber-500 rounded-full animate-bounce" style="animation-delay:0ms"></span>
                                        <span class="w-1 h-1 bg-amber-500 rounded-full animate-bounce" style="animation-delay:150ms"></span>
                                        <span class="w-1 h-1 bg-amber-500 rounded-full animate-bounce" style="animation-delay:300ms"></span>
                                    </span>
                                    <span class="text-[9px] font-bold text-amber-600">Mencari Jastiper... (<span x-text="elapsedLabel(order)"></span>)</span>
                                </div>

                                <div x-show="isTimeout(order)" x-cloak class="mt-2 bg-amber-50 border border-amber-100 rounded-xl p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-1">
                                        <p class="text-[9px] font-semibold text-amber-800">Belum ada tawaran cocok?</p>
                                        <template x-if="order.search_remaining_minutes !== undefined && order.search_remaining_minutes > 0">
                                            <span class="text-[8px] font-mono font-bold text-amber-700 bg-amber-200/60 px-1.5 py-0.5 rounded-full"
                                                  x-text="'Auto-batal dlm ' + order.search_remaining_minutes + ' mnt'"></span>
                                        </template>
                                    </div>
                                    <p class="text-[8px] text-amber-700/90 leading-tight">
                                        Jika dalam 1 jam belum menemukan jastiper, pesanan otomatis dibatalkan sistem. Anda dapat memperluas jangkauan pencarian atau membatalkan pesanan sekarang.
                                    </p>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="button" @click="expandRadius(order.id)" :disabled="actionLoading"
                                            class="bg-sky-600 hover:bg-sky-700 disabled:opacity-50 text-white font-bold text-[9px] py-2 rounded-xl transition uppercase tracking-wide">
                                            Perluas Radius
                                        </button>
                                        <button type="button" @click="cancelOrder(order.id)" :disabled="actionLoading"
                                            class="bg-slate-200 hover:bg-slate-300 disabled:opacity-50 text-slate-700 font-bold text-[9px] py-2 rounded-xl transition uppercase tracking-wide">
                                            Batalkan Pesanan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- List Tawaran Masuk (Bidding List) -->
                        <div x-show="order.offers && order.offers.length > 0" x-cloak class="space-y-2 pt-1">
                            <p class="text-[9px] font-black text-slate-500 uppercase tracking-wider px-1">Tawaran Masuk (<span x-text="order.offers?.length"></span>)</p>
                            <template x-for="offer in order.offers" :key="offer.offer_id">
                                <div class="bg-white border border-slate-200 rounded-2xl p-3 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 bg-slate-900 text-rose-400 rounded-full flex items-center justify-center font-bold text-[10px] shrink-0"
                                            x-text="offer.jastiper_name.substring(0,2).toUpperCase()"></div>
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-bold text-slate-800 truncate" x-text="offer.jastiper_name"></p>
                                            <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                                                <span class="inline-flex items-center gap-1 border px-1.5 py-0.5 rounded text-[8px] font-black uppercase tracking-wider"
                                                    :class="{
                                                        'bg-amber-700 text-amber-50 border-amber-800': offer.badge_level === 'bronze' || !offer.badge_level,
                                                        'bg-slate-400 text-slate-900 border-slate-500': offer.badge_level === 'silver',
                                                        'bg-amber-400 text-amber-900 border-amber-500': offer.badge_level === 'gold',
                                                        'bg-cyan-300 text-cyan-900 border-cyan-400': offer.badge_level === 'platinum'
                                                    }"
                                                    :title="'Jastiper ' + (offer.badge_level ? offer.badge_level.charAt(0).toUpperCase() + offer.badge_level.slice(1) : 'Bronze')">
                                                    <span x-text="offer.badge_level === 'platinum' ? '💎' : (offer.badge_level === 'gold' ? '👑' : (offer.badge_level === 'silver' ? '🛡️' : '🥉'))"></span>
                                                    <span x-text="offer.badge_level || 'bronze'"></span>
                                                </span>
                                                <span class="text-[8px] font-bold text-amber-500" x-show="offer.rating_avg">⭐ <span x-text="offer.rating_avg"></span> (<span x-text="offer.completed_orders_count"></span> Selesai)</span>
                                                <span class="text-[8px] font-bold text-slate-400" x-show="!offer.rating_avg">Jastiper Baru</span>
                                                <span class="text-[7px] font-black px-1.5 py-0.5 rounded-full uppercase tracking-wider"
                                                    :class="{
                                                        'bg-emerald-50 text-emerald-600': offer.response_speed_tier === 'fast',
                                                        'bg-sky-50 text-sky-600': offer.response_speed_tier === 'medium',
                                                        'bg-slate-100 text-slate-500': offer.response_speed_tier === 'normal',
                                                    }"
                                                    x-text="offer.response_speed_label"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0 flex flex-col items-end gap-1">
                                        <span class="text-sm font-black text-rose-600" x-text="offer.offered_price_formatted"></span>
                                        <button type="button" @click="acceptOffer(offer.offer_id)" :disabled="actionLoading"
                                            class="bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white text-[8px] font-black px-3 py-1.5 rounded-full uppercase tracking-wider whitespace-nowrap">
                                            Pilih Jastiper
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Pesanan Selesai — Ajakan Beri Rating (Sprint 8 — Epic 6 Bagian 1) -->
        @if($unratedCompletedOrders->isNotEmpty())
            <div class="bg-white border border-slate-200/80 p-5 rounded-3xl shadow-sm space-y-3">
                <h3 class="font-display font-black text-xs text-slate-800 uppercase tracking-wider">Beri Rating Pesanan Anda</h3>
                <div class="space-y-2.5">
                    @foreach($unratedCompletedOrders as $order)
                        <div class="flex items-center justify-between gap-3 p-3.5 bg-amber-50 border border-amber-100 rounded-2xl">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 bg-amber-400/20 rounded-full flex items-center justify-center shrink-0 text-base">
                                    ⭐
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-[11px] text-slate-800 truncate">{{ $order->description }}</p>
                                    <p class="text-[9px] text-slate-500 font-medium mt-0.5">
                                        Jastiper: {{ $order->jastiper->name ?? '-' }}
                                    </p>
                                </div>
                            </div>
                            <a href="{{ route('customer.orders.rating.form', ['id' => $order->id]) }}" class="inline-flex items-center justify-center bg-amber-500 hover:bg-amber-600 text-white font-bold text-[9px] px-3.5 py-2 rounded-full transition uppercase tracking-wider whitespace-nowrap shadow-sm shrink-0">
                                Beri Rating
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif


        <!-- Jastiper Favorit Real-time Status -->
        @if($customer->favorites->isNotEmpty())
            <div class="bg-white border border-slate-200/80 p-5 rounded-3xl shadow-sm space-y-3">
                <h3 class="font-display font-black text-xs text-slate-800 uppercase tracking-wider">Jastiper Favorit Anda</h3>
                <div class="space-y-2">
                    @foreach($customer->favorites as $fav)
                        <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded-2xl text-xs shadow-inner" x-data='{ available: @json($fav->is_available), checkin: @json($fav->checkin_location) }'>
                            <div class="flex items-center gap-2.5">
                                <div class="w-2.5 h-2.5 rounded-full" :class="available ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></div>
                                <div>
                                    <span class="font-bold text-slate-800">{{ $fav->name }}</span>
                                    <span class="text-[9px] text-slate-400 block mt-0.5" x-text="checkin ? 'Check-in: ' + checkin : 'Tidak check-in'"></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="
                                    fetch('/customer/jastiper/{{ $fav->id }}/availability')
                                        .then(r => r.json())
                                        .then(data => {
                                            available = data.is_available;
                                            checkin = data.checkin_location;
                                        })
                                " class="bg-white hover:bg-slate-105 border border-slate-200 px-2.5 py-1 rounded-full text-[9px] font-bold text-slate-600 transition shrink-0 uppercase tracking-wider flex items-center gap-1.5 shadow-sm">
                                    <svg class="w-2.5 h-2.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 7.89M9 11l3-3 3 3m-3-3v12" />
                                    </svg>
                                    <span>Cek</span>
                                </button>
                                <a :href="available ? '{{ route('customer.orders.create') }}?jastiper_id={{ $fav->id }}' : '#'" :class="available ? 'bg-rose-600 hover:bg-rose-700 text-white shadow-sm' : 'bg-slate-200 text-slate-400 cursor-not-allowed'" class="px-3.5 py-1.5 rounded-full text-[9px] font-black transition shrink-0 uppercase tracking-wider">
                                    Pesan
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>

    <!-- Global Addon Modal untuk Customer -->
    <div x-show="addonModalOpen" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" style="display: none;" x-transition>
        <div @click.away="closeAddonModal()" class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5 overflow-hidden relative">
            <div class="flex justify-between items-center mb-3 border-b border-slate-100 pb-2">
                <h3 class="text-sm font-black text-slate-800">Minta Tambahan Item</h3>
                <button @click="closeAddonModal()" class="text-slate-400 hover:text-slate-600 focus:outline-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <p class="text-[10px] text-slate-500 mb-3 leading-normal">Ada yang kelupaan? Tulis detail barang tambahan yang ingin dititip ke jastiper.</p>
            
            <textarea x-model="addonDescription" class="w-full border-slate-200 border rounded-xl p-3 text-[11px] focus:ring-rose-500 focus:border-rose-500 mb-4 bg-slate-50 resize-none outline-none" rows="3" placeholder="Misal: Tolong sekalian belikan air mineral 1 botol..."></textarea>
            
            <button @click="submitAddon()" :disabled="addonLoading || !addonDescription.trim()" class="w-full bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white text-[10px] font-bold py-3 rounded-xl uppercase tracking-wider transition flex items-center justify-center">
                <span x-show="!addonLoading">Kirim Permintaan</span>
                <span x-show="addonLoading" class="flex items-center gap-2">
                    <svg class="animate-spin h-3 w-3 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    Mengirim...
                </span>
            </button>
        </div>
    </div>

</div>

@include('components.chat.order-chat-modal', [
    'viewerRole' => 'customer',
    'chatSendUrlTemplate' => route('customer.orders.chat.send', ['id' => '__ID__']),
    'chatHistoryUrlTemplate' => route('customer.orders.chat.history', ['id' => '__ID__']),
])

@endsection