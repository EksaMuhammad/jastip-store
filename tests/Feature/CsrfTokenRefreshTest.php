<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Jastiper;
use App\Models\Customer;
use App\Models\Wilayah;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CsrfTokenRefreshTest extends TestCase
{
    use RefreshDatabase;

    public function test_csrf_token_endpoint_returns_json_token(): void
    {
        $response = $this->getJson('/csrf-token');

        $response->assertStatus(200);
        $response->assertJsonStructure(['token']);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_jastiper_order_feed_includes_csrf_token(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'type' => 'kabupaten',
            'is_active' => true,
            'default_radius_km' => 5.0,
        ]);

        $jastiper = Jastiper::create([
            'name' => 'Somat Test',
            'phone_number' => '081233334444',
            'email' => 'somat@test.com',
            'password' => bcrypt('password'),
            'work_status' => 'tersedia',
            'wilayah_id' => $wilayah->id,
            'verification_status' => 'approved',
            'current_lat' => -7.4615826,
            'current_lng' => 112.6805002,
            'radius_km' => 5.0,
        ]);

        $response = $this->actingAs($jastiper, 'jastiper')
            ->getJson(route('jastiper.orders.feed'));

        $response->assertStatus(200);
        $response->assertJsonStructure(['csrf_token']);
        $this->assertNotEmpty($response->json('csrf_token'));
    }

    public function test_customer_active_feed_includes_csrf_token(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'type' => 'kabupaten',
            'is_active' => true,
            'default_radius_km' => 5.0,
        ]);

        $customer = Customer::create([
            'name' => 'Acis Test',
            'phone_number' => '081219999820',
            'email' => 'acis@test.com',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $response = $this->actingAs($customer, 'customer')
            ->getJson(route('customer.orders.active-feed'));

        $response->assertStatus(200);
        $response->assertJsonStructure(['csrf_token']);
        $this->assertNotEmpty($response->json('csrf_token'));
    }

    public function test_authenticated_jastiper_can_submit_offer_without_csrf_mismatch(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'type' => 'kabupaten',
            'is_active' => true,
            'default_radius_km' => 5.0,
        ]);

        $customer = Customer::create([
            'name' => 'Acis Test',
            'phone_number' => '081219999820',
            'email' => 'acis@test.com',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $jastiper = Jastiper::create([
            'name' => 'Somat Test',
            'phone_number' => '081233334444',
            'email' => 'somat@test.com',
            'password' => bcrypt('password'),
            'work_status' => 'tersedia',
            'wilayah_id' => $wilayah->id,
            'verification_status' => 'approved',
            'current_lat' => -7.4615826,
            'current_lng' => 112.6805002,
            'radius_km' => 5.0,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'wilayah_id' => $wilayah->id,
            'category' => 'toko-kirim',
            'weight_category' => 'sedang',
            'description' => 'Indomaret Wonoayu - 1x Minyak Goreng, 10x Le Minerale',
            'origin_address' => 'Jl. Raya Wonoayu',
            'destination_address' => 'Jalan Berlian I, Gemurung',
            'recipient_name' => 'acis',
            'recipient_phone' => '081219999820',
            'estimated_fare' => 40500.00,
            'status' => 'menunggu_tawaran',
        ]);

        // Submit offer tanpa token CSRF valid tidak boleh gagal 419 (Token Mismatch)
        $response = $this->actingAs($jastiper, 'jastiper')
            ->postJson(route('jastiper.orders.offer', $order->id), [
                'offered_price' => 40500,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('offers', [
            'order_id' => $order->id,
            'jastiper_id' => $jastiper->id,
            'offered_price' => 40500,
            'status' => 'pending',
        ]);
    }

    public function test_unauthenticated_request_to_offer_is_unauthorized(): void
    {
        $response = $this->postJson('/jastiper/orders/999/offer', [
            'offered_price' => 40500,
        ]);

        $response->assertStatus(401);
    }

    public function test_authenticated_customer_can_expand_radius_without_csrf_mismatch(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'type' => 'kabupaten',
            'is_active' => true,
            'default_radius_km' => 5.0,
        ]);

        $customer = Customer::create([
            'name' => 'Acis Test',
            'phone_number' => '081219999820',
            'email' => 'acis@test.com',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'wilayah_id' => $wilayah->id,
            'category' => 'toko-kirim',
            'weight_category' => 'sedang',
            'description' => 'Indomaret Wonoayu - 1x Minyak Goreng, 10x Le Minerale',
            'origin_address' => 'Jl. Raya Wonoayu',
            'destination_address' => 'Jalan Berlian I, Gemurung',
            'recipient_name' => 'acis',
            'recipient_phone' => '081219999820',
            'estimated_fare' => 40500.00,
            'status' => 'menunggu_tawaran',
        ]);

        $response = $this->actingAs($customer, 'customer')
            ->postJson(route('customer.orders.expand-radius', $order->id));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
    }
}
