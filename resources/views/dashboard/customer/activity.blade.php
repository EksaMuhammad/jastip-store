@extends('layouts.support')

@section('title', 'Aktivitas Saya')

@section('content')
<div class="min-h-screen bg-[#F3F4F6] pb-28" 
     x-data="{ 
        activeTab: ['dalam_proses', 'riwayat'].includes(new URLSearchParams(window.location.search).get('tab')) ? new URLSearchParams(window.location.search).get('tab') : 'dalam_proses',
        orders: [],
        initialLoaded: false,
        pollHandle: null,
        filterLayanan: 'semua',
        filterMetode: 'semua',
        filterLayananLabel: 'Layanan',
        filterMetodeLabel: 'Metode',
        
        init() {
            this.fetchOrders();
            this.pollHandle = setInterval(() => {
                if (document.hidden) return;
                this.fetchOrders(true);
            }, 10000);

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    this.fetchOrders(true);
                }
            });
        },
        
        async fetchOrders(silent = false) {
            try {
                const res = await fetch('{{ route("customer.orders.active-feed") }}', { 
                    headers: { 'Accept': 'application/json' } 
                });
                const data = await res.json();
                this.orders = data.orders || [];
            } catch (e) {
                // Fail silently
            } finally {
                this.initialLoaded = true;
            }
        },
        
        getProgress(status, jastiperId) {
            let progress = 10;
            if (jastiperId) progress = 30;
            if (status === 'menunggu_pembayaran') progress = 40;
            if (['deal', 'diproses', 'barang_diambil'].includes(status)) progress = 70;
            if (['sedang_diantar', 'tiba_tujuan'].includes(status)) progress = 90;
            return progress;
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

        getMultiStopProgressLabel(stops, status) {
            if (!stops || stops.length === 0) return '';
            const completed = stops.filter(s => s.status === 'completed');
            if (completed.length === stops.length) {
                return '✓ Semua toko selesai diambil! Jastiper siap mengantar.';
            }
            const currentStop = stops.find(s => s.status !== 'completed');
            if (currentStop) {
                if (completed.length === 0) {
                    return '🛵 Lagi ambil barang pertama (' + (currentStop.name || 'Toko 1') + ')';
                } else {
                    return '🛍️ Stop ' + completed.length + ' selesai! Menuju Stop ' + currentStop.stop_number + ' (' + (currentStop.name || '') + ')';
                }
            }
            return 'Sedang proses belanja multi-toko';
        }
     }">
    
    <!-- Top Navigation Header (Sticky on Mobile & Desktop / Laptop) -->
    <div class="bg-white/95 backdrop-blur-md border-b border-slate-200/90 sticky top-16 sm:top-20 z-40 px-4 pt-3.5 pb-2 shadow-xs transition-all">
        <div class="max-w-md mx-auto">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-black text-lg text-slate-900 leading-none">Aktivitas</h2>
                <div class="flex items-center gap-1.5">
                    <span class="inline-flex items-center gap-1 bg-rose-50 text-rose-700 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full border border-rose-100">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                        Pesanan
                    </span>
                </div>
            </div>
            
            <!-- Tabs Row: Dalam proses & Riwayat -->
            <div class="flex items-center mt-3 border-b border-slate-100 text-xs font-bold text-slate-400">
                <button @click="activeTab = 'dalam_proses'" 
                        :class="activeTab === 'dalam_proses' ? 'text-rose-600 border-b-2 border-rose-600 pb-2.5 font-black' : 'pb-2.5 text-slate-400 hover:text-slate-600 font-bold'" 
                        class="flex-1 text-center transition">
                    Dalam proses
                </button>
                <button @click="activeTab = 'riwayat'" 
                        :class="activeTab === 'riwayat' ? 'text-rose-600 border-b-2 border-rose-600 pb-2.5 font-black' : 'pb-2.5 text-slate-400 hover:text-slate-600 font-bold'" 
                        class="flex-1 text-center transition">
                    Riwayat
                </button>
            </div>

            <!-- Sticky Filters (Khusus Tab Riwayat) -->
            <div x-show="activeTab === 'riwayat'" class="flex items-center gap-2 pt-2.5 pb-1 overflow-visible" x-transition>
                <!-- Dropdown Tanggal -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="px-3.5 py-1.5 bg-slate-50 border border-slate-200 text-slate-700 rounded-full text-xs font-extrabold transition hover:bg-slate-100 flex items-center gap-1 shrink-0 shadow-2xs focus:outline-none">
                        <span>Semua Tanggal</span>
                        <svg class="w-3 h-3 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div x-show="open" @click.away="open = false" class="absolute left-0 mt-1 bg-white border border-slate-200 rounded-2xl shadow-lg py-1.5 z-50 w-36 text-xs font-bold text-slate-700 animate-fade-in" x-cloak>
                        <button @click="open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition">Semua Tanggal</button>
                        <button @click="open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition">Bulan Ini</button>
                    </div>
                </div>

                <!-- Dropdown Layanan -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="px-3.5 py-1.5 bg-slate-50 border border-slate-200 text-slate-700 rounded-full text-xs font-extrabold transition hover:bg-slate-100 flex items-center gap-1 shrink-0 shadow-2xs focus:outline-none">
                        <span x-text="filterLayananLabel">Layanan</span>
                        <svg class="w-3 h-3 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div x-show="open" @click.away="open = false" class="absolute left-0 mt-1 bg-white border border-slate-200 rounded-2xl shadow-lg py-1.5 z-50 w-44 text-xs font-bold text-slate-700 animate-fade-in" x-cloak>
                        <button @click="filterLayanan = 'semua'; filterLayananLabel = 'Semua Layanan'; open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition" :class="filterLayanan === 'semua' ? 'text-rose-600' : ''">Semua Layanan</button>
                        <button @click="filterLayanan = 'beli-antar'; filterLayananLabel = 'Beli-Antar'; open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition" :class="filterLayanan === 'beli-antar' ? 'text-rose-600' : ''">Beli-Antar</button>
                        <button @click="filterLayanan = 'ambil-antar'; filterLayananLabel = 'Ambil & Antar'; open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition" :class="filterLayanan === 'ambil-antar' ? 'text-rose-600' : ''">Ambil & Antar</button>
                        <button @click="filterLayanan = 'toko-kirim'; filterLayananLabel = 'Belanja Retail'; open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition" :class="filterLayanan === 'toko-kirim' ? 'text-rose-600' : ''">Belanja Retail</button>
                        <button @click="filterLayanan = 'dokumen'; filterLayananLabel = 'Dokumen'; open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition" :class="filterLayanan === 'dokumen' ? 'text-rose-600' : ''">Dokumen</button>
                        <button @click="filterLayanan = 'multi-stop'; filterLayananLabel = 'Multi-Stop'; open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition" :class="filterLayanan === 'multi-stop' ? 'text-rose-600' : ''">Multi-Stop</button>
                    </div>
                </div>

                <!-- Dropdown Metode -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="px-3.5 py-1.5 bg-slate-50 border border-slate-200 text-slate-700 rounded-full text-xs font-extrabold transition hover:bg-slate-100 flex items-center gap-1 shrink-0 shadow-2xs focus:outline-none">
                        <span x-text="filterMetodeLabel">Metode</span>
                        <svg class="w-3 h-3 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div x-show="open" @click.away="open = false" class="absolute left-0 mt-1 bg-white border border-slate-200 rounded-2xl shadow-lg py-1.5 z-50 w-36 text-xs font-bold text-slate-700 animate-fade-in" x-cloak>
                        <button @click="filterMetode = 'semua'; filterMetodeLabel = 'Semua Metode'; open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition" :class="filterMetode === 'semua' ? 'text-rose-600' : ''">Semua Metode</button>
                        <button @click="filterMetode = 'jkpay'; filterMetodeLabel = 'JK PAY'; open = false" class="w-full text-left px-4 py-2 hover:bg-slate-50 transition" :class="filterMetode === 'jkpay' ? 'text-rose-600' : ''">JK PAY</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Container (Data-data ke bawah yang ke-scroll) -->
    <div class="max-w-md mx-auto px-4 mt-4">
        
        <!-- ================= RIWAYAT TAB ================= -->
        <div x-show="activeTab === 'riwayat'" class="space-y-4 animate-fade-in" x-transition>

            <!-- List of Past Orders Grouped by Date -->
            @if($pastOrders->isEmpty())
                <div class="bg-white border border-slate-200 rounded-3xl p-8 text-center shadow-sm">
                    <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    <h4 class="font-bold text-slate-700 text-sm">Belum ada riwayat pesanan</h4>
                    <p class="text-xs text-slate-400 mt-1 max-w-[240px] mx-auto leading-normal">Setelah Anda memesan jastip dan selesai, daftarnya akan muncul di sini.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($pastOrders->groupBy(fn($order) => $order->created_at->format('d M Y')) as $date => $orders)
                        <div class="space-y-2" 
                             x-data="{ 
                                 hasVisibleOrders() {
                                     return [...$el.querySelectorAll('.transaction-row')].some(el => el.style.display !== 'none');
                                 }
                             }"
                             x-show="hasVisibleOrders()"
                             x-effect="$nextTick(() => {})">
                            <!-- Date Heading -->
                            <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-wider px-1 pt-2">{{ $date }}</h3>
                            
                            <!-- Card Container for this Date's Transactions -->
                            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden divide-y divide-slate-100 shadow-sm">
                                @foreach($orders as $order)
                                    <a href="{{ route('customer.orders.show', $order->id) }}" 
                                       class="transaction-row flex items-center justify-between p-3.5 hover:bg-slate-50 transition duration-150 block group cursor-pointer"
                                       x-show="(filterLayanan === 'semua' || '{{ $order->category }}' === filterLayanan || ('{{ $order->category }}' === 'kuliner' && filterLayanan === 'beli-antar')) && (filterMetode === 'semua' || filterMetode === 'jkpay')">
                                        
                                        <!-- Left: Circular Icon & details -->
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-11 h-11 bg-rose-50 border border-rose-100 rounded-full flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                                @if($order->category === 'beli-antar' || $order->category === 'kuliner')
                                                    <img src="{{ asset('images/services/beli-antar.png') }}" class="w-7 h-7 object-contain">
                                                @elseif($order->category === 'ambil-antar')
                                                    <img src="{{ asset('images/services/ambil-antar.png') }}" class="w-7 h-7 object-contain">
                                                @elseif($order->category === 'toko-kirim')
                                                    <img src="{{ asset('images/services/toko-kirim.png') }}" class="w-7 h-7 object-contain">
                                                @elseif($order->category === 'dokumen')
                                                    <img src="{{ asset('images/services/dokumen.png') }}" class="w-7 h-7 object-contain">
                                                @elseif($order->category === 'multi-stop')
                                                    <img src="{{ asset('images/services/multi-stop.png') }}" class="w-7 h-7 object-contain">
                                                @else
                                                    <img src="{{ asset('images/services/kirim-pihak-ketiga.png') }}" class="w-7 h-7 object-contain">
                                                @endif
                                            </div>
                                            
                                            <div class="min-w-0">
                                                <h4 class="font-extrabold text-slate-800 text-xs truncate leading-tight group-hover:text-rose-600 transition-colors">{{ $order->description }}</h4>
                                                <span class="text-[9px] text-slate-400 font-semibold mt-0.5 block truncate">
                                                    {{ $order->origin_address ?: 'Malang Raya' }}
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Right: Pricing & Payment Method -->
                                        <div class="text-right shrink-0">
                                            @if($order->status === 'bermasalah')
                                                <span class="text-xs font-extrabold text-amber-600">-Rp{{ number_format($order->agreed_fare ?? $order->estimated_fare, 0, ',', '.') }}</span>
                                                <span class="text-[9px] font-black text-amber-700 bg-amber-100 border border-amber-300 px-1.5 py-0.5 rounded-md inline-block mt-0.5">⚠️ Dalam Komplain</span>
                                            @elseif($order->status === 'dibatalkan')
                                                <span class="text-xs font-extrabold text-rose-600">-Rp{{ number_format($order->agreed_fare ?? $order->estimated_fare, 0, ',', '.') }}</span>
                                                <span class="text-[9px] font-bold text-rose-500 block">Dibatalkan</span>
                                            @else
                                                <span class="text-xs font-extrabold text-slate-800">-Rp{{ number_format($order->agreed_fare ?? $order->estimated_fare, 0, ',', '.') }}</span>
                                                <span class="text-[9px] font-bold text-emerald-600 block">Selesai</span>
                                            @endif
                                            <div class="flex items-center justify-end gap-1.5 mt-1">
                                                <a href="{{ route('customer.orders.invoice', $order->id) }}" target="_blank" onclick="event.stopPropagation()" class="text-[9px] font-extrabold text-slate-700 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-2 py-0.5 rounded-md transition shadow-2xs flex items-center gap-0.5">
                                                    <span>📄</span> Nota
                                                </a>
                                            </div>
                                        </div>
                                        
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- ================= DALAM PROSES TAB ================= -->
        <div x-show="activeTab === 'dalam_proses'" class="space-y-4 animate-fade-in" x-transition>
            
            <!-- Loading state -->
            <div x-show="!initialLoaded" class="bg-white border border-slate-200 rounded-3xl p-8 text-center shadow-sm">
                <span class="text-xs text-slate-400 font-bold">Memuat pesanan aktif...</span>
            </div>

            <!-- Empty state -->
            <div x-show="initialLoaded && orders.length === 0" class="bg-white border border-slate-200 rounded-3xl p-8 text-center shadow-sm" x-cloak>
                <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <h4 class="font-bold text-slate-700 text-sm">Tidak ada pesanan aktif</h4>
                <p class="text-xs text-slate-400 mt-1 max-w-[240px] mx-auto leading-normal">Pesan jastip Anda sekarang untuk mulai melacak lokasinya secara real-time.</p>
                <a href="{{ route('customer.orders.create') }}" class="inline-block mt-4 bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-[10px] px-6 py-2.5 rounded-full transition uppercase tracking-wider shadow-sm">
                    Pesan Jastip
                </a>
            </div>

            <!-- List of Dynamic Active Orders (Real-time via Polling) -->
            <div x-show="initialLoaded && orders.length > 0" class="space-y-3" x-cloak>
                <template x-for="order in orders" :key="order.id">
                    <div class="bg-white border border-slate-200 rounded-3xl p-4 space-y-3 shadow-sm">
                        <!-- Header: Description & Fare -->
                        <div class="flex justify-between items-start gap-2">
                            <div class="min-w-0">
                                <a :href="'/customer/orders/' + order.id" class="group block">
                                    <h4 class="font-extrabold text-slate-800 text-xs line-clamp-2 leading-tight group-hover:text-rose-600 transition-colors" x-text="order.description"></h4>
                                </a>
                                <!-- Preview Daftar Belanjaan -->
                                <template x-if="order.items && order.items.length > 0">
                                    <div class="flex flex-wrap gap-1 mt-1.5">
                                        <template x-for="(item, idx) in order.items.slice(0, 3)" :key="idx">
                                            <span class="inline-flex items-center gap-1 bg-slate-50 border border-slate-200 text-slate-750 text-[8px] font-bold px-2 py-0.5 rounded-md">
                                                <span class="text-rose-600 font-extrabold" x-text="item.quantity + 'x'"></span>
                                                <span class="truncate max-w-[130px]" x-text="item.name_clean"></span>
                                            </span>
                                        </template>
                                        <span x-show="order.items.length > 3" class="text-[8px] text-slate-400 font-bold self-center" x-text="'+' + (order.items.length - 3) + ' lagi'"></span>
                                    </div>
                                </template>

                                <!-- Live Multi-Stop Tracker Pill -->
                                <template x-if="order.multi_stops && order.multi_stops.length > 1">
                                    <div class="mt-2 p-2 rounded-xl bg-amber-50 border border-amber-200 text-[9px] text-amber-900 flex items-center justify-between gap-1.5 shadow-2xs">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="text-xs shrink-0">📦</span>
                                            <span class="font-extrabold truncate" x-text="getMultiStopProgressLabel(order.multi_stops, order.status)"></span>
                                        </div>
                                        <span class="font-mono text-[8.5px] font-bold text-amber-800 bg-amber-100 px-1.5 py-0.5 rounded shrink-0" x-text="order.multi_stops.filter(s => s.status === 'completed').length + '/' + order.multi_stops.length + ' Selesai'"></span>
                                    </div>
                                </template>

                                <div class="flex items-center gap-2 mt-1">
                                    <p class="text-[9px] text-slate-400">Status: <span class="font-extrabold text-rose-500 uppercase" x-text="getStatusLabel(order.status)"></span></p>
                                    <span class="text-slate-300">•</span>
                                    <a :href="'/customer/orders/' + order.id" class="text-[9px] font-bold text-rose-600 hover:underline">Rincian &rarr;</a>
                                    <span class="text-slate-300">•</span>
                                    <a :href="'/customer/orders/' + order.id + '/invoice'" target="_blank" class="text-[9px] font-bold text-slate-700 hover:text-slate-900 hover:underline flex items-center gap-0.5">
                                        <span>📄</span> Nota
                                    </a>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-[8px] uppercase font-bold text-slate-400 block tracking-wide">Ongkir</span>
                                <span class="text-xs font-black text-rose-600" x-text="order.agreed_fare_formatted || order.estimated_fare_formatted"></span>
                            </div>
                        </div>

                        <!-- Progress Tracker (Visual Step Bar) -->
                        <div class="py-2">
                            <div class="flex items-center justify-between text-[8px] font-bold text-slate-400 uppercase tracking-wider mb-2">
                                <span :class="['menunggu_tawaran', 'ada_tawaran'].includes(order.status) ? 'text-rose-500 font-black' : 'text-slate-500'">1. Cari</span>
                                <span :class="order.status === 'menunggu_pembayaran' ? 'text-rose-500 font-black' : (order.jastiper ? 'text-slate-500' : '')">2. Bayar</span>
                                <span :class="['deal', 'diproses', 'barang_diambil'].includes(order.status) ? 'text-rose-500 font-black' : ''">3. Proses</span>
                                <span :class="['sedang_diantar', 'tiba_tujuan'].includes(order.status) ? 'text-rose-500 font-black' : ''">4. Antar</span>
                            </div>
                            <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden flex">
                                <div class="bg-rose-500 h-full transition-all duration-500" :style="'width: ' + getProgress(order.status, order.jastiper?.id) + '%'"></div>
                            </div>
                        </div>

                        <!-- Jastiper details if assigned -->
                        <template x-if="order.jastiper">
                            <div class="bg-slate-50 p-2.5 rounded-2xl flex items-center justify-between gap-3 border border-slate-100">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-slate-900 text-rose-500 font-bold text-xs flex items-center justify-center" x-text="order.jastiper.name.substring(0,2).toUpperCase()">
                                    </div>
                                    <div>
                                        <h5 class="text-[10px] font-black text-slate-800" x-text="order.jastiper.name"></h5>
                                        <p class="text-[8px] text-slate-400 mt-0.5" x-text="order.jastiper.phone_number"></p>
                                    </div>
                                </div>
                                <!-- Chat button -->
                                <button type="button" 
                                        @click="window.dispatchEvent(new CustomEvent('open-chat', { detail: { orderId: order.id, orderLabel: order.description } }))"
                                        class="bg-slate-900 text-white font-bold text-[9px] px-3.5 py-1.5 rounded-full transition uppercase tracking-wider flex items-center gap-1 shadow-sm">
                                    Chat
                                </button>
                            </div>
                        </template>

                        <!-- Contextual Action Buttons -->
                        <div class="flex gap-2">
                            <template x-if="order.status === 'menunggu_pembayaran' && !order.has_uploaded_proof">
                                <a :href="'/customer/orders/' + order.id + '/payment'" class="w-full bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-[9px] py-2.5 rounded-xl text-center uppercase tracking-wider block shadow-sm">
                                    Bayar Sekarang
                                </a>
                            </template>
                            <template x-if="order.status === 'menunggu_pembayaran' && order.has_uploaded_proof">
                                <a :href="'/customer/orders/' + order.id + '/payment'" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-extrabold text-[9px] py-2.5 rounded-xl text-center uppercase tracking-wider block shadow-sm">
                                    Menunggu Verifikasi
                                </a>
                            </template>
                            
                            <template x-if="order.status === 'tiba_tujuan'">
                                <div class="flex gap-1.5 w-full">
                                    <form :action="'/customer/orders/' + order.id + '/confirm'" method="POST" class="flex-1">
                                        @csrf
                                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[9px] py-2.5 rounded-xl uppercase tracking-wider shadow-sm text-center">
                                            Konfirmasi
                                        </button>
                                    </form>
                                    <a :href="'/customer/orders/' + order.id + '/report'" class="flex-1 bg-white border border-amber-500 hover:bg-amber-50 text-amber-600 font-extrabold text-[9px] py-2.5 rounded-xl uppercase tracking-wider shadow-sm text-center flex items-center justify-center">
                                        Komplain
                                    </a>
                                </div>
                            </template>

                            <template x-if="order.status === 'bermasalah'">
                                <a :href="'/customer/orders/' + order.id + '/report'" class="w-full bg-amber-500 hover:bg-amber-600 text-white font-black text-[9px] py-2.5 rounded-xl uppercase tracking-wider shadow-sm text-center block flex items-center justify-center gap-1">
                                    <span>⚖️</span>
                                    <span>Dalam Investigasi</span>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

    </div>
</div>

@include('components.chat.order-chat-modal', [
    'viewerRole' => 'customer',
    'chatSendUrlTemplate' => route('customer.orders.chat.send', ['id' => '__ID__']),
    'chatHistoryUrlTemplate' => route('customer.orders.chat.history', ['id' => '__ID__']),
])
@endsection
