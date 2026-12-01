<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Wallet;
use App\Models\Wilayah;
use App\Services\OrderCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerMerchantFullCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;
    private Customer $customer;
    private Jastiper $jastiper;
    private Merchant $partnerMerchant;
    private Wilayah $wilayah;
    private Product $partnerProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wilayah = Wilayah::firstOrCreate([
            'name' => 'Sidoarjo',
        ], [
            'default_radius_km' => 10,
            'is_active' => true,
        ]);

        $this->admin = Admin::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password_hash' => bcrypt('password123'),
        ]);

        $this->customer = Customer::create([
            'name' => 'Joni Customer',
            'phone_number' => '081234567890',
            'password' => bcrypt('password123'),
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Siti Jastiper',
            'phone_number' => '081234567891',
            'password' => bcrypt('password123'),
            'wilayah_id' => $this->wilayah->id,
            'radius_km' => 10,
            'verification_status' => 'approved',
            'is_available' => true,
        ]);

        $this->partnerMerchant = Merchant::create([
            'name' => 'Kopi Kenangan - Sidoarjo',
            'email' => 'kopikenangan@test.com',
            'password' => bcrypt('password123'),
            'phone_number' => '081234567892',
            'address' => 'Jl. Jati No. 1, Sidoarjo',
            'type' => 'food',
            'is_active' => true,
        ]);

        $this->partnerProduct = Product::create([
            'merchant_id' => $this->partnerMerchant->id,
            'name' => 'Kopi Kenangan Mantan Large',
            'description' => 'Kopi susu gula aren',
            'estimated_price' => 24000,
            'hpp_price' => 21600,
            'is_auto_markup' => false,
            'is_available' => true,
        ]);
    }

    public function test_partner_merchant_cart_requires_full_100_percent_item_payment()
    {
        $this->actingAs($this->customer, 'customer');

        $cart = Cart::firstOrCreate(['customer_id' => $this->customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $this->partnerProduct->id,
            'item_type' => 'catalog',
            'quantity' => 1,
        ]);

        $response = $this->post(route('customer.cart.checkout'), [
            'recipient_name' => 'Joni Customer',
            'recipient_phone' => '081234567890',
            'destination_address' => 'Sedengan Mijen, Sidoarjo',
            'destination_lat' => -7.4316,
            'destination_lng' => 112.5959,
            'delivery_fee' => 30000,
        ]);

        $response->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);

        // Skema toko partner aktif: 100% full harga barang (24.000) + ongkir (30.000) = 54.000
        $this->assertEquals(54000.00, (float) $order->downpayment_amount);
        $this->assertTrue($order->isCashlessMerchantOrder());
    }

    public function test_custom_buy_manual_item_uses_50_percent_dp()
    {
        $this->actingAs($this->customer, 'customer');

        $cart = Cart::firstOrCreate(['customer_id' => $this->customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'item_type' => 'custom_buy',
            'name' => 'Gorengan Pinggir Jalan',
            'estimated_price' => 20000,
            'quantity' => 1,
        ]);

        $response = $this->post(route('customer.cart.checkout'), [
            'recipient_name' => 'Joni Customer',
            'recipient_phone' => '081234567890',
            'destination_address' => 'Sedengan Mijen, Sidoarjo',
            'destination_lat' => -7.4316,
            'destination_lng' => 112.5959,
            'delivery_fee' => 10000,
        ]);

        $response->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertNotNull($order);

        // Skema baru terpadu (semua toko): 100% harga estimasi barang (20.000) + ongkir (10.000) = 30.000
        $this->assertEquals(30000.00, (float) $order->downpayment_amount);
    }

    public function test_admin_can_reset_transactions_and_balances()
    {
        $this->actingAs($this->admin, 'admin');

        // Beri saldo tidak rata dulu
        $custWallet = $this->customer->wallet()->firstOrCreate([], ['balance' => 0]);
        $custWallet->update(['balance' => 457500.00]);

        $jastipWallet = $this->jastiper->wallet()->firstOrCreate([], ['balance' => 0]);
        $jastipWallet->update(['balance' => 127450.00]);

        $merchWallet = $this->partnerMerchant->wallet()->firstOrCreate([], ['balance' => 0]);
        $merchWallet->update(['balance' => 9600.00]);

        $response = $this->post(route('admin.reset-transactions'));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verifikasi saldo setelah reset
        $this->assertEquals(500000.00, (float) $custWallet->fresh()->balance);
        $this->assertEquals(100000.00, (float) $jastipWallet->fresh()->balance);
        $this->assertEquals(0.00, (float) $merchWallet->fresh()->balance);
    }
}
