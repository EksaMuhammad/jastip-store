<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Wallet;
use App\Models\Wilayah;
use App\Services\OrderExpirationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FullPaymentAndReceiptSettlementTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;
    private Customer $customer;
    private Jastiper $jastiper;
    private Wilayah $wilayah;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->wilayah = Wilayah::firstOrCreate([
            'name' => 'Sidoarjo',
        ], [
            'default_radius_km' => 10,
            'is_active' => true,
        ]);

        $this->admin = Admin::create([
            'name' => 'Admin Test',
            'email' => 'admin-settlement@test.com',
            'password_hash' => bcrypt('password123'),
        ]);

        $this->customer = Customer::create([
            'name' => 'Rina Customer',
            'phone_number' => '081234000001',
            'password' => bcrypt('password123'),
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Andi Jastiper',
            'phone_number' => '081234000002',
            'password' => bcrypt('password123'),
            'wilayah_id' => $this->wilayah->id,
            'radius_km' => 10,
            'verification_status' => 'approved',
            'is_available' => true,
            'work_status' => Jastiper::STATUS_TERSEDIA,
        ]);
    }

    public function test_unregistered_store_custom_form_requires_estimated_item_price_and_cart_charges_100_percent(): void
    {
        $this->actingAs($this->customer, 'customer');

        // Wajib mengisi estimasi harga barang
        Livewire::test('customer.create-order-form')
            ->set('category', 'beli-antar')
            ->set('weight_category', 'ringan')
            ->set('description', 'Titip Beli Martabak Pecenongan')
            ->set('origin_address', 'Kedai Martabak Non Mitra')
            ->set('destination_address', 'Perumahan Citra Indah, Sidoarjo')
            ->set('recipient_name', 'Rina Customer')
            ->set('recipient_phone', '081234000001')
            ->set('distance', 2.0)
            ->call('submitOrder')
            ->assertHasErrors(['estimated_item_price']);

        // Dengan estimasi valid -> masuk cart & checkout full 100%
        $cart = Cart::firstOrCreate(['customer_id' => $this->customer->id]);
        $cart->cartItems()->create([
            'item_type' => 'custom_buy',
            'category' => 'beli-antar',
            'name' => 'Titip Beli Martabak',
            'estimated_price' => 50000,
            'quantity' => 1,
        ]);

        $this->post(route('customer.cart.checkout'), [
            'recipient_name' => 'Rina Customer',
            'recipient_phone' => '081234000001',
            'destination_address' => 'Perumahan Citra Indah, Sidoarjo',
            'destination_lat' => -7.445,
            'destination_lng' => 112.718,
            'delivery_fee' => 12000,
        ])->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals(62000.00, (float) $order->downpayment_amount);
        $this->assertEquals(50000.00, (float) $order->prepaid_items_total);
    }

    public function test_jastiper_tiba_tujuan_for_unregistered_store_requires_two_photos_and_actual_receipt_total(): void
    {
        $order = $this->createUnregisteredInDeliveryOrder(50000, 10000);

        $response = $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.orders.update-status', $order->id), [
                'status' => 'tiba_tujuan',
                'photo' => UploadedFile::fake()->image('delivered.jpg'),
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['receipt_photo', 'actual_items_total']);
    }

    public function test_refund_case_requires_customer_acc_and_refunds_difference_to_customer_wallet(): void
    {
        $order = $this->createUnregisteredInDeliveryOrder(100000, 10000);
        Wallet::firstOrCreate(['owner_role' => 'customer', 'owner_id' => $this->customer->id], ['balance' => 5000]);
        Wallet::firstOrCreate(['owner_role' => 'jastiper', 'owner_id' => $this->jastiper->id], ['balance' => 0]);

        // Jastiper kirim 2 foto (pesanan diantar selesai + nota akhir) dengan nominal nota Rp 75.000 (< Rp 100.000 awal)
        $updateResp = $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.orders.update-status', $order->id), [
                'status' => 'tiba_tujuan',
                'photo' => UploadedFile::fake()->image('delivered.jpg'),
                'receipt_photo' => UploadedFile::fake()->image('nota.jpg'),
                'actual_items_total' => 75000,
            ]);

        $updateResp->assertStatus(200);
        $order->refresh();

        $this->assertEquals('tiba_tujuan', $order->status);
        $this->assertNotNull($order->delivery_photo);
        $this->assertNotNull($order->receipt_photo);
        $this->assertEquals(75000.00, (float) $order->actual_items_total);
        $this->assertEquals(-25000.00, (float) $order->price_difference);
        $this->assertEquals('refund', $order->settlement_type);
        $this->assertEquals('pending', $order->customer_settlement_status);

        // Jastiper tidak bisa langsung bypass completeOrder sebelum customer ACC nota
        $bypassResp = $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.orders.complete', $order->id));
        $bypassResp->assertStatus(409);

        // Customer melakukan ACC Nota & Konfirmasi Selesai
        $confirmResp = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.orders.confirmation', $order->id), [
                'settlement_action' => 'approve',
            ]);
        $confirmResp->assertStatus(200);

        $order->refresh();
        $this->assertEquals('selesai', $order->status);
        $this->assertEquals('approved', $order->customer_settlement_status);
        $this->assertNotNull($order->customer_settlement_at);

        // Customer menerima refund Rp 25.000 ke dompet (5.000 + 25.000 = 30.000)
        $custWallet = Wallet::where('owner_role', 'customer')->where('owner_id', $this->customer->id)->first();
        $this->assertEquals(30000.00, (float) $custWallet->balance);

        // Jastiper diganti sesuai nota aktual (75.000 + net ongkir), tidak menerima Rp 100.000 penuh
        $jastipWallet = Wallet::where('owner_role', 'jastiper')->where('owner_id', $this->jastiper->id)->first();
        $this->assertGreaterThan(75000.00, (float) $jastipWallet->balance);
        $this->assertLessThan(90000.00, (float) $jastipWallet->balance);
    }

    public function test_cash_addition_case_shows_in_admin_mutations_and_records_cash_amount(): void
    {
        $order = $this->createUnregisteredInDeliveryOrder(50000, 10000);

        // Nota akhir Rp 68.000 (> Rp 50.000 estimasi awal) -> selisih cash Rp 18.000
        $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.orders.update-status', $order->id), [
                'status' => 'tiba_tujuan',
                'photo' => UploadedFile::fake()->image('delivered.jpg'),
                'receipt_photo' => UploadedFile::fake()->image('nota-lebih.jpg'),
                'actual_items_total' => 68000,
            ])->assertStatus(200);

        $order->refresh();
        $this->assertEquals(18000.00, (float) $order->price_difference);
        $this->assertEquals('cash_addition', $order->settlement_type);
        $this->assertEquals(18000.00, (float) $order->cash_amount);
        $this->assertEquals('pending', $order->customer_settlement_status);

        // Customer ACC nota
        $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.orders.confirmation', $order->id), [
                'settlement_action' => 'approve',
            ])->assertStatus(200);

        // Tampil di daftar penyesuaian & selisih nota admin mutasi
        $adminResp = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.mutations.index'));
        $adminResp->assertStatus(200);
        $adminResp->assertSee('Selisih Nota Akhir Toko Non-Mitra');
        $adminResp->assertSee('Penambahan Cash +Rp 18.000');
    }

    public function test_customer_reject_disputes_settlement_and_blocks_auto_complete(): void
    {
        $order = $this->createUnregisteredInDeliveryOrder(50000, 10000);

        $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.orders.update-status', $order->id), [
                'status' => 'tiba_tujuan',
                'photo' => UploadedFile::fake()->image('delivered.jpg'),
                'receipt_photo' => UploadedFile::fake()->image('nota-ngawur.jpg'),
                'actual_items_total' => 95000,
            ])->assertStatus(200);

        $rejectResp = $this->actingAs($this->customer, 'customer')
            ->post(route('customer.orders.confirmation', $order->id), [
                'settlement_action' => 'reject',
            ]);

        $rejectResp->assertRedirect(route('customer.orders.report', $order->id));

        $order->refresh();
        $this->assertEquals('disputed', $order->customer_settlement_status);
        $this->assertEquals('tiba_tujuan', $order->status);

        // Simulasikan delivery_time > 24 jam yang lalu; auto-complete tidak boleh menyelesaikan order disputed
        $order->update(['delivery_time' => now()->subHours(26)]);
        $completedCount = app(OrderExpirationService::class)->autoCompleteDeliveredOrders();

        $this->assertEquals(0, $completedCount);
        $this->assertEquals('tiba_tujuan', $order->fresh()->status);
    }

    private function createUnregisteredInDeliveryOrder(float $itemPrice, float $fare): Order
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip Beli Warung Non-Mitra',
            'origin_address' => 'Warung Non-Mitra Sidoarjo',
            'destination_address' => 'Jl. Majapahit No. 10, Sidoarjo',
            'recipient_name' => 'Rina Customer',
            'recipient_phone' => '081234000001',
            'estimated_fare' => $fare,
            'agreed_fare' => $fare,
            'estimated_item_price' => $itemPrice,
            'downpayment_amount' => $itemPrice + $fare,
            'status' => 'menuju_tujuan',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => null,
            'name' => '[Titip Beli] Paket Makanan',
            'estimated_price' => $itemPrice,
            'quantity' => 1,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'amount' => $itemPrice + $fare,
            'method' => 'wallet',
            'status' => 'lunas',
            'verified_at' => now(),
        ]);

        return $order;
    }
}
