<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SameCityCheckinFilterTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;
    protected Jastiper $jastiperSidoarjo;
    protected Jastiper $jastiperSurabaya;
    protected Jastiper $jastiperMalang;

    protected function setUp(): void
    {
        parent::setUp();

        $wSda = Wilayah::create(['name' => 'Sidoarjo', 'latitude' => -7.4478, 'longitude' => 112.7183, 'default_radius_km' => 10.0, 'is_active' => true]);
        $wSby = Wilayah::create(['name' => 'Surabaya', 'latitude' => -7.2575, 'longitude' => 112.7521, 'default_radius_km' => 10.0, 'is_active' => true]);
        $wMlg = Wilayah::create(['name' => 'Malang', 'latitude' => -7.9839, 'longitude' => 112.6214, 'default_radius_km' => 10.0, 'is_active' => true]);

        $this->customer = Customer::create([
            'name' => 'Customer Kota',
            'phone_number' => '081255551111',
            'password' => bcrypt('password'),
        ]);

        $this->jastiperSidoarjo = Jastiper::create([
            'name' => 'Jastiper Sidoarjo',
            'phone_number' => '081255552222',
            'password' => bcrypt('password'),
            'vehicle_plate' => 'W 1111 SD',
            'verification_status' => 'approved',
            'work_status' => Jastiper::STATUS_TERSEDIA,
            'is_available' => true,
            'radius_km' => 5.0,
            'wilayah_id' => $wSda->id,
            'current_lat' => -7.4428,
            'current_lng' => 112.6175,
            'checkin_location' => 'Kecamatan Wonoayu',
            'checked_in_at' => now(),
        ]);

        $this->jastiperSurabaya = Jastiper::create([
            'name' => 'Jastiper Surabaya',
            'phone_number' => '081255553333',
            'password' => bcrypt('password'),
            'vehicle_plate' => 'L 2222 SB',
            'verification_status' => 'approved',
            'work_status' => Jastiper::STATUS_TERSEDIA,
            'is_available' => true,
            'radius_km' => 5.0,
            'wilayah_id' => $wSby->id,
            'current_lat' => -7.3180,
            'current_lng' => 112.7820,
            'checkin_location' => 'Kecamatan Rungkut',
            'checked_in_at' => now(),
        ]);

        $this->jastiperMalang = Jastiper::create([
            'name' => 'Jastiper Malang',
            'phone_number' => '081255554444',
            'password' => bcrypt('password'),
            'vehicle_plate' => 'N 3333 ML',
            'verification_status' => 'approved',
            'work_status' => Jastiper::STATUS_TERSEDIA,
            'is_available' => true,
            'radius_km' => 5.0,
            'wilayah_id' => $wMlg->id,
            'current_lat' => -7.9780,
            'current_lng' => 112.6290,
            'checkin_location' => 'Kecamatan Klojen',
            'checked_in_at' => now(),
        ]);
    }

    public function test_sidoarjo_customer_only_sees_sidoarjo_checked_in_jastipers(): void
    {
        // Active feed with Sidoarjo GPS
        $feed = $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.orders.active-feed', [
                'lat' => -7.4478,
                'lng' => 112.7183,
            ]));

        $feed->assertOk();
        $feed->assertJsonPath('customer_city', 'Sidoarjo');
        $feed->assertJsonCount(1, 'checkin_jastipers');
        $feed->assertJsonPath('checkin_jastipers.0.name', 'Jastiper Sidoarjo');

        // Dashboard page (session now has Sidoarjo coords)
        $dash = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.dashboard'));

        $dash->assertOk();
        $dash->assertSee('Jastiper Sidoarjo');
        $dash->assertDontSee('Jastiper Surabaya');
        $dash->assertDontSee('Jastiper Malang');

        // Booking page ("Lihat Semua")
        $booking = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.booking'));

        $booking->assertOk();
        $booking->assertSee('Jastiper Sidoarjo');
        $booking->assertDontSee('Jastiper Surabaya');
        $booking->assertDontSee('Jastiper Malang');
    }

    public function test_surabaya_customer_only_sees_surabaya_checked_in_jastipers(): void
    {
        $feed = $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.orders.active-feed', [
                'lat' => -7.3180,
                'lng' => 112.7820,
            ]));

        $feed->assertOk();
        $feed->assertJsonPath('customer_city', 'Surabaya');
        $feed->assertJsonCount(1, 'checkin_jastipers');
        $feed->assertJsonPath('checkin_jastipers.0.name', 'Jastiper Surabaya');
    }

    public function test_malang_customer_only_sees_malang_checked_in_jastipers(): void
    {
        $feed = $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.orders.active-feed', [
                'lat' => -7.9780,
                'lng' => 112.6290,
            ]));

        $feed->assertOk();
        $feed->assertJsonPath('customer_city', 'Malang');
        $feed->assertJsonCount(1, 'checkin_jastipers');
        $feed->assertJsonPath('checkin_jastipers.0.name', 'Jastiper Malang');
    }
}
