<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFuzzyDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_fuzzy_matching_prevents_duplicate_typo_products()
    {
        $customer = Customer::create([
            'phone_number' => '081234567890',
            'name' => 'Budi Santoso',
            'password' => bcrypt('password123'),
        ]);

        $merchant = Merchant::create([
            'name' => 'Pempek bu Rida',
            'type' => 'mart',
            'address' => 'Sungon, Sidoarjo',
            'latitude' => -7.4558945,
            'longitude' => 112.6785788,
            'is_active' => true,
        ]);

        $initialProduct = Product::create([
            'merchant_id' => $merchant->id,
            'name' => 'Pempek campur',
            'description' => 'Pempek campur original',
            'hpp_price' => 18000,
            'estimated_price' => 18000,
            'is_available' => true,
            'is_auto_markup' => false,
        ]);

        $this->actingAs($customer, 'customer');

        // Simulate checkout with typo item "Pempek camour"
        $cart = Cart::create(['customer_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'item_type' => 'custom_buy',
            'merchant_id' => $merchant->id,
            'name' => 'Pempek bu Rida',
            'description' => 'Pempek camour',
            'quantity' => 1,
            'estimated_price' => 18000,
            'origin_address' => 'Sungon',
            'destination_address' => 'Rumah',
        ]);

        $response = $this->post(route('customer.cart.checkout'), [
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'payment_method' => 'cod',
            'order_type' => 'instant',
            'delivery_address' => 'Rumah',
        ]);

        // Total products for this merchant should still be 1 (deduplicated via fuzzy match)
        $merchantProducts = Product::where('merchant_id', $merchant->id)->get();
        $this->assertCount(1, $merchantProducts);
        $this->assertEquals($initialProduct->id, $merchantProducts->first()->id);
    }
}
