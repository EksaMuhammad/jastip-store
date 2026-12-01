<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PushSubscription extends Model
{
    use HasFactory;

    protected $table = 'push_subscriptions';

    protected $fillable = [
        'subscribable_type',
        'subscribable_id',
        'endpoint',
        'endpoint_hash',
        'public_key',
        'auth_token',
        'content_encoding',
        'user_agent',
    ];

    /**
     * Polimorfik relasi ke Customer, Jastiper, Admin, atau Merchant.
     */
    public function subscribable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Hitung SHA-256 hash untuk endpoint.
     */
    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', trim($endpoint));
    }
}

