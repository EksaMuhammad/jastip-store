<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Merchant;
use App\Services\IndonesiaLocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IndonesiaLocationDetectionTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        IndonesiaLocationService::$allowHttpInTests = false;

        $this->customer = Customer::create([
            'name' => 'Tester Indonesia',
            'phone_number' => '081234500001',
            'password' => bcrypt('password123'),
        ]);
    }

    protected function tearDown(): void
    {
        IndonesiaLocationService::$allowHttpInTests = false;
        parent::tearDown();
    }

    public function test_nearby_page_detects_ponorogo_and_calculates_local_merchant_distance_accurately(): void
    {
        // Toko di Ponorogo TANPA latitude/longitude di DB (kasus WOW Ponorogo)
        $ponorogoMerchant = Merchant::create([
            'name' => 'WOW Ponorogo',
            'type' => 'food',
            'address' => 'Jl. Jenderal Sudirman No. 75, Krajan, Kepatihan, Ponorogo',
            'is_active' => true,
        ]);

        // Toko di Malang
        Merchant::create([
            'name' => 'McDonalds Malang',
            'type' => 'food',
            'address' => 'Jl. MT Haryono, Malang',
            'latitude' => -7.9483,
            'longitude' => 112.6138,
            'is_active' => true,
        ]);

        // Customer berada di Ponorogo
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.food.nearby', [
                'tab' => 'terdekat',
                'lat' => -7.8686,
                'lng' => 111.4620,
            ]));

        $response->assertOk();
        $response->assertSee('Ponorogo (GPS Terhubung)');
        $response->assertDontSee('Jawa Timur (GPS Terhubung)');
        $response->assertSee('WOW Ponorogo');
        $response->assertDontSee('McDonalds Malang');
        $this->assertEquals('Ponorogo', $ponorogoMerchant->resolveCity());

        // Pastikan tab default 'terkait' juga tidak membocorkan toko Malang (124+ km)
        $terkaitRes = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.food.nearby', [
                'tab' => 'terkait',
                'lat' => -7.8686,
                'lng' => 111.4620,
            ]));
        $terkaitRes->assertOk();
        $terkaitRes->assertSee('WOW Ponorogo');
        $terkaitRes->assertDontSee('McDonalds Malang');
    }

    public function test_reverse_geocoding_supports_any_indonesian_city_via_nominatim(): void
    {
        IndonesiaLocationService::$allowHttpInTests = true;

        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response([
                'address' => [
                    'city_district' => 'Coblong',
                    'city' => 'Kota Bandung',
                    'state' => 'Jawa Barat',
                    'country_code' => 'id',
                ],
            ], 200),
        ]);

        $res = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.location.update'), [
                'lat' => -6.8915,
                'lng' => 107.6107,
            ]);

        $res->assertOk();
        $res->assertJson([
            'success' => true,
            'city' => 'Bandung',
            'kecamatan' => 'Coblong',
            'location' => 'Coblong, Bandung',
        ]);
    }

    public function test_quick_city_selection_works_for_cities_outside_east_java(): void
    {
        $res = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.location.update'), [
                'city' => 'Makassar',
            ]);

        $res->assertOk();
        $res->assertJson([
            'success' => true,
            'city' => 'Makassar',
            'location' => 'Kota Makassar, Sulawesi Selatan',
        ]);
        $this->assertEquals(-5.1477, session('customer_lat'));
        $this->assertEquals(119.4327, session('customer_lng'));
    }

    public function test_search_places_works_for_any_city_in_indonesia(): void
    {
        Merchant::create([
            'name' => 'Kopi Braga Bandung',
            'type' => 'food',
            'address' => 'Jl. Braga No. 10, Bandung',
            'latitude' => -6.9178,
            'longitude' => 107.6095,
            'is_active' => true,
        ]);

        Merchant::create([
            'name' => 'Kopi Tunjungan Surabaya',
            'type' => 'food',
            'address' => 'Jl. Tunjungan, Surabaya',
            'latitude' => -7.2575,
            'longitude' => 112.7378,
            'is_active' => true,
        ]);

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([], 200),
        ]);

        $res = $this->actingAs($this->customer, 'customer')
            ->getJson('/api/search-places?q=kopi&city=bandung');

        $res->assertOk();
        $names = array_column($res->json(), 'name');
        $this->assertContains('Kopi Braga Bandung', $names);
        $this->assertNotContains('Kopi Tunjungan Surabaya', $names);
    }
}

