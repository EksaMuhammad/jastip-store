<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JastiperPickupWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $wilayah;
    protected Customer $customer;
    protected Jastiper $jastiper;
    protected Merchant $merchant1;
    protected Merchant $merchant2;
    protected Product $product1;
    protected Product $product2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
            'default_radius_km' => 10.0,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'name' => 'Joni Customer',
            'phone_number' => '081234567890',
            'password' => bcrypt('password123'),
            'is_verified' => true,
            'wilayah_id' => $this->wilayah->id,
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Siti Jastiper',
            'phone_number' => '081234567891',
            'password' => bcrypt('password123'),
            'vehicle_plate' => 'W 9999 JK',
            'verification_status' => 'approved',
            'work_status' => Jastiper::STATUS_STANDBY,
            'is_available' => true,
            'radius_km' => 10.0,
            'wilayah_id' => $this->wilayah->id,
            'current_lat' => -7.4478,
            'current_lng' => 112.7183,
        ]);

        $this->merchant1 = Merchant::create([
            'name' => 'Kopi Kenangan - Sidoarjo',
            'email' => 'kopikenangan@example.com',
            'password' => bcrypt('password123'),
            'phone_number' => '081200000001',
            'type' => 'food',
            'address' => 'Jl. Jati No. 1, Sidoarjo',
            'latitude' => -7.4520,
            'longitude' => 112.7050,
            'is_active' => true,
        ]);

        $this->merchant2 = Merchant::create([
            'name' => 'Bebek Sinjay - Sidoarjo',
            'email' => 'sinjay@example.com',
            'password' => bcrypt('password123'),
            'phone_number' => '081200000002',
            'type' => 'food',
            'address' => 'Jl. Raya Ponti No. 3, Sidoarjo',
            'latitude' => -7.4435,
            'longitude' => 112.7085,
            'is_active' => true,
        ]);

        $this->product1 = Product::create([
            'merchant_id' => $this->merchant1->id,
            'name' => 'Kopi Kenangan Mantan Large',
            'description' => 'Kopi susu gula aren',
            'estimated_price' => 24000,
            'discount_price' => 24000,
            'is_available' => true,
        ]);

        $this->product2 = Product::create([
            'merchant_id' => $this->merchant2->id,
            'name' => 'Paket Bebek Sinjay Sambal Pencit',
            'description' => 'Bebek goreng kremes sambal pencit',
            'estimated_price' => 33000,
            'discount_price' => 33000,
            'is_available' => true,
        ]);
    }

    public function test_customer_can_cancel_menunggu_pembayaran_order_and_sees_cancel_button(): void
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Kopi Kenangan',
            'origin_address' => 'Jl. Jati No. 1',
            'destination_address' => 'Jl. Sedengan Mijen',
            'recipient_name' => 'Joni Customer',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 15000,
            'agreed_fare' => 15000,
            'total_amount' => 24000,
            'status' => 'menunggu_pembayaran',
        ]);

        // Customer dashboard active feed returns is_cancelable = true
        $feedResponse = $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.orders.active-feed'));

        $feedResponse->assertOk();
        $feedOrder = collect($feedResponse->json('orders'))->firstWhere('id', $order->id);
        $this->assertNotNull($feedOrder);
        $this->assertTrue($feedOrder['is_cancelable']);

        // Show page has cancel button
        $showResponse = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $order->id));
        $showResponse->assertOk();
        $showResponse->assertSee('Bayar Sekarang');
        $showResponse->assertSee('Batalkan Pesanan');

        // Customer cancels order
        $cancelResponse = $this->actingAs($this->customer, 'customer')
            ->post(route('customer.orders.cancel', $order->id));

        $order->refresh();
        $this->assertEquals('dibatalkan', $order->status);
        $this->assertEquals('customer', $order->cancelled_by_role);
    }

    public function test_order_details_shows_allocated_delivery_fare_breakdown_per_item(): void
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'multi-stop',
            'weight_category' => 'ringan',
            'description' => 'Kopi Kenangan & Bebek Sinjay',
            'origin_address' => 'Multi-stop Sidoarjo',
            'destination_address' => 'Jl. Sedengan Mijen',
            'recipient_name' => 'Joni Customer',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 40000,
            'agreed_fare' => 40000,
            'status' => 'diproses',
            'multi_stops' => [
                [
                    'stop_number' => 1,
                    'name' => 'Kopi Kenangan - Sidoarjo',
                    'address' => 'Jl. Jati No. 1, Sidoarjo',
                    'notes' => 'Kopi Kenangan Mantan Large (1x)',
                ],
                [
                    'stop_number' => 2,
                    'name' => 'Bebek Sinjay - Sidoarjo',
                    'address' => 'Jl. Raya Ponti No. 3, Sidoarjo',
                    'notes' => 'Paket Bebek Sinjay Sambal Pencit (1x)',
                ],
            ],
        ]);

        $item1 = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product1->id,
            'name' => 'Kopi Kenangan Mantan Large [Kopi Kenangan - Sidoarjo]',
            'quantity' => 1,
            'estimated_price' => 24000,
            'actual_price' => 24000,
        ]);

        $item2 = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product2->id,
            'name' => 'Paket Bebek Sinjay Sambal Pencit [Bebek Sinjay - Sidoarjo]',
            'quantity' => 1,
            'estimated_price' => 33000,
            'actual_price' => 33000,
        ]);

        $breakdown = $order->getItemDeliveryFareBreakdown();
        // Base fare 40.000 / 2 = 20.000 per stop. Stop 2 has +3.000 multi-stop fee.
        $this->assertEquals(20000, $breakdown[$item1->id]['fare']);
        $this->assertEquals(23000, $breakdown[$item2->id]['fare']);

        // Check view rendering
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $order->id));

        $response->assertOk();
        $response->assertSee('Porsi Ongkir: Rp20.000');
        $response->assertSee('Porsi Ongkir: Rp23.000');
        $response->assertSee('Kopi Kenangan - Sidoarjo');
        $response->assertSee('Bebek Sinjay - Sidoarjo');
    }

    public function test_jastiper_pickup_flow_ambil_barang_before_upload_foto_and_cancellation_locking(): void
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'multi-stop',
            'weight_category' => 'ringan',
            'description' => 'Kopi Kenangan & Bebek Sinjay',
            'origin_address' => 'Multi-stop Sidoarjo',
            'destination_address' => 'Jl. Sedengan Mijen',
            'recipient_name' => 'Joni Customer',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 40000,
            'agreed_fare' => 40000,
            'status' => 'diproses',
            'multi_stops' => [
                [
                    'stop_number' => 1,
                    'name' => 'Kopi Kenangan - Sidoarjo',
                    'address' => 'Jl. Jati No. 1, Sidoarjo',
                    'notes' => 'Kopi Kenangan Mantan Large (1x)',
                ],
                [
                    'stop_number' => 2,
                    'name' => 'Bebek Sinjay - Sidoarjo',
                    'address' => 'Jl. Raya Ponti No. 3, Sidoarjo',
                    'notes' => 'Paket Bebek Sinjay Sambal Pencit (1x)',
                ],
            ],
        ]);

        // 1. Initially, Jastiper has not clicked "Ambil Barang"
        $this->assertFalse($order->hasStartedPickup());
        $this->assertFalse($order->hasBoughtItems());

        $jastiperView = $this->actingAs($this->jastiper, 'jastiper')
            ->get(route('jastiper.dashboard'));
        $jastiperView->assertOk();
        $jastiperView->assertSee('Ambil Barang (Menuju Toko Stop #1)');

        // 2. Jastiper clicks "Ambil Barang" for Stop #1
        $startResponse = $this->actingAs($this->jastiper, 'jastiper')
            ->post(route('jastiper.orders.stop.start', [$order->id, 1]));

        $startResponse->assertSessionHas('success');

        $order->refresh();
        $this->assertTrue($order->hasStartedPickup());
        $this->assertEquals('menuju_lokasi', $order->multi_stops[0]['status']);
        $this->assertNotNull($order->pickup_started_at);

        // Jastiper dashboard now shows OTW banner and button to upload photo
        $jastiperView2 = $this->actingAs($this->jastiper, 'jastiper')
            ->get(route('jastiper.dashboard'));
        $jastiperView2->assertOk();
        $jastiperView2->assertSee('Sedang OTW ke Toko');
        $jastiperView2->assertSee('Upload Foto');
        $jastiperView2->assertSee('Selesaikan Stop #1');

        // Because photo has NOT been uploaded, customer CAN still cancel
        $this->assertFalse($order->hasBoughtItems());

        // 3. Jastiper uploads photo and completes Stop #1
        $file = UploadedFile::fake()->image('bukti_kopi.jpg');
        $completeResponse = $this->actingAs($this->jastiper, 'jastiper')
            ->post(route('jastiper.orders.stop.complete', [$order->id, 1]), [
                'photo' => $file,
                'notes' => 'Kopi sudah dibeli',
            ]);

        $completeResponse->assertSessionHas('success');

        $order->refresh();
        $this->assertTrue($order->hasBoughtItems()); // Now locked!
        $this->assertEquals('completed', $order->multi_stops[0]['status']);

        // 4. Now cancellation must be BLOCKED because items were bought
        $cancelAttempt = $this->actingAs($this->customer, 'customer')
            ->post(route('customer.orders.cancel', $order->id));

        $cancelAttempt->assertSessionHas('error', 'Pesanan tidak dapat dibatalkan karena mitra jastiper sudah membeli barang di toko (sudah upload foto bukti pembelian). Silakan ajukan komplain jika ada kendala.');

        $order->refresh();
        $this->assertEquals('diproses', $order->status); // Remains diproses, NOT cancelled
    }
}
