<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Wilayah;
use App\Services\OrderExpirationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderProcessingExpirationTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $wilayah;
    protected Customer $customer;
    protected Jastiper $jastiper;
    protected Merchant $merchant;
    protected Product $product;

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
            'name' => 'Budi Customer',
            'phone_number' => '081234567890',
            'password' => bcrypt('password123'),
            'is_verified' => true,
            'wilayah_id' => $this->wilayah->id,
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Eko Prasetyo',
            'phone_number' => '081234568004',
            'password' => bcrypt('password123'),
            'vehicle_plate' => 'W 5678 CD',
            'verification_status' => 'approved',
            'work_status' => Jastiper::STATUS_STANDBY,
            'is_available' => true,
            'radius_km' => 5.0,
            'wilayah_id' => $this->wilayah->id,
        ]);

        $this->merchant = Merchant::create([
            'name' => 'Indomaret Point',
            'email' => 'point@example.com',
            'password' => bcrypt('secret123'),
            'phone_number' => '081299991111',
            'type' => 'mart',
            'address' => 'Jl. A. Yani, Sidoarjo',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'merchant_id' => $this->merchant->id,
            'name' => 'Kopi Mantan',
            'description' => 'Kopi susu gula aren',
            'estimated_price' => 20000,
            'discount_price' => 20000,
            'is_available' => true,
        ]);
    }

    private function createProcessingOrder(int $minutesAgo = 0, float $paidAmount = 32000): Order
    {
        $time = now()->subMinutes($minutesAgo);

        $order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'merchant_id' => $this->merchant->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip Kopi Mantan',
            'origin_address' => 'Jl. A. Yani, Sidoarjo',
            'destination_address' => 'Jl. Pahlawan, Sidoarjo',
            'recipient_name' => 'Budi Customer',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 10000,
            'agreed_fare' => 10000,
            'total_amount' => 20000,
            'status' => 'diproses',
        ]);

        Payment::create([
            'order_id' => $order->id,
            'method' => 'wallet',
            'channel' => 'wallet',
            'amount' => $paidAmount,
            'status' => 'lunas',
            'verified_at' => $time,
        ]);

        $order->timestamps = false;
        $order->created_at = $time;
        $order->updated_at = $time;
        $order->saveQuietly();

        return $order;
    }

    public function test_stale_processing_order_over_1_hour_auto_cancels_and_refunds_100_percent(): void
    {
        $order = $this->createProcessingOrder(65, 32000);

        $service = app(OrderExpirationService::class);
        $cancelledCount = $service->expireStaleProcessingOrders(60);

        $this->assertEquals(1, $cancelledCount);

        $order->refresh();
        $this->assertEquals('dibatalkan', $order->status);
        $this->assertEquals('system', $order->cancelled_by_role);
        $this->assertStringContainsString('Batas waktu persiapan belanja (60 menit) telah terlampaui', $order->cancellation_reason);

        // Customer wallet received 100% refund (32,000)
        $this->customer->refresh();
        $this->assertEquals(32000, $this->customer->wallet->balance);

        // Jastiper is freed to tersedia
        $this->jastiper->refresh();
        $this->assertEquals(Jastiper::STATUS_TERSEDIA, $this->jastiper->work_status);
    }

    public function test_stale_processing_order_detects_offline_jastiper_in_reason(): void
    {
        // Jastiper is offline
        $this->jastiper->setWorkStatus(Jastiper::STATUS_OFFLINE);
        $this->jastiper->save();

        $order = $this->createProcessingOrder(65, 32000);

        $service = app(OrderExpirationService::class);
        $service->expireStaleProcessingOrders(60);

        $order->refresh();
        $this->assertEquals('dibatalkan', $order->status);
        $this->assertStringContainsString('terdeteksi offline', $order->cancellation_reason);
    }

    public function test_processing_order_under_1_hour_is_not_cancelled(): void
    {
        $order = $this->createProcessingOrder(10, 32000);

        $service = app(OrderExpirationService::class);
        $cancelledCount = $service->expireStaleProcessingOrders(60);

        $this->assertEquals(0, $cancelledCount);

        $order->refresh();
        $this->assertEquals('diproses', $order->status);
    }

    public function test_customer_active_feed_and_order_show_auto_cancels_stale_processing_order_on_the_fly(): void
    {
        $order = $this->createProcessingOrder(75, 12000);

        // Accessing active-feed on-the-fly triggers expiration
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.active-feed'));

        $response->assertOk();
        $order->refresh();
        $this->assertEquals('dibatalkan', $order->status);

        // Showing order details on-the-fly also reflects cancelled status
        $showResponse = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $order->id));

        $showResponse->assertOk();
        $showResponse->assertSee('Batas Waktu Habis');
        $showResponse->assertSee('Dana refund telah dikembalikan');
    }

    public function test_artisan_command_expire_processing_orders(): void
    {
        $order = $this->createProcessingOrder(90, 12000);

        $this->artisan('orders:expire-processing --minutes=60')
            ->expectsOutputToContain('1 pesanan diproses dibatalkan otomatis dan direfund')
            ->assertExitCode(0);

        $order->refresh();
        $this->assertEquals('dibatalkan', $order->status);
    }

    public function test_auto_complete_delivered_orders_after_24_hours(): void
    {
        $order = $this->createProcessingOrder(1500, 32000);
        $order->update([
            'status' => 'tiba_tujuan',
            'delivery_time' => now()->subHours(25),
        ]);

        $service = app(OrderExpirationService::class);
        $completedCount = $service->autoCompleteDeliveredOrders(24);

        $this->assertEquals(1, $completedCount);

        $order->refresh();
        $this->assertEquals('selesai', $order->status);
    }

    public function test_customer_confirm_delivery_completes_order_smoothly(): void
    {
        $order = $this->createProcessingOrder(10, 32000);
        $order->update([
            'status' => 'tiba_tujuan',
            'delivery_time' => now()->subMinutes(5),
        ]);

        $response = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.orders.confirmation', $order->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $order->refresh();
        $this->assertEquals('selesai', $order->status);
    }
}
