<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Definisi 4 Layanan Belanja Jastip Utama
     */
    public static array $services = [
        [
            'id' => 'beli-antar',
            'name' => 'Beli-Antar',
            'subtitle' => 'Jastip Kuliner',
            'description' => 'Titip beli aneka makanan & minuman favorit dari restoran, warung, atau kafe pilihan.',
            'url' => '/customer/food',
            'route_name' => 'customer.food',
            'image' => 'images/services/beli-antar.png',
            'badge' => 'Kuliner & Resto',
            'badge_color' => 'bg-rose-50 text-rose-600 border-rose-200',
            'keywords' => ['beli-antar', 'beli antar', 'kuliner', 'makanan', 'food', 'gofood', 'resto', 'restoran', 'warung', 'cafe', 'kopi', 'minuman', 'jajan', 'snack', 'nasi', 'mie', 'bakso', 'ayam', 'bebek', 'sarapan', 'makan siang', 'makan malam', 'cemilan', 'minum'],
        ],
        [
            'id' => 'toko-kirim',
            'name' => 'Belanja Retail',
            'subtitle' => 'Minimarket/Pasar',
            'description' => 'Belanja kebutuhan harian, sembako, dan belanjaan pasar tradisional/supermarket.',
            'url' => '/customer/mart',
            'route_name' => 'customer.mart',
            'image' => 'images/services/toko-kirim.png',
            'badge' => 'Minimarket / Pasar',
            'badge_color' => 'bg-amber-50 text-amber-700 border-amber-200',
            'keywords' => ['belanja retail', 'retail', 'toko kirim', 'toko-kirim', 'toko', 'mart', 'gomart', 'minimarket', 'indomaret', 'alfamart', 'pasar', 'sembako', 'sayur', 'buah', 'daging', 'ikan', 'supermarket', 'belanja bulanan', 'kebutuhan harian', 'kelontong', 'hypermart', 'superindo', 'belanjaan'],
        ],
        [
            'id' => 'ambil-antar',
            'name' => 'Ambil & Antar',
            'subtitle' => 'Barang & Dokumen',
            'description' => 'Jasa jemput dan antar barang titipan, dokumen penting, atau barang belanjaan antar titik.',
            'url' => '/customer/orders/create?cat=ambil-antar',
            'route_name' => 'customer.orders.create',
            'route_params' => ['cat' => 'ambil-antar'],
            'image' => 'images/services/ambil-antar.png',
            'badge' => 'Barang & Dokumen',
            'badge_color' => 'bg-sky-50 text-sky-700 border-sky-200',
            'keywords' => ['ambil & antar', 'ambil dan antar', 'ambil antar', 'ambil-antar', 'barang', 'dokumen', 'paket', 'titip jemput', 'antar barang', 'jemput barang', 'kirim barang', 'kurir instan', 'laundry', 'titip antar', 'surat', 'berkas', 'kunci', 'baju', 'titipan', 'titip kirim'],
        ],
        [
            'id' => 'kirim-pihak-ketiga',
            'name' => 'Pihak Ketiga',
            'subtitle' => 'Ekspedisi/Agen',
            'description' => 'Bantuan antar paket titipan ke agen ekspedisi resmi, bus, travel, atau kargo.',
            'url' => '/customer/orders/create?cat=kirim-pihak-ketiga',
            'route_name' => 'customer.orders.create',
            'route_params' => ['cat' => 'kirim-pihak-ketiga'],
            'image' => 'images/services/kirim-pihak-ketiga.png',
            'badge' => 'Ekspedisi & Kargo',
            'badge_color' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'keywords' => ['pihak ketiga', 'kirim pihak ketiga', 'pihak-ketiga', 'ekspedisi', 'agen', 'jne', 'jnt', 'j&t', 'sicepat', 'pos indonesia', 'pos', 'shopee express', 'shopee xpress', 'kargo', 'cargo', 'travel', 'bus', 'terminal', 'stasiun', 'titip paket', 'agen paket'],
        ],
    ];

    public function index(Request $request)
    {
        $query = trim($request->input('q', ''));
        $allServices = collect(self::$services);
        
        // If empty query, show the search discovery page with all 4 services
        if (empty($query)) {
            return view('customer.search', compact('allServices'));
        }

        $qLower = strtolower($query);

        // Search Matching Services (4 Layanan Utama)
        $matchedServices = $allServices->filter(function ($svc) use ($qLower) {
            if (str_contains(strtolower($svc['name']), $qLower)) return true;
            if (str_contains(strtolower($svc['subtitle']), $qLower)) return true;
            if (str_contains(strtolower($svc['description']), $qLower)) return true;
            foreach ($svc['keywords'] as $kw) {
                if (str_contains(strtolower($kw), $qLower) || str_contains($qLower, strtolower($kw))) {
                    return true;
                }
            }
            return false;
        })->values();

        // Search Merchants
        $merchants = Merchant::where('name', 'like', "%{$query}%")
            ->orWhere('description', 'like', "%{$query}%")
            ->take(5)
            ->get();
            
        // Search Products
        $products = Product::with('merchant')
            ->where('name', 'like', "%{$query}%")
            ->take(10)
            ->get();

        return view('customer.search', compact('merchants', 'products', 'matchedServices', 'allServices', 'query'));
    }

    /**
     * Endpoint API Live Autocomplete Search untuk dropdown instan (Layanan, Toko, Produk)
     */
    public function liveSearch(Request $request)
    {
        $query = trim($request->input('q', ''));
        if (mb_strlen($query) < 1) {
            return response()->json([
                'query' => '',
                'services' => [],
                'merchants' => [],
                'products' => [],
                'total' => 0,
            ]);
        }

        $qLower = strtolower($query);

        // 1. Cocokkan 4 Layanan Belanja Jastip Utama (Beli-Antar, Belanja Retail, Ambil-Antar, Ekspedisi)
        $matchedServices = collect(self::$services)->filter(function ($svc) use ($qLower) {
            if (str_contains(strtolower($svc['name']), $qLower)) return true;
            if (str_contains(strtolower($svc['subtitle']), $qLower)) return true;
            if (str_contains(strtolower($svc['description']), $qLower)) return true;
            foreach ($svc['keywords'] as $kw) {
                if (str_contains(strtolower($kw), $qLower) || str_contains($qLower, strtolower($kw))) {
                    return true;
                }
            }
            return false;
        })->map(function ($svc) {
            return [
                'id' => $svc['id'],
                'name' => $svc['name'],
                'subtitle' => $svc['subtitle'],
                'description' => $svc['description'],
                'badge' => $svc['badge'],
                'badge_color' => $svc['badge_color'],
                'url' => url($svc['url']),
                'image' => asset($svc['image']),
            ];
        })->values()->take(4);

        // 2. Cocokkan Mitra Toko / Merchant (Kuliner & Mart)
        $merchants = Merchant::where('is_active', true)
            ->where(function ($sub) use ($query) {
                $sub->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%")
                    ->orWhere('address', 'like', "%{$query}%");
            })
            ->take(3)
            ->get()
            ->map(function ($m) {
                return [
                    'id' => $m->id,
                    'name' => $m->name,
                    'type' => $m->type ?? 'food',
                    'type_label' => ($m->type === 'mart' ? 'Minimarket / Retail' : 'Restoran / Kuliner'),
                    'address' => $m->address ?: 'Area Malang Raya & Sekitarnya',
                    'initials' => strtoupper(substr($m->name, 0, 2)),
                    'url' => route('customer.merchant.show', $m->id),
                ];
            });

        // 3. Cocokkan Produk / Menu Makanan
        $products = Product::where('is_available', true)
            ->where(function ($sub) use ($query) {
                $sub->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            })
            ->with('merchant')
            ->take(4)
            ->get()
            ->map(function ($p) {
                $finalPrice = (float) ($p->final_price ?? $p->estimated_price);
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'merchant_name' => $p->merchant ? $p->merchant->name : 'Mitra Toko',
                    'price' => $finalPrice,
                    'formatted_price' => 'Rp ' . number_format($finalPrice, 0, ',', '.'),
                    'image' => $p->image_url ?? $p->image ?? null,
                    'initials' => strtoupper(substr($p->name, 0, 2)),
                    'url' => $p->merchant_id ? route('customer.merchant.show', $p->merchant_id) : route('customer.search', ['q' => $p->name]),
                ];
            });

        $total = $matchedServices->count() + $merchants->count() + $products->count();

        return response()->json([
            'query' => $query,
            'services' => $matchedServices,
            'merchants' => $merchants,
            'products' => $products,
            'search_all_url' => route('customer.search', ['q' => $query]),
            'total' => $total,
        ]);
    }

    /**
     * Live search produk & menu untuk autocomplete form belanja titip beli
     */
    public function searchProducts(Request $request)
    {
        $query = trim($request->input('q', ''));
        $storeName = trim($request->input('store_name', ''));
        $merchantId = $request->input('merchant_id');

        $productQuery = Product::where('is_available', true)
            ->with(['merchant:id,name,address,latitude,longitude,type']);

        // KASUS 1: Jika toko/warung spesifik dipilih atau diisi:
        // HANYA cari menu yang benar-benar milik toko tersebut. JANGAN PERNAH mencomot menu toko lain!
        if (!empty($merchantId)) {
            $productQuery->where('merchant_id', $merchantId);
        } elseif (!empty($storeName) && strlen($storeName) >= 2) {
            $productQuery->whereHas('merchant', function ($m) use ($storeName) {
                $m->where('name', $storeName)
                  ->orWhere('name', 'like', "%{$storeName}%");
            });
        } else {
            // KASUS 2: Toko belum diisi sama sekali
            // Jika kata kunci pencarian barang kosong atau kurang dari 2 karakter, return kosong
            if (strlen($query) < 2) {
                return response()->json([]);
            }
        }

        // Filter kata kunci nama barang jika diisi
        if (strlen($query) >= 1) {
            $productQuery->where(function ($sub) use ($query) {
                $sub->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            });
        }

        $products = $productQuery->latest()->take(10)->get();

        $formatted = $products->map(function ($p) {
            $price = (float) ($p->estimated_price ?: $p->hpp_price ?: 0);
            return [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'price' => $price,
                'formatted_price' => 'Rp ' . number_format($price, 0, ',', '.'),
                'merchant_id' => $p->merchant_id,
                'merchant_name' => $p->merchant ? $p->merchant->name : 'Mitra Toko',
                'merchant_address' => $p->merchant ? $p->merchant->address : '',
                'merchant_lat' => $p->merchant ? $p->merchant->latitude : null,
                'merchant_lng' => $p->merchant ? $p->merchant->longitude : null,
                'image' => $p->image_url ?? $p->image ?? null,
            ];
        });

        return response()->json($formatted);
    }

    public function searchPlaces(Request $request)
    {
        $query = trim($request->input('q', ''));
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        // Normalisasi alias populer & typo umum bahasa Indonesia
        $aliases = [
            'piiza' => 'pizza',
            'piza' => 'pizza',
            'pizzza' => 'pizza',
            'pizz' => 'pizza',
            'starbuks' => 'starbucks',
            'starbuk' => 'starbucks',
            'indomart' => 'indomaret',
            'indomrt' => 'indomaret',
            'alfa mart' => 'alfamart',
            'alfamrt' => 'alfamart',
            'mekdi' => 'mcdonalds',
            'mc donald' => 'mcdonalds',
            'mcd' => 'mcdonalds',
            'kfc' => 'kfc',
            'hokben' => 'hoka hoka bento',
        ];

        $normalizedQuery = $query;
        foreach ($aliases as $k => $v) {
            $normalizedQuery = preg_replace('/\b' . preg_quote($k, '/') . '\b/i', $v, $normalizedQuery);
        }

        // Definisi batas wilayah operasional kota (Bounding Box & Koordinat Pusat)
        $operationalCities = [
            'sidoarjo' => [
                'name' => 'Sidoarjo',
                'lat' => -7.4478,
                'lng' => 112.7183,
                'radius_km' => 25,
                // min_lon, max_lat, max_lon, min_lat
                'viewbox' => '112.50,-7.30,112.85,-7.60',
                'keywords' => ['sidoarjo', 'wonoayu', 'krian', 'waru', 'candi', 'gedangan', 'taman', 'buduran', 'sukodono', 'sedati', 'porong', 'tanggulangin', 'tulangan', 'prambon', 'tarik', 'balongbendo', 'krembung', 'jabon'],
            ],
            'surabaya' => [
                'name' => 'Surabaya',
                'lat' => -7.2575,
                'lng' => 112.7521,
                'radius_km' => 25,
                'viewbox' => '112.58,-7.15,112.88,-7.38',
                'keywords' => ['surabaya', 'rungkut', 'gubeng', 'wonokromo', 'tegalsari', 'sukolilo', 'kenjeran', 'tandes', 'sawahan', 'gayungan', 'jambangan', 'karangpilang', 'genteng', 'bubutan', 'simokerto', 'mulyorejo', 'benowo', 'pakal', 'wiyung', 'dukuh pakis', 'sukomanunggal'],
            ],
            'malang' => [
                'name' => 'Malang',
                'lat' => -7.9839,
                'lng' => 112.6214,
                'radius_km' => 30,
                'viewbox' => '112.45,-7.80,112.80,-8.15',
                'keywords' => ['malang', 'batu', 'klojen', 'lowokwaru', 'blimbing', 'sukun', 'kedungkandang', 'singosari', 'lawang', 'pakis', 'dau', 'karangploso', 'kepanjen', 'wagir', 'tajinan', 'tumpang'],
            ],
            'gresik' => [
                'name' => 'Gresik',
                'lat' => -7.1566,
                'lng' => 112.6555,
                'radius_km' => 25,
                'viewbox' => '112.45,-7.00,112.75,-7.30',
                'keywords' => ['gresik', 'kebomas', 'manyar', 'driyorejo', 'menganti', 'cerme', 'kedamean', 'benjeng', 'balongpanggang', 'dudulsampean'],
            ],
        ];

        // Tentukan kota target pencarian secara otomatis dari maps / koordinat customer (seluruh Indonesia)
        $requestedCity = strtolower(trim($request->input('city', '')));
        $destinationText = strtolower(trim($request->input('destination', '')));
        $reqLat = $request->input('lat') ? (float) $request->input('lat') : null;
        $reqLng = $request->input('lng') ? (float) $request->input('lng') : null;

        $targetCityKey = null;
        $dynamicCityData = null;

        // 1. Prioritas Utama: Koordinat Maps Customer (lat/lng pin tujuan/lokasi di peta)
        if ($reqLat && $reqLng) {
            $closestKey = null;
            $minDist = 999999;
            foreach ($operationalCities as $key => $cityInfo) {
                $dist = $this->calculateDistanceKm($reqLat, $reqLng, $cityInfo['lat'], $cityInfo['lng']);
                if ($dist < $minDist) {
                    $minDist = $dist;
                    $closestKey = $key;
                }
            }
            if ($closestKey && $minDist <= 45) {
                $targetCityKey = $closestKey;
            } else {
                $detected = \App\Services\IndonesiaLocationService::detectLocationFromCoordinates($reqLat, $reqLng);
                $dynName = $detected['city'] ?? 'Sekitar Lokasi';
                $dynamicCityData = [
                    'name' => $dynName,
                    'lat' => $reqLat,
                    'lng' => $reqLng,
                    'radius_km' => 35,
                    'viewbox' => ($reqLng - 0.35) . ',' . ($reqLat + 0.35) . ',' . ($reqLng + 0.35) . ',' . ($reqLat - 0.35),
                    'keywords' => [strtolower($dynName)],
                ];
            }
        }

        // 2. Cek parameter 'city' jika dikirim eksplisit
        if (!$targetCityKey && !$dynamicCityData && $requestedCity) {
            foreach ($operationalCities as $key => $cityInfo) {
                if ($requestedCity === $key || str_contains($requestedCity, $key) || in_array($requestedCity, $cityInfo['keywords'])) {
                    $targetCityKey = $key;
                    break;
                }
            }
            if (!$targetCityKey) {
                $cityInfo = \App\Services\IndonesiaLocationService::getCityInfo($requestedCity);
                if ($cityInfo) {
                    $dynamicCityData = [
                        'name' => $cityInfo['name'],
                        'lat' => $cityInfo['lat'],
                        'lng' => $cityInfo['lng'],
                        'radius_km' => 35,
                        'viewbox' => ($cityInfo['lng'] - 0.35) . ',' . ($cityInfo['lat'] + 0.35) . ',' . ($cityInfo['lng'] + 0.35) . ',' . ($cityInfo['lat'] - 0.35),
                        'keywords' => [strtolower($cityInfo['name'])],
                    ];
                }
            }
        }

        // 3. Cek teks alamat tujuan (destination address) dari peta/form
        if (!$targetCityKey && !$dynamicCityData && $destinationText) {
            foreach ($operationalCities as $key => $cityInfo) {
                foreach ($cityInfo['keywords'] as $kw) {
                    if (str_contains($destinationText, $kw)) {
                        $targetCityKey = $key;
                        break 2;
                    }
                }
            }
            if (!$targetCityKey) {
                $detCity = \App\Services\IndonesiaLocationService::detectCityFromText($destinationText);
                if ($detCity && ($info = \App\Services\IndonesiaLocationService::getCityInfo($detCity))) {
                    $dynamicCityData = [
                        'name' => $info['name'],
                        'lat' => $info['lat'],
                        'lng' => $info['lng'],
                        'radius_km' => 35,
                        'viewbox' => ($info['lng'] - 0.35) . ',' . ($info['lat'] + 0.35) . ',' . ($info['lng'] + 0.35) . ',' . ($info['lat'] - 0.35),
                        'keywords' => [strtolower($info['name'])],
                    ];
                }
            }
        }

        // 4. Cek apakah query sendiri menyebut nama kota atau kecamatan di Indonesia
        if (!$targetCityKey && !$dynamicCityData) {
            $qLower = strtolower($query);
            foreach ($operationalCities as $key => $cityInfo) {
                foreach ($cityInfo['keywords'] as $kw) {
                    if (str_contains($qLower, $kw)) {
                        $targetCityKey = $key;
                        break 2;
                    }
                }
            }
            if (!$targetCityKey) {
                $detCity = \App\Services\IndonesiaLocationService::detectCityFromText($query);
                if ($detCity && ($info = \App\Services\IndonesiaLocationService::getCityInfo($detCity))) {
                    $dynamicCityData = [
                        'name' => $info['name'],
                        'lat' => $info['lat'],
                        'lng' => $info['lng'],
                        'radius_km' => 35,
                        'viewbox' => ($info['lng'] - 0.35) . ',' . ($info['lat'] + 0.35) . ',' . ($info['lng'] + 0.35) . ',' . ($info['lat'] - 0.35),
                        'keywords' => [strtolower($info['name'])],
                    ];
                }
            }
        }

        // 5. Cek Alamat Tersimpan Customer yang Sedang Login
        if (!$targetCityKey && !$dynamicCityData) {
            $customer = \Illuminate\Support\Facades\Auth::guard('customer')->user();
            if ($customer) {
                $saved = \App\Http\Controllers\DashboardController::getCustomerSavedAddresses($customer);
                if (!empty($saved) && !empty($saved[0]['address'])) {
                    $savedAddr = strtolower($saved[0]['address']);
                    foreach ($operationalCities as $key => $cityInfo) {
                        if (str_contains($savedAddr, $key) || in_array($savedAddr, $cityInfo['keywords'])) {
                            $targetCityKey = $key;
                            break;
                        }
                    }
                    if (!$targetCityKey) {
                        $detCity = \App\Services\IndonesiaLocationService::detectCityFromText($savedAddr);
                        if ($detCity && ($info = \App\Services\IndonesiaLocationService::getCityInfo($detCity))) {
                            $dynamicCityData = [
                                'name' => $info['name'],
                                'lat' => $info['lat'],
                                'lng' => $info['lng'],
                                'radius_km' => 35,
                                'viewbox' => ($info['lng'] - 0.35) . ',' . ($info['lat'] + 0.35) . ',' . ($info['lng'] + 0.35) . ',' . ($info['lat'] - 0.35),
                                'keywords' => [strtolower($info['name'])],
                            ];
                        }
                    }
                }
            }
        }

        // 6. Cek session('customer_location') / session('customer_lat','customer_lng')
        if (!$targetCityKey && !$dynamicCityData) {
            $sessLoc = strtolower(session('customer_location', ''));
            foreach ($operationalCities as $key => $cityInfo) {
                if (str_contains($sessLoc, $key)) {
                    $targetCityKey = $key;
                    break;
                }
            }
            if (!$targetCityKey && session('customer_lat') && session('customer_lng')) {
                $sLat = (float) session('customer_lat');
                $sLng = (float) session('customer_lng');
                $det = \App\Services\IndonesiaLocationService::detectLocationFromCoordinates($sLat, $sLng);
                if ($det && !empty($det['city'])) {
                    $dynamicCityData = [
                        'name' => $det['city'],
                        'lat' => $sLat,
                        'lng' => $sLng,
                        'radius_km' => 35,
                        'viewbox' => ($sLng - 0.35) . ',' . ($sLat + 0.35) . ',' . ($sLng + 0.35) . ',' . ($sLat - 0.35),
                        'keywords' => [strtolower($det['city'])],
                    ];
                }
            }
        }

        // 7. Default ke Sidoarjo jika masih belum terdeteksi
        if (!$targetCityKey && !$dynamicCityData) {
            $targetCityKey = 'sidoarjo';
        }

        $cityData = $dynamicCityData ?? $operationalCities[$targetCityKey];
        $targetCityKey = $targetCityKey ?: strtolower(preg_replace('/[^a-z0-9]+/i', '_', $cityData['name']));
        $cityName = $cityData['name'];
        $cityCenterLat = $cityData['lat'];
        $cityCenterLng = $cityData['lng'];
        $maxRadiusKm = $cityData['radius_km'];
        $viewbox = $cityData['viewbox'];

        $results = [];

        // 1. Cari Merchant Internal JastipKuy (prioritas utama dalam kota terpilih)
        $merchants = Merchant::where('is_active', true)
            ->where(function ($sub) use ($query, $normalizedQuery) {
                $sub->where('name', 'like', "%{$query}%")
                    ->orWhere('name', 'like', "%{$normalizedQuery}%")
                    ->orWhere('address', 'like', "%{$query}%")
                    ->orWhere('address', 'like', "%{$normalizedQuery}%");
            })
            ->get()
            ->filter(function ($m) use ($cityCenterLat, $cityCenterLng, $maxRadiusKm, $cityData) {
                $coords = $m->getCoordinates();
                $dist = $this->calculateDistanceKm($coords['lat'], $coords['lng'], $cityCenterLat, $cityCenterLng);
                if ($dist <= ($maxRadiusKm + 10)) {
                    return true;
                }
                $addrLower = strtolower($m->address ?? '');
                foreach ($cityData['keywords'] as $kw) {
                    if (str_contains($addrLower, $kw)) return true;
                }
                return false;
            })
            ->take(4);

        foreach ($merchants as $m) {
            $coords = $m->getCoordinates();
            $results[] = [
                'source' => 'merchant',
                'id' => $m->id,
                'name' => $m->name,
                'display_name' => $m->name . ' - ' . ($m->address ?: $cityName),
                'address' => $m->address ?: ($m->name . ', ' . $cityName),
                'city' => $cityName,
                'lat' => (float) $coords['lat'],
                'lng' => (float) $coords['lng'],
                'type_label' => 'Mitra ' . ucfirst($m->type ?: 'Toko'),
                'badge' => '🏪 Mitra ' . $cityName,
                'icon' => ($m->type === 'food') ? '🍔' : '🏪',
            ];
        }

        // 2. Cari dari OpenStreetMap Nominatim DENGAN BOUNDING BOX KOTA
        $cacheKey = 'places_search_osm_v4_' . $targetCityKey . '_' . md5(strtolower($normalizedQuery));
        $osmPlaces = \Illuminate\Support\Facades\Cache::remember($cacheKey, 7200, function () use ($normalizedQuery, $cityName, $viewbox) {
            try {
                // A. Cari dengan nama kota & viewbox bounded=1
                $cleanSearch = $normalizedQuery;
                if (!preg_match('/\b(' . preg_quote($cityName, '/') . ')\b/i', $cleanSearch)) {
                    $cleanSearch .= ', ' . $cityName;
                }

                $res = \Illuminate\Support\Facades\Http::timeout(2.5)
                    ->withHeaders(['User-Agent' => 'JastipKuyApp/1.0 (info@jastipkuy.com)'])
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $cleanSearch,
                        'format' => 'json',
                        'limit' => 6,
                        'countrycodes' => 'id',
                        'addressdetails' => 1,
                        'viewbox' => $viewbox,
                        'bounded' => 1, // KETAT HANYA DALAM VIEWBOX KOTA INI
                    ]);

                if ($res->successful()) {
                    $data = $res->json();
                    if (!empty($data)) {
                        return $data;
                    }
                }

                // B. Fallback: tanpa bounded=1 tapi query mengikat ke kota & Indonesia
                $provinceHint = \App\Services\IndonesiaLocationService::getProvinceForCity($cityName) ?? 'Indonesia';
                $resFallback = \Illuminate\Support\Facades\Http::timeout(2.5)
                    ->withHeaders(['User-Agent' => 'JastipKuyApp/1.0 (info@jastipkuy.com)'])
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $normalizedQuery . ', ' . $cityName . ', ' . $provinceHint,
                        'format' => 'json',
                        'limit' => 6,
                        'countrycodes' => 'id',
                        'addressdetails' => 1,
                        'viewbox' => $viewbox,
                    ]);

                if ($resFallback->successful()) {
                    $data = $resFallback->json();
                    if (!empty($data)) {
                        return $data;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Nominatim search failed: ' . $e->getMessage());
            }

            return [];
        });

        if (is_array($osmPlaces)) {
            foreach ($osmPlaces as $p) {
                $pLat = (float) $p['lat'];
                $pLng = (float) $p['lon'];

                // VALIDASI RADIUS KOTA KETAT:
                // Hitung jarak ke pusat kota. Jika jarak > radius kota (misal 35 km), buang!
                // Ini mencegah hasil salah dari Bali, Jakarta, dll.
                $distToCenter = $this->calculateDistanceKm($pLat, $pLng, $cityCenterLat, $cityCenterLng);
                if ($distToCenter > ($maxRadiusKm + 8)) {
                    continue;
                }

                $addr = $p['address'] ?? [];
                
                $road = $addr['road'] ?? $addr['pedestrian'] ?? '';
                $houseNumber = $addr['house_number'] ?? '';
                $village = $addr['village'] ?? $addr['suburb'] ?? $addr['neighbourhood'] ?? '';
                $resCity = $addr['city'] ?? $addr['town'] ?? $addr['municipality'] ?? $addr['county'] ?? $cityName;

                $shortAddrParts = array_filter([
                    trim($road . ' ' . $houseNumber),
                    $village,
                    $resCity,
                ]);
                $cleanAddress = !empty($shortAddrParts) ? implode(', ', $shortAddrParts) : ($p['display_name'] ?? '');

                // Nama tempat utama
                $placeName = $p['name'] ?: ($addr['amenity'] ?? $addr['shop'] ?? $addr['building'] ?? strtok($cleanAddress, ','));

                $type = $p['type'] ?? '';
                $icon = '📍';
                $nameLower = strtolower($placeName);
                if (str_contains($nameLower, 'pizza')) {
                    $icon = '🍕';
                } elseif (in_array($type, ['cafe', 'coffee_shop', 'restaurant', 'fast_food'])) {
                    $icon = '☕';
                } elseif (in_array($type, ['supermarket', 'convenience', 'grocery', 'mall'])) {
                    $icon = '🛒';
                }

                $results[] = [
                    'source' => 'osm',
                    'id' => $p['place_id'] ?? null,
                    'name' => $placeName,
                    'display_name' => $placeName . ' (' . ($village ?: $resCity) . ')',
                    'address' => $cleanAddress,
                    'city' => $cityName,
                    'lat' => $pLat,
                    'lng' => $pLng,
                    'distance_km' => round($distToCenter, 1),
                    'type_label' => ucfirst($p['type'] ?? 'Lokasi'),
                    'badge' => '📍 ' . $cityName,
                    'icon' => $icon,
                ];
            }
        }

        return response()->json($results);
    }

    /**
     * Hitung jarak lurus (Great-circle / Haversine) antara dua koordinat dalam satuan KM.
     */
    private function calculateDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
