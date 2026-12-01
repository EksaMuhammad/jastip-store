<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AwaitingPaymentVisibilityAndCancelTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $wilayah;
    protected Customer $customer;
    protected Jastiper $jastiper;
    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
            'default_radius_km' => 10.0,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'name' => 'Rina Customer',
            'phone_number' => '081244445555',
            'password' => bcrypt('password'),
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Fajar Jastiper',
            'phone_number' => '081266667777',
            'password' => bcrypt('password'),
            'vehicle_plate' => 'W 5555 PY',
            'verification_status' => 'approved',
            'work_status' => Jastiper::STATUS_TERSEDIA,
            'is_available' => true,
            'radius_km' => 5.0,
            'wilayah_id' => $this->wilayah->id,
            'current_lat' => -7.4478,
            'current_lng' => 112.7183,
        ]);

        $this->order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip Mie Gacoan Level 3',
            'origin_address' => 'Mie Gacoan Sidoarjo',
            'destination_address' => 'Perum Magersari',
            'recipient_name' => 'Rina Customer',
            'recipient_phone' => '081244445555',
            'estimated_fare' => 15000,
            'agreed_fare' => 15000,
            'status' => 'menunggu_pembayaran',
        ]);

        Payment::create([
            'order_id' => $this->order->id,
            'amount' => 15000,
            'method' => 'transfer',
            'status' => 'menunggu',
            'payment_deadline' => now()->addMinutes(15),
        ]);
    }

    public function test_jastiper_dashboard_displays_awaiting_payment_order_with_status_banner(): void
    {
        $response = $this->actingAs($this->jastiper, 'jastiper')
            ->get(route('jastiper.dashboard'));

        $response->assertOk();
        $response->assertSee('Order Aktif Anda (1)');
        $response->assertSee('Titip Mie Gacoan Level 3');
        $response->assertSee('Menunggu Pembayaran Customer');
        $response->assertDontSee('Mulai Belanja (Proses)');
    }
}
