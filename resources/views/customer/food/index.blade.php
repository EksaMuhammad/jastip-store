@extends('layouts.support')

@section('title', 'Kuliner (GoFood)')

@section('content')
<div class="min-h-screen bg-[#F9FAFB] pb-24">
    
    <!-- Top Search Header -->
    <div class="bg-white sticky top-16 sm:static z-40 sm:z-auto px-4 py-3 border-b border-slate-200/80 shadow-sm sm:shadow-none">
        <div class="flex items-center justify-between mb-3">
            <a href="{{ route('customer.dashboard') }}" class="text-slate-700 bg-slate-100 p-2 rounded-full hover:bg-slate-200 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div class="flex-grow mx-3 bg-slate-100 py-1.5 px-3 rounded-full flex items-center justify-center gap-1.5 cursor-pointer hover:bg-slate-200 transition" onclick="document.getElementById('modal-location').classList.remove('hidden')">
                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                <span id="food-location-label" class="text-[10px] font-bold text-slate-800 line-clamp-1">{{ $currentLocationLabel ?: 'Mendeteksi Lokasi GPS...' }}</span>
                <svg class="w-3 h-3 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </div>
            @php
                $foodCartCount = \App\Models\CartItem::whereHas('cart', fn($q) => $q->where('customer_id', auth('customer')->id()))->count();
            @endphp
            <a href="{{ route('customer.cart.index') }}" class="relative text-slate-700 bg-slate-100 p-2 rounded-full hover:bg-slate-200 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                @if($foodCartCount > 0)
                    <span class="absolute -top-1 -right-1 bg-rose-600 text-white text-[9px] font-black w-4 h-4 rounded-full flex items-center justify-center">
                        {{ $foodCartCount }}
                    </span>
                @endif
            </a>
        </div>
        
        <a href="{{ route('customer.search') }}" class="block">
            <div class="w-full border border-slate-200 rounded-full flex items-center py-2 px-4 shadow-sm hover:bg-slate-50 transition">
                <svg class="w-4 h-4 text-slate-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <span class="text-xs text-slate-400 font-semibold">Lagi mau mamam apa?</span>
                <div class="ml-auto flex items-center gap-2 border-l pl-2">
                    <svg class="w-4 h-4 text-rose-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 2a1 1 0 011 1v1h1a1 1 0 010 2H6v1a1 1 0 01-2 0V6H3a1 1 0 010-2h1V3a1 1 0 011-1zm0 10a1 1 0 011 1v1h1a1 1 0 110 2H6v1a1 1 0 11-2 0v-1H3a1 1 0 110-2h1v-1a1 1 0 011-1z" clip-rule="evenodd"></path></svg>
                </div>
            </div>
        </a>
    </div>

    <!-- Quick Filters (Termasuk Link Khusus ke Halaman Resto Terdekat / Sekitarmu) -->
    <div class="px-4 py-4 grid grid-cols-4 gap-2">
        <a href="{{ route('customer.food.nearby') }}" class="flex flex-col items-center justify-center bg-white border border-slate-200 rounded-2xl py-3 shadow-sm shadow-slate-100 hover:border-rose-400 transition group">
            <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center mb-1 text-green-600 group-hover:scale-110 transition-transform">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
            </div>
            <span class="text-[9px] font-bold text-slate-700 text-center leading-tight group-hover:text-rose-600 transition-colors">Resto<br>Terdekat</span>
        </a>
        <div class="flex flex-col items-center justify-center bg-white border border-slate-200 rounded-2xl py-3 shadow-sm shadow-slate-100">
            <div class="w-8 h-8 rounded-full bg-orange-100 flex items-center justify-center mb-1 text-orange-600"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
            <span class="text-[9px] font-bold text-slate-700 text-center leading-tight">Ongkir<br>MURAAAH</span>
        </div>
        <div class="flex flex-col items-center justify-center bg-white border border-slate-200 rounded-2xl py-3 shadow-sm shadow-slate-100 relative">
            <span class="absolute -top-1.5 bg-slate-900 text-white text-[7px] font-bold px-1.5 py-0.5 rounded-full">-50%</span>
            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center mb-1 text-blue-600"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"></path></svg></div>
            <span class="text-[9px] font-bold text-slate-700 text-center leading-tight">Group<br>Order</span>
        </div>
        <div class="flex flex-col items-center justify-center bg-white border border-slate-200 rounded-2xl py-3 shadow-sm shadow-slate-100 relative">
            <span class="absolute -top-1.5 bg-slate-200 text-slate-700 text-[7px] font-bold px-1.5 py-0.5 rounded-full">30rb</span>
            <div class="w-8 h-8 rounded-full bg-rose-100 flex items-center justify-center mb-1 text-rose-600"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"></path></svg></div>
            <span class="text-[9px] font-bold text-slate-700 text-center leading-tight">GoFood<br>HEMAT</span>
        </div>
    </div>

    <!-- Pilihan Cepat: Jelajahi Sekitarmu Banner -->
    <div class="px-4 mb-5">
        <a href="{{ route('customer.food.nearby') }}" class="block bg-gradient-to-r from-blue-600 via-indigo-600 to-rose-600 rounded-2xl p-3.5 text-white shadow-md relative overflow-hidden group">
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <span class="text-[9px] font-black uppercase tracking-wider bg-white/20 px-2 py-0.5 rounded-full">Baru</span>
                    <h3 class="font-black text-sm mt-1">Eksplor Resto di Sekitarmu</h3>
                    <p class="text-[10px] text-white/80 mt-0.5">Filter berdasarkan toko terdata di peta & promo menarik</p>
                </div>
                <div class="w-8 h-8 rounded-full bg-white text-rose-600 flex items-center justify-center shrink-0 shadow group-hover:scale-110 transition-transform">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                </div>
            </div>
        </a>
    </div>

    <!-- Flash Sale -->
    @if(isset($flashSales) && $flashSales->count() > 0)
    <div class="px-4 mb-6">
        <div class="bg-gradient-to-r from-rose-500 to-rose-400 rounded-2xl p-4 text-white shadow-md">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-yellow-300" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.381z" clip-rule="evenodd"></path></svg>
                    <h2 class="font-black text-lg italic">Flash Sale</h2>
                </div>
                <div class="bg-white/20 px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 backdrop-blur-sm">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    03 : 25 : 06
                </div>
            </div>
            <p class="text-[10px] font-medium mb-3 opacity-90">Diskon mantap setiap hari mulai 20rb!</p>
            
            <div class="flex gap-3 overflow-x-auto pb-2 snap-x -mx-4 px-4 scrollbar-hide">
                @foreach($flashSales as $product)
                <a href="{{ route('customer.merchant.show', $product->merchant_id) }}" class="snap-start shrink-0 w-36 bg-white rounded-xl overflow-hidden shadow-sm relative group">
                    @if($product->has_discount)
                        <div class="absolute top-2 left-2 bg-rose-600 text-white text-[10px] font-black px-1.5 py-0.5 rounded z-10 shadow">-{{ $product->discount_percentage }}%</div>
                    @else
                        <div class="absolute top-2 left-2 bg-rose-600 text-white text-[10px] font-black px-1.5 py-0.5 rounded z-10 shadow">⚡ Flash</div>
                    @endif
                    <div class="h-28 bg-slate-200 relative overflow-hidden">
                        @if($product->image)
                            <img src="{{ $product->image }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-slate-400">No Image</div>
                        @endif
                    </div>
                    <div class="p-2.5">
                        <div class="flex items-center gap-1 text-[9px] text-green-600 font-bold mb-1">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                            Promo
                        </div>
                        <div class="text-[10px] text-slate-500 truncate">{{ $product->merchant->name }}</div>
                        <div class="font-bold text-slate-800 text-xs leading-tight h-8 mt-0.5 line-clamp-2">{{ $product->name }}</div>
                        <div class="mt-1 flex items-baseline gap-1">
                            <span class="text-rose-600 font-black text-sm">Rp{{ number_format($product->final_price, 0, ',', '.') }}</span>
                            @if($product->has_discount)
                                <span class="text-[9px] text-slate-400 line-through">Rp{{ number_format($product->estimated_price, 0, ',', '.') }}</span>
                            @endif
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Categories Section (Dukungan In-Place AJAX Filter Tanpa Refresh Halaman) -->
    <div id="food-category-section" class="px-4 mb-6 relative">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-black text-slate-800 text-sm">Kuliner sesuai seleramu</h3>
            @if(isset($selectedCategory) && $selectedCategory)
                <a href="{{ route('customer.food.index') }}" 
                   onclick="handleCategoryFilter(event, this)"
                   class="text-[10px] bg-rose-100 hover:bg-rose-200 text-rose-700 px-3 py-1 rounded-full font-bold transition flex items-center gap-1 cursor-pointer">
                    <span>✕</span> Reset Kategori
                </a>
            @else
                <a href="{{ route('customer.food.nearby') }}" class="text-[10px] bg-green-100 text-green-700 px-3 py-1 rounded-full font-bold">Lihat Semua</a>
            @endif
        </div>
        <div class="grid grid-cols-4 gap-y-4 gap-x-2">
            @foreach($categories as $category)
            @php
                $isActiveCat = isset($selectedCategory) && $selectedCategory && $selectedCategory->id === $category->id;
                $catUrl = $isActiveCat ? route('customer.food.index') : route('customer.food.index', ['category_id' => $category->id]);
            @endphp
            <a href="{{ $catUrl }}" 
               onclick="handleCategoryFilter(event, this)"
               data-category-id="{{ $category->id }}"
               class="flex flex-col items-center group cursor-pointer transition transform active:scale-95 js-category-link">
                <div class="w-16 h-16 rounded-full overflow-hidden mb-1.5 shadow-sm border transition relative {{ $isActiveCat ? 'ring-4 ring-rose-500 border-rose-500 scale-105 shadow-md' : 'bg-slate-200 border-slate-100 group-hover:scale-105' }}">
                    <img src="https://ui-avatars.com/api/?name={{ urlencode($category->name) }}&background={{ $isActiveCat ? 'f43f5e' : 'random' }}&color=fff&size=100" class="w-full h-full object-cover">
                    @if($isActiveCat)
                        <div class="absolute inset-0 bg-rose-600/20 flex items-center justify-center">
                            <span class="bg-rose-600 text-white rounded-full w-4 h-4 text-[9px] flex items-center justify-center font-bold">✓</span>
                        </div>
                    @endif
                </div>
                <span class="text-[9px] font-bold text-center leading-tight {{ $isActiveCat ? 'text-rose-600 font-black' : 'text-slate-700' }}">{{ $category->name }}</span>
            </a>
            @endforeach
        </div>
    </div>

    <!-- Pesan di luar list kuliner -->
    <div class="px-4 mb-4">
        <div class="bg-white border border-slate-200 rounded-2xl px-3.5 py-2.5 flex items-center justify-between gap-3 shadow-xs">
            <p class="text-[11px] font-semibold text-slate-700 leading-snug">Tidak menemukan makanan atau toko yang kamu cari?</p>
            <a href="{{ route('customer.orders.create', ['cat' => 'beli-antar']) }}" class="shrink-0 bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] px-3 py-1.5 rounded-xl transition">
                Pesan di sini
            </a>
        </div>
    </div>

    <!-- Filter Results Container (Banner Aktif + Menu Produk + Daftar Resto Terkait) -->
    <div id="food-filter-results" class="transition-opacity duration-200 relative">
        @if(isset($selectedCategory) && $selectedCategory)
        <!-- Active Category Banner & Menu Products -->
        <div class="px-4 mb-6">
            <div class="bg-gradient-to-r from-rose-50 to-orange-50 border border-rose-200 rounded-2xl p-3 flex items-center justify-between shadow-2xs mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-rose-600 text-white flex items-center justify-center font-bold text-sm shadow-xs">🍽️</span>
                    <div>
                        <p class="text-xs font-black text-slate-800">Filter Aktif: {{ $selectedCategory->name }}</p>
                        <p class="text-[10px] text-slate-500">Menampilkan produk & toko yang menyediakan {{ $selectedCategory->name }}</p>
                    </div>
                </div>
                <a href="{{ route('customer.food.index') }}" 
                   onclick="handleCategoryFilter(event, this)"
                   class="px-3 py-1.5 bg-white hover:bg-slate-50 border border-rose-200 text-rose-600 font-extrabold text-[10px] rounded-xl transition shadow-2xs flex items-center gap-1 cursor-pointer">
                    <span>✕</span> Hapus Filter
                </a>
            </div>

            @if(isset($categoryProducts) && $categoryProducts->isNotEmpty())
            <div class="mb-4">
                <h4 class="font-black text-slate-800 text-xs mb-3 flex items-center gap-1.5">
                    <span>⚡</span> Pilihan Produk & Menu {{ $selectedCategory->name }} ({{ $categoryProducts->count() }} Menu)
                </h4>
                <div class="grid grid-cols-2 gap-3">
                    @foreach($categoryProducts as $catProd)
                    <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="h-24 bg-slate-100 rounded-xl overflow-hidden mb-2 relative">
                                @if($catProd->image)
                                    <img src="{{ $catProd->image }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-slate-400 text-xs font-bold">No Image</div>
                                @endif
                                @if($catProd->has_discount)
                                    <div class="absolute top-1.5 left-1.5 bg-rose-600 text-white text-[9px] font-black px-1.5 py-0.5 rounded shadow">-{{ $catProd->discount_percentage }}%</div>
                                @endif
                            </div>
                            <p class="text-[9px] font-bold text-rose-600 truncate">{{ $catProd->merchant->name ?? 'Toko Kuliner' }}</p>
                            <h5 class="text-xs font-black text-slate-800 line-clamp-2 mt-0.5 leading-snug">{{ $catProd->name }}</h5>
                        </div>
                        <div class="pt-2 mt-2 border-t border-slate-100 flex items-center justify-between gap-1">
                            <div>
                                <span class="text-xs font-black text-slate-900">Rp{{ number_format($catProd->final_price, 0, ',', '.') }}</span>
                                @if($catProd->has_discount)
                                    <span class="text-[9px] text-slate-400 line-through block">Rp{{ number_format($catProd->estimated_price, 0, ',', '.') }}</span>
                                @endif
                            </div>
                            <button type="button" 
                                    onclick="event.stopPropagation(); event.preventDefault(); addFoodToCart(this, {{ $catProd->id }}, '{{ addslashes($catProd->name) }}')"
                                    class="px-2.5 py-1.5 bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-extrabold text-[10px] rounded-lg transition shadow-xs flex items-center gap-1 cursor-pointer">
                                <span>+</span>
                                <span>Beli</span>
                            </button>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
        @endif

        <!-- Resto List (Resto Terpopuler / Resto Pilihan) -->
        <div class="px-4">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-black text-slate-800 text-sm">
                    {{ isset($selectedCategory) && $selectedCategory ? 'Resto Pilihan: ' . $selectedCategory->name : 'Resto Terpopuler' }}
                </h3>
                <a href="{{ route('customer.food.nearby') }}" class="text-[10px] text-rose-600 font-bold hover:underline flex items-center gap-0.5">
                    <span>Resto Sekitarmu</span>
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </a>
            </div>

            <div class="space-y-4">
                @forelse($merchants as $merchant)
                <a href="{{ route('customer.merchant.show', $merchant->id) }}" class="flex bg-white p-3 rounded-2xl shadow-sm border border-slate-100 items-start gap-3 relative">
                    <div class="w-20 h-20 rounded-xl bg-slate-200 shrink-0 overflow-hidden relative border border-slate-100">
                         <img src="{{ $merchant->image ?: 'https://ui-avatars.com/api/?name=' . urlencode($merchant->name) . '&background=f43f5e&color=fff&size=200' }}" class="w-full h-full object-cover">
                    </div>
                    <div class="flex-grow pt-1 min-w-0">
                        <h4 class="font-extrabold text-slate-800 text-sm mb-0.5 truncate">{{ $merchant->name }}</h4>
                        <p class="text-[10px] text-slate-500 mb-1.5 line-clamp-1">{{ $merchant->address }}</p>
                        <div class="flex items-center gap-2 mb-2">
                            <div class="flex items-center text-[10px] font-bold text-slate-700">
                                <svg class="w-3.5 h-3.5 text-amber-400 mr-0.5" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                                4.8
                            </div>
                            @if(!empty($merchant->distance_formatted))
                                <span class="text-slate-300">•</span>
                                <span class="text-[10px] font-bold text-emerald-600 shrink-0">{{ $merchant->distance_formatted }}</span>
                            @endif
                            <span class="text-slate-300">•</span>
                            <span class="text-[10px] text-slate-500 truncate max-w-[140px]">{{ $merchant->description ?: ($merchant->address ?: 'Kuliner Jastip') }}</span>
                        </div>
                    </div>
                </a>
                @empty
                <div class="bg-white rounded-2xl p-6 text-center border border-slate-100 shadow-xs">
                    <span class="text-2xl block mb-2">🍽️</span>
                    <p class="text-xs font-bold text-slate-700">Belum ada menu atau resto pada kategori ini</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">Coba pilih kategori kuliner lain</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Modal Location -->
    <div id="modal-location" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="document.getElementById('modal-location').classList.add('hidden')"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-sm p-6 overflow-hidden shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-3">
                <h3 class="font-black text-lg text-slate-900">Ubah Lokasi Pengiriman</h3>
                <button onclick="document.getElementById('modal-location').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 transition p-1 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Area Notifikasi / Panduan Error GPS Cerdas -->
            <div id="gps-error-guide" class="hidden mb-3"></div>
            
            <!-- Tombol GPS Otomatis -->
            <button type="button" id="btn-detect-food-gps" onclick="detectFoodGpsLocation(true)" class="w-full mb-3 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-bold text-xs py-2.5 px-3 rounded-xl transition flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                <span>Gunakan Lokasi GPS Saya (Otomatis)</span>
            </button>

            <!-- Pilihan Cepat Kota (1-Tap Fallback) -->
            <div class="mb-4">
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-bold text-slate-700">Pilih Kota Cepat (Tanpa GPS):</label>
                    <span class="text-[10px] text-slate-400 font-semibold">1-Tap</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="selectQuickFoodCity('Sidoarjo')" class="py-2.5 px-3 rounded-xl border border-slate-200 hover:border-rose-500 hover:bg-rose-50/60 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs">
                        <svg class="w-3.5 h-3.5 text-rose-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                        <span>Sidoarjo</span>
                    </button>
                    <button type="button" onclick="selectQuickFoodCity('Surabaya')" class="py-2.5 px-3 rounded-xl border border-slate-200 hover:border-rose-500 hover:bg-rose-50/60 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs">
                        <svg class="w-3.5 h-3.5 text-rose-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                        <span>Surabaya</span>
                    </button>
                    <button type="button" onclick="selectQuickFoodCity('Malang')" class="py-2.5 px-3 rounded-xl border border-slate-200 hover:border-rose-500 hover:bg-rose-50/60 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs">
                        <svg class="w-3.5 h-3.5 text-rose-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                        <span>Malang</span>
                    </button>
                    <button type="button" onclick="selectQuickFoodCity('Gresik')" class="py-2.5 px-3 rounded-xl border border-slate-200 hover:border-rose-500 hover:bg-rose-50/60 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs">
                        <svg class="w-3.5 h-3.5 text-rose-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                        <span>Gresik</span>
                    </button>
                </div>
            </div>

            <!-- Form Ketik Alamat / Kecamatan Manual -->
            <form action="{{ route('customer.location.update') }}" method="POST">
                @csrf
                <div class="mb-4">
                    <label class="block text-xs font-bold text-slate-700 mb-2">Atau Ketik Alamat / Kecamatan Anda:</label>
                    <textarea id="food-location-textarea" name="location" rows="2" required class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none" placeholder="Contoh: Kecamatan Wonoayu, Sidoarjo">{{ $currentLocationLabel ?? '' }}</textarea>
                </div>
                <button type="submit" class="w-full bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs py-3 rounded-xl transition shadow-sm cursor-pointer">
                    Simpan Lokasi
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function addFoodToCart(button, productId, productName) {
        const originalHtml = button.innerHTML;
        button.disabled = true;
        button.innerHTML = `
            <svg class="w-3 h-3 animate-spin inline-block mr-0.5" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>...</span>
        `;

        fetch(`/customer/cart/add/${productId}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('Gagal menambahkan ke keranjang');
            return response.json();
        })
        .then(data => {
            button.classList.remove('bg-rose-600', 'hover:bg-rose-700');
            button.classList.add('bg-emerald-600', 'hover:bg-emerald-700');
            button.innerHTML = `<span>✓</span><span>Ditambah</span>`;

            // Update cart badges in header & mobile nav if present
            const badges = document.querySelectorAll('.cart-badge, [id*="cart-count"], nav a[href*="cart"] span.bg-rose-600');
            badges.forEach(badge => {
                badge.textContent = data.cart_count;
                badge.classList.remove('hidden');
            });

            // Show Toast Notification
            showFoodToast(productName ? `"${productName}" berhasil masuk keranjang!` : data.message);

            setTimeout(() => {
                button.classList.remove('bg-emerald-600', 'hover:bg-emerald-700');
                button.classList.add('bg-rose-600', 'hover:bg-rose-700');
                button.innerHTML = originalHtml;
                button.disabled = false;
            }, 1800);
        })
        .catch(err => {
            button.innerHTML = originalHtml;
            button.disabled = false;
            alert(err.message || 'Terjadi kesalahan');
        });
    }

    function showFoodToast(message) {
        let toast = document.getElementById('food-cart-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'food-cart-toast';
            toast.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-50 bg-slate-900/95 backdrop-blur-md text-white px-4 py-2.5 rounded-2xl text-xs font-extrabold shadow-xl border border-slate-700 flex items-center gap-2 transform transition-all duration-300 pointer-events-none';
            document.body.appendChild(toast);
        }
        toast.innerHTML = `<span>🛒</span><span>${message}</span>`;
        toast.style.opacity = '1';
        toast.style.transform = 'translate(-50%, 0)';

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translate(-50%, -10px)';
        }, 3000);
    }

    // Filter Kategori Kuliner secara In-Place Tanpa Refresh 1 Halaman
    let isCategoryLoading = false;

    async function handleCategoryFilter(event, element) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        const targetUrl = element.getAttribute('data-url') || element.getAttribute('href');
        if (!targetUrl || isCategoryLoading) return;

        isCategoryLoading = true;

        const resultsContainer = document.getElementById('food-filter-results');
        const categorySection = document.getElementById('food-category-section');

        // Berikan feedback visual instan pada container hasil filter
        if (resultsContainer) {
            resultsContainer.style.opacity = '0.35';
            resultsContainer.style.pointerEvents = 'none';
            resultsContainer.style.filter = 'grayscale(15%)';
        }

        // Simpan posisi scroll relatif saat ini agar layar tidak loncat ke atas
        const currentScrollY = window.pageYOffset;

        try {
            const response = await fetch(targetUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            });

            if (!response.ok) throw new Error('Gagal memuat kategori kuliner');

            const html = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const newCatSection = doc.getElementById('food-category-section');
            const newResults = doc.getElementById('food-filter-results');

            if (newCatSection && categorySection) {
                categorySection.innerHTML = newCatSection.innerHTML;
            }

            if (newResults && resultsContainer) {
                resultsContainer.innerHTML = newResults.innerHTML;
            }

            // Update URL di address bar browser tanpa memicu reload
            if (window.location.href !== targetUrl) {
                window.history.pushState({ url: targetUrl }, '', targetUrl);
            }

            // Pertahankan posisi scroll pengguna di area kategori, cegah scroll reset ke atas
            if (categorySection) {
                const rect = categorySection.getBoundingClientRect();
                // Jika posisi kategori terlewat di atas layar, sesuaikan secara halus
                if (rect.top < 50) {
                    const targetTop = window.pageYOffset + rect.top - 65;
                    window.scrollTo({ top: Math.max(0, targetTop), behavior: 'smooth' });
                }
            }
        } catch (err) {
            console.warn('Gagal memuat AJAX kategori, fallback ke navigasi standar:', err);
            window.location.href = targetUrl;
        } finally {
            isCategoryLoading = false;
            if (resultsContainer) {
                resultsContainer.style.opacity = '1';
                resultsContainer.style.pointerEvents = 'auto';
                resultsContainer.style.filter = 'none';
            }
        }
    }

    // Dukung tombol navigasi Back / Forward browser tanpa reload penuh
    window.addEventListener('popstate', function(e) {
        if (window.location.pathname.includes('/food')) {
            const dummyElem = {
                getAttribute: (attr) => (attr === 'href' || attr === 'data-url' ? window.location.href : null)
            };
            handleCategoryFilter(null, dummyElem);
        }
    });

    // Otomatis ambil koordinat GPS customer & deteksi Kecamatan dari longlat
    const foodHasInitialCoords = @json(!empty($custLat) && !empty($custLng));
    const foodIsManualLocation = @json((bool) session('customer_location_manual', false));

    async function selectQuickFoodCity(city) {
        const btnEl = document.getElementById('btn-detect-food-gps');
        const guideEl = document.getElementById('gps-error-guide');
        if (guideEl) guideEl.classList.add('hidden');

        try {
            const res = await fetch('{{ route('customer.location.update', [], false) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ city: city })
            });

            if (res.ok) {
                document.getElementById('modal-location')?.classList.add('hidden');
                window.location.reload();
            } else {
                alert('Gagal memilih kota. Silakan coba lagi.');
            }
        } catch (e) {
            console.error('Gagal update kota:', e);
            alert('Terjadi kesalahan koneksi saat memilih kota.');
        }
    }

    function handleGpsError(err, manual) {
        const btnEl = document.getElementById('btn-detect-food-gps');
        if (manual && btnEl) {
            btnEl.disabled = false;
            btnEl.querySelector('span').textContent = 'Gunakan Lokasi GPS Saya (Otomatis)';
        }

        const labelEl = document.getElementById('food-location-label');
        if (labelEl && labelEl.textContent.includes('Mendeteksi')) {
            labelEl.textContent = 'Pilih Lokasi Anda';
        }

        if (!manual) return;

        let title = 'Tidak Dapat Mengakses GPS';
        let desc = 'Perangkat tidak dapat menentukan posisi GPS saat ini.';
        let step = '';

        if (err && err.code === 1) { // PERMISSION_DENIED
            title = 'Izin Lokasi Diblokir di Browser';
            desc = 'Browser Anda sebelumnya telah memblokir akses lokasi untuk alamat web ini.';
            step = '<strong>Cara Mengaktifkan:</strong><br>1. Ketuk ikon gembok 🔒 atau setelan di samping bilah URL atas browser.<br>2. Pilih <b>Izin Situs (Site permissions)</b>.<br>3. Ubah <b>Lokasi</b> menjadi <b>Izinkan</b> lalu coba kembali.<br><span class="text-rose-700 font-bold">Atau cukup ketuk salah satu tombol Kota Cepat di bawah ini tanpa perlu GPS.</span>';
        } else if (err && err.code === 2) { // POSITION_UNAVAILABLE
            title = 'Layanan Lokasi / GPS di HP Sedang Nonaktif';
            desc = 'HP Anda tidak mengaktifkan modul GPS satelit atau jaringan lokasi.';
            step = '<strong>Solusi:</strong> Tarik menu notifikasi atas HP Anda, lalu nyalakan toggle <b>Lokasi / GPS</b>.<br><span class="text-rose-700 font-bold">Atau gunakan tombol Kota Cepat di bawah ini.</span>';
        } else if (err && err.code === 3) { // TIMEOUT
            title = 'Pencarian Sinyal Satelit GPS Habis Waktu';
            desc = 'Sinyal GPS satelit di dalam ruangan lemah atau terhalang gedung.';
            step = 'Silakan pilih kota operasional Anda (Sidoarjo / Surabaya / Malang) secara langsung pada tombol di bawah.';
        } else {
            step = 'Silakan pilih kota pengiriman Anda pada pilihan tombol di bawah.';
        }

        const guideEl = document.getElementById('gps-error-guide');
        if (guideEl) {
            guideEl.innerHTML = `
                <div class="bg-rose-50 border border-rose-200 rounded-2xl p-3 text-left">
                    <div class="flex items-start gap-2">
                        <svg class="w-4 h-4 text-rose-600 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                        <div class="text-xs text-rose-950 flex-grow">
                            <strong class="font-extrabold block mb-0.5 text-rose-800">${title}</strong>
                            <p class="text-[11px] text-rose-700 mb-1.5 leading-snug">${desc}</p>
                            <div class="text-[11px] bg-white/90 p-2.5 rounded-xl text-slate-700 leading-relaxed border border-rose-100 shadow-2xs">${step}</div>
                        </div>
                    </div>
                </div>
            `;
            guideEl.classList.remove('hidden');
        } else {
            alert(`${title}:\n${desc}\n\nSilakan pilih kota Anda secara manual.`);
        }
    }

    function detectFoodGpsLocation(manual = false) {
        const labelEl = document.getElementById('food-location-label');
        const textareaEl = document.getElementById('food-location-textarea');
        const btnEl = document.getElementById('btn-detect-food-gps');
        const guideEl = document.getElementById('gps-error-guide');

        if (guideEl) guideEl.classList.add('hidden');

        if (!navigator.geolocation) {
            if (labelEl && labelEl.textContent.includes('Mendeteksi')) {
                labelEl.textContent = 'Pilih Lokasi Anda';
            }
            if (manual) handleGpsError({ code: 2 }, true);
            return;
        }

        if (manual && btnEl) {
            btnEl.disabled = true;
            btnEl.querySelector('span').textContent = 'Mendeteksi sinyal GPS...';
        }

        const handleSuccess = async (pos) => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;

            try {
                const res = await fetch('{{ route('customer.location.update', [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ lat, lng })
                });

                if (res.ok) {
                    const data = await res.json();
                    if (data.location) {
                        if (labelEl) labelEl.textContent = data.location;
                        if (textareaEl) textareaEl.value = data.location;
                    }
                    if (manual) {
                        document.getElementById('modal-location')?.classList.add('hidden');
                        window.location.reload();
                    } else if (!foodHasInitialCoords && !sessionStorage.getItem('food_gps_reloaded')) {
                        sessionStorage.setItem('food_gps_reloaded', '1');
                        window.location.reload();
                    }
                }
            } catch (e) {
                console.warn('Gagal menyinkronkan lokasi GPS:', e);
            } finally {
                if (manual && btnEl) {
                    btnEl.disabled = false;
                    btnEl.querySelector('span').textContent = 'Gunakan Lokasi GPS Saya (Otomatis)';
                }
            }
        };

        const tryLowAccuracy = () => {
            if (manual && btnEl) {
                btnEl.querySelector('span').textContent = 'Mencari via jaringan seluler/Wi-Fi...';
            }
            navigator.geolocation.getCurrentPosition(
                handleSuccess,
                (finalErr) => {
                    handleGpsError(finalErr, manual);
                },
                { enableHighAccuracy: false, timeout: 12000, maximumAge: 300000 }
            );
        };

        // Tahap 1: Coba High Accuracy (Satelit GPS) dengan batas waktu 6 detik
        navigator.geolocation.getCurrentPosition(
            handleSuccess,
            (err) => {
                // Jika error Code 1 (PERMISSION_DENIED), pengguna memblokir izin browser
                if (err && err.code === 1) {
                    handleGpsError(err, manual);
                } else {
                    // Jika Timeout (Code 3) atau Signal Lemah (Code 2), fallback otomatis ke Wi-Fi / Tower BTS
                    tryLowAccuracy();
                }
            },
            { enableHighAccuracy: true, timeout: 6000, maximumAge: 60000 }
        );
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!foodIsManualLocation) {
            detectFoodGpsLocation(false);
        }
    });
</script>
@endsection
