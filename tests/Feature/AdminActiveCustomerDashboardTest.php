<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminActiveCustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;
    protected Customer $customerShopping;
    protected Customer $customerOnlineOnly;
    protected Jastiper $jastiper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = Admin::where('email', 'admin@jastipkuy.com')->first();
        $wilayah = Wilayah::first();

        $this->jastiper = Jastiper::first() ?: Jastiper::create([
            'name' => 'Joko Jastip',
            'phone_number' => '089876543210',
            'password' => bcrypt('password123'),
            'wilayah_id' => $wilayah ? $wilayah->id : 1,
            'radius_km' => 10,
            'verification_status' => 'approved',
            'is_available' => true,
            'work_status' => 'tersedia',
        ]);

        // Customer 1: Sedang Belanja
        $this->customerShopping = Customer::create([
            'name' => 'Siti Belanja',
            'phone_number' => '081233445566',
            'password' => bcrypt('password123'),
            'last_active_at' => now(),
            'is_online' => true,
        ]);
        $this->customerShopping->wallet()->create(['balance' => 150000]);

        Order::create([
            'customer_id' => $this->customerShopping->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->jastiper->wilayah_id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip Martabak Manis Spesial',
            'origin_address' => 'Mall Sidoarjo',
            'destination_address' => 'Perumahan Sidoarjo Indah',
            'recipient_name' => 'Siti Belanja',
            'recipient_phone' => '081233445566',
            'estimated_fare' => 15000,
            'status' => 'diproses',
        ]);

        // Customer 2: On Aja (Standby)
        $this->customerOnlineOnly = Customer::create([
            'name' => 'Budi Standby',
            'phone_number' => '085566778899',
            'password' => bcrypt('password123'),
            'last_active_at' => now()->subMinutes(5),
            'is_online' => true,
        ]);
        $this->customerOnlineOnly->wallet()->create(['balance' => 50000]);
    }

    public function test_admin_dashboard_renders_active_customers_section()
    {
        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Customer Aktif Saat Ini');
        $response->assertSee('Siti Belanja');
        $response->assertSee('Budi Standby');
        $response->assertSee('Sedang Belanja');
        $response->assertSee('On Aja (Standby)');
        $response->assertSee('Titip Martabak Manis Spesial');
    }

    public function test_active_customers_counter_accurately_reflects_status()
    {
        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Total: 2 Customer Aktif');
        $response->assertSee('1 Sedang Belanja');
        $response->assertSee('1 On Aja (Standby)');
    }
}

