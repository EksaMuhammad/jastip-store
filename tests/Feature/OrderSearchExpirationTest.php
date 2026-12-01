<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Wilayah;
use App\Services\OrderExpirationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrderSearchExpirationTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;
    protected Jastiper $jastiper;
    protected Wilayah $wilayah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed');

        $this->wilayah = Wilayah::first();

        $this->customer = Customer::create([
            'phone_number' => '081234567890',
            'name' => 'Budi Customer',
        ]);

        $this->jastiper = Jastiper::create([
            'phone_number' => '082345678901',
            'name' => 'Joko Jastiper',
            'verification_status' => 'approved',
            'wilayah_id' => $this->wilayah->id,
            'current_lat' => -7.2575,
            'current_lng' => 112.7521,
            'radius_km' => 10.0,
            'is_available' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createSearchingOrder(string $status = 'menunggu_tawaran', int $minutesAgo = 0): Order
    {
        $time = now()->subMinutes($minutesAgo);

        $order = Order::create([
            'customer_id' => $this->customer->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip beli martabak manis',
            'destination_address' => 'Jl. Ketintang Baru No. 12, Surabaya',
            'destination_lat' => -7.2600,
            'destination_lng' => 112.7500,
            'recipient_name' => 'Budi Customer',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 20000,
            'status' => $status,
            'created_at' => $time,
            'updated_at' => $time,
        ]);

        // Pastikan updated_at dan created_at sesuai waktu simulasi
        $order->timestamps = false;
        $order->created_at = $time;
        $order->updated_at = $time;
        $order->saveQuietly();

        return $order;
    }

    public function test_command_orders_expire_unmatched_membatalkan_order_pencarian_yang_lewat_1_jam()
    {
        // Buat order yang sudah mencari selama 65 menit
        $order = $this->createSearchingOrder('menunggu_tawaran', 65);

        $this->artisan('orders:expire-unmatched')
            ->expectsOutputToContain('1 pesanan dibatalkan otomatis')
            ->assertExitCode(0);

        $order->refresh();

        $this->assertEquals('dibatalkan', $order->status);
        $this->assertEquals('system', $order->cancelled_by_role);
        $this->assertNull($order->cancelled_by_id);
        $this->assertStringContainsString('Batas waktu pencarian jastiper telah habis', $order->cancellation_reason);
    }

    public function test_order_pencarian_yang_belum_lewat_batas_waktu_tidak_dibatalkan()
    {
        // Order baru dibuat 30 menit yang lalu (masih dalam batas 60 menit)
        $order = $this->createSearchingOrder('menunggu_tawaran', 30);

        $this->artisan('orders:expire-unmatched')
            ->expectsOutputToContain('0 pesanan dibatalkan otomatis')
            ->assertExitCode(0);

        $order->refresh();

        $this->assertEquals('menunggu_tawaran', $order->status);
        $this->assertNull($order->cancelled_by_role);
    }

    public function test_memperluas_radius_memperpanjang_waktu_pencarian_sehingga_tidak_langsung_batal()
    {
        // Order dibuat 50 menit yang lalu
        $order = $this->createSearchingOrder('menunggu_tawaran', 50);

        // Customer memperluas radius pencarian sekarang (updated_at di-touch)
        $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.orders.expand-radius', $order->id))
            ->assertOk()
            ->assertJson(['success' => true]);

        // Majukan waktu 20 menit (total 70 menit dari created_at, tapi baru 20 menit dari expand-radius)
        $this->travel(20)->minutes();

        $this->artisan('orders:expire-unmatched')
            ->expectsOutputToContain('0 pesanan dibatalkan otomatis')
            ->assertExitCode(0);

        $order->refresh();
        $this->assertEquals('menunggu_tawaran', $order->status);

        // Setelah bertambah lagi 45 menit (total 65 menit sejak diperluas), baru akan expired
        $this->travel(45)->minutes();

        $this->artisan('orders:expire-unmatched')
            ->expectsOutputToContain('1 pesanan dibatalkan otomatis')
            ->assertExitCode(0);

        $order->refresh();
        $this->assertEquals('dibatalkan', $order->status);
        $this->assertEquals('system', $order->cancelled_by_role);
    }

    public function test_tawaran_pending_otomatis_ditolak_saat_order_kedaluwarsa()
    {
        $order = $this->createSearchingOrder('ada_tawaran', 65);

        $offer = Offer::create([
            'order_id' => $order->id,
            'jastiper_id' => $this->jastiper->id,
            'offered_price' => 25000,
            'status' => 'pending',
        ]);

        $this->artisan('orders:expire-unmatched')->assertExitCode(0);

        $order->refresh();
        $offer->refresh();

        $this->assertEquals('dibatalkan', $order->status);
        $this->assertEquals('rejected', $offer->status);
    }

    public function test_scheduler_menjalankan_orders_expire_unmatched_lewat_schedule_run()
    {
        $order = $this->createSearchingOrder('menunggu_tawaran', 61);

        $this->artisan('schedule:run')->assertExitCode(0);

        $order->refresh();

        $this->assertEquals('dibatalkan', $order->status);
        $this->assertEquals('system', $order->cancelled_by_role);
    }

    public function test_customer_active_feed_dan_order_detail_otomatis_batalkan_order_expired()
    {
        $order = $this->createSearchingOrder('menunggu_tawaran', 65);

        // Halaman detail order akan auto-cancel secara lazy
        $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $order->id))
            ->assertOk()
            ->assertSee('Batas Waktu Habis')
            ->assertSee('Pencarian Jastiper Kedaluwarsa');

        $order->refresh();
        $this->assertEquals('dibatalkan', $order->status);
        $this->assertEquals('system', $order->cancelled_by_role);
    }

    public function test_active_feed_mengembalikan_sisa_waktu_pencarian()
    {
        $order = $this->createSearchingOrder('menunggu_tawaran', 10);

        $response = $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.orders.active-feed'))
            ->assertOk();

        $orderData = collect($response->json('orders'))->firstWhere('id', $order->id);

        $this->assertNotNull($orderData);
        $this->assertArrayHasKey('search_remaining_seconds', $orderData);
        $this->assertArrayHasKey('search_remaining_minutes', $orderData);
        $this->assertEquals(60, $orderData['search_timeout_minutes']);
        // 60 menit - 10 menit = ~50 menit tersisa
        $this->assertGreaterThanOrEqual(48, $orderData['search_remaining_minutes']);
        $this->assertLessThanOrEqual(51, $orderData['search_remaining_minutes']);
    }
}

