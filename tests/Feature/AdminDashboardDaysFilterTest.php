<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Customer;
use App\Models\Jastiper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardDaysFilterTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
        $this->admin = Admin::where('email', 'admin@jastipkuy.com')->first();
    }

    public function test_admin_dashboard_defaults_to_today(): void
    {
        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertViewHas('days');
        $response->assertViewHas('daysLabel');
        $response->assertSee('Rentang Waktu Analisis:');
        $response->assertSee('Hari Ini');
    }

    public function test_admin_dashboard_with_preset_days(): void
    {
        // Test 7 days
        $response7 = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['days' => '7']));
        $response7->assertStatus(200);
        $response7->assertViewHas('days', '7');
        $response7->assertViewHas('daysLabel', '7 Hari Terakhir');
        $response7->assertSee('7 Hari Terakhir');

        // Test 30 days
        $response30 = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['days' => '30']));
        $response30->assertStatus(200);
        $response30->assertViewHas('days', '30');
        $response30->assertViewHas('daysLabel', '30 Hari Terakhir');
        $response30->assertSee('30 Hari Terakhir');

        // Test all time
        $responseAll = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['days' => 'all']));
        $responseAll->assertStatus(200);
        $responseAll->assertViewHas('days', 'all');
        $responseAll->assertViewHas('daysLabel', 'Semua Riwayat (All-Time)');
        $responseAll->assertSee('Semua Riwayat (All-Time)');
    }

    public function test_admin_dashboard_with_custom_numeric_days(): void
    {
        // Custom 10 days
        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['days' => '10']));
        $response->assertStatus(200);
        $response->assertViewHas('days', '10');
        $response->assertViewHas('daysLabel', '10 Hari Terakhir');
        $response->assertSee('10 Hari Terakhir');

        // Custom 45 days
        $response45 = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['days' => '45']));
        $response45->assertStatus(200);
        $response45->assertViewHas('days', '45');
        $response45->assertViewHas('daysLabel', '45 Hari Terakhir');
        $response45->assertSee('45 Hari Terakhir');
    }

    public function test_admin_dashboard_backward_compatible_with_date_range(): void
    {
        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['date_range' => 'yesterday']));
        $response->assertStatus(200);
        $response->assertViewHas('days', 'yesterday');
        $response->assertSee('Kemarin');
    }

    public function test_dashboard_includes_insurance_claim_in_cash_out_filters_table_and_includes_merchant_escrow(): void
    {
        $wilayah = \App\Models\Wilayah::first();
        $customer = Customer::create([
            'name' => 'Test Cashflow Customer',
            'phone_number' => '081200009911',
            'password' => bcrypt('password'),
        ]);
        $jastiper = Jastiper::create([
            'name' => 'Test Cashflow Jastiper',
            'phone_number' => '081200009922',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
            'radius_km' => 10,
            'verification_status' => 'approved',
        ]);
        $merchant = \App\Models\Merchant::create([
            'name' => 'Merchant Escrow Test',
            'address' => 'Sidoarjo',
            'type' => 'food',
            'wilayah_id' => $wilayah->id,
            'is_active' => true,
        ]);

        $custWallet = $customer->wallet()->create(['balance' => 10000]);
        $jastiper->wallet()->create(['balance' => -10000]);
        $merchant->wallet()->create(['balance' => 25000]);

        $orderToday = Order::create([
            'customer_id' => $customer->id,
            'jastiper_id' => $jastiper->id,
            'wilayah_id' => $wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Order Asuransi Hari Ini',
            'origin_address' => 'Toko A',
            'destination_address' => 'Rumah A',
            'recipient_name' => 'Cust',
            'recipient_phone' => '081200009911',
            'estimated_fare' => 10000,
            'agreed_fare' => 10000,
            'downpayment_amount' => 10000,
            'status' => 'dibatalkan',
            'insurance_claimed' => true,
            'insurance_claim_amount' => 10000,
        ]);

        \App\Models\Payment::create([
            'order_id' => $orderToday->id,
            'amount' => 10000,
            'method' => 'wallet',
            'status' => 'lunas',
            'verified_at' => now(),
        ]);

        \App\Models\WalletTransaction::create([
            'wallet_id' => $custWallet->id,
            'type' => 'kredit',
            'amount' => 10000,
            'source' => 'asuransi_klaim',
            'reference_order_id' => $orderToday->id,
            'description' => 'Klaim asuransi #1',
        ]);

        $oldOrder = Order::create([
            'customer_id' => $customer->id,
            'wilayah_id' => $wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Order Lama Bulan Lalu',
            'origin_address' => 'Toko Lama',
            'destination_address' => 'Rumah Lama',
            'recipient_name' => 'Cust',
            'recipient_phone' => '081200009911',
            'estimated_fare' => 15000,
            'downpayment_amount' => 55000,
            'status' => 'dibatalkan',
        ]);
        \Illuminate\Support\Facades\DB::table('orders')
            ->where('id', $oldOrder->id)
            ->update(['created_at' => now()->subDays(45)]);

        $expectedEscrow = (float) \App\Models\Wallet::whereIn('owner_role', ['customer', 'jastiper', 'merchant'])->sum('balance');

        // Filter Hari Ini: totalCashIn = 10k, totalCashOut = 10k (asuransi_klaim), netCashFlow = 0, oldOrder tidak tampil di tabel
        $todayResp = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['days' => 'today']));
        $todayResp->assertOk();
        $todayResp->assertViewHas('totalCashIn', 10000.0);
        $todayResp->assertViewHas('totalInsuranceClaim', 10000.0);
        $todayResp->assertViewHas('totalCashOut', 10000.0);
        $todayResp->assertViewHas('netCashFlow', 0.0);
        $todayResp->assertViewHas('merchantEscrowBalance', 25000.0);
        $todayResp->assertViewHas('totalEscrowBalance', $expectedEscrow);
        $todayResp->assertSee('Impas / Seimbang');
        $todayResp->assertSee('Klaim Asuransi (1x):');
        $todayResp->assertDontSee('Order Lama Bulan Lalu');

        // Filter Semua Riwayat: oldOrder muncul di tabel dengan total transaksi Rp 55.000 & ongkir Rp 15.000
        $allResp = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard', ['days' => 'all']));
        $allResp->assertOk();
        $allResp->assertSee('Rp 55.000');
        $allResp->assertSee('Ongkir: Rp 15.000');
    }
}
