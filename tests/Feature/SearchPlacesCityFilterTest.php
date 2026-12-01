<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearchPlacesCityFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
    }

    private function createCustomer(): Customer
    {
        return Customer::create([
            'phone_number' => '081299887766',
            'name' => 'Budi Tester',
            'password' => bcrypt('secret123'),
        ]);
    }

    public function test_empty_or_short_query_returns_empty_array(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer, 'customer')
            ->getJson('/api/search-places?q=p');

        $response->assertStatus(200);
        $response->assertJson([]);
    }

    public function test_search_places_filters_out_bali_and_distant_results_for_sidoarjo(): void
    {
        $customer = $this->createCustomer();

        // Buat merchant di Sidoarjo dan Bali
        Merchant::create([
            'name' => 'Pizza Lezat Sidoarjo',
            'email' => 'pizzasda@example.com',
            'phone_number' => '081233445501',
            'address' => 'Jl. Pahlawan No. 12, Sidoarjo',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
            'is_active' => true,
        ]);

        Merchant::create([
            'name' => 'Pizza Bagus Bali',
            'email' => 'pizzabali@example.com',
            'phone_number' => '081233445502',
            'address' => 'Jl. Raya Pengosekan, Ubud, Bali',
            'latitude' => -8.5192,
            'longitude' => 115.2633,
            'is_active' => true,
        ]);

        // Mock OpenStreetMap Nominatim: mengembalikan 1 tempat di Sidoarjo dan 1 di Bali
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'place_id' => 101,
                    'name' => 'Pizza Hut Lippo Plaza Sidoarjo',
                    'display_name' => 'Pizza Hut, Lippo Plaza, Sidoarjo, Jawa Timur',
                    'lat' => '-7.4485',
                    'lon' => '112.7190',
                    'type' => 'restaurant',
                    'address' => [
                        'road' => 'Jl. Jati Raya',
                        'city' => 'Sidoarjo',
                        'state' => 'Jawa Timur',
                    ],
                ],
                [
                    'place_id' => 999,
                    'name' => 'Luigi Hot Pizza Bali Canggu',
                    'display_name' => 'Luigi Hot Pizza, Canggu, Kuta Utara, Badung, Bali',
                    'lat' => '-8.6500',
                    'lon' => '115.1300',
                    'type' => 'restaurant',
                    'address' => [
                        'road' => 'Jl. Batu Mejan',
                        'city' => 'Badung',
                        'state' => 'Bali',
                    ],
                ],
            ], 200),
        ]);

        // Cari dengan query typo "piiza" di kota sidoarjo
        $response = $this->actingAs($customer, 'customer')
            ->getJson('/api/search-places?q=piiza&city=sidoarjo');

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertNotEmpty($data);

        // Pastikan toko di Sidoarjo muncul
        $names = array_column($data, 'name');
        $this->assertContains('Pizza Lezat Sidoarjo', $names);
        $this->assertContains('Pizza Hut Lippo Plaza Sidoarjo', $names);

        // Pastikan toko di Bali (baik merchant maupun OSM) TIDAK PERNAH muncul
        $this->assertNotContains('Pizza Bagus Bali', $names);
        $this->assertNotContains('Luigi Hot Pizza Bali Canggu', $names);

        // Pastikan semua hasil berlabel kota Sidoarjo
        foreach ($data as $item) {
            $this->assertEquals('Sidoarjo', $item['city']);
        }
    }

    public function test_search_places_city_switch_to_surabaya(): void
    {
        $customer = $this->createCustomer();

        Merchant::create([
            'name' => 'Pizza Rungkut Surabaya',
            'email' => 'pizzasby@example.com',
            'phone_number' => '081233445503',
            'address' => 'Jl. Rungkut Madya No. 5, Surabaya',
            'latitude' => -7.3200,
            'longitude' => 112.7800,
            'is_active' => true,
        ]);

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'place_id' => 202,
                    'name' => 'Pizza Milano Gubeng',
                    'display_name' => 'Pizza Milano, Gubeng, Surabaya, Jawa Timur',
                    'lat' => '-7.2650',
                    'lon' => '112.7500',
                    'type' => 'restaurant',
                    'address' => [
                        'road' => 'Jl. Raya Gubeng',
                        'city' => 'Surabaya',
                        'state' => 'Jawa Timur',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($customer, 'customer')
            ->getJson('/api/search-places?q=pizza&city=surabaya');

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertNotEmpty($data);
        $names = array_column($data, 'name');
        $this->assertContains('Pizza Rungkut Surabaya', $names);
        $this->assertContains('Pizza Milano Gubeng', $names);

        foreach ($data as $item) {
            $this->assertEquals('Surabaya', $item['city']);
        }
    }
}
