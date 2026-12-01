<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JastipWorkflowTest extends TestCase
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

        // Buat Customer
        $this->customer = Customer::create([
            'phone_number' => '081111111111',
            'name' => 'Budi Utomo',
            'password' => bcrypt('password123'),
        ]);

        // Buat Jastiper
        $this->jastiper = Jastiper::create([
            'phone_number' => '082222222222',
            'name' => 'Joko Driver',
            'verification_status' => 'approved', // Lolos verifikasi
            'wilayah_id' => $this->wilayah->id,
            'radius_km' => 5.0,
            'is_available' => true,
            'work_status' => Jastiper::STATUS_TERSEDIA,
        ]);
    }

    public function test_customer_create_order_page_requires_auth()
    {
        $this->get(route('customer.orders.create'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_can_render_create_order_form()
    {
        $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.create'))
            ->assertStatus(200)
            ->assertSeeLivewire('customer.create-order-form');
    }

    public function test_customer_can_submit_valid_jastip_request()
    {
        $this->actingAs($this->customer, 'customer');

        Livewire::test('customer.create-order-form')
            ->set('category', 'beli-antar')
            ->set('weight_category', 'ringan')
            ->set('description', 'Titip Nasi Goreng Spesial 1 Porsi Pedas')
            ->set('estimated_item_price', 25000)
            ->set('origin_address', 'Warung Bu Sri')
            ->set('destination_address', 'Jl. Lowokwaru No. 12')
            ->set('recipient_name', 'Budi Penerima')
            ->set('recipient_phone', '081234567890')
            ->set('distance', 3.5)
            ->call('submitOrder')
            ->assertRedirect(route('customer.cart.index'));

        // Cek item berhasil masuk ke keranjang belanja terpadu
        $this->assertDatabaseHas('cart_items', [
            'item_type' => 'custom_buy',
            'category' => 'beli-antar',
            'origin_address' => 'Warung Bu Sri',
            'description' => 'Titip Nasi Goreng Spesial 1 Porsi Pedas',
        ]);

        // Customer checkout keranjang terpadu
        $this->actingAs($this->customer, 'customer')
            ->post(route('customer.cart.checkout'), [
                'delivery_location' => 'Jl. Lowokwaru No. 12',
                'destination_lat' => -7.9829,
                'destination_lng' => 112.6308,
            ])
            ->assertRedirect(route('customer.dashboard'));

        // Cek apakah order tersimpan di DB
        $this->assertDatabaseHas('orders', [
            'customer_id' => $this->customer->id,
            'category' => 'beli-antar',
            'status' => 'menunggu_tawaran',
            'origin_address' => 'Warung Bu Sri',
            'destination_address' => 'Jl. Lowokwaru No. 12',
        ]);
    }

    public function test_jastiper_can_see_order_in_dashboard_feed()
    {
        // Set koordinat jastiper agar tidak null
        $this->jastiper->update([
            'current_lat' => -7.9839,
            'current_lng' => 112.6214,
        ]);

        // Buat order aktif di wilayah Malang dengan koordinat dekat jastiper
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip Martabak Keju',
            'origin_address' => 'Martabak 88',
            'origin_lat' => -7.9839,
            'origin_lng' => 112.6214,
            'destination_address' => 'Kos A',
            'recipient_name' => 'Budi',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 15000.00,
            'status' => 'menunggu_tawaran',
        ]);

        // Karena feed di-load secara async via JSON, kita hit JSON feed endpoint
        $this->actingAs($this->jastiper, 'jastiper')
            ->get(route('jastiper.orders.feed'))
            ->assertStatus(200)
            ->assertJsonFragment([
                'description' => 'Titip Martabak Keju',
                'estimated_fare_formatted' => 'Rp 15.000',
            ]);
    }

    /**
     * CATATAN MIGRASI KE BIDDING: dua test lama di bagian ini
     * (test_jastiper_can_accept_order & test_unverified_jastiper_cannot_accept_order)
     * menguji route `jastiper.orders.accept` yang SUDAH DIHAPUS karena alur feed umum
     * kini pakai sistem tawaran (bidding), bukan instant-accept lagi. Digantikan
     * dengan 2 test setara di bawah ini yang memakai route `jastiper.orders.offer`.
     * Cakupan test bidding yang lebih lengkap ada di tests/Feature/JastipBiddingTest.php.
     */
    public function test_jastiper_can_submit_offer_for_order()
    {
        // Buat order aktif di wilayah Malang
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip Martabak Keju',
            'origin_address' => 'Martabak 88',
            'destination_address' => 'Kos A',
            'recipient_name' => 'Budi',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 15000.00,
            'status' => 'menunggu_tawaran',
        ]);

        $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.orders.offer', $order->id), ['offered_price' => 15000])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // Pastikan status order berubah jadi ada_tawaran (bukan langsung diproses)
        $order->refresh();
        $this->assertEquals('ada_tawaran', $order->status);
        $this->assertNull($order->jastiper_id);

        $this->assertDatabaseHas('offers', [
            'order_id' => $order->id,
            'jastiper_id' => $this->jastiper->id,
            'status' => 'pending',
        ]);
    }

    public function test_unverified_jastiper_cannot_submit_offer()
    {
        // Ubah status verifikasi jastiper ke 'belum'
        $this->jastiper->update(['verification_status' => 'belum']);

        // Buat order aktif
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip Martabak Keju',
            'origin_address' => 'Martabak 88',
            'destination_address' => 'Kos A',
            'recipient_name' => 'Budi',
            'recipient_phone' => '081234567890',
            'estimated_fare' => 15000.00,
            'status' => 'menunggu_tawaran',
        ]);

        $this->actingAs($this->jastiper, 'jastiper')
            ->postJson(route('jastiper.orders.offer', $order->id), ['offered_price' => 15000])
            ->assertStatus(403);

        // Pastikan status order tidak berubah
        $order->refresh();
        $this->assertEquals('menunggu_tawaran', $order->status);
        $this->assertNull($order->jastiper_id);
    }
}