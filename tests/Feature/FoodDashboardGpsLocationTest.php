<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoodDashboardGpsLocationTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = Customer::create([
            'name' => 'Acis Customer',
            'phone_number' => '081277778888',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_food_dashboard_does_not_default_to_hardcoded_malang_when_no_gps_yet(): void
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.food'));

        $response->assertOk();
        $response->assertDontSee('Malang, Jawa Timur');
        $response->assertSee('Mendeteksi Lokasi GPS...');
    }

    public function test_posting_gps_coordinates_detects_exact_kecamatan_and_city_in_session(): void
    {
        // Koordinat Kecamatan Wonoayu, Sidoarjo
        $res = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.location.update'), [
                'lat' => -7.4428,
                'lng' => 112.6175,
            ]);

        $res->assertOk();
        $res->assertJson([
            'success' => true,
            'kecamatan' => 'Kecamatan Wonoayu',
            'city' => 'Sidoarjo',
            'location' => 'Kecamatan Wonoayu, Sidoarjo',
        ]);

        $foodPage = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.food'));

        $foodPage->assertOk();
        $foodPage->assertSee('Kecamatan Wonoayu, Sidoarjo');
        $foodPage->assertDontSee('Malang, Jawa Timur');
    }

    public function test_food_dashboard_with_sidoarjo_coords_shows_kecamatan_and_sorts_nearest_merchant_first(): void
    {
        $malangMerchant = Merchant::create([
            'name' => 'Bakso Malang Jauh',
            'type' => 'food',
            'address' => 'Jl. Ijen, Malang',
            'latitude' => -7.9780,
            'longitude' => 112.6290,
            'is_active' => true,
        ]);

        $sidoarjoMerchant = Merchant::create([
            'name' => 'Warung Sidoarjo Dekat',
            'type' => 'food',
            'address' => 'Alun-alun Sidoarjo',
            'latitude' => -7.4480,
            'longitude' => 112.7185,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.food', [
                'lat' => -7.4478,
                'lng' => 112.7183,
            ]));

        $response->assertOk();
        $response->assertSee('Kecamatan Sidoarjo, Sidoarjo');
        $response->assertSeeInOrder(['Warung Sidoarjo Dekat', 'Bakso Malang Jauh']);
    }

    public function test_posting_surabaya_gps_coordinates_detects_rungkut_surabaya(): void
    {
        $res = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.location.update'), [
                'lat' => -7.3180,
                'lng' => 112.7820,
            ]);

        $res->assertOk();
        $res->assertJson([
            'success' => true,
            'kecamatan' => 'Kecamatan Rungkut',
            'city' => 'Surabaya',
            'location' => 'Kecamatan Rungkut, Surabaya',
        ]);
    }

    public function test_updating_location_by_quick_city_without_gps_sets_session_and_coordinates(): void
    {
        $res = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.location.update'), [
                'city' => 'Malang',
            ]);

        $res->assertOk();
        $res->assertJson([
            'success' => true,
            'city' => 'Malang',
            'location' => 'Kota Malang, Jawa Timur',
        ]);
        $this->assertEquals(-7.9839, session('customer_lat'));
        $this->assertEquals(112.6214, session('customer_lng'));
    }

    public function test_updating_location_by_manual_address_text_resolves_city_and_coordinates(): void
    {
        $res = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.location.update'), [
                'location' => 'Kecamatan Wonoayu, Sidoarjo',
            ]);

        $res->assertOk();
        $res->assertJson([
            'success' => true,
            'city' => 'Sidoarjo',
            'kecamatan' => 'Kecamatan Wonoayu',
        ]);
        $this->assertEquals(-7.4428, session('customer_lat'));
        $this->assertEquals(112.6175, session('customer_lng'));
    }
}

