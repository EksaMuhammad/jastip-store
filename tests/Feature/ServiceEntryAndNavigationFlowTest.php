<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceEntryAndNavigationFlowTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Wilayah::firstOrCreate([
            'name' => 'Sidoarjo',
        ], [
            'default_radius_km' => 10,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'name' => 'Dewi Customer',
            'phone_number' => '081234560099',
            'password' => bcrypt('password123'),
        ]);
    }

    public function test_dashboard_removes_middle_pesan_button_and_desktop_pesan_jastip_link(): void
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Layanan Belanja Jastip');
        $response->assertSee(route('customer.orders.create') . '?cat=ambil-antar', false);
        $response->assertSee(route('customer.orders.create') . '?cat=kirim-pihak-ketiga', false);
        $response->assertDontSee('<!-- Pesan Jastip (Middle) -->', false);
        $response->assertDontSee('>Pesan Jastip</a>', false);
    }

    public function test_beli_antar_and_belanja_retail_show_one_row_custom_order_prompt_even_when_empty(): void
    {
        $this->actingAs($this->customer, 'customer');

        $foodIndex = $this->get(route('customer.food'));
        $foodIndex->assertStatus(200);
        $foodIndex->assertSee('Tidak menemukan makanan atau toko yang kamu cari?');
        $foodIndex->assertSee(route('customer.orders.create', ['cat' => 'beli-antar']), false);

        $foodNearby = $this->get(route('customer.food.nearby'));
        $foodNearby->assertStatus(200);
        $foodNearby->assertSee('Tidak menemukan makanan atau resto yang kamu cari?');
        $foodNearby->assertSee(route('customer.orders.create', ['cat' => 'beli-antar']), false);

        $mart = $this->get(route('customer.mart'));
        $mart->assertStatus(200);
        $mart->assertSee('Tidak menemukan barang yang kamu cari?');
        $mart->assertSee(route('customer.orders.create', ['cat' => 'toko-kirim']), false);
    }

    public function test_order_create_form_hides_category_logo_picker_and_adapts_header_per_service(): void
    {
        $this->actingAs($this->customer, 'customer');

        $cases = [
            'beli-antar' => 'Form Beli-Antar',
            'toko-kirim' => 'Form Belanja Retail',
            'ambil-antar' => 'Form Ambil & Antar',
            'kirim-pihak-ketiga' => 'Form Pihak Ketiga',
        ];

        foreach ($cases as $cat => $expectedHeading) {
            $resp = $this->get(route('customer.orders.create', ['cat' => $cat]));
            $resp->assertStatus(200);
            $resp->assertSee($expectedHeading);
            $resp->assertDontSee('Pilih Layanan Jastip');
            $resp->assertDontSee('images/services/beli-antar.png');
            $resp->assertDontSee('images/services/ambil-antar.png');
            $resp->assertDontSee('images/services/toko-kirim.png');
            $resp->assertDontSee('images/services/kirim-pihak-ketiga.png');
        }
    }
}
