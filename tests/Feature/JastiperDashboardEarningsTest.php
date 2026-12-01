<?php

namespace Tests\Feature;

use App\Models\Jastiper;
use App\Models\Komisi;
use App\Models\Order;
use App\Models\Customer;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JastiperDashboardEarningsTest extends TestCase
{
    use RefreshDatabase;

    public function test_jastiper_dashboard_renders_weekly_earnings(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'default_radius_km' => 5,
            'is_active' => true,
        ]);

        $jastiper = Jastiper::create([
            'name' => 'Siti Jastiper',
            'phone_number' => '081234567890',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
            'radius_km' => 5.0,
            'verification_status' => 'approved',
            'work_status' => 'tersedia',
        ]);

        $customer = Customer::create([
            'name' => 'Budi Customer',
            'phone_number' => '081298765432',
            'password' => bcrypt('password'),
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'jastiper_id' => $jastiper->id,
            'wilayah_id' => $wilayah->id,
            'weight_category' => 'ringan',
            'service_type' => 'beli-antar',
            'category' => 'beli-antar',
            'status' => 'selesai',
            'description' => 'Beli Oleh-Oleh Sidoarjo',
            'origin_address' => 'Lippo Plaza Sidoarjo',
            'origin_lat' => -7.4478,
            'origin_lng' => 112.7183,
            'destination_address' => 'Jl. Pahlawan Sidoarjo',
            'destination_lat' => -7.4500,
            'destination_lng' => 112.7150,
            'recipient_name' => 'Budi Customer',
            'recipient_phone' => '081298765432',
            'estimated_fare' => 15000,
            'total_amount' => 50000,
            'paid_amount' => 50000,
        ]);

        Komisi::create([
            'order_id' => $order->id,
            'gross_amount' => 15000,
            'commission_amount' => 1500,
            'commission_percentage' => 10.0,
            'net_amount' => 13500,
            'created_at' => now(),
        ]);

        $res = $this->actingAs($jastiper, 'jastiper')->get(route('jastiper.dashboard'));
        $res->assertOk();
        $res->assertSee('Minggu Ini');
        $res->assertSee('Rp 13.500');
        $res->assertSee('Bulan Ini');
    }

    public function test_jastiper_earnings_page_has_formatted_withdraw_modal(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'default_radius_km' => 5,
            'is_active' => true,
        ]);

        $jastiper = Jastiper::create([
            'name' => 'Siti Jastiper',
            'phone_number' => '081234567890',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
            'radius_km' => 5.0,
            'verification_status' => 'approved',
            'work_status' => 'tersedia',
        ]);

        $res = $this->actingAs($jastiper, 'jastiper')->get(route('jastiper.earnings'));
        $res->assertOk();
        $res->assertSee('formatAmountInput');
        $res->assertSee('Jumlah Nominal (Rp)');
        $res->assertSee('Ketik nominal, titik ribuan otomatis tertata.');
        $res->assertSee('items-center justify-center');
    }

    public function test_jastiper_earnings_page_has_realtime_polling_and_visibilitychange(): void
    {
        $wilayah = Wilayah::first();

        $jastiper = Jastiper::create([
            'name' => 'Siti Jastiper 2',
            'phone_number' => '081234567899',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
            'radius_km' => 5.0,
            'verification_status' => 'approved',
            'work_status' => 'tersedia',
        ]);

        $res = $this->actingAs($jastiper, 'jastiper')->get(route('jastiper.earnings'));
        $res->assertOk();
        $res->assertSee('pollTimer = setInterval', false);
        $res->assertSee('visibilitychange');
        $res->assertSee('DISETUJUI oleh Admin');
        $res->assertSee('DITOLAK:');
    }
}
