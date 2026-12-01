<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetailMartSameCityFilterTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;
    protected Merchant $merchantSidoarjo;
    protected Merchant $merchantMalang;
    protected Product $productSidoarjo;
    protected Product $productMalang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->customer = Customer::first() ?: Customer::create([
            'name' => 'Budi Customer',
            'phone_number' => '081234567890',
            'password' => bcrypt('password123'),
        ]);

        $catMart = Category::firstOrCreate(['name' => 'Sembako', 'type' => 'mart']);

        $this->merchantSidoarjo = Merchant::firstOrCreate(
            ['name' => 'Indomaret Wonoayu Sidoarjo Test'],
            [
                'description' => 'Minimarket Sidoarjo',
                'address' => 'Jl. Raya Wonoayu, Sidoarjo',
                'type' => 'mart',
                'latitude' => -7.4345,
                'longitude' => 112.6178,
                'is_active' => true,
            ]
        );

        $this->merchantMalang = Merchant::firstOrCreate(
            ['name' => 'Indomaret Point Malang Test'],
            [
                'description' => 'Minimarket Malang',
                'address' => 'Jl. Veteran No 8, Malang',
                'type' => 'mart',
                'latitude' => -7.9540,
                'longitude' => 112.6145,
                'is_active' => true,
            ]
        );

        $this->productSidoarjo = Product::firstOrCreate(
            ['merchant_id' => $this->merchantSidoarjo->id, 'name' => 'Beras Sidoarjo Test 5kg'],
            [
                'category_id' => $catMart->id,
                'description' => 'Beras dari toko Wonoayu',
                'estimated_price' => 65000,
                'is_available' => true,
            ]
        );

        $this->productMalang = Product::firstOrCreate(
            ['merchant_id' => $this->merchantMalang->id, 'name' => 'Roti Malang Test Manis'],
            [
                'category_id' => $catMart->id,
                'description' => 'Roti dari toko Malang',
                'estimated_price' => 12000,
                'is_available' => true,
            ]
        );
    }

    public function test_customer_in_sidoarjo_only_sees_sidoarjo_retail_mart_products(): void
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.mart', ['city' => 'sidoarjo']));

        $response->assertStatus(200);
        $response->assertSee('Kota Sidoarjo');
        $response->assertSee('Beras Sidoarjo Test 5kg');
        $response->assertDontSee('Roti Malang Test Manis');
    }

    public function test_customer_in_malang_only_sees_malang_retail_mart_products(): void
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.mart', ['city' => 'malang']));

        $response->assertStatus(200);
        $response->assertSee('Kota Malang');
        $response->assertSee('Roti Malang Test Manis');
        $response->assertDontSee('Beras Sidoarjo Test 5kg');
    }

    public function test_customer_with_sidoarjo_gps_coordinates_is_automatically_filtered_to_sidoarjo(): void
    {
        // Koordinat Wonoayu Sidoarjo (-7.4345, 112.6178)
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.mart', [
                'lat' => -7.4345,
                'lng' => 112.6178,
            ]));

        $response->assertStatus(200);
        $response->assertSee('Sidoarjo');
        $response->assertSee('Beras Sidoarjo Test 5kg');
        $response->assertDontSee('Roti Malang Test Manis');
    }

    public function test_customer_in_uncovered_city_shows_empty_state_without_other_city_products(): void
    {
        // Kota yang belum memiliki toko retail terdaftar (mis. Ponorogo / Banyuwangi)
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.mart', ['city' => 'ponorogo']));

        $response->assertStatus(200);
        // Tidak boleh menampilkan produk dari Sidoarjo/Malang dan tidak ada banner rekomendasi fallback
        $response->assertSee('Belum Ada Toko atau Barang Terjangkau di Ponorogo');
        $response->assertDontSee('Menampilkan rekomendasi produk retail terpopuler');
        $response->assertDontSee('Beras Sidoarjo Test 5kg');
        $response->assertDontSee('Roti Malang Test Manis');
    }
}
