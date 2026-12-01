<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JastiperProfileNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
    }

    private function createJastiper(): Jastiper
    {
        $wilayah = \App\Models\Wilayah::first() ?? \App\Models\Wilayah::create([
            'nama' => 'Sidoarjo',
            'tipe' => 'kota',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
        ]);

        return Jastiper::create([
            'name' => 'Siti Jastiper',
            'phone_number' => '081234567890',
            'email' => 'siti@example.com',
            'password' => bcrypt('password123'),
            'work_status' => 'tersedia',
            'is_active' => true,
            'wilayah_id' => $wilayah->id,
            'radius_km' => 5.0,
        ]);
    }

    private function createCustomer(): Customer
    {
        return Customer::create([
            'phone_number' => '081299887766',
            'name' => 'Budi Customer',
            'password' => bcrypt('password123'),
        ]);
    }

    public function test_jastiper_profile_renders_menu_links_properly(): void
    {
        $jastiper = $this->createJastiper();

        $response = $this->actingAs($jastiper, 'jastiper')
            ->get(route('jastiper.profile'));

        $response->assertStatus(200);
        $response->assertSee('Tips Jastiper Handal');
        $response->assertSee(route('faq', ['from' => 'profile']));
        $response->assertSee(route('jastiper.earnings', ['from' => 'profile']));
        $response->assertSee(route('jastiper.area', ['from' => 'profile']));
        $response->assertSee(route('jastiper.verification', ['from' => 'profile']));
        $response->assertSee(route('jastiper.reviews'));
        $response->assertSee(route('terms', ['from' => 'profile']));
    }

    public function test_faq_back_button_points_to_jastiper_profile_when_jastiper_logged_in(): void
    {
        $jastiper = $this->createJastiper();

        $response = $this->actingAs($jastiper, 'jastiper')
            ->get(route('faq', ['from' => 'profile']));

        $response->assertStatus(200);
        $response->assertSee(route('jastiper.profile'));
        $response->assertSee('Kembali ke Profil');
        $response->assertDontSee(route('customer.profile'));
    }

    public function test_terms_and_privacy_back_button_points_to_jastiper_profile(): void
    {
        $jastiper = $this->createJastiper();

        $resTerms = $this->actingAs($jastiper, 'jastiper')
            ->get(route('terms', ['from' => 'profile']));
        $resTerms->assertStatus(200);
        $resTerms->assertSee(route('jastiper.profile'));

        $resPrivacy = $this->actingAs($jastiper, 'jastiper')
            ->get(route('privacy', ['from' => 'profile']));
        $resPrivacy->assertStatus(200);
        $resPrivacy->assertSee(route('jastiper.profile'));
    }

    public function test_logged_in_jastiper_accessing_customer_profile_redirects_to_jastiper_profile_not_login(): void
    {
        $jastiper = $this->createJastiper();

        $response = $this->actingAs($jastiper, 'jastiper')
            ->get(route('customer.profile'));

        $response->assertRedirect(route('jastiper.profile'));
    }

    public function test_customer_faq_back_button_points_to_customer_profile(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer, 'customer')
            ->get(route('faq'));

        $response->assertStatus(200);
        $response->assertSee(route('customer.profile'));
    }

    public function test_guest_faq_back_button_points_to_landing(): void
    {
        $response = $this->get(route('faq'));

        $response->assertStatus(200);
        $response->assertSee(url('/'));
        $response->assertSee('Kembali ke Beranda');
    }

    public function test_jastiper_history_header_has_no_notes_icon(): void
    {
        $jastiper = $this->createJastiper();

        $response = $this->actingAs($jastiper, 'jastiper')
            ->get(route('jastiper.history'));

        $response->assertStatus(200);
        $response->assertSee('Riwayat Pesanan');
        $response->assertDontSee('<span class="text-2xl">📋</span>', false);
    }

    public function test_jastiper_reviews_page_displays_customer_ratings_and_reviews(): void
    {
        $jastiper = $this->createJastiper();
        $customer = $this->createCustomer();
        $wilayah = \App\Models\Wilayah::first();

        $order = \App\Models\Order::create([
            'customer_id' => $customer->id,
            'jastiper_id' => $jastiper->id,
            'wilayah_id' => $wilayah->id,
            'category' => 'beli-antar',
            'description' => 'Titip Kopi Kenangan',
            'origin_address' => 'Lippo Plaza Sidoarjo',
            'destination_address' => 'Perum Pondok Jati',
            'recipient_name' => 'Budi Customer',
            'recipient_phone' => '081299887766',
            'weight_category' => 'ringan',
            'estimated_fare' => 15000,
            'agreed_fare' => 15000,
            'status' => 'selesai',
        ]);

        \App\Models\Rating::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'jastiper_id' => $jastiper->id,
            'rating' => 5,
            'review_text' => 'Pengiriman sangat cepat dan ramah!',
        ]);

        $response = $this->actingAs($jastiper, 'jastiper')
            ->get(route('jastiper.reviews'));

        $response->assertStatus(200);
        $response->assertSee('Penilaian & Ulasan');
        $response->assertSee('Budi Customer');
        $response->assertSee('Pengiriman sangat cepat dan ramah!');
        $response->assertSee('5.0');
        $response->assertSee(route('jastiper.profile'));
    }

    public function test_jastiper_reviews_page_shows_empty_state_when_no_reviews(): void
    {
        $jastiper = $this->createJastiper();

        $response = $this->actingAs($jastiper, 'jastiper')
            ->get(route('jastiper.reviews'));

        $response->assertStatus(200);
        $response->assertSee('Belum Ada Ulasan');
    }
}
