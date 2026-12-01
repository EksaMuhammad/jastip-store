<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderRadiusExpansionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_expanding_radius_adds_5km_and_allows_distant_jastiper_to_receive_broadcast()
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'default_radius_km' => 10.0,
        ]);

        $customer = Customer::create([
            'phone_number' => '081219999820',
            'name' => 'Acis',
            'password' => bcrypt('password123'),
        ]);

        // Somat at Jambangan (lat: -7.4615721, lng: 112.6804896) with radius 5.0 km
        $somat = Jastiper::create([
            'phone_number' => '085730666630',
            'name' => 'Somat',
            'verification_status' => 'approved',
            'work_status' => 'tersedia',
            'is_available' => true,
            'wilayah_id' => $wilayah->id,
            'radius_km' => 5.0,
            'current_lat' => -7.46157210,
            'current_lng' => 112.68048960,
        ]);

        // Order at Indomaret Wonoayu (distance approx 7.54 km from Somat)
        $order = Order::create([
            'customer_id' => $customer->id,
            'wilayah_id' => $wilayah->id,
            'category' => 'toko-kirim',
            'weight_category' => 'sedang',
            'recipient_name' => 'Acis',
            'recipient_phone' => '081219999820',
            'status' => 'menunggu_tawaran',
            'origin_address' => 'Jl. Raya Wonoayu, Sidoarjo',
            'origin_lat' => -7.43450000,
            'origin_lng' => 112.61780000,
            'destination_address' => 'Jalan Berlian I, Gemurung, Sidoarjo',
            'destination_lat' => -7.40080053,
            'destination_lng' => 112.74671642,
            'estimated_fare' => 40500,
            'extra_radius_km' => 0.00,
        ]);

        // Before expansion: Somat should NOT see order in nearby feed (7.54km > 5.0km)
        $this->actingAs($somat, 'jastiper');
        $feedResponse = $this->getJson(route('jastiper.orders.feed'));
        $feedResponse->assertOk();
        $orderIds = collect($feedResponse->json('orders'))->pluck('id')->all();
        $this->assertNotContains($order->id, $orderIds);

        // Customer clicks "Perluas Radius"
        $this->actingAs($customer, 'customer');
        $expandResponse = $this->postJson(route('customer.orders.expand-radius', $order->id));
        $expandResponse->assertOk();
        $expandResponse->assertJson(['success' => true]);

        $order->refresh();
        $this->assertEquals(5.00, (float) $order->extra_radius_km);

        // After expansion: Somat (5km radius + 5km extra = 10km effective) MUST see the order!
        $this->actingAs($somat, 'jastiper');
        $feedAfter = $this->getJson(route('jastiper.orders.feed'));
        $feedAfter->assertOk();
        $orderIdsAfter = collect($feedAfter->json('orders'))->pluck('id')->all();
        $this->assertContains($order->id, $orderIdsAfter);

        // Verify expanded badge flag is true in the feed
        $foundOrder = collect($feedAfter->json('orders'))->firstWhere('id', $order->id);
        $this->assertTrue($foundOrder['is_radius_expanded']);
        $this->assertEquals(5.00, (float) $foundOrder['extra_radius_km']);
    }
}
