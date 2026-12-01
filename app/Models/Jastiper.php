<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jastiper extends Authenticatable
{
    use SoftDeletes;

    protected $table = 'jastiper';

    protected $fillable = [
        'phone_number',
        'name',
        'password',
        'otp_code',
        'otp_expires_at',
        'verification_status',
        'wilayah_id',
        'radius_km',
        'current_lat',
        'current_lng',
        'is_available',
        'work_status',
        'checkin_location',
        'checked_in_at',
    ];

    protected $hidden = [
        'password',
        'otp_code',
    ];

    protected $casts = [
        'otp_expires_at' => 'datetime',
        'is_available' => 'boolean',
        'radius_km' => 'decimal:2',
        'current_lat' => 'decimal:8',
        'current_lng' => 'decimal:8',
        'checked_in_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!isset($model->work_status)) {
                $model->work_status = self::STATUS_OFFLINE;
                $model->is_available = false;
            }
        });

        static::updating(function ($model) {
            if ($model->isDirty('is_available') && !$model->isDirty('work_status')) {
                $model->work_status = $model->is_available ? 'tersedia' : 'offline';
            }
        });
    }

    /**
     * Konstanta status kerja jastiper (3-state).
     */
    public const STATUS_TERSEDIA = 'tersedia';
    public const STATUS_STANDBY = 'standby';
    public const STATUS_OFFLINE = 'offline';

    public static function workStatusOptions(): array
    {
        return [
            self::STATUS_TERSEDIA => 'Tersedia',
            self::STATUS_STANDBY => 'Standby',
            self::STATUS_OFFLINE => 'Offline',
        ];
    }

    /**
     * Apakah jastiper sedang aktif menerima order baru di feed.
     */
    public function isReceivingNewOrders(): bool
    {
        return $this->work_status === self::STATUS_TERSEDIA;
    }

    /**
     * Apakah jastiper sedang online (tersedia ATAU standby), lawan dari offline total.
     */
    public function isOnline(): bool
    {
        return $this->work_status !== self::STATUS_OFFLINE;
    }

    /**
     * Set work_status sekaligus sinkronkan kolom is_available lama (backward compatibility
     * untuk query lain yang masih pakai is_available, misal cek booking favorit customer).
     */
    public function setWorkStatus(string $status): void
    {
        $this->work_status = $status;
        $this->is_available = $status !== self::STATUS_OFFLINE;

        // Kalau diset ke offline, otomatis check-out dari lokasi check-in
        if ($status === self::STATUS_OFFLINE) {
            $this->checkin_location = null;
            $this->checked_in_at = null;
        }

        $this->save();
    }

    /**
     * Scope: filter jastiper yang sedang tersedia menerima order baru.
     */
    public function scopeReceivingOrders($query)
    {
        return $query->where('work_status', self::STATUS_TERSEDIA);
    }

    public function wilayah()
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    /**
     * Otomatis deteksi & sinkronkan wilayah_id berdasarkan koordinat latitude & longitude saat ini
     */
    public function syncWilayahFromCoordinates(): ?Wilayah
    {
        if ($this->current_lat && $this->current_lng) {
            $nearest = Wilayah::findNearest((float) $this->current_lat, (float) $this->current_lng);
            if ($nearest && $this->wilayah_id !== $nearest->id) {
                $this->wilayah_id = $nearest->id;
                $this->saveQuietly();
                $this->setRelation('wilayah', $nearest);
                return $nearest;
            }
        }
        return $this->wilayah;
    }

    public function verifications()
    {
        return $this->hasMany(JastiperVerification::class, 'jastiper_id');
    }

    public function latestVerification()
    {
        return $this->hasOne(JastiperVerification::class, 'jastiper_id')->latestOfMany();
    }

    public function badge()
    {
        return $this->hasOne(Badge::class, 'jastiper_id');
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(Customer::class, 'customer_favorites', 'jastiper_id', 'customer_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'jastiper_id');
    }

    /**
     * Order aktif (masih diproses, belum selesai/batal) yang sedang dipegang jastiper ini.
     * Dipakai untuk cek berapa banyak order yang sedang berjalan bersamaan (multi-order).
     */
    public function activeOrders()
    {
        return $this->hasMany(Order::class, 'jastiper_id')
            ->whereNotIn('status', ['selesai', 'dibatalkan']);
    }

    public function offers()
    {
        return $this->hasMany(Offer::class, 'jastiper_id');
    }

    public function wallet()
    {
        return $this->morphOne(Wallet::class, 'owner', 'owner_role', 'owner_id');
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class, 'jastiper_id');
    }

    public function chats()
    {
        return $this->morphMany(Chat::class, 'sender', 'sender_role', 'sender_id');
    }

    public function reports()
    {
        return $this->morphMany(Report::class, 'reporter', 'reporter_role', 'reporter_id');
    }

    public function cancelledOrders()
    {
        return $this->morphMany(Order::class, 'cancelledBy', 'cancelled_by_role', 'cancelled_by_id');
    }

    /**
     * Koordinat pusat kecamatan di wilayah operasional
     */
    public static array $kecamatanCoordinates = [
        // Sidoarjo
        'Kecamatan Wonoayu' => [-7.4428, 112.6175],
        'Kecamatan Sidoarjo' => [-7.4478, 112.7183],
        'Kecamatan Sukodono' => [-7.4061, 112.6784],
        'Kecamatan Waru' => [-7.3551, 112.7291],
        'Kecamatan Gedangan' => [-7.3912, 112.7262],
        'Kecamatan Buduran' => [-7.4239, 112.7285],
        'Kecamatan Candi' => [-7.4812, 112.7163],
        'Kecamatan Krian' => [-7.4062, 112.5832],
        'Kecamatan Sedati' => [-7.3879, 112.7788],
        'Kecamatan Taman' => [-7.3615, 112.6987],
        'Kecamatan Tulangan' => [-7.4721, 112.6521],
        'Kecamatan Porong' => [-7.5358, 112.7029],
        'Kecamatan Tanggulangin' => [-7.5142, 112.7118],
        'Kecamatan Balongbendo' => [-7.4079, 112.5186],
        'Kecamatan Tarik' => [-7.4589, 112.5204],
        'Kecamatan Prambon' => [-7.4842, 112.5886],
        'Kecamatan Krembung' => [-7.5273, 112.6247],
        'Kecamatan Jabon' => [-7.5684, 112.7538],

        // Surabaya
        'Kecamatan Wonokromo' => [-7.2995, 112.7385],
        'Kecamatan Rungkut' => [-7.3180, 112.7820],
        'Kecamatan Gubeng' => [-7.2755, 112.7558],
        'Kecamatan Tegalsari' => [-7.2685, 112.7380],
        'Kecamatan Wiyung' => [-7.3110, 112.6980],
        'Kecamatan Sukolilo' => [-7.2890, 112.7950],
        'Kecamatan Genteng' => [-7.2590, 112.7480],
        'Kecamatan Sawahan' => [-7.2750, 112.7190],
        'Kecamatan Kenjeran' => [-7.2280, 112.7780],
        'Kecamatan Tambaksari' => [-7.2490, 112.7630],
        'Kecamatan Mulyorejo' => [-7.2620, 112.7930],
        'Kecamatan Sambikerep' => [-7.2720, 112.6560],
        'Kecamatan Dukuh Pakis' => [-7.2910, 112.7060],
        'Kecamatan Benowo' => [-7.2410, 112.6260],
        'Kecamatan Jambangan' => [-7.3240, 112.7180],
        'Kecamatan Gayungan' => [-7.3320, 112.7290],
        'Kecamatan Tandes' => [-7.2580, 112.6780],
        'Kecamatan Wonocolo' => [-7.3200, 112.7410],

        // Malang
        'Kecamatan Lowokwaru' => [-7.9445, 112.6180],
        'Kecamatan Klojen' => [-7.9780, 112.6290],
        'Kecamatan Blimbing' => [-7.9390, 112.6480],
        'Kecamatan Sukun' => [-8.0050, 112.6180],
        'Kecamatan Kedungkandang' => [-8.0030, 112.6630],
        'Kecamatan Singosari' => [-7.8920, 112.6650],
        'Kecamatan Dau' => [-7.9420, 112.5690],

        // Gresik
        'Kecamatan Gresik' => [-7.1585, 112.6565],
        'Kecamatan Kebomas' => [-7.1680, 112.6280],
        'Kecamatan Manyar' => [-7.1260, 112.6020],
        'Kecamatan Menganti' => [-7.2760, 112.5850],
        'Kecamatan Driyorejo' => [-7.3620, 112.6250],
        'Kecamatan Cerme' => [-7.2180, 112.5580],
    ];

    /**
     * Deteksi kecamatan & kota terdekat berdasarkan koordinat GPS (latitude, longitude).
     */
    public static function detectKecamatanFromCoordinates(float $lat, float $lng, float $maxDistanceKm = 35.0): ?array
    {
        $sidoarjoList = [
            'Kecamatan Wonoayu', 'Kecamatan Sidoarjo', 'Kecamatan Sukodono', 'Kecamatan Waru',
            'Kecamatan Gedangan', 'Kecamatan Buduran', 'Kecamatan Candi', 'Kecamatan Krian',
            'Kecamatan Sedati', 'Kecamatan Taman', 'Kecamatan Tulangan', 'Kecamatan Porong',
            'Kecamatan Tanggulangin', 'Kecamatan Balongbendo', 'Kecamatan Tarik',
            'Kecamatan Prambon', 'Kecamatan Krembung', 'Kecamatan Jabon',
        ];
        $surabayaList = [
            'Kecamatan Wonokromo', 'Kecamatan Rungkut', 'Kecamatan Gubeng', 'Kecamatan Tegalsari',
            'Kecamatan Wiyung', 'Kecamatan Sukolilo', 'Kecamatan Genteng', 'Kecamatan Sawahan',
            'Kecamatan Kenjeran', 'Kecamatan Tambaksari', 'Kecamatan Mulyorejo', 'Kecamatan Sambikerep',
            'Kecamatan Dukuh Pakis', 'Kecamatan Benowo', 'Kecamatan Jambangan', 'Kecamatan Gayungan',
            'Kecamatan Tandes', 'Kecamatan Wonocolo',
        ];
        $malangList = [
            'Kecamatan Lowokwaru', 'Kecamatan Klojen', 'Kecamatan Blimbing', 'Kecamatan Sukun',
            'Kecamatan Kedungkandang', 'Kecamatan Singosari', 'Kecamatan Dau',
        ];
        $gresikList = [
            'Kecamatan Gresik', 'Kecamatan Kebomas', 'Kecamatan Manyar',
            'Kecamatan Menganti', 'Kecamatan Driyorejo', 'Kecamatan Cerme',
        ];

        $closestName = null;
        $closestCoords = null;
        $minDist = PHP_FLOAT_MAX;

        foreach (self::$kecamatanCoordinates as $kName => $kCoords) {
            $dist = self::calculateDistance($lat, $lng, $kCoords[0], $kCoords[1]);
            if ($dist < $minDist) {
                $minDist = $dist;
                $closestName = $kName;
                $closestCoords = $kCoords;
            }
        }

        if (!$closestName || $minDist > $maxDistanceKm) {
            return null;
        }

        $city = 'Jawa Timur';
        if (in_array($closestName, $sidoarjoList, true)) {
            $city = 'Sidoarjo';
        } elseif (in_array($closestName, $surabayaList, true)) {
            $city = 'Surabaya';
        } elseif (in_array($closestName, $malangList, true)) {
            $city = 'Malang';
        } elseif (in_array($closestName, $gresikList, true)) {
            $city = 'Gresik';
        }

        return [
            'kecamatan' => $closestName,
            'city' => $city,
            'label' => "{$closestName}, {$city}",
            'lat' => $closestCoords[0],
            'lng' => $closestCoords[1],
            'distance_km' => round($minDist, 2),
        ];
    }

    /**
     * Deteksi nama kota/kabupaten di seluruh Indonesia dari teks alamat/wilayah.
     */
    public static function detectCityFromText(?string $text): ?string
    {
        return \App\Services\IndonesiaLocationService::detectCityFromText($text);
    }

    /**
     * Tentukan kota aktual lokasi check-in jastiper ini.
     */
    public function resolveCheckinCity(): ?string
    {
        if ($this->checkin_location) {
            $fromText = self::detectCityFromText($this->checkin_location);
            if ($fromText) {
                return $fromText;
            }
        }

        if ($this->current_lat && $this->current_lng) {
            $detected = \App\Services\IndonesiaLocationService::detectLocationFromCoordinates((float) $this->current_lat, (float) $this->current_lng);
            if ($detected && !empty($detected['city'])) {
                return $detected['city'];
            }
        }

        if ($this->wilayah && $this->wilayah->name) {
            $fromWilayah = self::detectCityFromText($this->wilayah->name);
            if ($fromWilayah) {
                return $fromWilayah;
            }
            return trim($this->wilayah->name);
        }

        return null;
    }

    /**
     * Dapatkan koordinat pusat kecamatan dari checkin saat ini
     */
    public function getCheckinCenterCoordinates(): ?array
    {
        if (!$this->checkin_location) {
            return null;
        }

        $loc = strtolower(trim($this->checkin_location));
        foreach (self::$kecamatanCoordinates as $name => $coords) {
            $nameLower = strtolower($name);
            $cleanName = str_replace('kecamatan ', '', $nameLower);
            if ($loc === $nameLower || $loc === $cleanName || str_contains($loc, $cleanName)) {
                return ['lat' => $coords[0], 'lng' => $coords[1], 'name' => $name, 'is_legacy_kecamatan' => true];
            }
        }

        $city = self::detectCityFromText($this->checkin_location);
        if ($city) {
            $cityCoords = \App\Services\IndonesiaLocationService::getCityCoordinates($city);
            if ($cityCoords) {
                return ['lat' => $cityCoords[0], 'lng' => $cityCoords[1], 'name' => $this->checkin_location, 'is_legacy_kecamatan' => false];
            }
        }

        if ($this->current_lat && $this->current_lng) {
            return ['lat' => (float) $this->current_lat, 'lng' => (float) $this->current_lng, 'name' => $this->checkin_location, 'is_legacy_kecamatan' => false];
        }

        return null;
    }

    /**
     * Hitung jarak Haversine ke titik tertentu dalam KM
     */
    public static function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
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

    /**
     * Periksa dan matikan check-in jika jastiper keluar dari wilayah kecamatan check-in
     * Mengembalikan array status geofence
     */
    public function checkAndEnforceCheckinGeofence(?float $newLat = null, ?float $newLng = null): array
    {
        if (!$this->checkin_location) {
            return [
                'is_checked_in' => false,
                'auto_checked_out' => false,
            ];
        }

        $lat = $newLat ?? ($this->current_lat ? (float) $this->current_lat : null);
        $lng = $newLng ?? ($this->current_lng ? (float) $this->current_lng : null);

        if ($lat === null || $lng === null) {
            return [
                'is_checked_in' => true,
                'auto_checked_out' => false,
            ];
        }

        $checkinCenter = $this->getCheckinCenterCoordinates();
        if (!$checkinCenter) {
            return [
                'is_checked_in' => true,
                'auto_checked_out' => false,
            ];
        }

        $distanceKm = self::calculateDistance($lat, $lng, $checkinCenter['lat'], $checkinCenter['lng']);
        $isLegacyKec = (bool) ($checkinCenter['is_legacy_kecamatan'] ?? false);

        $shouldAutoCheckout = false;
        if ($isLegacyKec) {
            // Toleransi geofence kecamatan: radius operasional + buffer wilayah (minimal 10 km agar tidak gampang terputus di perbatasan)
            $maxRadiusKm = max((float) ($this->radius_km ?? 5.0) + 3.0, 10.0);
            $shouldAutoCheckout = $distanceKm > $maxRadiusKm;
        } else {
            // Untuk kota umum se-Indonesia, lepaskan check-in jika keluar kota dan menjauh di luar batas radius kota
            $maxCityRadiusKm = max((float) ($this->radius_km ?? 5.0) + 15.0, 25.0);
            $checkinCity = self::detectCityFromText($this->checkin_location);
            $newDetected = \App\Services\IndonesiaLocationService::detectLocationFromCoordinates($lat, $lng);
            $newCity = $newDetected['city'] ?? null;

            $cityChanged = $checkinCity && $newCity && strtolower($checkinCity) !== strtolower($newCity);
            $shouldAutoCheckout = $distanceKm > $maxCityRadiusKm && ($cityChanged || !$checkinCity);
        }

        if ($shouldAutoCheckout) {
            $oldLocation = $this->checkin_location;
            $this->update([
                'checkin_location' => null,
                'checked_in_at' => null,
            ]);

            return [
                'is_checked_in' => false,
                'auto_checked_out' => true,
                'previous_location' => $oldLocation,
                'distance_km' => round($distanceKm, 2),
                'message' => "Check-in otomatis dinonaktifkan karena Anda telah berpindah sejauh " . number_format($distanceKm, 1) . " km keluar dari wilayah {$oldLocation}.",
            ];
        }

        return [
            'is_checked_in' => true,
            'auto_checked_out' => false,
            'distance_km' => round($distanceKm, 2),
        ];
    }

    public function pushSubscriptions()
    {
        return $this->morphMany(PushSubscription::class, 'subscribable');
    }
}