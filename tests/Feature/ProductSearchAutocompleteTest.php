<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchAutocompleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_search_products_returns_matching_products_by_query()
    {
        $merchant = Merchant::create([
            'name' => 'Pempek bu Rida',
            'type' => 'mart',
            'address' => 'Sungon, Sidoarjo',
            'latitude' => -7.4558945,
            'longitude' => 112.6785788,
            'is_active' => true,
        ]);

        Product::create([
            'merchant_id' => $merchant->id,
            'name' => 'Pempek campur',
            'description' => 'Paket pempek campur kuah cuko mantap',
            'hpp_price' => 18000,
            'estimated_price' => 18000,
            'is_available' => true,
            'is_auto_markup' => false,
        ]);

        Product::create([
            'merchant_id' => $merchant->id,
            'name' => 'Pempek kapal selam',
            'description' => 'Pempek telur utuh',
            'hpp_price' => 20000,
            'estimated_price' => 20000,
            'is_available' => true,
            'is_auto_markup' => false,
        ]);

        $response = $this->getJson(route('api.search.products', ['q' => 'campur']));

        $response->assertOk();
        $response->assertJsonCount(1);
        $response->assertJsonFragment([
            'name' => 'Pempek campur',
            'price' => 18000,
            'merchant_name' => 'Pempek bu Rida',
        ]);
    }

    public function test_api_search_products_filters_by_store_name()
    {
        $merchantA = Merchant::create([
            'name' => 'Warung Nasi Bu Kris',
            'type' => 'food',
            'address' => 'Surabaya',
            'is_active' => true,
        ]);

        $merchantB = Merchant::create([
            'name' => 'Pempek bu Rida',
            'type' => 'mart',
            'address' => 'Sungon',
            'is_active' => true,
        ]);

        Product::create([
            'merchant_id' => $merchantA->id,
            'name' => 'Nasi Sambal Belut',
            'hpp_price' => 25000,
            'estimated_price' => 25000,
            'is_available' => true,
            'is_auto_markup' => false,
        ]);

        Product::create([
            'merchant_id' => $merchantB->id,
            'name' => 'Pempek campur',
            'hpp_price' => 18000,
            'estimated_price' => 18000,
            'is_available' => true,
            'is_auto_markup' => false,
        ]);

        // Search products under "Pempek bu Rida" without query: returns Pempek campur
        $response = $this->getJson(route('api.search.products', ['store_name' => 'Pempek bu Rida']));

        $response->assertOk();
        $response->assertJsonCount(1);
        $response->assertJsonFragment([
            'name' => 'Pempek campur',
            'merchant_name' => 'Pempek bu Rida',
        ]);
    }

    public function test_api_search_products_does_not_mix_other_stores_products()
    {
        $merchantA = Merchant::create([
            'name' => 'Pempek bu Rida',
            'type' => 'mart',
            'address' => 'Sungon, Sidoarjo',
            'is_active' => true,
        ]);

        $merchantB = Merchant::create([
            'name' => 'Pempek Ny. Kamto',
            'type' => 'food',
            'address' => 'Malang',
            'is_active' => true,
        ]);

        Product::create([
            'merchant_id' => $merchantA->id,
            'name' => 'Pempek campur',
            'hpp_price' => 18000,
            'estimated_price' => 18000,
            'is_available' => true,
            'is_auto_markup' => false,
        ]);

        // When customer searches inside "Pempek Ny. Kamto", it MUST NOT return products from "Pempek bu Rida"
        $response = $this->getJson(route('api.search.products', [
            'store_name' => 'Pempek Ny. Kamto',
            'q' => 'pempek'
        ]));

        $response->assertOk();
        $response->assertJsonCount(0); // Should be empty because Ny. Kamto has no registered products
    }
}

