<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Wilayah extends Model
{
    use SoftDeletes;

    protected $table = 'wilayah';

    protected $fillable = [
        'name',
        'default_radius_km',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'default_radius_km' => 'decimal:2',
    ];

    /**
     * Titik pusat koordinat (Center Latitude & Longitude) bawaan tiap wilayah operasional
     */
    public static array $knownCenters = [
        11 => ['name' => 'Malang Kota', 'lat' => -7.9839, 'lng' => 112.6214],
        15 => ['name' => 'Surabaya Kota', 'lat' => -7.2575, 'lng' => 112.7521],
        16 => ['name' => 'Sidoarjo', 'lat' => -7.4478, 'lng' => 112.7183],
        17 => ['name' => 'Gresik', 'lat' => -7.1566, 'lng' => 112.6555],
        18 => ['name' => 'Jawa Timur (Antar Kota)', 'lat' => -7.5360, 'lng' => 112.2384],
        19 => ['name' => 'Nasional / Seluruh Indonesia', 'lat' => -6.2088, 'lng' => 106.8456],
    ];

    /**
     * Accessor untuk mendapatkan koordinat pusat wilayah
     */
    public function getCenterCoordinatesAttribute(): array
    {
        $byName = [
            'Malang Kota' => ['lat' => -7.9839, 'lng' => 112.6214],
            'Surabaya Kota' => ['lat' => -7.2575, 'lng' => 112.7521],
            'Sidoarjo' => ['lat' => -7.4478, 'lng' => 112.7183],
            'Gresik' => ['lat' => -7.1566, 'lng' => 112.6555],
            'Jawa Timur (Antar Kota)' => ['lat' => -7.5360, 'lng' => 112.2384],
            'Nasional / Seluruh Indonesia' => ['lat' => -6.2088, 'lng' => 106.8456],
        ];

        if (isset($byName[$this->name])) {
            return $byName[$this->name];
        }

        if (isset(self::$knownCenters[$this->id])) {
            return self::$knownCenters[$this->id];
        }

        $cityInfo = \App\Services\IndonesiaLocationService::getCityInfo($this->name);
        if ($cityInfo && isset($cityInfo['lat'], $cityInfo['lng'])) {
            return ['lat' => (float) $cityInfo['lat'], 'lng' => (float) $cityInfo['lng']];
        }

        return ['lat' => -7.9839, 'lng' => 112.6214];
    }

    /**
     * Hitung jarak Haversine antara dua koordinat (dalam satuan KM)
     */
    public static function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    /**
     * Cari Wilayah operasional terdekat dari koordinat Latitude & Longitude
     */
    public static function findNearest(float $lat, float $lng, ?float $maxKm = null): ?self
    {
        $activeWilayahs = self::where('is_active', true)
            ->whereNotIn('id', [13, 14])
            ->get();

        if ($activeWilayahs->isEmpty()) {
            return null;
        }

        $closest = null;
        $minDistance = INF;

        foreach ($activeWilayahs as $wilayah) {
            // Abaikan kategori regional / nasional dari perhitungan titik terdekat
            if (in_array($wilayah->name, ['Jawa Timur (Antar Kota)', 'Nasional / Seluruh Indonesia'])) {
                continue;
            }

            $coords = $wilayah->center_coordinates;
            $dist = self::calculateDistance($lat, $lng, $coords['lat'], $coords['lng']);

            if ($dist < $minDistance) {
                $minDistance = $dist;
                $closest = $wilayah;
            }
        }

        if ($maxKm !== null && $minDistance > $maxKm) {
            $jatim = $activeWilayahs->firstWhere('name', 'Jawa Timur (Antar Kota)');
            return $jatim ?: $closest;
        }

        if ($maxKm === null && $minDistance > 35.0) {
            $detected = \App\Services\IndonesiaLocationService::detectLocationFromCoordinates($lat, $lng);
            if ($detected && !empty($detected['city'])) {
                return self::resolveForLocation($lat, $lng, $detected['city']);
            }
        }

        return $closest;
    }

    /**
     * Cocokkan atau buat Wilayah untuk kota/koordinat di seluruh Indonesia.
     */
    public static function resolveForLocation(float $lat, float $lng, ?string $preferredCity = null): ?self
    {
        $city = $preferredCity ? \App\Services\IndonesiaLocationService::normalizeCityName($preferredCity) : null;

        if (!$city) {
            $detected = \App\Services\IndonesiaLocationService::detectLocationFromCoordinates($lat, $lng);
            $city = $detected['city'] ?? null;
        }

        if ($city && !in_array(strtolower($city), ['indonesia', 'jawa timur'], true)) {
            $activeWilayahs = self::where('is_active', true)->get();
            $targetLower = strtolower($city);

            foreach ($activeWilayahs as $w) {
                $wLower = strtolower(trim($w->name));
                $wClean = strtolower(trim(str_ireplace(' Kota', '', $w->name)));
                if ($wLower === $targetLower || $wClean === $targetLower) {
                    return $w;
                }
            }

            return self::firstOrCreate(
                ['name' => $city],
                ['default_radius_km' => 10.0, 'is_active' => true]
            );
        }

        return self::findNearest($lat, $lng);
    }

    public function jastipers()
    {
        return $this->hasMany(Jastiper::class, 'wilayah_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'wilayah_id');
    }
}
