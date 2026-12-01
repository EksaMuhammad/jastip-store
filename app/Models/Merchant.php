<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Merchant extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone_number',
        'type',
        'address',
        'latitude',
        'longitude',
        'description',
        'image',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function wallet()
    {
        return $this->morphOne(Wallet::class, 'owner', 'owner_role', 'owner_id');
    }

    /**
     * Memeriksa apakah toko/merchant sudah aktif dan disetel di dashboard
     * (bukan toko baru yang belum dikonfigurasi).
     */
    public function isConfiguredAndActive(): bool
    {
        return (bool) ($this->is_active && !empty($this->email) && !empty($this->password));
    }

    /**
     * Dapatkan titik koordinat toko (otomatis resolve seluruh Indonesia jika latitude/longitude belum diisi).
     */
    public function getCoordinates(): array
    {
        if ($this->latitude && $this->longitude) {
            return [
                'lat' => (float) $this->latitude,
                'lng' => (float) $this->longitude,
            ];
        }

        $detectedCity = \App\Services\IndonesiaLocationService::detectCityFromText(
            trim(($this->address ?? '') . ' ' . ($this->name ?? ''))
        );

        $offsetMap = [
            1 => ['lat' => -7.9483, 'lng' => 112.6138], // MT Haryono (McDonalds)
            2 => ['lat' => -7.9436, 'lng' => 112.6174], // Soekarno Hatta (Belikopi)
            3 => ['lat' => -7.9558, 'lng' => 112.6152], // Veteran (Indomaret)
        ];

        if (isset($offsetMap[$this->id]) && (!$detectedCity || $detectedCity === 'Malang')) {
            return $offsetMap[$this->id];
        }

        $geocoded = \App\Services\IndonesiaLocationService::geocodeAddress($this->address, $this->name);
        if ($geocoded) {
            return $geocoded;
        }

        $defaultLat = -7.9839;
        $defaultLng = 112.6214;
        $latOffset = (($this->id % 5) - 2) * 0.008;
        $lngOffset = ((($this->id * 3) % 5) - 2) * 0.008;

        return [
            'lat' => (float) ($defaultLat + $latOffset),
            'lng' => (float) ($defaultLng + $lngOffset),
        ];
    }

    /**
     * Tentukan kota aktual merchant di seluruh Indonesia.
     */
    public function resolveCity(): ?string
    {
        $text = trim(($this->address ?? '') . ' ' . ($this->name ?? ''));
        if ($text !== '') {
            $fromText = \App\Services\IndonesiaLocationService::detectCityFromText($text);
            if ($fromText) {
                return $fromText;
            }
        }

        $coords = $this->getCoordinates();
        if (!empty($coords['lat']) && !empty($coords['lng'])) {
            $detected = \App\Services\IndonesiaLocationService::detectLocationFromCoordinates((float) $coords['lat'], (float) $coords['lng']);
            if ($detected && !empty($detected['city'])) {
                return $detected['city'];
            }
        }

        return null;
    }
}
