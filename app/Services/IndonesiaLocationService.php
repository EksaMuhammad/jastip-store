<?php

namespace App\Services;

use App\Models\Jastiper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IndonesiaLocationService
{
    /**
     * Izinkan pemanggilan HTTP eksternal saat unit/feature test hanya jika test mengaktifkannya secara eksplisit (mis. dengan Http::fake()).
     */
    public static bool $allowHttpInTests = false;

    /**
     * Koordinat pusat kota/kabupaten di seluruh Indonesia (offline fallback & text lookup cepat).
     */
    public const CITY_CENTERS = [
        // Jawa Timur
        'Surabaya' => ['lat' => -7.2575, 'lng' => 112.7521, 'province' => 'Jawa Timur'],
        'Sidoarjo' => ['lat' => -7.4478, 'lng' => 112.7183, 'province' => 'Jawa Timur'],
        'Malang' => ['lat' => -7.9839, 'lng' => 112.6214, 'province' => 'Jawa Timur'],
        'Batu' => ['lat' => -7.8712, 'lng' => 112.5270, 'province' => 'Jawa Timur'],
        'Gresik' => ['lat' => -7.1566, 'lng' => 112.6555, 'province' => 'Jawa Timur'],
        'Mojokerto' => ['lat' => -7.4726, 'lng' => 112.4341, 'province' => 'Jawa Timur'],
        'Pasuruan' => ['lat' => -7.6453, 'lng' => 112.9075, 'province' => 'Jawa Timur'],
        'Probolinggo' => ['lat' => -7.7543, 'lng' => 113.2159, 'province' => 'Jawa Timur'],
        'Blitar' => ['lat' => -8.0955, 'lng' => 112.1609, 'province' => 'Jawa Timur'],
        'Kediri' => ['lat' => -7.8166, 'lng' => 112.0114, 'province' => 'Jawa Timur'],
        'Madiun' => ['lat' => -7.6298, 'lng' => 111.5239, 'province' => 'Jawa Timur'],
        'Ponorogo' => ['lat' => -7.8686, 'lng' => 111.4620, 'province' => 'Jawa Timur'],
        'Pacitan' => ['lat' => -8.1945, 'lng' => 111.1068, 'province' => 'Jawa Timur'],
        'Trenggalek' => ['lat' => -8.0500, 'lng' => 111.7167, 'province' => 'Jawa Timur'],
        'Tulungagung' => ['lat' => -8.0657, 'lng' => 111.9025, 'province' => 'Jawa Timur'],
        'Ngawi' => ['lat' => -7.4034, 'lng' => 111.4461, 'province' => 'Jawa Timur'],
        'Magetan' => ['lat' => -7.6497, 'lng' => 111.3389, 'province' => 'Jawa Timur'],
        'Nganjuk' => ['lat' => -7.6051, 'lng' => 111.9036, 'province' => 'Jawa Timur'],
        'Jombang' => ['lat' => -7.5460, 'lng' => 112.2331, 'province' => 'Jawa Timur'],
        'Bojonegoro' => ['lat' => -7.1502, 'lng' => 111.8817, 'province' => 'Jawa Timur'],
        'Tuban' => ['lat' => -6.8976, 'lng' => 112.0649, 'province' => 'Jawa Timur'],
        'Lamongan' => ['lat' => -7.1167, 'lng' => 112.4167, 'province' => 'Jawa Timur'],
        'Lumajang' => ['lat' => -8.1335, 'lng' => 113.2248, 'province' => 'Jawa Timur'],
        'Jember' => ['lat' => -8.1724, 'lng' => 113.7007, 'province' => 'Jawa Timur'],
        'Bondowoso' => ['lat' => -7.9135, 'lng' => 113.8214, 'province' => 'Jawa Timur'],
        'Situbondo' => ['lat' => -7.7063, 'lng' => 114.0095, 'province' => 'Jawa Timur'],
        'Banyuwangi' => ['lat' => -8.2192, 'lng' => 114.3691, 'province' => 'Jawa Timur'],
        'Bangkalan' => ['lat' => -7.0455, 'lng' => 112.7351, 'province' => 'Jawa Timur'],
        'Sampang' => ['lat' => -7.1872, 'lng' => 113.2394, 'province' => 'Jawa Timur'],
        'Pamekasan' => ['lat' => -7.1568, 'lng' => 113.4746, 'province' => 'Jawa Timur'],
        'Sumenep' => ['lat' => -7.0083, 'lng' => 113.8578, 'province' => 'Jawa Timur'],

        // DKI Jakarta, Banten & Jawa Barat
        'Jakarta Pusat' => ['lat' => -6.1862, 'lng' => 106.8341, 'province' => 'DKI Jakarta'],
        'Jakarta Selatan' => ['lat' => -6.2615, 'lng' => 106.8106, 'province' => 'DKI Jakarta'],
        'Jakarta Barat' => ['lat' => -6.1674, 'lng' => 106.7637, 'province' => 'DKI Jakarta'],
        'Jakarta Timur' => ['lat' => -6.2250, 'lng' => 106.9004, 'province' => 'DKI Jakarta'],
        'Jakarta Utara' => ['lat' => -6.1384, 'lng' => 106.8639, 'province' => 'DKI Jakarta'],
        'Jakarta' => ['lat' => -6.2088, 'lng' => 106.8456, 'province' => 'DKI Jakarta'],
        'Bogor' => ['lat' => -6.5971, 'lng' => 106.8060, 'province' => 'Jawa Barat'],
        'Depok' => ['lat' => -6.4025, 'lng' => 106.7942, 'province' => 'Jawa Barat'],
        'Tangerang Selatan' => ['lat' => -6.2886, 'lng' => 106.7179, 'province' => 'Banten'],
        'Tangerang' => ['lat' => -6.1783, 'lng' => 106.6319, 'province' => 'Banten'],
        'Bekasi' => ['lat' => -6.2383, 'lng' => 106.9756, 'province' => 'Jawa Barat'],
        'Serang' => ['lat' => -6.1149, 'lng' => 106.1502, 'province' => 'Banten'],
        'Cilegon' => ['lat' => -6.0023, 'lng' => 106.0112, 'province' => 'Banten'],
        'Bandung' => ['lat' => -6.9175, 'lng' => 107.6191, 'province' => 'Jawa Barat'],
        'Cimahi' => ['lat' => -6.8722, 'lng' => 107.5425, 'province' => 'Jawa Barat'],
        'Garut' => ['lat' => -7.2279, 'lng' => 107.9087, 'province' => 'Jawa Barat'],
        'Tasikmalaya' => ['lat' => -7.3274, 'lng' => 108.2207, 'province' => 'Jawa Barat'],
        'Cirebon' => ['lat' => -6.7320, 'lng' => 108.5523, 'province' => 'Jawa Barat'],
        'Sukabumi' => ['lat' => -6.9277, 'lng' => 106.9300, 'province' => 'Jawa Barat'],
        'Karawang' => ['lat' => -6.3227, 'lng' => 107.3376, 'province' => 'Jawa Barat'],
        'Purwakarta' => ['lat' => -6.5569, 'lng' => 107.4439, 'province' => 'Jawa Barat'],
        'Subang' => ['lat' => -6.5715, 'lng' => 107.7587, 'province' => 'Jawa Barat'],
        'Sumedang' => ['lat' => -6.8583, 'lng' => 107.9197, 'province' => 'Jawa Barat'],
        'Indramayu' => ['lat' => -6.3264, 'lng' => 108.3200, 'province' => 'Jawa Barat'],
        'Cianjur' => ['lat' => -6.8205, 'lng' => 107.1425, 'province' => 'Jawa Barat'],
        'Kuningan' => ['lat' => -6.9759, 'lng' => 108.4831, 'province' => 'Jawa Barat'],
        'Majalengka' => ['lat' => -6.8364, 'lng' => 108.2278, 'province' => 'Jawa Barat'],

        // Jawa Tengah & DI Yogyakarta
        'Semarang' => ['lat' => -6.9667, 'lng' => 110.4167, 'province' => 'Jawa Tengah'],
        'Surakarta' => ['lat' => -7.5755, 'lng' => 110.8243, 'province' => 'Jawa Tengah'],
        'Yogyakarta' => ['lat' => -7.7956, 'lng' => 110.3695, 'province' => 'DI Yogyakarta'],
        'Sleman' => ['lat' => -7.7156, 'lng' => 110.3556, 'province' => 'DI Yogyakarta'],
        'Bantul' => ['lat' => -7.8879, 'lng' => 110.3289, 'province' => 'DI Yogyakarta'],
        'Kulon Progo' => ['lat' => -7.8266, 'lng' => 110.1640, 'province' => 'DI Yogyakarta'],
        'Gunungkidul' => ['lat' => -7.9666, 'lng' => 110.6026, 'province' => 'DI Yogyakarta'],
        'Magelang' => ['lat' => -7.4797, 'lng' => 110.2177, 'province' => 'Jawa Tengah'],
        'Salatiga' => ['lat' => -7.3305, 'lng' => 110.5084, 'province' => 'Jawa Tengah'],
        'Pekalongan' => ['lat' => -6.8898, 'lng' => 109.6746, 'province' => 'Jawa Tengah'],
        'Tegal' => ['lat' => -6.8694, 'lng' => 109.1402, 'province' => 'Jawa Tengah'],
        'Purwokerto' => ['lat' => -7.4243, 'lng' => 109.2396, 'province' => 'Jawa Tengah'],
        'Banyumas' => ['lat' => -7.4243, 'lng' => 109.2396, 'province' => 'Jawa Tengah'],
        'Cilacap' => ['lat' => -7.7279, 'lng' => 109.0059, 'province' => 'Jawa Tengah'],
        'Kebumen' => ['lat' => -7.6687, 'lng' => 109.6519, 'province' => 'Jawa Tengah'],
        'Purworejo' => ['lat' => -7.7128, 'lng' => 110.0080, 'province' => 'Jawa Tengah'],
        'Klaten' => ['lat' => -7.7059, 'lng' => 110.6015, 'province' => 'Jawa Tengah'],
        'Boyolali' => ['lat' => -7.5333, 'lng' => 110.6000, 'province' => 'Jawa Tengah'],
        'Sukoharjo' => ['lat' => -7.6833, 'lng' => 110.8333, 'province' => 'Jawa Tengah'],
        'Karanganyar' => ['lat' => -7.5964, 'lng' => 110.9506, 'province' => 'Jawa Tengah'],
        'Sragen' => ['lat' => -7.4267, 'lng' => 111.0222, 'province' => 'Jawa Tengah'],
        'Wonogiri' => ['lat' => -7.8142, 'lng' => 110.9254, 'province' => 'Jawa Tengah'],
        'Kudus' => ['lat' => -6.8048, 'lng' => 110.8405, 'province' => 'Jawa Tengah'],
        'Jepara' => ['lat' => -6.5888, 'lng' => 110.6684, 'province' => 'Jawa Tengah'],
        'Pati' => ['lat' => -6.7559, 'lng' => 111.0380, 'province' => 'Jawa Tengah'],
        'Rembang' => ['lat' => -6.7086, 'lng' => 111.3416, 'province' => 'Jawa Tengah'],
        'Blora' => ['lat' => -6.9698, 'lng' => 111.4192, 'province' => 'Jawa Tengah'],
        'Demak' => ['lat' => -6.8909, 'lng' => 110.6396, 'province' => 'Jawa Tengah'],
        'Kendal' => ['lat' => -6.9261, 'lng' => 110.2037, 'province' => 'Jawa Tengah'],
        'Pemalang' => ['lat' => -6.8906, 'lng' => 109.3808, 'province' => 'Jawa Tengah'],
        'Brebes' => ['lat' => -6.8731, 'lng' => 109.0422, 'province' => 'Jawa Tengah'],
        'Wonosobo' => ['lat' => -7.3632, 'lng' => 109.9001, 'province' => 'Jawa Tengah'],
        'Temanggung' => ['lat' => -7.3177, 'lng' => 110.1753, 'province' => 'Jawa Tengah'],

        // Bali & Nusa Tenggara
        'Denpasar' => ['lat' => -8.6705, 'lng' => 115.2126, 'province' => 'Bali'],
        'Badung' => ['lat' => -8.5819, 'lng' => 115.1771, 'province' => 'Bali'],
        'Gianyar' => ['lat' => -8.5446, 'lng' => 115.3256, 'province' => 'Bali'],
        'Tabanan' => ['lat' => -8.5413, 'lng' => 115.1252, 'province' => 'Bali'],
        'Buleleng' => ['lat' => -8.1120, 'lng' => 115.0882, 'province' => 'Bali'],
        'Mataram' => ['lat' => -8.5833, 'lng' => 116.1167, 'province' => 'Nusa Tenggara Barat'],
        'Bima' => ['lat' => -8.4606, 'lng' => 118.7277, 'province' => 'Nusa Tenggara Barat'],
        'Kupang' => ['lat' => -10.1772, 'lng' => 123.6070, 'province' => 'Nusa Tenggara Timur'],
        'Labuan Bajo' => ['lat' => -8.4964, 'lng' => 119.8877, 'province' => 'Nusa Tenggara Timur'],

        // Sumatra
        'Banda Aceh' => ['lat' => 5.5483, 'lng' => 95.3238, 'province' => 'Aceh'],
        'Lhokseumawe' => ['lat' => 5.1801, 'lng' => 97.1507, 'province' => 'Aceh'],
        'Medan' => ['lat' => 3.5952, 'lng' => 98.6722, 'province' => 'Sumatera Utara'],
        'Binjai' => ['lat' => 3.5999, 'lng' => 98.4854, 'province' => 'Sumatera Utara'],
        'Pematangsiantar' => ['lat' => 2.9595, 'lng' => 99.0687, 'province' => 'Sumatera Utara'],
        'Padang' => ['lat' => -0.9471, 'lng' => 100.4172, 'province' => 'Sumatera Barat'],
        'Bukittinggi' => ['lat' => -0.3055, 'lng' => 100.3692, 'province' => 'Sumatera Barat'],
        'Pekanbaru' => ['lat' => 0.5071, 'lng' => 101.4478, 'province' => 'Riau'],
        'Dumai' => ['lat' => 1.6671, 'lng' => 101.4432, 'province' => 'Riau'],
        'Batam' => ['lat' => 1.0456, 'lng' => 104.0305, 'province' => 'Kepulauan Riau'],
        'Tanjungpinang' => ['lat' => 0.9168, 'lng' => 104.4432, 'province' => 'Kepulauan Riau'],
        'Jambi' => ['lat' => -1.6101, 'lng' => 103.6131, 'province' => 'Jambi'],
        'Palembang' => ['lat' => -2.9761, 'lng' => 104.7754, 'province' => 'Sumatera Selatan'],
        'Lubuklinggau' => ['lat' => -3.2968, 'lng' => 102.8617, 'province' => 'Sumatera Selatan'],
        'Bengkulu' => ['lat' => -3.7928, 'lng' => 102.2608, 'province' => 'Bengkulu'],
        'Bandar Lampung' => ['lat' => -5.4292, 'lng' => 105.2610, 'province' => 'Lampung'],
        'Pangkalpinang' => ['lat' => -2.1316, 'lng' => 106.1169, 'province' => 'Kepulauan Bangka Belitung'],

        // Kalimantan
        'Pontianak' => ['lat' => -0.0263, 'lng' => 109.3425, 'province' => 'Kalimantan Barat'],
        'Singkawang' => ['lat' => 0.9092, 'lng' => 108.9846, 'province' => 'Kalimantan Barat'],
        'Palangka Raya' => ['lat' => -2.2161, 'lng' => 113.9135, 'province' => 'Kalimantan Tengah'],
        'Banjarmasin' => ['lat' => -3.3186, 'lng' => 114.5944, 'province' => 'Kalimantan Selatan'],
        'Banjarbaru' => ['lat' => -3.4424, 'lng' => 114.8325, 'province' => 'Kalimantan Selatan'],
        'Samarinda' => ['lat' => -0.5022, 'lng' => 117.1536, 'province' => 'Kalimantan Timur'],
        'Balikpapan' => ['lat' => -1.2379, 'lng' => 116.8529, 'province' => 'Kalimantan Timur'],
        'Bontang' => ['lat' => 0.1333, 'lng' => 117.5000, 'province' => 'Kalimantan Timur'],
        'Tarakan' => ['lat' => 3.3000, 'lng' => 117.6333, 'province' => 'Kalimantan Utara'],

        // Sulawesi, Maluku & Papua
        'Makassar' => ['lat' => -5.1477, 'lng' => 119.4327, 'province' => 'Sulawesi Selatan'],
        'Parepare' => ['lat' => -4.0135, 'lng' => 119.6255, 'province' => 'Sulawesi Selatan'],
        'Palopo' => ['lat' => -2.9945, 'lng' => 120.1945, 'province' => 'Sulawesi Selatan'],
        'Kendari' => ['lat' => -3.9985, 'lng' => 122.5129, 'province' => 'Sulawesi Tenggara'],
        'Baubau' => ['lat' => -5.4667, 'lng' => 122.6167, 'province' => 'Sulawesi Tenggara'],
        'Palu' => ['lat' => -0.8917, 'lng' => 119.8707, 'province' => 'Sulawesi Tengah'],
        'Gorontalo' => ['lat' => 0.5435, 'lng' => 123.0568, 'province' => 'Gorontalo'],
        'Manado' => ['lat' => 1.4748, 'lng' => 124.8421, 'province' => 'Sulawesi Utara'],
        'Bitung' => ['lat' => 1.4451, 'lng' => 125.1824, 'province' => 'Sulawesi Utara'],
        'Mamuju' => ['lat' => -2.6748, 'lng' => 118.8885, 'province' => 'Sulawesi Barat'],
        'Ambon' => ['lat' => -3.6954, 'lng' => 128.1814, 'province' => 'Maluku'],
        'Ternate' => ['lat' => 0.7893, 'lng' => 127.3637, 'province' => 'Maluku Utara'],
        'Jayapura' => ['lat' => -2.5916, 'lng' => 140.6690, 'province' => 'Papua'],
        'Sorong' => ['lat' => -0.8762, 'lng' => 131.2558, 'province' => 'Papua Barat Daya'],
        'Manokwari' => ['lat' => -0.8615, 'lng' => 134.0620, 'province' => 'Papua Barat'],
        'Merauke' => ['lat' => -8.4932, 'lng' => 140.4018, 'province' => 'Papua Selatan'],
        'Timika' => ['lat' => -4.5468, 'lng' => 136.8874, 'province' => 'Papua Tengah'],
    ];

    public const CITY_ALIASES = [
        'solo' => 'Surakarta',
        'jogja' => 'Yogyakarta',
        'jogjakarta' => 'Yogyakarta',
        'yogya' => 'Yogyakarta',
        'tangsel' => 'Tangerang Selatan',
        'jaksel' => 'Jakarta Selatan',
        'jakpus' => 'Jakarta Pusat',
        'jakbar' => 'Jakarta Barat',
        'jaktim' => 'Jakarta Timur',
        'jakut' => 'Jakarta Utara',
        'dki jakarta' => 'Jakarta',
        'ubud' => 'Gianyar',
        'kuta' => 'Badung',
        'canggu' => 'Badung',
        'seminyak' => 'Badung',
    ];

    /**
     * Normalisasi nama kota/kabupaten agar bersih tanpa awalan administratif.
     */
    public static function normalizeCityName(?string $raw): ?string
    {
        if (!$raw) {
            return null;
        }

        $clean = trim(preg_replace('/\s+/', ' ', $raw));
        $clean = preg_replace('/^(Kota Administrasi|Kabupaten|Kota|Kab\.)\s+/i', '', $clean);
        $clean = trim((string) $clean);

        if ($clean === '') {
            return null;
        }

        $lower = strtolower($clean);
        if (isset(self::CITY_ALIASES[$lower])) {
            return self::CITY_ALIASES[$lower];
        }

        foreach (array_keys(self::CITY_CENTERS) as $cityName) {
            if (strtolower($cityName) === $lower) {
                return $cityName;
            }
        }

        return ucwords($lower);
    }

    /**
     * Deteksi nama kota/kabupaten di seluruh Indonesia dari teks alamat atau wilayah.
     */
    public static function detectCityFromText(?string $text): ?string
    {
        if (!$text) {
            return null;
        }

        $lower = strtolower(trim($text));
        if ($lower === '') {
            return null;
        }

        // Prioritas nama kota operasional lama agar konsisten (termasuk Batu -> Malang)
        if (str_contains($lower, 'sidoarjo')) {
            return 'Sidoarjo';
        }
        if (str_contains($lower, 'surabaya')) {
            return 'Surabaya';
        }
        if (str_contains($lower, 'malang') || str_contains($lower, 'batu')) {
            return 'Malang';
        }
        if (str_contains($lower, 'gresik')) {
            return 'Gresik';
        }

        // Urutkan nama kota dari terpanjang ke terpendek agar "Tangerang Selatan" menang atas "Tangerang"
        $candidates = array_merge(array_keys(self::CITY_CENTERS), array_keys(self::CITY_ALIASES));
        usort($candidates, fn($a, $b) => strlen($b) <=> strlen($a));

        foreach ($candidates as $candidate) {
            $pattern = '/\b' . preg_quote(strtolower($candidate), '/') . '\b/u';
            if (preg_match($pattern, $lower)) {
                return self::CITY_ALIASES[strtolower($candidate)] ?? $candidate;
            }
        }

        // Fallback ke daftar kecamatan lokal (Wonoayu, Rungkut, dll.)
        foreach (Jastiper::$kecamatanCoordinates as $kName => $kCoords) {
            $cleanKec = strtolower(str_replace('Kecamatan ', '', $kName));
            if (str_contains($lower, $cleanKec)) {
                $detected = Jastiper::detectKecamatanFromCoordinates($kCoords[0], $kCoords[1]);
                if ($detected && !empty($detected['city'])) {
                    return $detected['city'];
                }
            }
        }

        return null;
    }

    /**
     * Ambil metadata kota (lat, lng, province) dari tabel lokal atau geocoding Nominatim.
     */
    public static function getCityInfo(?string $cityName): ?array
    {
        $normalized = self::normalizeCityName($cityName);
        if (!$normalized) {
            return null;
        }

        if (isset(self::CITY_CENTERS[$normalized])) {
            return array_merge(['name' => $normalized], self::CITY_CENTERS[$normalized]);
        }

        if (self::canCallRemoteHttp()) {
            $cacheKey = 'indonesia_city_info_v1_' . md5(strtolower($normalized));
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && !empty($cached['lat'])) {
                return $cached;
            }

            try {
                $res = Http::timeout(2.5)
                    ->withHeaders(['User-Agent' => 'JastipKuyApp/1.0 (info@jastipkuy.com)'])
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $normalized . ', Indonesia',
                        'format' => 'json',
                        'limit' => 1,
                        'countrycodes' => 'id',
                        'addressdetails' => 1,
                    ]);

                if ($res->successful()) {
                    $items = $res->json();
                    if (!empty($items[0]['lat']) && !empty($items[0]['lon'])) {
                        $addr = $items[0]['address'] ?? [];
                        $info = [
                            'name' => $normalized,
                            'lat' => (float) $items[0]['lat'],
                            'lng' => (float) $items[0]['lon'],
                            'province' => $addr['state'] ?? 'Indonesia',
                        ];
                        Cache::put($cacheKey, $info, 604800);
                        return $info;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('IndonesiaLocationService getCityInfo failed: ' . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * Ambil [lat, lng] pusat kota di Indonesia.
     */
    public static function getCityCoordinates(?string $cityName): ?array
    {
        $info = self::getCityInfo($cityName);
        return $info ? [(float) $info['lat'], (float) $info['lng']] : null;
    }

    /**
     * Ambil nama provinsi dari kota jika diketahui.
     */
    public static function getProvinceForCity(?string $cityName): ?string
    {
        $info = self::getCityInfo($cityName);
        return $info['province'] ?? null;
    }

    /**
     * Deteksi lokasi (kecamatan, kota/kabupaten, provinsi, label) dari koordinat GPS di seluruh Indonesia.
     */
    public static function detectLocationFromCoordinates(float $lat, float $lng): ?array
    {
        // 1. Cek fast-path kecamatan Sidoarjo/Surabaya/Malang/Gresik agar presisi & kompatibel penuh
        $localKec = Jastiper::detectKecamatanFromCoordinates($lat, $lng);
        if ($localKec) {
            $localKec['province'] = 'Jawa Timur';
            return $localKec;
        }

        // 2. Reverse geocode OpenStreetMap Nominatim (dengan cache per ~110m grid)
        if (self::canCallRemoteHttp()) {
            $cacheKey = 'indonesia_rev_geo_v1_' . round($lat, 3) . '_' . round($lng, 3);
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && !empty($cached['city'])) {
                return $cached;
            }

            try {
                $res = Http::timeout(2.5)
                    ->withHeaders([
                        'User-Agent' => 'JastipKuyApp/1.0 (info@jastipkuy.com)',
                        'Accept-Language' => 'id',
                    ])
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format' => 'json',
                        'lat' => $lat,
                        'lon' => $lng,
                        'zoom' => 14,
                        'addressdetails' => 1,
                    ]);

                if ($res->successful()) {
                    $data = $res->json();
                    $addr = $data['address'] ?? [];
                    $rawCity = $addr['city']
                        ?? $addr['town']
                        ?? $addr['regency']
                        ?? $addr['county']
                        ?? $addr['municipality']
                        ?? null;
                    $city = self::normalizeCityName($rawCity);
                    $rawKec = $addr['city_district']
                        ?? $addr['suburb']
                        ?? $addr['district']
                        ?? $addr['village']
                        ?? null;
                    $kecamatan = $rawKec ? trim((string) $rawKec) : null;
                    $province = !empty($addr['state']) ? trim((string) $addr['state']) : null;

                    if (!$city && $province) {
                        $city = $province;
                    }

                    if ($city) {
                        $labelParts = array_filter([
                            $kecamatan && strtolower($kecamatan) !== strtolower($city) ? $kecamatan : null,
                            $city,
                        ]);
                        $label = !empty($labelParts) ? implode(', ', $labelParts) : $city;

                        $result = [
                            'kecamatan' => $kecamatan,
                            'city' => $city,
                            'province' => $province ?? 'Indonesia',
                            'label' => $label,
                            'lat' => $lat,
                            'lng' => $lng,
                        ];
                        Cache::put($cacheKey, $result, 86400);
                        return $result;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('IndonesiaLocationService reverseGeocode failed: ' . $e->getMessage());
            }
        }

        // 3. Offline fallback: cari kota terdekat dari daftar kota seluruh Indonesia (maks 65 km)
        $nearest = self::findNearestKnownCity($lat, $lng, 65.0);
        if ($nearest) {
            return [
                'kecamatan' => null,
                'city' => $nearest['name'],
                'province' => $nearest['province'],
                'label' => $nearest['name'] . ', ' . $nearest['province'],
                'lat' => $lat,
                'lng' => $lng,
                'distance_km' => $nearest['distance_km'],
            ];
        }

        return null;
    }

    /**
     * Cari kota terdekat dari daftar CITY_CENTERS dalam radius tertentu.
     */
    public static function findNearestKnownCity(float $lat, float $lng, float $maxDistanceKm = 65.0): ?array
    {
        $closest = null;
        $minDist = PHP_FLOAT_MAX;

        foreach (self::CITY_CENTERS as $cityName => $info) {
            $dist = DistanceService::haversine($lat, $lng, $info['lat'], $info['lng']);
            if ($dist < $minDist) {
                $minDist = $dist;
                $closest = [
                    'name' => $cityName,
                    'lat' => $info['lat'],
                    'lng' => $info['lng'],
                    'province' => $info['province'],
                    'distance_km' => round($dist, 2),
                ];
            }
        }

        if ($closest && $minDist <= $maxDistanceKm) {
            return $closest;
        }

        return null;
    }

    /**
     * Geocode alamat/nama toko di Indonesia menjadi ['lat' => float, 'lng' => float].
     */
    public static function geocodeAddress(?string $address, ?string $fallbackName = null): ?array
    {
        $cleanAddress = trim((string) $address);
        $cleanFallback = trim((string) $fallbackName);
        $combined = trim($cleanAddress . ' ' . $cleanFallback);

        if ($combined === '') {
            return null;
        }

        if (self::canCallRemoteHttp() && $cleanAddress !== '') {
            $cacheKey = 'indonesia_fwd_geo_v1_' . md5(strtolower($cleanAddress));
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['lat'], $cached['lng'])) {
                return $cached;
            }

            try {
                $query = str_contains(strtolower($cleanAddress), 'indonesia')
                    ? $cleanAddress
                    : $cleanAddress . ', Indonesia';

                $res = Http::timeout(2.5)
                    ->withHeaders(['User-Agent' => 'JastipKuyApp/1.0 (info@jastipkuy.com)'])
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $query,
                        'format' => 'json',
                        'limit' => 1,
                        'countrycodes' => 'id',
                        'addressdetails' => 1,
                    ]);

                if ($res->successful()) {
                    $items = $res->json();
                    if (!empty($items[0]['lat']) && !empty($items[0]['lon'])) {
                        $coords = [
                            'lat' => (float) $items[0]['lat'],
                            'lng' => (float) $items[0]['lon'],
                        ];
                        Cache::put($cacheKey, $coords, 604800);
                        return $coords;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('IndonesiaLocationService geocodeAddress failed: ' . $e->getMessage());
            }
        }

        // Offline / fallback: cocokkan kecamatan lokal lalu nama kota di seluruh Indonesia
        $lower = strtolower($combined);
        foreach (Jastiper::$kecamatanCoordinates as $kName => $kCoords) {
            $cleanKec = strtolower(str_replace('Kecamatan ', '', $kName));
            if (str_contains($lower, $cleanKec)) {
                return ['lat' => (float) $kCoords[0], 'lng' => (float) $kCoords[1]];
            }
        }

        $city = self::detectCityFromText($combined);
        if ($city && isset(self::CITY_CENTERS[$city])) {
            return [
                'lat' => (float) self::CITY_CENTERS[$city]['lat'],
                'lng' => (float) self::CITY_CENTERS[$city]['lng'],
            ];
        }

        return null;
    }

    /**
     * Format label kota untuk mode pemilihan cepat (contoh: "Kota Malang, Jawa Timur" atau "Kota Bandung, Jawa Barat").
     */
    public static function formatCityDisplayLabel(string $cityName): string
    {
        $normalized = self::normalizeCityName($cityName) ?? $cityName;
        $province = self::getProvinceForCity($normalized);

        if ($province && strtolower($province) !== strtolower($normalized)) {
            return "Kota {$normalized}, {$province}";
        }

        return "Kota {$normalized}";
    }

    protected static function canCallRemoteHttp(): bool
    {
        if (!app()->runningUnitTests()) {
            return true;
        }

        return self::$allowHttpInTests;
    }
}

