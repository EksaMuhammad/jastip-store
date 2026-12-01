<?php

namespace Tests\Feature;

use App\Models\Jastiper;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JastiperAutoCheckoutGeofenceTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $wilayah;
    protected Jastiper $jastiper;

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
            'name' => 'Budi Jastiper Geofence',
            'phone_number' => '081234560001',
            'password' => bcrypt('password'),
            'vehicle_plate' => 'W 1111 GF',
            'verification_status' => 'approved',
            'work_status' => 'tersedia',
            'radius_km' => 5.0,
            'wilayah_id' => $this->wilayah->id,
            'current_lat' => -7.4428,
            'current_lng' => 112.6175,
        ]);
    }

    public function test_jastiper_checkin_sets_kecamatan_and_initial_coordinates()
    {
        $response = $this->actingAs($this->jastiper, 'jastiper')
            ->post(route('jastiper.checkin'), [
                'action' => 'checkin',
                'lat' => -7.4428,
                'lng' => 112.6175, // Pusat Wonoayu
                'radius_km' => 5.0,
            ]);

        $response->assertRedirect();
        $this->jastiper->refresh();

        $this->assertEquals('Kecamatan Wonoayu', $this->jastiper->checkin_location);
        $this->assertNotNull($this->jastiper->checked_in_at);
        $this->assertEquals(5.0, (float) $this->jastiper->radius_km);
    }

    public function test_jastiper_remains_checked_in_when_moving_within_kecamatan_radius()
    {
        // Set check-in di Wonoayu
        $this->jastiper->update([
            'checkin_location' => 'Kecamatan Wonoayu',
            'checked_in_at' => now(),
            'radius_km' => 5.0,
            'current_lat' => -7.4428,
            'current_lng' => 112.6175,
        ]);

        // Berpindah sedikit (~1.5 km masih dalam Wonoayu)
        $response = $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.location.update'), [
                'lat' => -7.4480,
                'lng' => 112.6250,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_checked_in' => true,
            'auto_checked_out' => false,
            'checkin_location' => 'Kecamatan Wonoayu',
        ]);

        $this->jastiper->refresh();
        $this->assertEquals('Kecamatan Wonoayu', $this->jastiper->checkin_location);
    }

    public function test_jastiper_automatically_checked_out_when_moving_out_of_kecamatan_radius()
    {
        // Set check-in di Wonoayu (radius 5 km)
        $this->jastiper->update([
            'checkin_location' => 'Kecamatan Wonoayu',
            'checked_in_at' => now(),
            'radius_km' => 5.0,
            'current_lat' => -7.4428,
            'current_lng' => 112.6175,
        ]);

        // Jastiper tiba-tiba jalan/pindah jauh ke Surabaya (Wonokromo, ~20 km dari Wonoayu)
        $response = $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.location.update'), [
                'lat' => -7.2995,
                'lng' => 112.7385,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_checked_in' => false,
            'auto_checked_out' => true,
            'checkin_location' => null,
        ]);
        $response->assertJsonFragment([
            'auto_checked_out' => true,
        ]);

        $this->jastiper->refresh();
        $this->assertNull($this->jastiper->checkin_location);
        $this->assertNull($this->jastiper->checked_in_at);
    }

    public function test_jastiper_order_feed_poll_auto_checks_out_if_distant_coordinates_sent()
    {
        $this->jastiper->update([
            'checkin_location' => 'Kecamatan Wonoayu',
            'checked_in_at' => now(),
            'radius_km' => 5.0,
            'current_lat' => -7.4428,
            'current_lng' => 112.6175,
        ]);

        // Feed poll dengan posisi di luar Wonoayu (e.g. Malang / Dau, ~60 km)
        $response = $this->actingAs($this->jastiper, 'jastiper')
            ->getJson(route('jastiper.orders.feed', [
                'lat' => -7.9420,
                'lng' => 112.5690,
            ]));

        $response->assertStatus(200);
        $response->assertJson([
            'auto_checked_out' => true,
            'checkin_location' => null,
        ]);

        $this->jastiper->refresh();
        $this->assertNull($this->jastiper->checkin_location);
    }

    public function test_visiting_dashboard_automatically_clears_checkin_if_current_location_is_outside_kecamatan()
    {
        // Jastiper tercatat check-in Wonoayu tetapi koordinat saat ini sudah berada di Surabaya
        $this->jastiper->update([
            'checkin_location' => 'Kecamatan Wonoayu',
            'checked_in_at' => now(),
            'radius_km' => 5.0,
            'current_lat' => -7.2995,
            'current_lng' => 112.7385, // Surabaya
        ]);

        $response = $this->actingAs($this->jastiper, 'jastiper')
            ->get(route('jastiper.dashboard'));

        $response->assertStatus(200);
        $response->assertSessionHas('warning');

        $this->jastiper->refresh();
        $this->assertNull($this->jastiper->checkin_location);
    }
}

