@extends('layouts.support')

@section('title', 'Belanja Retail (GoMart)')

@section('content')
<div class="min-h-screen bg-slate-50/50 pb-36">
    
    <!-- Top Sticky Header -->
    <div class="bg-white sticky top-0 z-40 px-4 pt-3 pb-2 border-b border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between gap-2 mb-2.5">
            <a href="{{ route('customer.dashboard') }}" class="text-slate-700 bg-slate-100 p-2 rounded-full hover:bg-slate-200 transition shrink-0" title="Kembali ke Dashboard">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            
            <!-- Location Trigger Pill (Simpel seperti di Beli-Antar) -->
            <div class="flex-grow mx-2 bg-slate-100 hover:bg-slate-200/80 py-1.5 px-3 rounded-full flex items-center justify-center gap-1.5 cursor-pointer transition" onclick="openLocationModal()">
                <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                <span id="mart-location-label" class="text-[10px] font-bold text-slate-800 line-clamp-1 truncate max-w-[200px] sm:max-w-xs">{{ $currentLocationLabel ?: 'Mendeteksi Lokasi...' }}</span>
                <svg class="w-3 h-3 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </div>

            <!-- Cart Button -->
            <a href="{{ route('customer.cart.index') }}" class="relative text-slate-700 bg-slate-100 p-2 rounded-full hover:bg-slate-200 transition shrink-0" title="Keranjang Belanja">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                @php
                    $martCartCount = \App\Models\CartItem::whereHas('cart', fn($q) => $q->where('customer_id', auth('customer')->id()))->count();
                @endphp
                <span class="cart-badge {{ $martCartCount > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 bg-rose-600 text-white text-[10px] font-black w-4.5 h-4.5 rounded-full flex items-center justify-center border-2 border-white">{{ $martCartCount }}</span>
            </a>
        </div>

        <!-- Search Bar within City Mart -->
        <form action="{{ route('customer.mart') }}" method="GET" class="mb-2">
            @if(request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <div class="relative flex items-center">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari barang retail, minimarket, sembako..." class="w-full bg-slate-100 hover:bg-slate-100/80 focus:bg-white text-xs text-slate-800 placeholder-slate-400 font-semibold pl-10 pr-10 py-2 rounded-full border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 transition">
                @if(request('q'))
                    <a href="{{ route('customer.mart', array_merge(request()->except('q'))) }}" class="absolute right-3 text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </a>
                @endif
            </div>
        </form>

        <!-- Categories Scroll -->
        <div class="flex items-center gap-4 overflow-x-auto mt-2 pt-1 pb-1 scrollbar-hide text-center px-1 border-t border-slate-100">
            @php
                $allQueryParams = array_merge(request()->query());
                unset($allQueryParams['category']);
            @endphp
            <a href="{{ route('customer.mart', $allQueryParams) }}" class="flex flex-col items-center gap-0.5 shrink-0 relative pb-1 {{ !request('category') ? 'border-b-2 border-emerald-600 text-emerald-700 font-bold' : 'text-slate-500 hover:text-slate-800' }}">
                <svg class="w-5 h-5 {{ !request('category') ? 'text-emerald-600' : 'text-slate-400' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                <span class="text-[10px] font-bold">Semua</span>
            </a>
            @foreach($categories as $category)
            @php
                $catQueryParams = array_merge(request()->query(), ['category' => $category->id]);
            @endphp
            <a href="{{ route('customer.mart', $catQueryParams) }}" class="flex flex-col items-center gap-0.5 shrink-0 relative pb-1 {{ request('category') == $category->id ? 'border-b-2 border-emerald-600 text-emerald-700 font-bold' : 'text-slate-500 hover:text-slate-800' }} transition cursor-pointer">
                <div class="relative">
                    <svg class="w-5 h-5 {{ request('category') == $category->id ? 'text-emerald-600' : 'text-slate-400' }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 2a4 4 0 00-4 4v1H5a1 1 0 00-.994.89l-1 9A1 1 0 004 18h12a1 1 0 00.994-1.11l-1-9A1 1 0 0015 7h-1V6a4 4 0 00-4-4zm2 5V6a2 2 0 10-4 0v1h4zm-6 3a1 1 0 112 0 1 1 0 01-2 0zm7-1a1 1 0 100 2 1 1 0 000-2z" clip-rule="evenodd"></path></svg>
                    @if(in_array($category->name, ['Makanan', 'Minuman', 'Rokok']))
                        <div class="absolute -top-0.5 -right-0.5 w-2 h-2 bg-rose-500 rounded-full border border-white"></div>
                    @endif
                </div>
                <span class="text-[10px] font-bold">{{ $category->name }}</span>
            </a>
            @endforeach
        </div>
    </div>

    <!-- Products Grid -->
    <div class="px-4 py-4">
        <div class="mb-3 bg-white border border-slate-200 rounded-2xl px-3.5 py-2.5 flex items-center justify-between gap-3 shadow-xs">
            <p class="text-[11px] font-semibold text-slate-700 leading-snug">Tidak menemukan barang yang kamu cari?</p>
            <a href="{{ route('customer.orders.create', ['cat' => 'toko-kirim']) }}" class="shrink-0 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] px-3 py-1.5 rounded-xl transition">
                Pesan di sini
            </a>
        </div>

        @if(isset($fallbackNotice) && $fallbackNotice)
            <div class="mb-3 bg-emerald-50 border border-emerald-200/80 rounded-xl px-3 py-2 text-[11px] text-emerald-800 flex items-center gap-2 shadow-2xs">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                <span class="font-semibold">{{ $fallbackNotice }}</span>
            </div>
        @endif

        @if(!$products->isEmpty() || !empty($matchingMerchantIds))
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="font-black text-slate-800 text-sm sm:text-base leading-tight">
                    @if(request('category') && ($activeCat = $categories->find(request('category'))))
                        Kategori: {{ $activeCat->name }}
                    @elseif(request('q'))
                        Hasil: "{{ request('q') }}"
                    @else
                        Rekomendasi Belanja Retail
                    @endif
                </h2>
                <p class="text-[10px] text-slate-500 mt-0.5">Produk resmi dari minimarket & toko mitra di wilayah {{ $customerCity }}</p>
            </div>
            @if(request('category') || request('q'))
                <a href="{{ route('customer.mart') }}" class="text-[11px] text-rose-600 font-bold hover:underline shrink-0">Reset filter</a>
            @endif
        </div>
        @endif
        
        @if($products->isEmpty())
            @if(!empty($matchingMerchantIds) && (request('q') || request('category')))
                <div class="bg-white border border-slate-200 rounded-2xl p-6 text-center my-4 shadow-sm">
                    <h3 class="font-extrabold text-slate-800 text-sm mb-1">Produk Tidak Ditemukan di {{ $customerCity }}</h3>
                    <p class="text-xs text-slate-500 mb-4 max-w-sm mx-auto leading-relaxed">
                        Tidak ditemukan barang yang cocok dengan filter di wilayah {{ $customerCity }}.
                    </p>
                    <a href="{{ route('customer.mart', ['city' => strtolower($customerCity)]) }}" class="inline-block bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold py-2.5 px-4 rounded-xl transition">
                        Reset Filter
                    </a>
                </div>
            @else
                <div class="bg-white border border-slate-200 rounded-2xl p-6 text-center my-4 shadow-sm">
                    <div class="w-12 h-12 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    </div>
                    <h3 class="font-extrabold text-slate-800 text-sm mb-1">Belum Ada Toko atau Barang Terjangkau di {{ $customerCity }}</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto leading-relaxed">
                        Saat ini belum ada toko retail mitra di wilayah {{ $customerCity }}.
                    </p>
                </div>
            @endif
        @else
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                @foreach($products as $product)
                <div class="border border-slate-200 rounded-2xl p-2.5 relative flex flex-col hover:border-emerald-400 transition bg-white shadow-xs">
                    <div class="relative w-full aspect-square mb-2.5">
                        <div class="w-full h-full bg-slate-50 rounded-xl overflow-hidden flex items-center justify-center border border-slate-100">
                            @if($product->image)
                                <img src="{{ $product->image_url ?? $product->image }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                            @else
                                <img src="https://ui-avatars.com/api/?name={{ urlencode($product->name) }}&background=f1f5f9&color=334155" class="w-full h-full object-contain mix-blend-multiply p-2">
                            @endif
                        </div>
                        
                        <!-- Add to Cart Button -->
                        <button type="button" 
                                onclick="addToCart({{ $product->id }}, this)" 
                                title="Tambah ke keranjang"
                                class="absolute bottom-2 right-2 w-8 h-8 bg-emerald-600 hover:bg-emerald-700 active:scale-90 text-white rounded-full shadow-md shadow-emerald-950/20 flex items-center justify-center transition-all z-10 focus:outline-none cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        </button>
                    </div>
                    
                    <div class="flex items-center gap-1 mb-1.5 flex-wrap">
                        <span class="bg-slate-100 text-slate-700 text-[9px] font-bold px-2 py-0.5 rounded truncate max-w-[120px]">{{ $product->merchant->name }}</span>
                        @if($product->category)
                            <span class="bg-emerald-50 text-emerald-700 text-[8px] font-extrabold px-1.5 py-0.5 rounded">{{ $product->category->name }}</span>
                        @endif
                    </div>
                    <h3 class="font-bold text-slate-800 text-xs leading-snug h-8 line-clamp-2 mb-1">{{ $product->name }}</h3>
                    <div class="mt-auto flex flex-col">
                        @if($product->has_discount)
                            <div class="flex items-baseline gap-1">
                                <span class="font-black text-rose-600 text-sm">Rp{{ number_format($product->discount_price, 0, ',', '.') }}</span>
                                <span class="text-[9px] text-slate-400 line-through">Rp{{ number_format($product->estimated_price, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center gap-1 mt-0.5">
                                <span class="bg-rose-100 text-rose-600 text-[8px] font-bold px-1 py-0.5 rounded">-{{ $product->discount_percentage }}%</span>
                                @if($product->is_flash_sale)
                                    <span class="bg-amber-100 text-amber-700 text-[8px] font-bold px-1 py-0.5 rounded">Flash Sale</span>
                                @endif
                            </div>
                        @else
                            <span class="font-black text-slate-800 text-sm">Rp{{ number_format($product->estimated_price, 0, ',', '.') }}</span>
                            @if($product->is_flash_sale)
                                <div class="flex items-center gap-1 mt-0.5">
                                    <span class="bg-rose-100 text-rose-600 text-[8px] font-bold px-1 py-0.5 rounded">Flash Sale</span>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            
            <div class="mt-6">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Ubah Lokasi & Kota Belanja Retail -->
<div id="modal-location" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs hidden transition-opacity">
    <div class="bg-white rounded-2xl w-full max-w-sm overflow-hidden shadow-2xl animate-in fade-in zoom-in-95 duration-200">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-extrabold text-slate-800 text-sm">Pilih Wilayah / Kota Belanja</h3>
            <button type="button" onclick="closeLocationModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <div class="p-5">
            <!-- Area Panduan Error GPS -->
            <div id="mart-gps-error-guide" class="hidden mb-3"></div>

            <!-- Tombol GPS Otomatis -->
            <button type="button" id="btn-detect-gps" onclick="detectMartGpsLocation(true)" class="w-full mb-3 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-xs py-2.5 px-3 rounded-xl transition flex items-center justify-center gap-1.5 cursor-pointer">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                <span>Gunakan Lokasi GPS Saya (Otomatis)</span>
            </button>

            <!-- Pilihan Cepat Kota -->
            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-700 mb-2">Pilih Kota Cepat (1 Wilayah):</label>
                <div class="grid grid-cols-2 gap-2">
                    @foreach($availableCities as $cityOpt)
                        @php $isActive = strtolower($customerCity) === strtolower($cityOpt); @endphp
                        <button type="button" 
                                onclick="selectCityQuick('{{ $cityOpt }}')"
                                class="py-2 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5 {{ $isActive ? 'border-emerald-600 bg-emerald-50 text-emerald-700 shadow-xs ring-1 ring-emerald-600' : 'border-slate-200 hover:bg-slate-50 text-slate-700' }}">
                            <svg class="w-3.5 h-3.5 {{ $isActive ? 'text-emerald-600' : 'text-slate-400' }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                            <span>{{ $cityOpt }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Atau Ketik Alamat -->
            <form action="{{ route('customer.location.update') }}" method="POST">
                @csrf
                <div class="mb-4">
                    <label class="block text-xs font-bold text-slate-700 mb-2">Atau Ketik Alamat / Kecamatan Anda:</label>
                    <textarea id="mart-location-textarea" name="location" rows="2" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none" placeholder="Contoh: Kecamatan Wonoayu, Sidoarjo">{{ $currentLocationLabel ?? '' }}</textarea>
                </div>
                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs py-2.5 rounded-xl transition cursor-pointer shadow-sm">
                    Simpan & Terapkan Lokasi
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function openLocationModal() {
        document.getElementById('modal-location')?.classList.remove('hidden');
    }

    function closeLocationModal() {
        document.getElementById('modal-location')?.classList.add('hidden');
    }

    function selectCityQuick(city) {
        window.location.href = `{{ route('customer.mart') }}?city=${encodeURIComponent(city.toLowerCase())}`;
    }

    function handleMartGpsError(err, manual) {
        const btnEl = document.getElementById('btn-detect-gps');
        if (manual && btnEl) {
            btnEl.disabled = false;
            btnEl.querySelector('span').textContent = 'Gunakan Lokasi GPS Saya (Otomatis)';
        }

        if (!manual) return;

        let title = 'Tidak Dapat Mengakses GPS';
        let desc = 'Perangkat tidak dapat menentukan posisi GPS saat ini.';
        let step = '';

        if (err && err.code === 1) { // PERMISSION_DENIED
            title = 'Izin Lokasi Diblokir di Browser';
            desc = 'Browser Anda sebelumnya telah memblokir akses lokasi untuk alamat web ini.';
            step = '<strong>Cara Mengaktifkan:</strong><br>1. Ketuk ikon gembok 🔒 atau setelan di samping bilah URL atas browser.<br>2. Pilih <b>Izin Situs (Site permissions)</b>.<br>3. Ubah <b>Lokasi</b> menjadi <b>Izinkan</b> lalu coba kembali.<br><span class="text-emerald-700 font-bold">Atau cukup ketuk salah satu tombol Kota di atas tanpa perlu GPS.</span>';
        } else if (err && err.code === 2) { // POSITION_UNAVAILABLE
            title = 'Layanan Lokasi / GPS di HP Nonaktif';
            desc = 'HP Anda tidak mengaktifkan modul GPS satelit atau jaringan lokasi.';
            step = '<strong>Solusi:</strong> Tarik menu notifikasi atas HP Anda, lalu nyalakan toggle <b>Lokasi / GPS</b>.<br><span class="text-emerald-700 font-bold">Atau pilih kota belanja Anda secara langsung di atas.</span>';
        } else if (err && err.code === 3) { // TIMEOUT
            title = 'Pencarian Sinyal Satelit GPS Habis Waktu';
            desc = 'Sinyal GPS satelit di dalam ruangan lemah atau terhalang gedung.';
            step = 'Silakan pilih kota retail Anda (Sidoarjo / Surabaya / Malang) secara langsung pada tombol di atas.';
        } else {
            step = 'Silakan pilih kota retail Anda pada tombol di atas.';
        }

        const guideEl = document.getElementById('mart-gps-error-guide');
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

    function detectMartGpsLocation(manual = false) {
        const btnEl = document.getElementById('btn-detect-gps');
        const guideEl = document.getElementById('mart-gps-error-guide');
        if (guideEl) guideEl.classList.add('hidden');

        if (!navigator.geolocation) {
            if (manual) handleMartGpsError({ code: 2 }, true);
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
                    closeLocationModal();
                    window.location.href = `{{ route('customer.mart') }}?lat=${lat}&lng=${lng}`;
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
                    handleMartGpsError(finalErr, manual);
                },
                { enableHighAccuracy: false, timeout: 12000, maximumAge: 300000 }
            );
        };

        navigator.geolocation.getCurrentPosition(
            handleSuccess,
            (err) => {
                if (err && err.code === 1) {
                    handleMartGpsError(err, manual);
                } else {
                    tryLowAccuracy();
                }
            },
            { enableHighAccuracy: true, timeout: 6000, maximumAge: 60000 }
        );
    }

    function addToCart(productId, btn) {
        if (btn) btn.disabled = true;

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
            if (data.success) {
                // Update all cart badges across page & bottom nav
                const badges = document.querySelectorAll('.cart-badge, [id*="cart-count"], nav a[href*="cart"] span.bg-rose-600');
                badges.forEach(b => {
                    b.textContent = data.cart_count;
                    b.classList.remove('hidden');
                });

                // Micro-feedback checkmark on the clicked plus button
                if (btn) {
                    const originalSvg = btn.innerHTML;
                    btn.classList.remove('bg-emerald-600', 'hover:bg-emerald-700');
                    btn.classList.add('bg-slate-900', 'scale-110');
                    btn.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>`;

                    setTimeout(() => {
                        btn.classList.remove('bg-slate-900', 'scale-110');
                        btn.classList.add('bg-emerald-600', 'hover:bg-emerald-700');
                        btn.innerHTML = originalSvg;
                        btn.disabled = false;
                    }, 1200);
                }

                // Show polished toast notification
                let toast = document.getElementById('mart-toast');
                if (!toast) {
                    toast = document.createElement('div');
                    toast.id = 'mart-toast';
                    toast.className = 'fixed top-20 right-4 bg-slate-900/90 backdrop-blur text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-xl z-50 flex items-center gap-2 transition-all duration-300 transform translate-y-0 opacity-100 border border-slate-700';
                    document.body.appendChild(toast);
                }
                toast.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-400"></span> <span>${data.message || 'Produk ditambahkan ke keranjang!'}</span>`;
                toast.style.display = 'flex';
                toast.style.opacity = '1';

                setTimeout(() => {
                    toast.style.opacity = '0';
                    setTimeout(() => { toast.style.display = 'none'; }, 300);
                }, 2000);
            } else {
                if (btn) btn.disabled = false;
                alert(data.error || 'Terjadi kesalahan');
            }
        })
        .catch(err => {
            if (btn) btn.disabled = false;
            alert(err.message || 'Terjadi kesalahan saat menambahkan produk');
        });
    }
</script>
@endsection