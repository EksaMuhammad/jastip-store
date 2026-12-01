<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class OtpAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed default CancellationPolicies as required by models/events
        $this->artisan('db:seed');
    }

    public function test_login_page_renders_successfully()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSeeLivewire('auth.otp-auth');
    }

    public function test_new_user_shows_registration_fields()
    {
        Livewire::test('auth.otp-auth')
            ->set('phone_number', '089999999999')
            ->set('role', 'customer')
            ->call('startOtpProcess')
            ->assertSet('step', 1)
            ->assertSet('is_new_user', true);
    }

    public function test_can_register_new_customer_with_password()
    {
        Livewire::test('auth.otp-auth')
            ->set('phone_number', '089999999999')
            ->set('role', 'customer')
            ->call('startOtpProcess')
            ->assertSet('is_new_user', true)
            ->set('name', 'Andi Wijaya')
            ->set('password', 'secret123')
            ->call('registerAndSendOtp')
            ->assertSet('step', 2);

        $this->assertDatabaseHas('customers', [
            'phone_number' => '089999999999',
            'name' => 'Andi Wijaya'
        ]);

        $customer = Customer::where('phone_number', '089999999999')->first();
        $this->assertTrue(Hash::check('secret123', $customer->password));
    }

    public function test_can_register_new_jastiper()
    {
        $wilayah = Wilayah::first();

        Livewire::test('auth.otp-auth')
            ->set('phone_number', '089999999998')
            ->set('role', 'jastiper')
            ->call('startOtpProcess')
            ->assertSet('is_new_user', true)
            ->set('name', 'Bambang Jastip')
            ->set('password', 'secret123')
            ->set('wilayah_id', $wilayah->id)
            ->call('registerAndSendOtp')
            ->assertSet('step', 2);

        $this->assertDatabaseHas('jastiper', [
            'phone_number' => '089999999998',
            'name' => 'Bambang Jastip',
            'wilayah_id' => $wilayah->id,
        ]);
    }

    public function test_can_login_with_password_directly()
    {
        $customer = Customer::create([
            'phone_number' => '085555555555',
            'name' => 'Test Customer',
            'password' => Hash::make('secret123'),
        ]);

        // Access login page, phone number check should show password field
        Livewire::test('auth.otp-auth')
            ->set('phone_number', '085555555555')
            ->set('role', 'customer')
            ->call('startOtpProcess')
            ->assertSet('show_password_field', true)
            ->assertSet('is_new_user', false)
            ->set('login_password', 'secret123')
            ->call('loginWithPassword')
            ->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticatedAs($customer, 'customer');
    }

    public function test_can_verify_otp_and_login_customer()
    {
        $customer = Customer::create([
            'phone_number' => '085555555555',
            'name' => 'Test Customer',
            'otp_code' => '123456',
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        Livewire::test('auth.otp-auth')
            ->set('phone_number', '085555555555')
            ->set('role', 'customer')
            ->set('step', 2)
            ->set('otp_input', '123456')
            ->call('verifyOtp')
            ->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticatedAs($customer, 'customer');
    }

    public function test_phone_number_normalization()
    {
        // 1. Inputs starting with 62 or +62
        $customer = Customer::create([
            'phone_number' => '081122334455',
            'name' => 'Budi Utomo',
            'password' => Hash::make('secret123'),
        ]);

        Livewire::test('auth.otp-auth')
            ->set('phone_number', '+6281122334455')
            ->set('role', 'customer')
            ->call('startOtpProcess')
            ->assertSet('phone_number', '081122334455') // Assert normalization to 08...
            ->assertSet('show_password_field', true)
            ->set('login_password', 'secret123')
            ->call('loginWithPassword')
            ->assertRedirect(route('customer.dashboard'));
    }

    public function test_leading_zero_stripped_and_display_phone_without_zero()
    {
        $component = Livewire::test('auth.otp-auth')
            ->set('phone_number', '081234567890');

        // Nomor yang dimasukkan dengan awalan 0 otomatis ditrim menjadi 812...
        $this->assertEquals('81234567890', $component->get('phone_number'));

        // Saat lanjut, diproses dan dinormalisasi untuk database/pemeriksaan
        $component->call('startOtpProcess')
            ->assertSet('is_new_user', true);

        // Helper getDisplayPhone selalu mengembalikan nomor tanpa awalan 0 untuk pendamping badge +62
        $this->assertEquals('81234567890', $component->instance()->getDisplayPhone());

        // Saat user ingin ganti nomor dari form registrasi
        $component->call('changePhoneNumber')
            ->assertSet('is_new_user', false)
            ->assertSet('phone_number', '81234567890');
    }

    public function test_login_page_does_not_have_help_question_mark_button_and_terms_links_use_from_login(): void
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);

        // Tombol tanda tanya (?) sudah dihapus
        $response->assertDontSee('title="Bantuan"', false);
        $response->assertDontSee('Lanjut dengan Apple');
        $response->assertDontSee('Lanjut dengan Google');

        // Link terms dan privacy mengarah dengan parameter from=login
        $response->assertSee(route('terms', ['from' => 'login']));
        $response->assertSee(route('privacy', ['from' => 'login']));
    }

    public function test_terms_and_privacy_navigation_isolation_between_login_and_profile(): void
    {
        $customer = Customer::create([
            'phone_number' => '089988776655',
            'name' => 'Isolation Test Customer',
            'password' => Hash::make('secret123'),
        ]);

        // 1. Akses dari login flow: walau sesi customer aktif, kembali HARUS ke login bukan ke profil
        $responseFromLogin = $this->actingAs($customer, 'customer')
            ->get(route('terms', ['from' => 'login']));

        $responseFromLogin->assertStatus(200);
        $responseFromLogin->assertSee('Kembali ke Halaman Masuk');
        $responseFromLogin->assertSee(route('login'));
        $responseFromLogin->assertDontSee('Kembali ke Profil');

        // 2. Akses dari profil: kembali HARUS ke profil
        $responseFromProfile = $this->actingAs($customer, 'customer')
            ->get(route('terms', ['from' => 'profile']));

        $responseFromProfile->assertStatus(200);
        $responseFromProfile->assertSee('Kembali ke Profil');
        $responseFromProfile->assertSee(route('customer.profile'));
        $responseFromProfile->assertDontSee('Kembali ke Halaman Masuk');
    }
}
