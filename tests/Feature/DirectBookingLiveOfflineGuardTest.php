<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DirectBookingLiveOfflineGuardTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $wilayah;
    protected Jastiper $jastiper;
    protected Customer $customer;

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

        $this->jastiper = Jastiper::create([
            'name' => 'Raka Jastiper Live',
            'phone_number' => '081234561122',
            'password' => bcrypt('password'),
            'vehicle_plate' => 'W 2026 LV',
            'verification_status' => 'approved',
            'work_status' => Jastiper::STATUS_TERSEDIA,
            'is_available' => true,
            'radius_km' => 5.0,
            'wilayah_id' => $this->wilayah->id,
            'current_lat' => -7.4428,
            'current_lng' => 112.6175,
            'checkin_location' => 'Kecamatan Wonoayu',
            'checked_in_at' => now(),
        ]);

        $this->customer = Customer::create([
            'name' => 'Sinta Customer',
            'phone_number' => '081299881122',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_customer_active_feed_returns_live_checkin_jastipers_and_drops_them_when_offline(): void
    {
        $resOnline = $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.orders.active-feed'));

        $resOnline->assertStatus(200);
        $resOnline->assertJsonCount(1, 'checkin_jastipers');
        $resOnline->assertJsonPath('checkin_jastipers.0.name', 'Raka Jastiper Live');
        $resOnline->assertJsonPath('checkin_jastipers.0.checkin_location', 'Kecamatan Wonoayu');

        // Jastiper mendadak offline
        $this->jastiper->setWorkStatus(Jastiper::STATUS_OFFLINE);

        $resOffline = $this->actingAs($this->customer, 'customer')
            ->getJson(route('customer.orders.active-feed'));

        $resOffline->assertStatus(200);
        $resOffline->assertJsonCount(0, 'checkin_jastipers');
    }

    public function test_create_order_form_detaches_direct_booking_mid_fill_when_jastiper_goes_offline_and_keeps_user_input(): void
    {
        $this->actingAs($this->customer, 'customer');

        // Simulasikan customer membuka form dari kartu check-in jastiper
        $component = Livewire::withQueryParams([
            'jastiper_id' => $this->jastiper->id,
            'location' => 'Kecamatan Wonoayu',
        ])->test('customer.create-order-form')
            ->assertSet('jastiper_id', $this->jastiper->id)
            ->assertSet('direct_jastiper_name', 'Raka Jastiper Live')
            ->assertSet('direct_from_checkin', true)
            ->set('description', 'Titip Ayam Geprek 2 porsi pedas')
            ->set('destination_address', 'Perum Pondok Jati Sidoarjo');

        // Di tengah customer mengisi data, jastiper tiba-tiba offline
        $this->jastiper->setWorkStatus(Jastiper::STATUS_OFFLINE);

        // Polling Livewire checkTargetJastiperStatus berjalan otomatis tiap 5 detik
        $component->call('checkTargetJastiperStatus')
            ->assertSet('jastiper_id', null)
            ->assertSet('direct_from_checkin', false)
            ->assertSet('description', 'Titip Ayam Geprek 2 porsi pedas')
            ->assertSet('destination_address', 'Perum Pondok Jati Sidoarjo')
            ->assertSee('Booking Langsung Dialihkan Otomatis')
            ->assertSee('Raka Jastiper Live');
    }

    public function test_submit_order_blocks_direct_booking_if_jastiper_went_offline_at_last_second(): void
    {
        $this->actingAs($this->customer, 'customer');

        $component = Livewire::withQueryParams([
            'jastiper_id' => $this->jastiper->id,
            'location' => 'Kecamatan Wonoayu',
        ])->test('customer.create-order-form')
            ->set('category', 'beli-antar')
            ->set('description', 'Titip Es Teh Jumbo 3 cup')
            ->set('estimated_item_price', 30000)
            ->set('origin_address', 'Kecamatan Wonoayu')
            ->set('destination_address', 'Alun-alun Sidoarjo')
            ->set('recipient_name', 'Sinta Customer')
            ->set('recipient_phone', '081299881122');

        // Detik terakhir sebelum submit, jastiper offline
        $this->jastiper->setWorkStatus(Jastiper::STATUS_OFFLINE);

        $component->call('submitOrder')
            ->assertSet('jastiper_id', null)
            ->assertSee('baru saja Offline');

        // Pastikan TIDAK ada order direct booking nyangkut ke jastiper offline
        $this->assertEquals(0, Order::count());
    }

    public function test_opening_form_with_already_offline_jastiper_immediately_falls_back_to_general_mode(): void
    {
        $this->jastiper->setWorkStatus(Jastiper::STATUS_OFFLINE);

        $this->actingAs($this->customer, 'customer');

        Livewire::withQueryParams([
            'jastiper_id' => $this->jastiper->id,
            'location' => 'Kecamatan Wonoayu',
        ])->test('customer.create-order-form')
            ->assertSet('jastiper_id', null)
            ->assertSet('origin_address', 'Kecamatan Wonoayu')
            ->assertSee('Booking Langsung Dialihkan Otomatis');
    }
}

