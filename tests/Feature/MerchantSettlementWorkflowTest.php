<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\Wilayah;
use App\Services\KomisiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantSettlementWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;
    protected Merchant $activeMerchant;
    protected Merchant $unconfiguredMerchant;
    protected Customer $customer;
    protected Jastiper $jastiper;
    protected Wilayah $wilayah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = Admin::where('email', 'admin@jastipkuy.com')->first();
        $this->wilayah = Wilayah::first();

        // Merchant Case 1: SUDAH AKTIF / DISETEL
        $this->activeMerchant = Merchant::create([
            'name' => 'Kopi Kenangan Resmi',
            'email' => 'kenangan@merchant.test',
            'password' => bcrypt('password123'),
            'phone_number' => '08129998881',
            'type' => 'food',
            'address' => 'Jl. Soekarno Hatta No. 1, Malang',
            'latitude' => -7.9421,
            'longitude' => 112.6178,
            'is_active' => true,
        ]);

        // Merchant Case 2: TOKO BARU / BELUM DISETEL / BELUM AKTIF
        $this->unconfiguredMerchant = Merchant::create([
            'name' => 'Warung Pojok Baru (Kustom)',
            'email' => null,
            'password' => null,
            'phone_number' => null,
            'type' => 'food',
            'address' => 'Jl. Mawar No. 4',
            'latitude' => -7.9500,
            'longitude' => 112.6200,
            'is_active' => false,
        ]);

        $this->customer = Customer::create([
            'name' => 'Budi Customer',
            'phone_number' => '081234567890',
            'email' => 'budi@test.com',
            'password' => bcrypt('password'),
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Siti Driver',
            'phone_number' => '081234567899',
            'password' => bcrypt('password'),
            'wilayah_id' => $this->wilayah->id,
            'verification_status' => 'approved',
            'is_available' => true,
            'work_status' => 'tersedia',
            'radius_km' => 10,
        ]);
    }

    public function test_case_1_active_merchant_receives_item_hpp_in_wallet_and_jastiper_only_receives_courier_fare()
    {
        Setting::set('platform_commission_percent', 10);
        Setting::set('merchant_markup_percent', 10);

        // Order dengan ongkir Rp 20.000 dan belanja barang 2x Rp 22.000 (total DP Rp 64.000, HPP Rp 40.000, markup Rp 4.000)
        $order = Order::create([
            'order_number' => 'ORD-CASE1-ACTIVE',
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'merchant_id' => $this->activeMerchant->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'toko-kirim',
            'weight_category' => 'ringan',
            'status' => 'diproses',
            'payment_method' => 'wallet',
            'estimated_fare' => 20000,
            'agreed_fare' => 20000,
            'downpayment_amount' => 64000,
            'merchant_markup_profit' => 4000,
            'destination_address' => 'Jl. Pahlawan No. 5',
            'delivery_address' => 'Jl. Pahlawan No. 5',
            'recipient_name' => 'Budi Customer',
            'recipient_phone' => '081234567890',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'name' => 'Kopi Kenangan Mantan Large',
            'quantity' => 2,
            'hpp_price' => 20000,
            'markup_amount' => 2000,
            'estimated_price' => 22000,
            'actual_price' => 22000,
        ]);

        $this->assertTrue($this->activeMerchant->isConfiguredAndActive());
        $this->assertTrue($order->isCashlessMerchantOrder());

        $jastiperInitialBalance = (float) $this->jastiper->wallet()->firstOrCreate([], ['balance' => 0])->balance;

        // Jalankan penyelesaian transaksi komisi
        $komisiService = app(KomisiService::class);
        $komisi = $komisiService->potongKomisi($order);

        $this->assertNotNull($komisi);
        $this->assertEquals(2000, $komisi->commission_amount);
        $this->assertEquals(4000, $komisi->item_markup_amount);

        // 1. Nominal harga barang HPP (Rp 40.000) MASUK KE DOMPET MERCHANT
        $merchantWallet = $this->activeMerchant->wallet()->first();
        $this->assertNotNull($merchantWallet);
        $this->assertEquals(40000, (float) $merchantWallet->balance);

        $merchantTx = $merchantWallet->transactions()->where('source', 'merchant_sales')->first();
        $this->assertNotNull($merchantTx);
        $this->assertEquals(40000, (float) $merchantTx->amount);
        $this->assertEquals('kredit', $merchantTx->type);
        $this->assertEquals($order->id, $merchantTx->reference_order_id);

        // 2. Jastiper HANYA menerima ONGKIR BERSIH (Rp 20.000 - Rp 2.000 komisi = Rp 18.000)
        // Jastiper TIDAK menalangi uang dan TIDAK mendapat reimbursement barang
        $jastiperFinalBalance = (float) $this->jastiper->wallet->fresh()->balance;
        $this->assertEquals($jastiperInitialBalance + 18000, $jastiperFinalBalance);

        // Pastikan tidak ada transaksi item_reimbursement pada jastiper
        $hasReimbursement = $this->jastiper->wallet->transactions()->where('source', 'item_reimbursement')->exists();
        $this->assertFalse($hasReimbursement);
    }

    public function test_case_2_unconfigured_merchant_order_reimburses_jastiper_cash_talangan()
    {
        Setting::set('platform_commission_percent', 10);
        Setting::set('merchant_markup_percent', 10);

        // Order pada toko belum disetel (Case 2: Toko Baru, ada talangan dari jastiper)
        $order = Order::create([
            'order_number' => 'ORD-CASE2-UNCONFIGURED',
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'merchant_id' => $this->unconfiguredMerchant->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'status' => 'diproses',
            'payment_method' => 'wallet',
            'estimated_fare' => 20000,
            'agreed_fare' => 20000,
            'downpayment_amount' => 64000,
            'merchant_markup_profit' => 4000,
            'destination_address' => 'Jl. Pahlawan No. 5',
            'delivery_address' => 'Jl. Pahlawan No. 5',
            'recipient_name' => 'Budi Customer',
            'recipient_phone' => '081234567890',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'name' => 'Menu Warung Pojok',
            'quantity' => 2,
            'hpp_price' => 20000,
            'markup_amount' => 2000,
            'estimated_price' => 22000,
            'actual_price' => 22000,
        ]);

        $this->assertFalse($this->unconfiguredMerchant->isConfiguredAndActive());
        $this->assertFalse($order->isCashlessMerchantOrder());

        $jastiperInitialBalance = (float) $this->jastiper->wallet()->firstOrCreate([], ['balance' => 0])->balance;

        // Jalankan penyelesaian transaksi
        $komisiService = app(KomisiService::class);
        $komisi = $komisiService->potongKomisi($order);

        $this->assertNotNull($komisi);

        // Jastiper MENERIMA:
        // 1. Bersih ongkir: Rp 18.000
        // 2. Penggantian talangan cash belanja (HPP Rp 40.000)
        // Total = Rp 58.000
        $jastiperFinalBalance = (float) $this->jastiper->wallet->fresh()->balance;
        $this->assertEquals($jastiperInitialBalance + 58000, $jastiperFinalBalance);

        $reimbursementTx = $this->jastiper->wallet->transactions()->where('source', 'item_reimbursement')->first();
        $this->assertNotNull($reimbursementTx);
        $this->assertEquals(40000, (float) $reimbursementTx->amount);

        // Dompet toko belum aktif tidak bertambah
        $merchantWallet = $this->unconfiguredMerchant->wallet;
        $this->assertTrue(!$merchantWallet || (float)$merchantWallet->balance === 0.0);
    }

    public function test_merchant_dashboard_shows_wallet_balance_and_sales_transactions()
    {
        $order = Order::create([
            'order_number' => 'ORD-TX-TEST',
            'customer_id' => $this->customer->id,
            'merchant_id' => $this->activeMerchant->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'toko-kirim',
            'weight_category' => 'ringan',
            'status' => 'selesai',
            'payment_method' => 'wallet',
            'estimated_fare' => 15000,
            'agreed_fare' => 15000,
            'destination_address' => 'Jl. Pahlawan No. 5',
            'delivery_address' => 'Jl. Pahlawan No. 5',
            'recipient_name' => 'Budi Customer',
            'recipient_phone' => '081234567890',
        ]);

        // Beri saldo dan transaksi awal pada merchant
        $wallet = $this->activeMerchant->wallet()->firstOrCreate([], ['balance' => 0]);
        app(\App\Services\WalletService::class)->credit(
            $wallet,
            75000,
            'merchant_sales',
            $order->id,
            "Hasil penjualan pesanan #{$order->id} (Kopi Kenangan Resmi)"
        );

        $response = $this->actingAs($this->activeMerchant, 'merchant')->get(route('merchant.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Saldo Aktif Merchant');
        $response->assertSee('Rp75.000');
        $response->assertSee('Riwayat Transaksi Penjualan');
        $response->assertSee("Hasil penjualan pesanan #{$order->id}");
    }

    public function test_admin_merchants_index_shows_total_merchant_balance_and_cashless_badge()
    {
        // Beri saldo pada activeMerchant
        $wallet = $this->activeMerchant->wallet()->firstOrCreate([], ['balance' => 0]);
        app(\App\Services\WalletService::class)->credit($wallet, 120000, 'merchant_sales', null, 'Sales Test');

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.merchants.index'));

        $response->assertStatus(200);
        $response->assertSee('Total Saldo Seluruh Toko');
        $response->assertSee('Rp120.000');
        $response->assertSee('Non-Tunai');
        $response->assertSee('Talangan');
    }

    public function test_admin_can_view_merchant_transaction_history()
    {
        $wallet = $this->activeMerchant->wallet()->firstOrCreate([], ['balance' => 0]);
        app(\App\Services\WalletService::class)->credit($wallet, 50000, 'merchant_sales', null, 'Penjualan menu test');

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.merchants.transactions', $this->activeMerchant->id));

        $response->assertStatus(200);
        $response->assertSee('Riwayat Mutasi Saldo');
        $response->assertSee('Penjualan menu test');
        $response->assertSee('Rp50.000');
    }
}
