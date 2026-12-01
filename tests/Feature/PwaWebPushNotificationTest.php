<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\PushSubscription;
use App\Models\Wilayah;
use App\Models\Order;
use App\Models\Offer;
use App\Models\Chat;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PwaWebPushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_public_key_returns_vapid_key(): void
    {
        $response = $this->getJson(route('api.push.public_key'));

        $response->assertStatus(200);
        $response->assertJsonStructure(['public_key']);
        $this->assertEquals(config('webpush.vapid.public_key'), $response->json('public_key'));
    }

    public function test_unauthenticated_user_cannot_subscribe(): void
    {
        $response = $this->postJson(route('api.push.subscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint',
            'keys' => [
                'p256dh' => 'test-p256dh-key',
                'auth' => 'test-auth-key',
            ],
        ]);

        $response->assertStatus(401);
    }

    public function test_customer_can_subscribe_push_notification(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'type' => 'kabupaten',
            'is_active' => true,
            'default_radius_km' => 5.0,
        ]);

        $customer = Customer::create([
            'name' => 'Acis Push Test',
            'phone_number' => '081219999820',
            'email' => 'acis.push@test.com',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $endpoint = 'https://fcm.googleapis.com/fcm/send/test-acis-phone-endpoint';

        $response = $this->actingAs($customer, 'customer')
            ->postJson(route('api.push.subscribe'), [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'BFb...testP256dh...',
                    'auth' => 'authSecret123...',
                ],
                'content_encoding' => 'aesgcm',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('push_subscriptions', [
            'subscribable_type' => $customer->getMorphClass(),
            'subscribable_id' => $customer->id,
            'endpoint_hash' => hash('sha256', $endpoint),
            'public_key' => 'BFb...testP256dh...',
            'auth_token' => 'authSecret123...',
        ]);

        $this->assertCount(1, $customer->refresh()->pushSubscriptions);
    }

    public function test_subscribing_again_updates_existing_subscription(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'type' => 'kabupaten',
            'is_active' => true,
            'default_radius_km' => 5.0,
        ]);

        $customer = Customer::create([
            'name' => 'Acis Test 2',
            'phone_number' => '081219999821',
            'email' => 'acis2@test.com',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $endpoint = 'https://fcm.googleapis.com/fcm/send/duplicate-endpoint';

        $this->actingAs($customer, 'customer')
            ->postJson(route('api.push.subscribe'), [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'key_v1',
                    'auth' => 'auth_v1',
                ],
            ]);

        $this->actingAs($customer, 'customer')
            ->postJson(route('api.push.subscribe'), [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'key_v2_updated',
                    'auth' => 'auth_v2_updated',
                ],
            ]);

        $this->assertEquals(1, PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))->count());
        $sub = PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))->first();
        $this->assertEquals('key_v2_updated', $sub->public_key);
    }

    public function test_user_can_unsubscribe(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'type' => 'kabupaten',
            'is_active' => true,
            'default_radius_km' => 5.0,
        ]);

        $customer = Customer::create([
            'name' => 'Acis Test 3',
            'phone_number' => '081219999822',
            'email' => 'acis3@test.com',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $endpoint = 'https://fcm.googleapis.com/fcm/send/unsub-endpoint';

        $this->actingAs($customer, 'customer')
            ->postJson(route('api.push.subscribe'), [
                'endpoint' => $endpoint,
                'keys' => ['p256dh' => 'key', 'auth' => 'auth'],
            ]);

        $this->assertDatabaseHas('push_subscriptions', ['endpoint_hash' => hash('sha256', $endpoint)]);

        $unsubRes = $this->actingAs($customer, 'customer')
            ->postJson(route('api.push.unsubscribe'), [
                'endpoint' => $endpoint,
            ]);

        $unsubRes->assertStatus(200);
        $unsubRes->assertJson(['success' => true]);
        $this->assertDatabaseMissing('push_subscriptions', ['endpoint_hash' => hash('sha256', $endpoint)]);
    }

    public function test_web_push_service_helpers_run_without_exception(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'type' => 'kabupaten',
            'is_active' => true,
            'default_radius_km' => 5.0,
        ]);

        $customer = Customer::create([
            'name' => 'Customer Push',
            'phone_number' => '081219999823',
            'email' => 'custpush@test.com',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $jastiper = Jastiper::create([
            'name' => 'Jastiper Push',
            'phone_number' => '081233334445',
            'email' => 'jastpush@test.com',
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
            'jastiper_id' => $jastiper->id,
            'wilayah_id' => $wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Test order push',
            'origin_address' => 'Warung Test',
            'destination_address' => 'Rumah Test',
            'recipient_name' => 'Customer Push',
            'recipient_phone' => '081219999823',
            'estimated_fare' => 15000,
            'status' => 'menunggu_tawaran',
        ]);

        $offer = Offer::create([
            'order_id' => $order->id,
            'jastiper_id' => $jastiper->id,
            'offered_price' => 15000,
            'status' => 'pending',
        ]);

        $chat = Chat::create([
            'order_id' => $order->id,
            'sender_role' => 'jastiper',
            'sender_id' => $jastiper->id,
            'message_type' => 'text',
            'message' => 'Halo dari jastiper push',
            'is_read' => false,
        ]);

        $service = app(WebPushService::class);

        // When user has no push subscription, sendToUser returns 0 safely without failing
        $this->assertEquals(0, $service->sendToUser($customer, 'Title', 'Body'));
        
        // Helper shortcuts
        $service->notifyOfferReceived($order, $offer);
        $service->notifyOfferAccepted($order, $offer);
        $service->notifyOrderStatusChanged($order, 'barang_diambil');
        $service->notifyNewChat($chat, $customer, $jastiper->name);
        $service->notifyDirectBookingReceived($order);
        $service->notifyNewNearbyOrder($order, collect([$jastiper]));

        // Verifikasi instance WebPush berhasil terinisialisasi
        $ref = new \ReflectionClass($service);
        $prop = $ref->getProperty('webPush');
        $prop->setAccessible(true);
        $this->assertNotNull($prop->getValue($service));
    }

    public function test_admin_can_subscribe_and_receive_web_push_without_error(): void
    {
        $admin = \App\Models\Admin::create([
            'name' => 'Admin Push',
            'email' => 'admin-push@test.com',
            'password_hash' => bcrypt('password'),
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->postJson(route('api.push.subscribe'), [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/admin-endpoint',
                'keys' => [
                    'p256dh' => 'admin-p256dh-key',
                    'auth' => 'admin-auth-key',
                ],
            ]);

        $response->assertStatus(200);
        $this->assertCount(1, $admin->refresh()->pushSubscriptions);
    }

    public function test_cart_checkout_notifies_nearby_jastiper_without_builder_nearby_exception(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'type' => 'kabupaten',
            'is_active' => true,
            'default_radius_km' => 10.0,
        ]);

        $customer = Customer::create([
            'name' => 'Pembeli Checkout Push',
            'phone_number' => '081219999830',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $jastiper = Jastiper::create([
            'name' => 'Jastiper Dekat',
            'phone_number' => '081233334499',
            'password' => bcrypt('password'),
            'work_status' => Jastiper::STATUS_TERSEDIA,
            'wilayah_id' => $wilayah->id,
            'verification_status' => 'approved',
            'current_lat' => -7.4478,
            'current_lng' => 112.7183,
            'radius_km' => 10.0,
        ]);

        $cart = \App\Models\Cart::firstOrCreate(['customer_id' => $customer->id]);
        $cart->cartItems()->create([
            'item_type' => 'custom_buy',
            'category' => 'beli-antar',
            'name' => 'Bakso Solo',
            'origin_address' => 'Alun-alun Sidoarjo',
            'origin_lat' => -7.4465,
            'origin_lng' => 112.7175,
            'estimated_price' => 25000,
            'quantity' => 1,
        ]);

        $mockWebPush = \Mockery::mock(WebPushService::class);
        $mockWebPush->shouldReceive('notifyNewNearbyOrder')
            ->once()
            ->withArgs(function (Order $order, $jastipers) use ($jastiper) {
                return $jastipers->contains('id', $jastiper->id);
            });
        $this->app->instance(WebPushService::class, $mockWebPush);

        $this->actingAs($customer, 'customer')
            ->post(route('customer.cart.checkout'), [
                'recipient_name' => 'Pembeli Checkout Push',
                'recipient_phone' => '081219999830',
                'destination_address' => 'Perum Puri Indah, Sidoarjo',
                'destination_lat' => -7.4500,
                'destination_lng' => 112.7100,
                'delivery_fee' => 10000,
            ])
            ->assertRedirect();
    }
}
