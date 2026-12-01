<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use SoftDeletes;

    protected $table = 'orders';

    protected $fillable = [
        'customer_id',
        'jastiper_id',
        'merchant_id',
        'is_catalog_order',
        'wilayah_id',
        'category',
        'weight_category',
        'description',
        'downpayment_amount',
        'cash_amount',
        'actual_items_total',
        'price_difference',
        'settlement_type',
        'customer_settlement_status',
        'customer_settlement_at',
        'reference_photo',
        'pickup_photo',
        'pickup_time',
        'pickup_started_at',
        'delivery_photo',
        'receipt_photo',
        'delivery_time',
        'origin_address',
        'origin_lat',
        'origin_lng',
        'destination_address',
        'destination_lat',
        'destination_lng',
        'extra_radius_km',
        'recipient_name',
        'recipient_phone',
        'estimated_fare',
        'agreed_fare',
        'status',
        'multi_stops',
        'courier_agency',
        'tracking_number',
        'cancelled_by_role',
        'cancelled_by_id',
        'cancellation_reason',
        'has_insurance',
        'insurance_fee',
        'insurance_claimed',
        'insurance_claim_amount',
        'jastiper_debt_amount',
        'merchant_markup_profit',
    ];

    protected $casts = [
        'is_catalog_order' => 'boolean',
        'has_insurance' => 'boolean',
        'insurance_claimed' => 'boolean',
        'insurance_fee' => 'decimal:2',
        'insurance_claim_amount' => 'decimal:2',
        'merchant_markup_profit' => 'decimal:2',
        'jastiper_debt_amount' => 'decimal:2',
        'actual_items_total' => 'decimal:2',
        'price_difference' => 'decimal:2',
        'estimated_fare' => 'decimal:2',
        'agreed_fare' => 'decimal:2',
        'origin_lat' => 'decimal:8',
        'origin_lng' => 'decimal:8',
        'destination_lat' => 'decimal:8',
        'destination_lng' => 'decimal:8',
        'multi_stops' => 'array',
        'pickup_started_at' => 'datetime',
        'pickup_time' => 'datetime',
        'delivery_time' => 'datetime',
        'customer_settlement_at' => 'datetime',
    ];

    /**
     * Scope: filter order yang titik asalnya (origin_lat/origin_lng) berada dalam
     * radius tertentu (KM) dari sebuah koordinat pusat, menggunakan formula Haversine.
     * Order yang belum punya koordinat (origin_lat/origin_lng null) otomatis dikecualikan.
     *
     * Juga menambahkan kolom virtual "distance_km" pada hasil query yang bisa dipakai
     * untuk sorting/ditampilkan di UI ("2.3 KM dari lokasi Anda").
     */
    public function scopeNearby($query, float $centerLat, float $centerLng, float $radiusKm)
    {
        // Formula Haversine dalam raw SQL (kompatibel MySQL 8.0)
        $haversine = "(6371 * acos(cos(radians(?)) * cos(radians(origin_lat)) * cos(radians(origin_lng) - radians(?)) + sin(radians(?)) * sin(radians(origin_lat))))";

        $query->whereNotNull('origin_lat')
            ->whereNotNull('origin_lng');

        if (DB::connection() instanceof \Illuminate\Database\SQLiteConnection) {
            // SQLite does not support virtual columns in HAVING without GROUP BY, so we put the formula in WHERE
            // Note: CAST(? AS REAL) is required because SQLite considers any REAL number less than any TEXT string
            return $query
                ->selectRaw("orders.*, {$haversine} AS distance_km", [$centerLat, $centerLng, $centerLat])
                ->whereRaw("{$haversine} <= (CAST(? AS REAL) + COALESCE(extra_radius_km, 0))", [$centerLat, $centerLng, $centerLat, $radiusKm])
                ->orderBy('distance_km', 'asc');
        }

        return $query
            ->selectRaw("orders.*, {$haversine} AS distance_km", [$centerLat, $centerLng, $centerLat])
            ->whereRaw("{$haversine} <= (? + COALESCE(extra_radius_km, 0))", [$centerLat, $centerLng, $centerLat, $radiusKm])
            ->orderBy('distance_km', 'asc');
    }

    /**
     * Scope: filter berdasarkan kategori, hanya diterapkan kalau $category tidak kosong/null.
     * Memudahkan pemanggilan: Order::query()->categoryIs($request->category)->get();
     */
    public function scopeCategoryIs($query, ?string $category)
    {
        if (empty($category) || $category === 'semua') {
            return $query;
        }

        return $query->where('category', $category);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    public function jastiper()
    {
        return $this->belongsTo(Jastiper::class, 'jastiper_id');
    }

    public function wilayah()
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * Dapatkan merchant yang berelasi dengan order ini (langsung atau via items).
     */
    public function resolveMerchant(): ?Merchant
    {
        if ($this->merchant) {
            return $this->merchant;
        }

        if ($this->relationLoaded('items')) {
            $firstWithMerchant = $this->items->first(fn($it) => $it->product && $it->product->merchant);
            if ($firstWithMerchant) {
                return $firstWithMerchant->product->merchant;
            }
        } else {
            $firstItem = $this->items()->whereHas('product.merchant')->with('product.merchant')->first();
            if ($firstItem && $firstItem->product && $firstItem->product->merchant) {
                return $firstItem->product->merchant;
            }
        }

        return null;
    }

    /**
     * Cek apakah pesanan berasal dari Merchant Aktif (Non-Talangan / Cashless).
     */
    public function isCashlessMerchantOrder(): bool
    {
        $merchant = $this->resolveMerchant();
        return (bool) ($merchant && $merchant->isConfiguredAndActive());
    }

    /**
     * Cek apakah pesanan wajib melampirkan 2 foto (foto diantar selesai + foto nota akhir)
     * beserta input nominal nota akhir saat tiba di tujuan (khusus toko tidak terdaftar / titip beli).
     */
    public function requiresReceiptProofOnDelivery(): bool
    {
        if ($this->isCashlessMerchantOrder()) {
            return false;
        }

        if (in_array($this->category, ['beli-antar', 'toko-kirim'], true)) {
            return true;
        }

        if ($this->category === 'multi-stop') {
            return $this->prepaid_items_total > 0 || $this->orderItems()->where('estimated_price', '>', 0)->exists();
        }

        return $this->prepaid_items_total > 0;
    }

    /**
     * Nominal harga barang yang sudah dibayar customer di muka (100% di luar ongkir & asuransi).
     */
    public function getPrepaidItemsTotalAttribute(): float
    {
        $fare = (float) ($this->agreed_fare ?? $this->estimated_fare ?? 0);
        $insurance = $this->has_insurance ? (float) ($this->insurance_fee ?? 0) : 0.0;

        if ($this->downpayment_amount !== null && (float) $this->downpayment_amount > 0) {
            return max(0.0, round((float) $this->downpayment_amount - $fare - $insurance, 2));
        }

        if ($this->relationLoaded('orderItems') && $this->orderItems->isNotEmpty()) {
            return round((float) $this->orderItems->sum(fn($it) => (float) ($it->estimated_price ?? 0) * (int) ($it->quantity ?: 1)), 2);
        }

        return 0.0;
    }

    /**
     * Ringkasan status selisih nota akhir untuk tampilan Customer, Jastiper, Admin, & Struk.
     */
    public function getSettlementSummaryAttribute(): ?array
    {
        if ($this->actual_items_total === null) {
            return null;
        }

        $prepaid = $this->prepaid_items_total;
        $actual = (float) $this->actual_items_total;
        $diff = (float) ($this->price_difference ?? round($actual - $prepaid, 2));
        $type = $this->settlement_type ?: ($diff > 0 ? 'cash_addition' : ($diff < 0 ? 'refund' : 'exact'));

        $typeLabels = [
            'cash_addition' => 'Penambahan Harga Secara Cash',
            'refund' => 'Dikembalikan ke Dompet Customer',
            'exact' => 'Sesuai Estimasi Awal',
        ];

        $statusLabels = [
            'pending' => 'Menunggu ACC Customer',
            'approved' => 'Disetujui Customer',
            'disputed' => 'Ditolak / Komplain Customer',
            'auto_approved' => 'Disetujui Otomatis Sistem',
        ];

        return [
            'type' => $type,
            'type_label' => $typeLabels[$type] ?? 'Sesuai Estimasi Awal',
            'prepaid_items_total' => $prepaid,
            'actual_items_total' => $actual,
            'difference' => $diff,
            'abs_difference' => abs($diff),
            'status' => $this->customer_settlement_status ?? 'pending',
            'status_label' => $statusLabels[$this->customer_settlement_status ?? 'pending'] ?? 'Menunggu ACC Customer',
        ];
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function addons()
    {
        return $this->hasMany(OrderAddon::class, 'order_id');
    }

    public function offers()
    {
        return $this->hasMany(Offer::class, 'order_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'order_id');
    }

    public function rating()
    {
        return $this->hasOne(Rating::class, 'order_id');
    }

    public function komisi()
    {
        return $this->hasOne(Komisi::class, 'order_id');
    }

    public function chats()
    {
        return $this->hasMany(Chat::class, 'order_id');
    }

    public function priceAdjustments()
    {
        return $this->hasMany(OrderPriceAdjustment::class, 'order_id');
    }

    public function approvedPriceAdjustmentsTotal(): float
    {
        return (float) $this->priceAdjustments()->where('status', 'approved')->sum('difference');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'order_id');
    }

    public function cancelledBy()
    {
        return $this->morphTo('cancelledBy', 'cancelled_by_role', 'cancelled_by_id');
    }

    public function cancellationLog()
    {
        return $this->hasOne(OrderCancellationLog::class, 'order_id')->latestOfMany();
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'order_id')->orderBy('created_at', 'asc');
    }

    /**
     * Token aman untuk akses nota publik tanpa login.
     */
    public function getReceiptShareTokenAttribute(): string
    {
        $ts = $this->created_at ? $this->created_at->timestamp : 0;
        $salt = config('app.key') ?: 'jastipkuy-receipt-secret-salt';
        return substr(hash_hmac('sha256', "order-receipt-{$this->id}-{$ts}", $salt), 0, 24);
    }

    /**
     * URL nota transaksi publik read-only tanpa login.
     */
    public function getPublicReceiptUrlAttribute(): string
    {
        return route('orders.public_receipt', [
            'order' => $this->id,
            'token' => $this->receipt_share_token,
        ]);
    }

    /**
     * URL absolut foto referensi barang (dari order langsung atau item titip beli).
     */
    public function getReferencePhotoUrlAttribute(): ?string
    {
        $photo = $this->reference_photo;
        if (empty($photo)) {
            $firstWithImage = $this->orderItems?->first(fn($it) => !empty($it->product?->image));
            $photo = $firstWithImage?->product?->image;
        }

        if (empty($photo)) {
            return null;
        }

        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://') || str_starts_with($photo, 'data:')) {
            return $photo;
        }

        if (str_starts_with($photo, '/storage/')) {
            return asset(ltrim($photo, '/'));
        }

        if (str_starts_with($photo, 'storage/')) {
            return asset($photo);
        }

        return asset('storage/' . ltrim($photo, '/'));
    }

    /**
     * Cek apakah jastiper sudah membeli barang (mengambil foto bukti pembelian / struk).
     * Jika sudah ambil foto bukti, pesanan terkunci dan TIDAK BISA dibatalkan oleh customer.
     */
    public function hasBoughtItems(): bool
    {
        if (!empty($this->pickup_photo)) {
            return true;
        }

        if (is_array($this->multi_stops)) {
            foreach ($this->multi_stops as $stop) {
                if (!empty($stop['photo']) || ($stop['status'] ?? '') === 'completed') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Cek apakah jastiper sudah mulai berangkat/mengambil barang (klik "Ambil Barang").
     */
    public function hasStartedPickup(): bool
    {
        if ($this->pickup_started_at !== null) {
            return true;
        }

        if (is_array($this->multi_stops)) {
            foreach ($this->multi_stops as $stop) {
                if (!empty($stop['started_at']) || in_array($stop['status'] ?? '', ['menuju_lokasi', 'otw_belanja', 'completed'])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Rincian alokasi ongkir per item pesanan (berguna untuk multi-stop atau single-stop).
     * Jika ada pembatalan / kendala pada salah satu item / toko, alokasi ongkir item tersebut
     * sudah terhitung secara transparan.
     *
     * @return array<int, array{fare: float, stop_number: int, store_name: string|null}>
     */
    public function getItemDeliveryFareBreakdown(): array
    {
        $items = $this->orderItems ?? $this->items;
        if (!$items || $items->isEmpty()) {
            return [];
        }

        $baseFare = (float) ($this->agreed_fare ?? $this->estimated_fare ?? 0);
        $multiStops = is_array($this->multi_stops) ? $this->multi_stops : [];
        $numStops = count($multiStops);
        $extraStopRate = 3000;
        $multiStopFee = ($numStops > 1) ? ($numStops - 1) * $extraStopRate : 0;
        $totalDelivery = $baseFare + $multiStopFee;

        $result = [];

        if ($numStops > 1) {
            $basePerStop = $baseFare / max(1, $numStops);

            // Mapping item id -> stop index
            $stopItemsMap = [];
            foreach ($multiStops as $sIdx => $st) {
                $stopItemsMap[$sIdx] = [];
            }

            foreach ($items as $item) {
                $matchedStopIdx = null;
                $cleanName = trim(preg_replace('/\[.*?\]/', '', $item->name));

                // 1. Bracket store name: "[Kopi Kenangan - Sidoarjo]"
                if (preg_match('/\[(.*?)\]/', $item->name, $matches)) {
                    $bracketName = trim($matches[1]);
                    foreach ($multiStops as $sIdx => $st) {
                        $stName = $st['name'] ?? '';
                        if (strcasecmp($stName, $bracketName) === 0 || str_contains(strtolower($stName), strtolower($bracketName)) || str_contains(strtolower($bracketName), strtolower($stName))) {
                            $matchedStopIdx = $sIdx;
                            break;
                        }
                    }
                }

                // 2. Stop notes contains item name
                if ($matchedStopIdx === null) {
                    foreach ($multiStops as $sIdx => $st) {
                        $stNotes = $st['notes'] ?? '';
                        if (!empty($stNotes) && (str_contains(strtolower($stNotes), strtolower($cleanName)) || str_contains(strtolower($cleanName), strtolower($stNotes)))) {
                            $matchedStopIdx = $sIdx;
                            break;
                        }
                    }
                }

                // 3. Product merchant name
                if ($matchedStopIdx === null && $item->product?->merchant) {
                    $merchName = $item->product->merchant->name;
                    foreach ($multiStops as $sIdx => $st) {
                        $stName = $st['name'] ?? '';
                        if (strcasecmp($stName, $merchName) === 0 || str_contains(strtolower($stName), strtolower($merchName))) {
                            $matchedStopIdx = $sIdx;
                            break;
                        }
                    }
                }

                // Fallback: default to stop 0
                if ($matchedStopIdx === null) {
                    $matchedStopIdx = 0;
                }

                $stopItemsMap[$matchedStopIdx][] = $item->id;
            }

            // Distribute fare for each stop
            foreach ($multiStops as $sIdx => $st) {
                $stopFare = $basePerStop + ($sIdx > 0 ? $extraStopRate : 0);
                $itemIds = $stopItemsMap[$sIdx] ?? [];
                $itemCount = count($itemIds);

                if ($itemCount > 0) {
                    $perItemFare = round($stopFare / $itemCount);
                    foreach ($itemIds as $id) {
                        $result[$id] = [
                            'fare' => (float) $perItemFare,
                            'stop_number' => $sIdx + 1,
                            'store_name' => $st['name'] ?? ("Stop #" . ($sIdx + 1)),
                        ];
                    }
                }
            }
        } else {
            // Single stop: divide total fare among items
            $count = max(1, $items->count());
            $perItemFare = round($totalDelivery / $count);
            $storeName = $this->merchant?->name ?? null;

            foreach ($items as $item) {
                $result[$item->id] = [
                    'fare' => (float) $perItemFare,
                    'stop_number' => 1,
                    'store_name' => $item->merchant_name ?: $storeName,
                ];
            }
        }

        return $result;
    }
}