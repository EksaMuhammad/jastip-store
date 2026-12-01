<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Jastiper;
use App\Models\Wallet;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminJastiperBalanceAndOnlineStatusTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;
    protected Wilayah $wilayah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = Admin::where('email', 'admin@jastipkuy.com')->first();
        $this->wilayah = Wilayah::first();
    }

    public function test_admin_jastipers_index_displays_total_unwithdrawn_balance_card()
    {
        // Buat jastiper A dengan saldo 150.000 (offline)
        $jastiperA = Jastiper::create([
            'phone_number' => '081234567891',
            'name' => 'Driver Offline 1',
            'verification_status' => 'approved',
            'wilayah_id' => $this->wilayah->id,
            'radius_km' => 5.0,
            'work_status' => 'offline',
            'is_available' => false,
        ]);
        Wallet::create([
            'owner_type' => 'jastiper',
            'owner_id' => $jastiperA->id,
            'owner_role' => 'jastiper',
            'balance' => 150000,
        ]);

        // Buat jastiper B dengan saldo 350.000 (online)
        $jastiperB = Jastiper::create([
            'phone_number' => '081234567892',
            'name' => 'Driver Online 2',
            'verification_status' => 'approved',
            'wilayah_id' => $this->wilayah->id,
            'radius_km' => 5.0,
            'work_status' => 'tersedia',
            'is_available' => true,
        ]);
        Wallet::create([
            'owner_type' => 'jastiper',
            'owner_id' => $jastiperB->id,
            'owner_role' => 'jastiper',
            'balance' => 350000,
        ]);

        $this->actingAs($this->admin, 'admin');

        $response = $this->get(route('admin.jastipers.index'));
        $response->assertStatus(200);

        // Pastikan kartu total saldo keseluruhan jastiper tampil
        $response->assertSee('Total Saldo Belum Withdraw');
        $response->assertSee('Dana mengendap dompet jastiper');
        $response->assertSee('Sedang Online');
        $response->assertSee('Sedang Offline');

        $totalBalance = (float) Wallet::where('owner_role', 'jastiper')->sum('balance');
        $response->assertSee('Rp ' . number_format($totalBalance, 0, ',', '.'));
    }

    public function test_newly_created_jastiper_defaults_to_offline()
    {
        $jastiper = Jastiper::create([
            'phone_number' => '081299990001',
            'name' => 'Driver Baru',
            'verification_status' => 'approved',
            'wilayah_id' => $this->wilayah->id,
            'radius_km' => 5.0,
        ]);

        $this->assertEquals('offline', $jastiper->work_status);
        $this->assertFalse((bool) $jastiper->is_available);
    }

    public function test_jastiper_becomes_online_upon_login()
    {
        $jastiper = Jastiper::create([
            'phone_number' => '081299990002',
            'name' => 'Driver Login Test',
            'password' => \Illuminate\Support\Facades\Hash::make('secret123'),
            'verification_status' => 'approved',
            'wilayah_id' => $this->wilayah->id,
            'radius_km' => 5.0,
            'work_status' => 'offline',
            'is_available' => false,
        ]);

        // Simulasi login menggunakan password
        Livewire::test('auth.⚡otp-auth')
            ->set('role', 'jastiper')
            ->set('phone_number', '081299990002')
            ->call('startOtpProcess')
            ->set('login_password', 'secret123')
            ->call('loginWithPassword')
            ->assertRedirect(route('jastiper.dashboard'));

        $jastiper->refresh();
        $this->assertEquals('tersedia', $jastiper->work_status);
        $this->assertTrue((bool) $jastiper->is_available);
    }

    public function test_jastiper_becomes_offline_upon_logout()
    {
        $jastiper = Jastiper::create([
            'phone_number' => '081299990003',
            'name' => 'Driver Logout Test',
            'verification_status' => 'approved',
            'wilayah_id' => $this->wilayah->id,
            'radius_km' => 5.0,
            'work_status' => 'tersedia',
            'is_available' => true,
            'checkin_location' => 'Matos Malang',
        ]);

        $this->actingAs($jastiper, 'jastiper');

        $response = $this->post(route('logout'), ['role' => 'jastiper']);
        $response->assertRedirect('/');

        $jastiper->refresh();
        $this->assertEquals('offline', $jastiper->work_status);
        $this->assertFalse((bool) $jastiper->is_available);
        $this->assertNull($jastiper->checkin_location);
    }
}
