<?php

namespace Tests\Feature;

use App\Models\Jastiper;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JastiperCityAdaptiveCheckinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
    }

    public function test_jastiper_dashboard_renders_clean_checkin_button(): void
    {
        $wilayahSidoarjo = Wilayah::where('name', 'Sidoarjo')->first() ?? Wilayah::create([
            'id' => 16,
            'name' => 'Sidoarjo',
            'default_radius_km' => 10,
            'is_active' => true
        ]);

        $jastiper = Jastiper::create([
            'phone_number' => '083333333331',
            'name' => 'Sidoarjo Jastiper',
            'verification_status' => 'approved',
            'wilayah_id' => $wilayahSidoarjo->id,
            'current_lat' => -7.4478,
            'current_lng' => 112.7183,
            'radius_km' => 5.0,
            'is_available' => true,
            'work_status' => 'tersedia',
        ]);

        $response = $this->actingAs($jastiper, 'jastiper')->get(route('jastiper.dashboard'));
        $response->assertOk();
        $response->assertSee('Umumkan Check-in');
        $response->assertSee('form-jastiper-checkin');
        $response->assertDontSee('location_select');
        $response->assertDontSee('Pilih Lokasi Populer');
        $response->assertDontSee('id="form-jastiper-checkin" class="space-y-3" x-data', false);
    }

    public function test_checkin_automatically_detects_kecamatan_wonoayu_from_gps_coordinates(): void
    {
        $wilayahMalang = Wilayah::where('name', 'Malang Kota')->first() ?? Wilayah::create([
            'id' => 11,
            'name' => 'Malang Kota',
            'default_radius_km' => 10,
            'is_active' => true
        ]);
        $wilayahSidoarjo = Wilayah::where('name', 'Sidoarjo')->first() ?? Wilayah::create([
            'id' => 16,
            'name' => 'Sidoarjo',
            'default_radius_km' => 10,
            'is_active' => true
        ]);

        $jastiper = Jastiper::create([
            'phone_number' => '083333333339',
            'name' => 'Wonoayu Jastiper',
            'verification_status' => 'approved',
            'wilayah_id' => $wilayahMalang->id,
            'radius_km' => 3.0,
            'is_available' => true,
            'work_status' => 'tersedia',
        ]);

        // Simulasikan klik tombol "Umumkan Check-in" dengan posisi GPS di Wonoayu (-7.4428, 112.6175)
        $response = $this->actingAs($jastiper, 'jastiper')->post(route('jastiper.checkin'), [
            'action' => 'checkin',
            'lat' => -7.4428,
            'lng' => 112.6175,
        ]);

        $response->assertRedirect();
        $jastiper->refresh();

        $this->assertEquals('Kecamatan Wonoayu', $jastiper->checkin_location);
        $this->assertEqualsWithDelta(-7.4428, (float) $jastiper->current_lat, 0.01);
        $this->assertEqualsWithDelta(112.6175, (float) $jastiper->current_lng, 0.01);
        $this->assertEquals(5.0, (float) $jastiper->radius_km);
        $this->assertEquals($wilayahSidoarjo->id, $jastiper->wilayah_id);
    }

    public function test_checkin_automatically_detects_kecamatan_rungkut_from_gps_coordinates(): void
    {
        $wilayahSurabaya = Wilayah::where('name', 'Surabaya Kota')->first() ?? Wilayah::create([
            'id' => 15,
            'name' => 'Surabaya Kota',
            'default_radius_km' => 10,
            'is_active' => true
        ]);

        $jastiper = Jastiper::create([
            'phone_number' => '083333333332',
            'name' => 'Surabaya Jastiper',
            'verification_status' => 'approved',
            'wilayah_id' => $wilayahSurabaya->id,
            'radius_km' => 3.0,
            'is_available' => true,
            'work_status' => 'tersedia',
        ]);

        // Posisi GPS Rungkut Surabaya (-7.3180, 112.7820)
        $response = $this->actingAs($jastiper, 'jastiper')->post(route('jastiper.checkin'), [
            'action' => 'checkin',
            'lat' => -7.3180,
            'lng' => 112.7820,
        ]);

        $response->assertRedirect();
        $jastiper->refresh();

        $this->assertEquals('Kecamatan Rungkut', $jastiper->checkin_location);
        $this->assertEquals(5.0, (float) $jastiper->radius_km);
        $this->assertEquals($wilayahSurabaya->id, $jastiper->wilayah_id);
    }

    public function test_checkin_automatically_detects_from_stored_position_if_gps_empty(): void
    {
        $wilayahMalang = Wilayah::where('name', 'Malang Kota')->first() ?? Wilayah::create([
            'id' => 11,
            'name' => 'Malang Kota',
            'default_radius_km' => 10,
            'is_active' => true
        ]);

        $jastiper = Jastiper::create([
            'phone_number' => '083333333334',
            'name' => 'Malang Jastiper',
            'verification_status' => 'approved',
            'wilayah_id' => $wilayahMalang->id,
            'current_lat' => -7.9445,
            'current_lng' => 112.6180,
            'radius_km' => 3.0,
            'is_available' => true,
            'work_status' => 'tersedia',
        ]);

        // Submit tanpa lat/lng baru
        $response = $this->actingAs($jastiper, 'jastiper')->post(route('jastiper.checkin'), [
            'action' => 'checkin',
        ]);

        $response->assertRedirect();
        $jastiper->refresh();

        $this->assertEquals('Kecamatan Lowokwaru', $jastiper->checkin_location);
        $this->assertEquals(5.0, (float) $jastiper->radius_km);
    }

    public function test_checkin_at_lippo_plaza_sidoarjo_updates_coordinates_and_wilayah(): void
    {
        $wilayahMalang = Wilayah::where('name', 'Malang Kota')->first() ?? Wilayah::create([
            'id' => 11,
            'name' => 'Malang Kota',
            'default_radius_km' => 10,
            'is_active' => true
        ]);
        $wilayahSidoarjo = Wilayah::where('name', 'Sidoarjo')->first() ?? Wilayah::create([
            'id' => 16,
            'name' => 'Sidoarjo',
            'default_radius_km' => 10,
            'is_active' => true
        ]);

        $jastiper = Jastiper::create([
            'phone_number' => '083333333333',
            'name' => 'Test Jastiper',
            'verification_status' => 'approved',
            'wilayah_id' => $wilayahMalang->id,
            'radius_km' => 5.0,
            'is_available' => true,
            'work_status' => 'tersedia',
        ]);

        $response = $this->actingAs($jastiper, 'jastiper')->post(route('jastiper.checkin'), [
            'action' => 'checkin',
            'location_name_select' => 'Lippo Plaza Sidoarjo',
        ]);

        $response->assertRedirect();
        $jastiper->refresh();

        $this->assertEquals('Lippo Plaza Sidoarjo', $jastiper->checkin_location);
        $this->assertEqualsWithDelta(-7.4478, (float) $jastiper->current_lat, 0.001);
        $this->assertEqualsWithDelta(112.7183, (float) $jastiper->current_lng, 0.001);
        $this->assertEquals($wilayahSidoarjo->id, $jastiper->wilayah_id);
    }

    public function test_checkin_at_tunjungan_plaza_surabaya_updates_coordinates_and_wilayah(): void
    {
        $wilayahMalang = Wilayah::where('name', 'Malang Kota')->first() ?? Wilayah::create([
            'id' => 11,
            'name' => 'Malang Kota',
            'default_radius_km' => 10,
            'is_active' => true
        ]);
        $wilayahSurabaya = Wilayah::where('name', 'Surabaya Kota')->first() ?? Wilayah::create([
            'id' => 15,
            'name' => 'Surabaya Kota',
            'default_radius_km' => 10,
            'is_active' => true
        ]);

        $jastiper = Jastiper::create([
            'phone_number' => '083333333335',
            'name' => 'Test Jastiper Surabaya',
            'verification_status' => 'approved',
            'wilayah_id' => $wilayahMalang->id,
            'radius_km' => 5.0,
            'is_available' => true,
            'work_status' => 'tersedia',
        ]);

        $response = $this->actingAs($jastiper, 'jastiper')->post(route('jastiper.checkin'), [
            'action' => 'checkin',
            'location_name_select' => 'Tunjungan Plaza Surabaya',
        ]);

        $response->assertRedirect();
        $jastiper->refresh();

        $this->assertEquals('Tunjungan Plaza Surabaya', $jastiper->checkin_location);
        $this->assertEqualsWithDelta(-7.2625, (float) $jastiper->current_lat, 0.001);
        $this->assertEqualsWithDelta(112.7380, (float) $jastiper->current_lng, 0.001);
        $this->assertEquals($wilayahSurabaya->id, $jastiper->wilayah_id);
    }

    public function test_checkin_in_ponorogo_or_any_indonesian_city_does_not_snap_to_malang_sidoarjo_surabaya(): void
    {
        $wilayahMalang = Wilayah::where('name', 'Malang Kota')->first() ?? Wilayah::create([
            'id' => 11,
            'name' => 'Malang Kota',
            'default_radius_km' => 10,
            'is_active' => true,
        ]);

        $jastiper = Jastiper::create([
            'phone_number' => '083333339999',
            'name' => 'Jastiper Ponorogo',
            'verification_status' => 'approved',
            'wilayah_id' => $wilayahMalang->id,
            'radius_km' => 5.0,
            'is_available' => true,
            'work_status' => 'tersedia',
        ]);

        // GPS Alun-alun Ponorogo (-7.8686, 111.4620)
        $response = $this->actingAs($jastiper, 'jastiper')->post(route('jastiper.checkin'), [
            'action' => 'checkin',
            'lat' => -7.8686,
            'lng' => 111.4620,
        ]);

        $response->assertRedirect();
        $jastiper->refresh();

        $this->assertStringContainsString('Ponorogo', $jastiper->checkin_location);
        $this->assertStringNotContainsString('Malang', $jastiper->checkin_location);
        $this->assertStringNotContainsString('Wonoayu', $jastiper->checkin_location);
        $this->assertEquals('Ponorogo', $jastiper->resolveCheckinCity());
        $this->assertEquals('Ponorogo', $jastiper->wilayah?->name);

        // Pindah masih di area Ponorogo (~3 km) -> tetap check-in
        $this->actingAs($jastiper, 'jastiper')
            ->postJson(route('jastiper.location.update'), [
                'lat' => -7.8850,
                'lng' => 111.4800,
            ])
            ->assertOk()
            ->assertJson([
                'is_checked_in' => true,
                'auto_checked_out' => false,
            ]);

        // Keluar kota jauh ke Malang (~120 km) -> auto-checkout
        $this->actingAs($jastiper, 'jastiper')
            ->postJson(route('jastiper.location.update'), [
                'lat' => -7.9839,
                'lng' => 112.6214,
            ])
            ->assertOk()
            ->assertJson([
                'is_checked_in' => false,
                'auto_checked_out' => true,
            ]);
    }
}
