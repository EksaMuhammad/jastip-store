<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\Jastiper;
use App\Models\Order;
use App\Services\IndonesiaLocationService;
use Illuminate\Http\Request;

class MerchantController extends Controller
{
    public function food(Request $request)
    {
        // Ambil koordinat GPS customer (dari query param, session, atau fallback order terakhir)
        if ($request->filled('lat') && $request->filled('lng')) {
            session([
                'customer_lat' => (float) $request->input('lat'),
                'customer_lng' => (float) $request->input('lng'),
            ]);
        }

        $custLat = $request->filled('lat') ? (float) $request->input('lat') : session('customer_lat');
        $custLng = $request->filled('lng') ? (float) $request->input('lng') : session('customer_lng');

        if (empty($custLat) || empty($custLng)) {
            $customer = auth('customer')->user();
            if ($customer) {
                $lastOrder = \App\Models\Order::where('customer_id', $customer->id)
                    ->whereNotNull('destination_lat')
                    ->whereNotNull('destination_lng')
                    ->latest()
                    ->first();
                if ($lastOrder) {
                    $custLat = (float) $lastOrder->destination_lat;
                    $custLng = (float) $lastOrder->destination_lng;
                }
            }
        }

        $detectedKecamatan = null;
        if (!empty($custLat) && !empty($custLng)) {
            $detectedKecamatan = IndonesiaLocationService::detectLocationFromCoordinates((float) $custLat, (float) $custLng);
            if ($detectedKecamatan && (!session('customer_location') || !session('customer_location_manual'))) {
                session(['customer_location' => $detectedKecamatan['label']]);
            }
        }

        $currentLocationLabel = session('customer_location')
            ?: ($detectedKecamatan['label'] ?? null);

        $categories = Category::where('type', 'food')->get();
        $selectedCategoryId = $request->query('category_id');
        $selectedCategory = $selectedCategoryId ? Category::find($selectedCategoryId) : null;

        $flashSales = Product::where('is_flash_sale', true)
            ->whereHas('merchant', function($q) { $q->where('type', 'food'); })
            ->with('merchant')
            ->get();
            
        $merchantsQuery = Merchant::where('type', 'food');
        $categoryProducts = collect();

        if ($selectedCategory) {
            // Ambil produk yang berkategori ini atau berhubungan
            $categoryProducts = Product::where('category_id', $selectedCategory->id)
                ->where('is_available', true)
                ->whereHas('merchant', fn($q) => $q->where('type', 'food'))
                ->with('merchant')
                ->take(12)
                ->get();

            // Fallback: cari berdasarkan kata kunci nama kategori jika relasi belum terhubung
            if ($categoryProducts->isEmpty()) {
                $categoryProducts = Product::where(function($q) use ($selectedCategory) {
                    $q->where('name', 'like', "%{$selectedCategory->name}%")
                      ->orWhere('description', 'like', "%{$selectedCategory->name}%");
                })
                ->where('is_available', true)
                ->whereHas('merchant', fn($q) => $q->where('type', 'food'))
                ->with('merchant')
                ->take(12)
                ->get();
            }

            // Filter toko yang punya produk terkait atau nama toko cocok
            $merchantsQuery->where(function($q) use ($selectedCategory) {
                $q->whereHas('products', function($pq) use ($selectedCategory) {
                    $pq->where('category_id', $selectedCategory->id)
                      ->orWhere('name', 'like', "%{$selectedCategory->name}%")
                      ->orWhere('description', 'like', "%{$selectedCategory->name}%");
                })
                ->orWhere('name', 'like', "%{$selectedCategory->name}%")
                ->orWhere('description', 'like', "%{$selectedCategory->name}%");
            });
        }

        if (!empty($custLat) && !empty($custLng)) {
            $allMerchants = $merchantsQuery->get()->map(function ($merchant) use ($custLat, $custLng) {
                $coords = $merchant->getCoordinates();
                if (!empty($coords['lat']) && !empty($coords['lng'])) {
                    $distKm = \App\Services\DistanceService::haversine((float) $custLat, (float) $custLng, (float) $coords['lat'], (float) $coords['lng']);
                    $merchant->distance_km = $distKm;
                    $merchant->distance_formatted = $distKm < 1.0
                        ? round($distKm * 1000) . ' m'
                        : number_format($distKm, 1) . ' km';
                } else {
                    $merchant->distance_km = null;
                    $merchant->distance_formatted = null;
                }
                return $merchant;
            })->sortBy(fn($m) => $m->distance_km ?? 999999)->values();

            $page = (int) $request->input('page', 1);
            $perPage = 10;
            $merchants = new \Illuminate\Pagination\LengthAwarePaginator(
                $allMerchants->forPage($page, $perPage)->values(),
                $allMerchants->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $merchants = $merchantsQuery->paginate(10)->withQueryString();
        }
        
        return view('customer.food.index', compact(
            'categories',
            'flashSales',
            'merchants',
            'selectedCategory',
            'categoryProducts',
            'currentLocationLabel',
            'custLat',
            'custLng',
            'detectedKecamatan'
        ));
    }

    public function nearby(Request $request)
    {
        $categories = Category::where('type', 'food')->get();
        
        // Ambil koordinat GPS customer jika ada dari input atau session
        if ($request->filled('lat') && $request->filled('lng')) {
            session([
                'customer_lat' => (float) $request->lat,
                'customer_lng' => (float) $request->lng,
            ]);
        }
        $custLat = $request->filled('lat') ? (float) $request->lat : session('customer_lat');
        $custLng = $request->filled('lng') ? (float) $request->lng : session('customer_lng');

        // Fallback otomatis ke koordinat pengantaran pesanan terakhir jika ada
        if (empty($custLat) || empty($custLng)) {
            $customer = auth('customer')->user();
            if ($customer) {
                $lastOrder = \App\Models\Order::where('customer_id', $customer->id)
                    ->whereNotNull('destination_lat')
                    ->whereNotNull('destination_lng')
                    ->latest()
                    ->first();
                if ($lastOrder) {
                    $custLat = (float) $lastOrder->destination_lat;
                    $custLng = (float) $lastOrder->destination_lng;
                }
            }
        }

        $query = Merchant::where('type', 'food')
            ->with(['products' => function($q) {
                $q->where('is_available', true)->take(2);
            }]);

        if ($request->filled('q')) {
            $searchTerm = '%' . $request->input('q') . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                  ->orWhere('address', 'like', $searchTerm)
                  ->orWhere('description', 'like', $searchTerm);
            });
        }

        if ($request->filled('category_id')) {
            $query->whereHas('products', function($q) use ($request) {
                $q->where('category_id', $request->input('category_id'));
            });
        }

        $allMerchants = $query->get();

        // Hitung jarak HANYA jika ada koordinat maps customer dan koordinat resto yang valid
        $hasCustomerLocation = !empty($custLat) && !empty($custLng);

        $merchantsWithDistance = $allMerchants->map(function($merchant) use ($custLat, $custLng, $hasCustomerLocation) {
            $coords = $merchant->getCoordinates();
            $hasCoords = !empty($coords['lat']) && !empty($coords['lng']);

            // Deteksi kota merchant di seluruh Indonesia
            $merchant->city_name = $merchant->resolveCity();

            if ($hasCustomerLocation && $hasCoords) {
                $distKm = \App\Services\DistanceService::haversine($custLat, $custLng, (float) $coords['lat'], (float) $coords['lng']);
                $merchant->distance_km = $distKm;
                $merchant->has_real_distance = true;
                if ($distKm < 1.0) {
                    $merchant->distance_formatted = round($distKm * 1000) . ' m';
                } else {
                    $merchant->distance_formatted = number_format($distKm, 1) . ' km';
                }
            } else {
                $merchant->distance_km = null;
                $merchant->has_real_distance = false;
                $merchant->distance_formatted = null;
            }

            return $merchant;
        });

        // Deteksi nama area/kota customer berdasarkan koordinat (seluruh Indonesia)
        $detectedArea = null;
        if ($hasCustomerLocation) {
            $detected = IndonesiaLocationService::detectLocationFromCoordinates((float) $custLat, (float) $custLng);
            $detectedArea = $detected['city'] ?? $detected['label'] ?? 'Indonesia';
        }

        $activeTab = $request->query('tab', 'terdekat');

        // Filter radius jarak pada seluruh tab agar toko di luar jangkauan (misal beda kota > 20 km) tidak ikut tampil
        if ($hasCustomerLocation) {
            $maxRadius = 20.0;
            if ($request->filled('max_dist')) {
                $maxRadius = min($maxRadius, (float) $request->input('max_dist'));
            }

            $merchantsWithDistance = $merchantsWithDistance->filter(function($m) use ($maxRadius) {
                return $m->distance_km !== null && $m->distance_km <= $maxRadius;
            });
        }

        if ($activeTab === 'terdekat') {
            // Urutkan berdasarkan jarak nyata dari terdekat jika ada koordinat
            if ($hasCustomerLocation) {
                $merchantsWithDistance = $merchantsWithDistance->sortBy(function($m) {
                    return $m->distance_km ?? 999999;
                });
            } else {
                $merchantsWithDistance = $merchantsWithDistance->sortByDesc('latitude');
            }
        } elseif ($activeTab === 'terlaris') {
            $merchantsWithDistance = $merchantsWithDistance->sortByDesc(fn($m) => $m->products->count());
        } elseif ($activeTab === 'rating') {
            $merchantsWithDistance = $merchantsWithDistance->sortBy('id');
        } else { // terkait
            if ($hasCustomerLocation) {
                $merchantsWithDistance = $merchantsWithDistance->sortBy(function($m) {
                    return $m->distance_km ?? 999999;
                });
            }
        }

        // Paginate manual collection
        $page = (int) $request->input('page', 1);
        $perPage = 12;
        $items = $merchantsWithDistance->forPage($page, $perPage)->values();
        $merchants = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $merchantsWithDistance->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('customer.food.nearby', compact('categories', 'merchants', 'activeTab', 'hasCustomerLocation', 'custLat', 'custLng', 'detectedArea'));
    }

    /**
     * Deteksi & sinkronisasi lokasi customer di seluruh Indonesia.
     */
    protected function resolveCustomerLocation(Request $request, $customer = null): array
    {
        // 0. Manual override via query param ?city=...
        if ($request->filled('city')) {
            $rawCity = (string) $request->input('city');
            $forcedCity = IndonesiaLocationService::detectCityFromText($rawCity)
                ?: IndonesiaLocationService::normalizeCityName($rawCity)
                ?: ucfirst(strtolower(trim($rawCity)));
            if ($forcedCity) {
                $coords = IndonesiaLocationService::getCityCoordinates($forcedCity);
                $newLat = $coords ? (float) $coords[0] : session('customer_lat');
                $newLng = $coords ? (float) $coords[1] : session('customer_lng');
                $displayLabel = IndonesiaLocationService::formatCityDisplayLabel($forcedCity);

                session([
                    'customer_city' => $forcedCity,
                    'customer_location' => $displayLabel,
                    'customer_location_manual' => true,
                    'customer_lat' => $newLat,
                    'customer_lng' => $newLng,
                ]);
                return [
                    'city' => $forcedCity,
                    'label' => $displayLabel,
                    'lat' => $newLat,
                    'lng' => $newLng,
                    'kecamatan' => null,
                ];
            }
        }

        // 1. Koordinat GPS baru dari query param / request
        if ($request->filled('lat') && $request->filled('lng') && ((float) $request->input('lat') != 0.0 || (float) $request->input('lng') != 0.0)) {
            $lat = (float) $request->input('lat');
            $lng = (float) $request->input('lng');
            session([
                'customer_lat' => $lat,
                'customer_lng' => $lng,
            ]);
            $detected = IndonesiaLocationService::detectLocationFromCoordinates($lat, $lng);
            if ($detected && !empty($detected['city'])) {
                if (!session('customer_location') || !session('customer_location_manual')) {
                    session(['customer_location' => $detected['label']]);
                }
                session(['customer_city' => $detected['city']]);
                return [
                    'city' => $detected['city'],
                    'label' => $detected['label'],
                    'lat' => $lat,
                    'lng' => $lng,
                    'kecamatan' => $detected['kecamatan'] ?? null,
                ];
            }
        }

        // 2. Koordinat tersimpan di session
        $custLat = session('customer_lat');
        $custLng = session('customer_lng');

        // 3. Fallback jika koordinat belum ada: cari dari riwayat pesanan terakhir customer
        if ((empty($custLat) || empty($custLng)) && $customer) {
            $lastOrder = Order::where('customer_id', $customer->id)
                ->whereNotNull('destination_lat')
                ->whereNotNull('destination_lng')
                ->latest()
                ->first();
            if ($lastOrder) {
                $custLat = (float) $lastOrder->destination_lat;
                $custLng = (float) $lastOrder->destination_lng;
                session([
                    'customer_lat' => $custLat,
                    'customer_lng' => $custLng,
                ]);
            }
        }

        // 4. Deteksi dari koordinat yang tersedia
        $detectedKecamatan = null;
        if (!empty($custLat) && !empty($custLng)) {
            $detectedKecamatan = IndonesiaLocationService::detectLocationFromCoordinates((float) $custLat, (float) $custLng);
            if ($detectedKecamatan && (!session('customer_location') || !session('customer_location_manual'))) {
                session(['customer_location' => $detectedKecamatan['label']]);
            }
        }

        $locationLabel = session('customer_location') ?: ($detectedKecamatan['label'] ?? null);

        // 5. Cek kota dari koordinat yang terdeteksi
        $city = $detectedKecamatan['city'] ?? null;

        // 6. Cek kota dari teks label lokasi
        if (!$city && $locationLabel) {
            $city = IndonesiaLocationService::detectCityFromText($locationLabel);
        }

        // 7. Cek session 'customer_city'
        if (!$city && session('customer_city')) {
            $city = session('customer_city');
        }

        // 8. Cek dari order terakhir / alamat customer tersimpan
        if (!$city && $customer) {
            $lastOrder = Order::where('customer_id', $customer->id)->latest()->first();
            if ($lastOrder && $lastOrder->destination_address) {
                $city = IndonesiaLocationService::detectCityFromText($lastOrder->destination_address);
            }
            if (!$city && method_exists($customer, 'addresses')) {
                $addr = $customer->addresses()->where('is_default', true)->first() ?: $customer->addresses()->first();
                if ($addr) {
                    $city = IndonesiaLocationService::detectCityFromText($addr->address . ' ' . ($addr->city ?? ''));
                }
            }
        }

        // 9. Fallback ke Sidoarjo jika masih belum terdeteksi
        if (!$city) {
            $city = 'Sidoarjo';
            if (!$locationLabel) {
                $locationLabel = 'Kecamatan Sidoarjo, Sidoarjo';
            }
        }

        return [
            'city' => $city,
            'label' => $locationLabel,
            'lat' => $custLat,
            'lng' => $custLng,
            'kecamatan' => $detectedKecamatan['kecamatan'] ?? null,
        ];
    }

    public function mart(Request $request)
    {
        $customer = auth('customer')->user();
        $loc = $this->resolveCustomerLocation($request, $customer);
        $customerCity = $loc['city'];
        $currentLocationLabel = $loc['label'];
        $custLat = $loc['lat'];
        $custLng = $loc['lng'];
        $detectedKecamatan = $loc['kecamatan'];

        $categories = Category::where('type', 'mart')->get();

        // 1. Dapatkan daftar merchant retail (mart) aktif dalam kota/jangkauan yang sama
        $allMartMerchants = Merchant::where('type', 'mart')->where('is_active', true)->get();
        $targetCityLower = strtolower(trim((string) $customerCity));

        $matchingMerchantIds = $allMartMerchants->filter(function ($m) use ($targetCityLower, $custLat, $custLng) {
            $mCity = $m->resolveCity();
            if ($mCity && strtolower(trim($mCity)) === $targetCityLower) {
                return true;
            }
            if (!empty($custLat) && !empty($custLng)) {
                $coords = $m->getCoordinates();
                if (!empty($coords['lat']) && !empty($coords['lng'])) {
                    $dist = \App\Services\DistanceService::haversine((float) $custLat, (float) $custLng, (float) $coords['lat'], (float) $coords['lng']);
                    return $dist <= 20.0;
                }
            }
            return false;
        })->pluck('id')->all();

        $fallbackNotice = null;

        // 2. Query produk hanya dari toko retail di wilayah kota tersebut (jika kosong, tidak menampilkan produk kota lain)
        $query = Product::where('is_available', true)
            ->whereHas('merchant', function ($q) use ($matchingMerchantIds) {
                $q->where('type', 'mart')
                  ->whereIn('id', $matchingMerchantIds);
            })
            ->with(['merchant', 'category']);

        // 3. Filter kategori jika dipilih
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        // 4. Pencarian teks jika diisi
        if ($request->filled('q')) {
            $keyword = trim($request->input('q'));
            $query->where(function ($sub) use ($keyword) {
                $sub->where('name', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        $products = $query->paginate(12)->withQueryString();

        $merchantCities = $allMartMerchants->map(fn($m) => $m->resolveCity())->filter()->unique()->values()->all();
        $availableCities = array_values(array_unique(array_merge(['Sidoarjo', 'Surabaya', 'Malang', 'Gresik'], $merchantCities)));

        return view('customer.mart.index', compact(
            'categories',
            'products',
            'customerCity',
            'currentLocationLabel',
            'custLat',
            'custLng',
            'detectedKecamatan',
            'matchingMerchantIds',
            'availableCities',
            'fallbackNotice'
        ));
    }

    public function show(Merchant $merchant)
    {
        $merchant->load(['products' => function($query) {
            $query->where('is_available', true)->with('category');
        }]);
        
        return view('customer.merchant.show', compact('merchant'));
    }
}
