<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MerchantProductImportTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::create([
            'name' => 'Mie Gacoan Sidoarjo',
            'email' => 'gacoan.sda@example.com',
            'password' => bcrypt('password123'),
            'phone_number' => '081234567890',
            'type' => 'food',
            'address' => 'Jl. Pahlawan No. 42, Sidoarjo',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
            'is_active' => true,
        ]);
    }

    public function test_merchant_can_download_product_csv_template()
    {
        $response = $this->actingAs($this->merchant, 'merchant')
            ->get(route('merchant.products.import.template'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename="template_import_produk_toko.csv"');

        $content = $response->streamedContent();
        $this->assertStringContainsString('nama_produk,harga,kategori,deskripsi,harga_diskon,status', $content);
        $this->assertStringContainsString('Mie Hompimpa Level 1', $content);
    }

    public function test_merchant_can_import_products_from_csv()
    {
        $csvContent = "nama_produk,harga,kategori,deskripsi,harga_diskon,status\n" .
                      "Mie Iblis Level 3,12000,Mie Pedas,Mie pedas gurih taburan ayam,10000,ready\n" .
                      "Pangsit Goreng Jumbo,15000,Dimsum,Pangsit renyah isi ayam udang,,ready\n" .
                      "Es Genderuwo,9000,Minuman,Es cincau segar sirup merah,,habis\n";

        $file = UploadedFile::fake()->createWithContent('products.csv', $csvContent);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.products.import'), [
                'csv_file' => $file,
            ]);

        $response->assertRedirect(route('merchant.products.index'));
        $response->assertSessionHas('success');

        // Verifikasi Produk 1
        $p1 = Product::where('merchant_id', $this->merchant->id)->where('name', 'Mie Iblis Level 3')->first();
        $this->assertNotNull($p1);
        $this->assertEquals(12000.00, (float)$p1->estimated_price);
        $this->assertEquals(10000.00, (float)$p1->discount_price);
        $this->assertTrue($p1->is_available);
        $this->assertNotNull($p1->hpp_price);
        $this->assertNotNull($p1->discount_hpp_price);
        $this->assertEquals('Mie Pedas', $p1->category->name);
        $this->assertEquals($this->merchant->id, $p1->category->merchant_id);

        // Verifikasi Produk 2
        $p2 = Product::where('merchant_id', $this->merchant->id)->where('name', 'Pangsit Goreng Jumbo')->first();
        $this->assertNotNull($p2);
        $this->assertEquals(15000.00, (float)$p2->estimated_price);
        $this->assertNull($p2->discount_price);
        $this->assertTrue($p2->is_available);
        $this->assertEquals('Dimsum', $p2->category->name);

        // Verifikasi Produk 3 (Status habis)
        $p3 = Product::where('merchant_id', $this->merchant->id)->where('name', 'Es Genderuwo')->first();
        $this->assertNotNull($p3);
        $this->assertEquals(9000.00, (float)$p3->estimated_price);
        $this->assertFalse($p3->is_available);
        $this->assertEquals('Minuman', $p3->category->name);

        // Total produk yang tersimpan
        $this->assertEquals(3, Product::where('merchant_id', $this->merchant->id)->count());
    }

    public function test_merchant_import_skips_invalid_rows()
    {
        $csvContent = "nama_produk,harga,kategori,deskripsi,harga_diskon,status\n" .
                      ",12000,Mie Pedas,Nama kosong,,ready\n" .
                      "Es Teh Manis,0,Minuman,Harga nol,,ready\n" .
                      "Menu Valid,15000,Kategori Valid,Keterangan,,ready\n";

        $file = UploadedFile::fake()->createWithContent('products.csv', $csvContent);

        $response = $this->actingAs($this->merchant, 'merchant')
            ->post(route('merchant.products.import'), [
                'csv_file' => $file,
            ]);

        $response->assertRedirect(route('merchant.products.index'));
        $response->assertSessionHas('success');

        // Hanya 1 produk valid yang masuk
        $this->assertEquals(1, Product::where('merchant_id', $this->merchant->id)->count());
        $this->assertDatabaseHas('products', [
            'merchant_id' => $this->merchant->id,
            'name' => 'Menu Valid',
        ]);
    }

    public function test_merchant_import_modal_rendered_in_index_and_create()
    {
        $resIndex = $this->actingAs($this->merchant, 'merchant')
            ->get(route('merchant.products.index'));
        $resIndex->assertStatus(200);
        $resIndex->assertSee('Import CSV');
        $resIndex->assertSee('modal-import-products');

        $resCreate = $this->actingAs($this->merchant, 'merchant')
            ->get(route('merchant.products.create'));
        $resCreate->assertStatus(200);
        $resCreate->assertSee('Punya Puluhan atau Ratusan Menu / Produk?');
        $resCreate->assertSee('modal-import-products');
    }
}

