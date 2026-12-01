<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Wallet;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCsvImportTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;
    protected Wilayah $wilayahSby;
    protected Wilayah $wilayahSda;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'email' => 'admin@jastipkuy.com',
            'name' => 'Admin Test',
            'password_hash' => Hash::make('password123'),
        ]);

        $this->wilayahSby = Wilayah::firstOrCreate([
            'name' => 'Surabaya Kota',
        ], [
            'default_radius_km' => 10,
            'is_active' => true,
        ]);

        $this->wilayahSda = Wilayah::firstOrCreate([
            'name' => 'Sidoarjo',
        ], [
            'default_radius_km' => 10,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_download_customer_csv_template()
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.customers.import.template'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename="template_import_pelanggan.csv"');
        $content = $response->streamedContent();
        $this->assertStringContainsString('nama,no_hp,password,saldo_awal', $content);
        $this->assertStringContainsString('Budi Santoso', $content);
    }

    public function test_admin_can_import_customers_from_csv()
    {
        $csvContent = "nama,no_hp,password,saldo_awal\n" .
                      "Andi Pelanggan,081299990001,rahasia123,250000\n" .
                      "Sari Customer,081299990002,,500000\n";

        $file = UploadedFile::fake()->createWithContent('customers.csv', $csvContent);

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.customers.import'), [
                'csv_file' => $file,
            ]);

        $response->assertSessionHas('success');

        // Verifikasi Customer 1
        $c1 = Customer::where('phone_number', '081299990001')->first();
        $this->assertNotNull($c1);
        $this->assertEquals('Andi Pelanggan', $c1->name);
        $this->assertTrue(Hash::check('rahasia123', $c1->password));
        $this->assertEquals(250000.00, $c1->wallet->balance);

        // Verifikasi Customer 2 (default password 123456)
        $c2 = Customer::where('phone_number', '081299990002')->first();
        $this->assertNotNull($c2);
        $this->assertEquals('Sari Customer', $c2->name);
        $this->assertTrue(Hash::check('123456', $c2->password));
        $this->assertEquals(500000.00, $c2->wallet->balance);

        // Verifikasi mutasi transaksi dompet tercatat
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $c1->wallet->id,
            'type' => 'kredit',
            'amount' => 250000.00,
            'source' => 'initial_balance',
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $c2->wallet->id,
            'type' => 'kredit',
            'amount' => 500000.00,
            'source' => 'initial_balance',
        ]);
    }

    public function test_import_customers_skips_existing_phone_number()
    {
        Customer::create([
            'name' => 'Existing Cust',
            'phone_number' => '081299990001',
            'password' => Hash::make('oldpassword'),
        ]);

        $csvContent = "nama,no_hp,password,saldo_awal\n" .
                      "Duplicate Cust,081299990001,newpass,100000\n" .
                      "Fresh Cust,081299990003,pass123,150000\n";

        $file = UploadedFile::fake()->createWithContent('customers.csv', $csvContent);

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.customers.import'), [
                'csv_file' => $file,
            ]);

        $response->assertSessionHas('success');

        // Customer lama tidak berubah namanya atau passwordnya
        $cOld = Customer::where('phone_number', '081299990001')->first();
        $this->assertEquals('Existing Cust', $cOld->name);
        $this->assertTrue(Hash::check('oldpassword', $cOld->password));

        // Customer baru berhasil masuk
        $this->assertDatabaseHas('customers', [
            'phone_number' => '081299990003',
            'name' => 'Fresh Cust',
        ]);
    }

    public function test_admin_can_download_jastiper_csv_template()
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.jastipers.import.template'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename="template_import_jastiper.csv"');
        $content = $response->streamedContent();
        $this->assertStringContainsString('nama,no_hp,wilayah,radius_km,password,saldo_awal', $content);
        $this->assertStringContainsString('Ahmad Fauzi', $content);
    }

    public function test_admin_can_import_jastipers_with_pending_verification_and_login_ready()
    {
        $csvContent = "nama,no_hp,wilayah,radius_km,password,saldo_awal\n" .
                      "Joni Driver,085699990001,Sidoarjo,12,driverpass123,100000\n" .
                      "Bagus Rider,085699990002,Surabaya Kota,20,,50000\n";

        $file = UploadedFile::fake()->createWithContent('jastipers.csv', $csvContent);

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.jastipers.import'), [
                'csv_file' => $file,
            ]);

        $response->assertSessionHas('success');

        // Verifikasi Jastiper 1
        $j1 = Jastiper::where('phone_number', '085699990001')->first();
        $this->assertNotNull($j1);
        $this->assertEquals('Joni Driver', $j1->name);
        $this->assertTrue(Hash::check('driverpass123', $j1->password));
        $this->assertEquals($this->wilayahSda->id, $j1->wilayah_id);
        $this->assertEquals(12.00, (float)$j1->radius_km);
        // Sesuai revisi client: login sudah dibuat, namun status verifikasi awal butuh verifikasi ulang ('menunggu')
        $this->assertEquals('menunggu', $j1->verification_status);
        $this->assertEquals(100000.00, $j1->wallet->balance);

        // Verifikasi Jastiper 2 (default password 123456)
        $j2 = Jastiper::where('phone_number', '085699990002')->first();
        $this->assertNotNull($j2);
        $this->assertEquals('Bagus Rider', $j2->name);
        $this->assertTrue(Hash::check('123456', $j2->password));
        $this->assertEquals($this->wilayahSby->id, $j2->wilayah_id);
        $this->assertEquals(20.00, (float)$j2->radius_km);
        $this->assertEquals('menunggu', $j2->verification_status);
        $this->assertEquals(50000.00, $j2->wallet->balance);

        // Jastiper yang diimpor dapat langsung login dengan password yang dibuat
        $loginAttempt = auth('jastiper')->attempt([
            'phone_number' => '085699990001',
            'password' => 'driverpass123',
        ]);
        $this->assertTrue($loginAttempt);
    }

    public function test_import_jastipers_skips_existing_phone_number()
    {
        Jastiper::create([
            'name' => 'Existing Driver',
            'phone_number' => '085699990001',
            'password' => Hash::make('olddriverpass'),
            'wilayah_id' => $this->wilayahSby->id,
            'radius_km' => 10,
            'verification_status' => 'approved',
        ]);

        $csvContent = "nama,no_hp,wilayah,radius_km,password,saldo_awal\n" .
                      "Duplicate Driver,085699990001,Sidoarjo,15,newpass,50000\n" .
                      "New Driver,085699990005,Sidoarjo,10,newpass,75000\n";

        $file = UploadedFile::fake()->createWithContent('jastipers.csv', $csvContent);

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.jastipers.import'), [
                'csv_file' => $file,
            ]);

        $response->assertSessionHas('success');

        $jOld = Jastiper::where('phone_number', '085699990001')->first();
        $this->assertEquals('Existing Driver', $jOld->name);
        $this->assertEquals('approved', $jOld->verification_status);

        $this->assertDatabaseHas('jastiper', [
            'phone_number' => '085699990005',
            'name' => 'New Driver',
            'verification_status' => 'menunggu',
        ]);
    }

    public function test_admin_jastiper_index_displays_menunggu_verifikasi_badge_and_filters()
    {
        $jastiper = Jastiper::create([
            'name' => 'Calon Jastiper',
            'phone_number' => '085699990088',
            'password' => Hash::make('123456'),
            'wilayah_id' => $this->wilayahSda->id,
            'radius_km' => 10,
            'verification_status' => 'menunggu',
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.jastipers.index', ['verification_status' => 'pending']));

        $response->assertStatus(200);
        $response->assertSee('Calon Jastiper');
        $response->assertSee('Menunggu Verifikasi');
    }
}
