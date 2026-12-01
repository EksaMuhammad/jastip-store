<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveNotificationBellTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $wilayah;
    protected Customer $customer;
    protected Jastiper $jastiper;
    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
            'default_radius_km' => 10.0,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'name' => 'Nadia Customer',
            'phone_number' => '081211112222',
            'password' => bcrypt('password'),
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Dimas Jastiper',
            'phone_number' => '081233334444',
            'password' => bcrypt('password'),
            'vehicle_plate' => 'W 7777 NT',
            'verification_status' => 'approved',
            'work_status' => Jastiper::STATUS_TERSEDIA,
            'is_available' => true,
            'radius_km' => 5.0,
            'wilayah_id' => $this->wilayah->id,
        ]);

        $this->order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip Bakso Solo',
            'origin_address' => 'Jl. Pahlawan Sidoarjo',
            'destination_address' => 'Perum Kahuripan',
            'recipient_name' => 'Nadia Customer',
            'recipient_phone' => '081211112222',
            'estimated_fare' => 15000,
            'agreed_fare' => 15000,
            'status' => 'diproses',
        ]);
    }

    public function test_customer_live_notifications_returns_exact_unread_chat_count_and_clears_after_reading(): void
    {
        // Jastiper kirim 3 pesan belum dibaca ke customer
        for ($i = 1; $i <= 3; $i++) {
            Chat::create([
                'order_id' => $this->order->id,
                'sender_role' => 'jastiper',
                'sender_id' => $this->jastiper->id,
                'message_type' => 'text',
                'message' => "Pesan jastiper ke-{$i}",
                'is_read' => false,
            ]);
        }

        $res = $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.notifications.live'));

        $res->assertOk();
        $res->assertJsonPath('unread_chat_count', 3);
        $res->assertJsonCount(3, 'unread_chats');
        $res->assertJsonPath('unread_chats.0.jastiper_name', 'Dimas Jastiper');
        // Pastikan total_badge_count menghitung 3 pesan penuh (bukan cuma +1)
        $this->assertGreaterThanOrEqual(3, $res->json('total_badge_count'));

        // Customer membuka chat -> otomatis ditandai is_read = true
        $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.orders.chat.history', $this->order->id))
            ->assertOk();

        // Lonceng langsung turun ke 0
        $resAfter = $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.notifications.live'));

        $resAfter->assertOk();
        $resAfter->assertJsonPath('unread_chat_count', 0);
        $resAfter->assertJsonCount(0, 'unread_chats');
    }

    public function test_jastiper_live_notifications_works_even_when_offline_and_clears_after_reading(): void
    {
        // Jastiper sedang OFFLINE (tetap harus terima notifikasi chat dari order aktif)
        $this->jastiper->setWorkStatus(Jastiper::STATUS_OFFLINE);

        Chat::create([
            'order_id' => $this->order->id,
            'sender_role' => 'customer',
            'sender_id' => $this->customer->id,
            'message_type' => 'text',
            'message' => 'Mas tolong tambah sambal ya',
            'is_read' => false,
        ]);
        Chat::create([
            'order_id' => $this->order->id,
            'sender_role' => 'customer',
            'sender_id' => $this->customer->id,
            'message_type' => 'text',
            'message' => 'Sama es teh 1',
            'is_read' => false,
        ]);

        $res = $this->actingAs($this->jastiper, 'jastiper')
            ->getJson(route('jastiper.notifications.live'));

        $res->assertOk();
        $res->assertJsonPath('unread_chat_count', 2);
        $res->assertJsonPath('actionable_count', 2);
        $res->assertJsonCount(2, 'unread_chats');
        $res->assertJsonPath('unread_chats.0.customer_name', 'Nadia Customer');

        // Jastiper membuka chat -> is_read = true
        $this->actingAs($this->jastiper, 'jastiper')
            ->getJson(route('jastiper.orders.chat.history', $this->order->id))
            ->assertOk();

        $resAfter = $this->actingAs($this->jastiper, 'jastiper')
            ->getJson(route('jastiper.notifications.live'));

        $resAfter->assertOk();
        $resAfter->assertJsonPath('unread_chat_count', 0);
        $resAfter->assertJsonPath('actionable_count', 0);
    }

    public function test_header_embeds_live_notification_poller_on_all_pages(): void
    {
        // Customer di halaman profil (bukan dashboard) tetap memuat poller lonceng
        $this->actingAs($this->customer, 'customer')
            ->get(route('customer.profile'))
            ->assertOk()
            ->assertSee(route('customer.notifications.live', [], false), false);

        // Jastiper di halaman riwayat (bukan dashboard) tetap memuat poller lonceng
        $this->actingAs($this->jastiper, 'jastiper')
            ->get(route('jastiper.history'))
            ->assertOk()
            ->assertSee(route('jastiper.notifications.live', [], false), false);
    }
}
