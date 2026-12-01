<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JastiperGpsOffAutoCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $wilayah;
    protected Jastiper $jastiper;
    protected Customer $customer;
    protected Admin $admin;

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

        $this->jastiper = Jastiper::create([
            'name' => 'Driver GPS Test',
            'phone_number' => '081234567899',
            'password' => bcrypt('password'),
            'vehicle_plate' => 'W 9999 AA',
            'verification_status' => 'approved',
            'work_status' => 'tersedia',
            'is_available' => true,
            'radius_km' => 5.0,
            'wilayah_id' => $this->wilayah->id,
            'current_lat' => -7.4428,
            'current_lng' => 112.6175,
            'checkin_location' => 'Kecamatan Wonoayu',
            'checked_in_at' => now(),
        ]);

        $this->customer = Customer::create([
            'name' => 'Customer Test',
            'phone_number' => '081299990000',
            'password' => bcrypt('password'),
        ]);

        $this->admin = Admin::create([
            'name' => 'Admin Super',
            'email' => 'admin@jastipkuy.com',
            'password_hash' => bcrypt('password'),
        ]);
    }

    public function test_customer_dashboard_initially_shows_checked_in_jastiper()
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Driver GPS Test');
        $response->assertSee('Kecamatan Wonoayu');
    }

    public function test_turning_off_gps_detaches_checkin_and_sets_offline()
    {
        $this->assertNotNull($this->jastiper->checkin_location);
        $this->assertTrue($this->jastiper->is_available);

        $response = $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.gps-status.update'), [
                'gps_active' => false,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'gps_active' => false,
            'is_checked_in' => false,
            'work_status' => 'offline',
            'auto_checked_out' => true,
            'previous_location' => 'Kecamatan Wonoayu',
        ]);

        $this->jastiper->refresh();
        $this->assertNull($this->jastiper->checkin_location);
        $this->assertNull($this->jastiper->checked_in_at);
        $this->assertEquals('offline', $this->jastiper->work_status);
        $this->assertFalse($this->jastiper->is_available);
    }

    public function test_customer_dashboard_no_longer_shows_jastiper_after_gps_turned_off()
    {
        // Matikan GPS jastiper
        $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.gps-status.update'), [
                'gps_active' => false,
            ]);

        // Customer buka dashboard
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.dashboard'));

        $response->assertStatus(200);
        // Jastiper tidak boleh muncul di daftar check-in aktif
        $response->assertDontSee('Kecamatan Wonoayu');
    }

    public function test_admin_jastipers_list_shows_offline_when_gps_is_off()
    {
        // Matikan GPS
        $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.gps-status.update'), [
                'gps_active' => false,
            ]);

        // Admin pantau daftar jastiper
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.jastipers.index'));

        $response->assertStatus(200);
        $response->assertSee('Driver GPS Test');
        $response->assertSee('Offline');
    }

    public function test_turning_on_gps_restores_online_status_and_updates_coordinates()
    {
        // Awalnya GPS mati
        $this->jastiper->update([
            'work_status' => 'offline',
            'is_available' => false,
            'checkin_location' => null,
            'checked_in_at' => null,
        ]);

        // Nyalakan GPS kembali dengan koordinat baru
        $response = $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.gps-status.update'), [
                'gps_active' => true,
                'lat' => -7.4478,
                'lng' => 112.7183,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'gps_active' => true,
            'work_status' => 'tersedia',
        ]);

        $this->jastiper->refresh();
        $this->assertEquals('tersedia', $this->jastiper->work_status);
        $this->assertTrue($this->jastiper->is_available);
        $this->assertEquals(-7.4478, (float) $this->jastiper->current_lat);
        $this->assertEquals(112.7183, (float) $this->jastiper->current_lng);
    }
}
