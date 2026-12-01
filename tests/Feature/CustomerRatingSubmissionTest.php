<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\Rating;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerRatingSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private Jastiper $jastiper;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $wilayah = Wilayah::firstOrCreate([
            'name' => 'Sidoarjo',
        ], [
            'default_radius_km' => 10,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'name' => 'Test Customer',
            'phone_number' => '081234567899',
            'password' => bcrypt('password123'),
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Test Jastiper',
            'phone_number' => '085678901234',
            'password' => bcrypt('password123'),
            'wilayah_id' => $wilayah->id,
            'radius_km' => 10,
            'verification_status' => 'approved',
        ]);

        $this->order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Kopi Kenangan Sidoarjo',
            'origin_address' => 'Jl. Pahlawan No. 1, Sidoarjo',
            'origin_lat' => -7.4478,
            'origin_lng' => 112.7183,
            'destination_address' => 'Jl. Ahmad Yani No. 10, Sidoarjo',
            'destination_lat' => -7.4560,
            'destination_lng' => 112.7100,
            'recipient_name' => 'Test Customer',
            'recipient_phone' => '081234567899',
            'status' => 'selesai',
            'estimated_fare' => 20000,
            'agreed_fare' => 20000,
        ]);
    }

    public function test_customer_can_view_rating_form()
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.rating.form', $this->order->id));

        $response->assertStatus(200);
        $response->assertSee('Seberapa Puas Anda?');
        $response->assertSee('Kopi Kenangan Sidoarjo');
    }

    public function test_customer_can_submit_rating_via_json()
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.orders.rating.store', $this->order->id), [
                'rating' => 5,
                'review_text' => 'Pelayanan sangat cepat dan ramah!',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'redirect_url' => route('customer.dashboard'),
        ]);

        $this->assertDatabaseHas('ratings', [
            'order_id' => $this->order->id,
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'rating' => 5,
            'review_text' => 'Pelayanan sangat cepat dan ramah!',
        ]);
    }

    public function test_customer_cannot_submit_duplicate_rating()
    {
        Rating::create([
            'order_id' => $this->order->id,
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'rating' => 5,
        ]);

        $response = $this->actingAs($this->customer, 'customer')
            ->postJson(route('customer.orders.rating.store', $this->order->id), [
                'rating' => 4,
            ]);

        $response->assertStatus(409);
        $response->assertJson([
            'success' => false,
        ]);
    }
}
