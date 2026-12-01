<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Jastiper;
use App\Services\IndonesiaLocationService;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function update(Request $request)
    {
        $request->validate([
            'location' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:50',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
        ]);

        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $locationLabel = trim((string) $request->input('location', ''));
        $detected = null;

        // 1. Jika koordinat GPS diberikan (mendukung seluruh kota/kabupaten di Indonesia)
        if ($lat !== null && $lng !== null && ($lat != 0.0 || $lng != 0.0)) {
            session([
                'customer_lat' => $lat,
                'customer_lng' => $lng,
            ]);

            $detected = IndonesiaLocationService::detectLocationFromCoordinates($lat, $lng);

            if ($locationLabel === '') {
                $locationLabel = $detected['label'] ?? ('Lokasi GPS (' . round($lat, 4) . ', ' . round($lng, 4) . ')');
            }

            $detectedCity = $detected['city'] ?? IndonesiaLocationService::detectCityFromText($locationLabel);
            if ($detectedCity) {
                session(['customer_city' => $detectedCity]);
            }

            session([
                'customer_location' => $locationLabel,
                'customer_location_manual' => false,
            ]);
        } elseif ($request->filled('city')) {
            // 2. Pemilihan cepat kota (mendukung seluruh kota di Indonesia)
            $rawCity = (string) $request->input('city');
            $cityName = IndonesiaLocationService::detectCityFromText($rawCity)
                ?: IndonesiaLocationService::normalizeCityName($rawCity)
                ?: ucfirst(strtolower(trim($rawCity)));
            $coords = IndonesiaLocationService::getCityCoordinates($cityName) ?? [-7.4478, 112.7183];
            $locationLabel = IndonesiaLocationService::formatCityDisplayLabel($cityName);

            session([
                'customer_lat' => (float) $coords[0],
                'customer_lng' => (float) $coords[1],
                'customer_city' => $cityName,
                'customer_location' => $locationLabel,
                'customer_location_manual' => true,
            ]);

            $detected = [
                'city' => $cityName,
                'label' => $locationLabel,
                'lat' => $coords[0],
                'lng' => $coords[1],
            ];
        } elseif ($locationLabel !== '') {
            // 3. Teks alamat atau kecamatan manual (seluruh Indonesia)
            $detectedCity = IndonesiaLocationService::detectCityFromText($locationLabel);
            $resolvedCoords = null;
            $lower = strtolower($locationLabel);

            foreach (Jastiper::$kecamatanCoordinates as $kName => $kCoords) {
                $clean = strtolower(str_replace('Kecamatan ', '', $kName));
                if (str_contains($lower, $clean)) {
                    $resolvedCoords = $kCoords;
                    $detected = Jastiper::detectKecamatanFromCoordinates($kCoords[0], $kCoords[1]);
                    break;
                }
            }

            if (!$resolvedCoords && $detectedCity) {
                $resolvedCoords = IndonesiaLocationService::getCityCoordinates($detectedCity);
            }

            if (!$resolvedCoords) {
                $geocoded = IndonesiaLocationService::geocodeAddress($locationLabel);
                if ($geocoded) {
                    $resolvedCoords = [$geocoded['lat'], $geocoded['lng']];
                    $detected = IndonesiaLocationService::detectLocationFromCoordinates($geocoded['lat'], $geocoded['lng']);
                    if (!$detectedCity && $detected) {
                        $detectedCity = $detected['city'] ?? null;
                    }
                }
            }

            if ($resolvedCoords) {
                session([
                    'customer_lat' => (float) $resolvedCoords[0],
                    'customer_lng' => (float) $resolvedCoords[1],
                ]);
            }

            if ($detectedCity) {
                session(['customer_city' => $detectedCity]);
            }

            session([
                'customer_location' => $locationLabel,
                'customer_location_manual' => true,
            ]);
        } else {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lokasi atau koordinat GPS wajib diisi.',
                ], 422);
            }

            return redirect()->back()->with('error', 'Lokasi wajib diisi.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'location' => session('customer_location'),
                'kecamatan' => $detected['kecamatan'] ?? null,
                'city' => session('customer_city') ?? ($detected['city'] ?? null),
                'lat' => session('customer_lat'),
                'lng' => session('customer_lng'),
            ]);
        }

        return redirect()->back()->with('success', 'Lokasi berhasil diperbarui.');
    }
}
