<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JastiperNotificationAndCartTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;
    protected Jastiper $jastiper;
    protected Wilayah $wilayah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->wilayah = Wilayah::first();

        $this->customer = Customer::create([
            'phone_number' => '081234567890',
            'name' => 'John Customer',
            'password' => bcrypt('password123'),
        ]);

        $this->jastiper = Jastiper::create([
            'phone_number' => '082222222222',
            'name' => 'Speedy Jastiper',
            'verification_status' => 'approved',
            'wilayah_id' => $this->wilayah->id,
            'radius_km' => 5.0,
            'is_available' => true,
            'work_status' => 'tersedia',
            'current_lat' => -7.9839,
            'current_lng' => 112.6214,
        ]);
    }

    public function test_cart_page_does_not_contain_useless_ubah_button(): void
    {
        $response = $this->actingAs($this->customer, 'customer')->get(route('customer.cart.index'));
        $response->assertOk();
        // Pastikan tidak ada tombol / teks Ubah yang berdiri sendiri di keranjang
        $response->assertDontSee('<span class="text-[10px] font-bold text-slate-400 hover:text-slate-600 cursor-pointer">', false);
    }

    public function test_jastiper_dashboard_renders_notification_bell_and_unread_chats(): void
    {
        // Buat pesanan aktif untuk Jastiper ini
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'weight_category' => 'ringan',
            'service_type' => 'beli-antar',
            'category' => 'beli-antar',
            'status' => 'diproses',
            'description' => 'Beli Martabak Manis',
            'origin_address' => 'Jl. Veteran No. 1 Malang',
            'destination_address' => 'Jl. Ijen No. 10 Malang',
            'recipient_name' => 'John Customer',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 15000,
            'total_amount' => 50000,
            'paid_amount' => 50000,
            'origin_lat' => -7.9839,
            'origin_lng' => 112.6214,
            'destination_lat' => -7.9735,
            'destination_lng' => 112.6230,
        ]);

        // Buat chat dari customer yang belum dibaca
        Chat::create([
            'order_id' => $order->id,
            'sender_role' => 'customer',
            'sender_id' => $this->customer->id,
            'message_type' => 'text',
            'message' => 'Halo mas, tolong kejunya dibanyakin ya!',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->jastiper, 'jastiper')->get(route('jastiper.dashboard'));
        $response->assertOk();
        
        // Cek lonceng notifikasi dan pesan chat
        $response->assertSee('Notifikasi Jastiper');
        $response->assertSee('Chat Baru: John Customer');
        $response->assertSee('Halo mas, tolong kejunya dibanyakin ya!');
        $response->assertSee('jastiper-notif-badge', false);
    }

    public function test_jastiper_feed_api_includes_unread_chats_and_counts(): void
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'weight_category' => 'ringan',
            'service_type' => 'beli-antar',
            'category' => 'beli-antar',
            'status' => 'diproses',
            'description' => 'Beli Es Teh Solo',
            'origin_address' => 'Jl. Suhat No. 5 Malang',
            'destination_address' => 'Jl. Dinoyo Malang',
            'recipient_name' => 'John Customer',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 10000,
            'total_amount' => 20000,
            'paid_amount' => 20000,
            'origin_lat' => -7.9839,
            'origin_lng' => 112.6214,
            'destination_lat' => -7.9735,
            'destination_lng' => 112.6230,
        ]);

        Chat::create([
            'order_id' => $order->id,
            'sender_role' => 'customer',
            'sender_id' => $this->customer->id,
            'message_type' => 'text',
            'message' => 'Tolong gulanya dipisah ya mas',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->jastiper, 'jastiper')->getJson(route('jastiper.orders.feed'));
        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'unread_chat_count' => 1,
        ]);

        $data = $response->json();
        $this->assertNotEmpty($data['unread_chats']);
        $this->assertEquals('John Customer', $data['unread_chats'][0]['customer_name']);
        $this->assertEquals('Tolong gulanya dipisah ya mas', $data['unread_chats'][0]['message']);
    }

    public function test_jastiper_dashboard_renders_direct_booking_notifications(): void
    {
        $directOrder = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'weight_category' => 'ringan',
            'service_type' => 'beli-antar',
            'category' => 'beli-antar',
            'status' => 'menunggu_tawaran',
            'description' => 'Direct Booking Martabak',
            'origin_address' => 'Jl. Veteran No. 1 Malang',
            'destination_address' => 'Jl. Ijen No. 10 Malang',
            'recipient_name' => 'John Customer',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 20000,
            'total_amount' => 60000,
            'paid_amount' => 60000,
            'origin_lat' => -7.9839,
            'origin_lng' => 112.6214,
            'destination_lat' => -7.9735,
            'destination_lng' => 112.6230,
        ]);

        $response = $this->actingAs($this->jastiper, 'jastiper')->get(route('jastiper.dashboard'));
        $response->assertOk();
        $response->assertSee('Booking Langsung Masuk');
        $response->assertSee('Direct Booking Martabak');
    }
}
