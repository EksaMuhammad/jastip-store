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
use Tests\TestCase;

class CustomerOrderCancellationTest extends TestCase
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
            'name' => 'Lina Customer',
            'phone_number' => '081211112222',
            'password' => bcrypt('password123'),
            'is_verified' => true,
            'wilayah_id' => $this->wilayah->id,
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Bambang Jastiper',
            'phone_number' => '081233334444',
            'password' => bcrypt('password123'),
            'vehicle_plate' => 'W 1234 AB',
            'verification_status' => 'approved',
            'work_status' => Jastiper::STATUS_TERSEDIA,
            'is_available' => true,
            'radius_km' => 5.0,
            'wilayah_id' => $this->wilayah->id,
            'current_lat' => -7.4478,
            'current_lng' => 112.7183,
        ]);

        $this->merchant = Merchant::create([
            'name' => 'Toko Roti Enak',
            'email' => 'roti@example.com',
            'password' => bcrypt('secret123'),
            'phone_number' => '081999888777',
            'type' => 'food',
            'address' => 'Jl. Pahlawan No. 10, Sidoarjo',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'merchant_id' => $this->merchant->id,
            'name' => 'Roti Coklat Keju',
            'description' => 'Roti manis lezat',
            'estimated_price' => 15000,
            'discount_price' => 15000,
            'is_available' => true,
        ]);
    }

    public function test_active_order_diproses_shows_cancel_button_and_allows_cancellation_with_full_refund(): void
    {
        // Jastiper is on standby (status: diproses, jastiper has NOT yet bought/taken goods)
        $this->jastiper->setWorkStatus(Jastiper::STATUS_STANDBY);
        $this->jastiper->save();

        $order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'merchant_id' => $this->merchant->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip 2 Roti Coklat Keju',
            'origin_address' => 'Jl. Pahlawan No. 10, Sidoarjo',
            'destination_address' => 'Jl. Gajah Mada No. 5, Sidoarjo',
            'recipient_name' => 'Lina Customer',
            'recipient_phone' => '081211112222',
            'estimated_fare' => 10000,
            'agreed_fare' => 10000,
            'total_amount' => 40000,
            'status' => 'diproses',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'name' => 'Roti Coklat Keju',
            'quantity' => 2,
            'estimated_price' => 15000,
            'actual_price' => 15000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'method' => 'transfer',
            'channel' => 'qris',
            'amount' => 42000, // 30k roti + 10k ongkir + 2k layanan
            'status' => 'lunas',
            'verified_at' => now(),
        ]);

        // 1. Visit show page: button Batalkan Pesanan should be rendered
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $order->id));

        $response->assertOk();
        $response->assertSee('Batalkan Pesanan');
        $response->assertSee('Pembatalan hanya dapat dilakukan selagi jastiper belum membeli barang di toko');
        $response->assertSee('Batalkan Pesanan Ini?');
        $response->assertSee('Estimasi Refund Saldo');

        // 2. Perform cancellation
        $cancelResponse = $this->actingAs($this->customer, 'customer')
            ->post(route('customer.orders.cancel', $order->id), [
                'reason' => 'Ada keperluan mendadak',
            ]);

        $cancelResponse->assertRedirect();
        $cancelResponse->assertSessionHas('success');

        // 3. Verify order status and refund
        $order->refresh();
        $this->assertEquals('dibatalkan', $order->status);
        $this->assertEquals('customer', $order->cancelled_by_role);
        $this->assertEquals($this->customer->id, $order->cancelled_by_id);
        $this->assertEquals('Ada keperluan mendadak', $order->cancellation_reason);

        // Jastiper is freed
        $this->jastiper->refresh();
        $this->assertEquals(Jastiper::STATUS_TERSEDIA, $this->jastiper->work_status);

        // Customer wallet received 100% refund (42000)
        $this->customer->refresh();
        $this->assertEquals(42000, $this->customer->wallet->balance);

        // 4. View show page after cancellation: shows refund badge
        $afterCancelResponse = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $order->id));

        $afterCancelResponse->assertOk();
        $afterCancelResponse->assertSee('Pesanan Telah Dibatalkan');
        $afterCancelResponse->assertSee('Dana refund telah dikembalikan ke Saldo Dompet');
        $afterCancelResponse->assertSee('42.000');
    }

    public function test_order_cannot_be_cancelled_once_jastiper_has_taken_bought_goods(): void
    {
        $this->jastiper->setWorkStatus(Jastiper::STATUS_STANDBY);
        $this->jastiper->save();

        $order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'merchant_id' => $this->merchant->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip 2 Roti Coklat Keju',
            'origin_address' => 'Jl. Pahlawan No. 10, Sidoarjo',
            'destination_address' => 'Jl. Gajah Mada No. 5, Sidoarjo',
            'recipient_name' => 'Lina Customer',
            'recipient_phone' => '081211112222',
            'estimated_fare' => 10000,
            'agreed_fare' => 10000,
            'total_amount' => 40000,
            'status' => 'barang_diambil', // Jastiper has already bought/taken the items
        ]);

        Payment::create([
            'order_id' => $order->id,
            'method' => 'transfer',
            'channel' => 'qris',
            'amount' => 42000,
            'status' => 'lunas',
            'verified_at' => now(),
        ]);

        // 1. Visit show page: button Batalkan Pesanan should NOT be shown
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $order->id));

        $response->assertOk();
        $response->assertSee('Barang Sedang Dibeli / Diantar');
        $response->assertSee('Mitra jastiper telah membeli/mengambil barang di toko. Pesanan tidak dapat dibatalkan secara sepihak.');
        $response->assertDontSee('Batalkan Pesanan (Sebelum Dibeli)');

        // 2. Direct POST request to cancel must be rejected
        $cancelResponse = $this->actingAs($this->customer, 'customer')
            ->post(route('customer.orders.cancel', $order->id), [
                'reason' => 'Mau batal aja',
            ]);

        $cancelResponse->assertSessionHas('error', 'Pesanan tidak dapat dibatalkan karena mitra jastiper sudah membeli/mengambil barang di toko. Silakan ajukan komplain jika ada kendala.');

        $order->refresh();
        $this->assertEquals('barang_diambil', $order->status);
    }
}
