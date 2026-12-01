<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Topup;
use App\Models\Wallet;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptImageShareTest extends TestCase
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
            'name' => 'Customer Nota',
            'phone_number' => '081233445566',
            'password' => bcrypt('password'),
            'wilayah_id' => $this->wilayah->id,
        ]);

        $this->jastiper = Jastiper::create([
            'name' => 'Kurir Nota',
            'phone_number' => '081277889900',
            'password' => bcrypt('password'),
            'vehicle_plate' => 'W 9999 JK',
            'verification_status' => 'approved',
            'work_status' => 'tersedia',
            'radius_km' => 10.0,
            'wilayah_id' => $this->wilayah->id,
        ]);

        $this->order = Order::create([
            'customer_id' => $this->customer->id,
            'jastiper_id' => $this->jastiper->id,
            'wilayah_id' => $this->wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Titip Pizza & Minuman',
            'status' => 'selesai',
            'estimated_fare' => 15000,
            'agreed_fare' => 15000,
            'destination_address' => 'Jl. Pahlawan No. 10, Sidoarjo',
            'recipient_name' => 'Customer Nota',
            'recipient_phone' => '081233445566',
        ]);

        OrderItem::create([
            'order_id' => $this->order->id,
            'name' => 'Pizza Meat Lovers Reguler',
            'quantity' => 1,
            'estimated_price' => 75000,
            'actual_price' => 75000,
        ]);
    }

    public function test_order_invoice_page_renders_share_photo_button_and_asset()
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.invoice', $this->order->id));

        $response->assertStatus(200);
        $response->assertSee('id="invoice-receipt-sheet"', false);
        $response->assertSee('id="thermal-receipt-sheet"', false);
        $response->assertSee('Model 1: Faktur Formal (A4)');
        $response->assertSee('Model 2: Struk Kasir (POS)');
        $response->assertSee('Bagikan Foto Nota');
        $response->assertSee('/js/receipt-image-sharer.js');
        $response->assertSee('shareReceipt(this)', false);
    }

    public function test_order_invoice_page_renders_thermal_receipt_model_for_office_reimbursement()
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.invoice', ['id' => $this->order->id, 'format' => 'struk']));

        $response->assertStatus(200);
        $response->assertSee('id="thermal-receipt-sheet"', false);
        $response->assertSee('STRUK BELANJA KASIR RESMI');
        $response->assertSee('BUKTI TRANSAKSI KASIR SAH');
        $response->assertSee('ORD-' . str_pad($this->order->id, 5, '0', STR_PAD_LEFT));
    }

    public function test_customer_order_show_page_renders_both_print_and_receipt_models()
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $this->order->id));

        $response->assertStatus(200);
        $response->assertSee('Cetak Faktur (A4 / PDF)');
        $response->assertSee('Cetak Model Struk (Thermal POS)');
        $response->assertSee('id="invoice-receipt-sheet"', false);
        $response->assertSee('id="thermal-receipt-sheet"', false);
    }

    public function test_public_receipt_url_renders_share_photo_button()
    {
        $response = $this->get($this->order->public_receipt_url);

        $response->assertStatus(200);
        $response->assertSee('id="invoice-receipt-sheet"', false);
        $response->assertSee('Bagikan Foto Nota');
        $response->assertSee('/js/receipt-image-sharer.js');
    }

    public function test_customer_order_show_modal_renders_share_photo_action()
    {
        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $this->order->id));

        $response->assertStatus(200);
        $response->assertSee('shareInvoiceAsImage', false);
        $response->assertSee('Bagikan Foto Nota');
        $response->assertSee('/js/receipt-image-sharer.js');
    }

    public function test_wallet_topup_invoice_page_renders_share_photo_button_and_asset()
    {
        $wallet = Wallet::create([
            'owner_role' => 'customer',
            'owner_id' => $this->customer->id,
            'balance' => 100000,
        ]);

        $topup = Topup::create([
            'wallet_id' => $wallet->id,
            'amount' => 100000,
            'status' => 'berhasil',
            'channel' => 'BCA Virtual Account',
            'va_number' => '80777081233445566',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.wallet.topup.invoice', $topup->id));

        $response->assertStatus(200);
        $response->assertSee('id="topup-receipt-sheet"', false);
        $response->assertSee('id="topup-thermal-receipt-sheet"', false);
        $response->assertSee('Model 1: Faktur Formal (A4)');
        $response->assertSee('Model 2: Struk Kasir (POS)');
        $response->assertSee('Bagikan Foto');
        $response->assertSee('/js/receipt-image-sharer.js');
        $response->assertSee('shareTopupReceipt(this)', false);
    }

    public function test_wallet_topup_invoice_page_renders_thermal_receipt_model_for_office_reimbursement()
    {
        $wallet = Wallet::create([
            'owner_role' => 'customer',
            'owner_id' => $this->customer->id,
            'balance' => 250000,
        ]);

        $topup = Topup::create([
            'wallet_id' => $wallet->id,
            'amount' => 250000,
            'status' => 'berhasil',
            'channel' => 'Mandiri Virtual Account',
            'va_number' => '89555081233445566',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.wallet.topup.invoice', ['id' => $topup->id, 'format' => 'struk']));

        $response->assertStatus(200);
        $response->assertSee('id="topup-thermal-receipt-sheet"', false);
        $response->assertSee('STRUK BUKTI TOP-UP KASIR RESMI');
        $response->assertSee('BUKTI TOP-UP KASIR SAH');
        $response->assertSee('TOPUP-' . str_pad($topup->id, 5, '0', STR_PAD_LEFT));
        $response->assertSee('PENGISIAN SALDO E-WALLET');
        $response->assertSee('Rp250.000');
    }

    public function test_receipt_image_sharer_javascript_file_is_present_and_has_required_functions()
    {
        $path = public_path('js/receipt-image-sharer.js');
        $this->assertFileExists($path);

        $content = file_get_contents($path);
        $this->assertStringContainsString('window.ensureHtml2Canvas', $content);
        $this->assertStringContainsString('window.shareReceiptElementAsImage', $content);
        $this->assertStringContainsString('navigator.share', $content);
        $this->assertStringContainsString('new File([blob]', $content);
        $this->assertStringContainsString('image/png', $content);
    }

    public function test_cancelled_order_invoice_disables_print_share_and_copy_actions()
    {
        $this->order->update(['status' => 'dibatalkan']);

        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.invoice', ['id' => $this->order->id, 'format' => 'struk']));

        $response->assertStatus(200);
        $response->assertSee('Pesanan Ini Telah Dibatalkan');
        $response->assertSee('Salin Teks (Dibatalkan)');
        $response->assertSee('Bagikan Foto Struk (Nonaktif)');
        $response->assertSee('Cetak Struk (Nonaktif)');
        $response->assertSee('Struk Tidak Dapat Disalin (Pesanan Dibatalkan)');
        $response->assertDontSee('Tips Cetak');
    }

    public function test_cancelled_order_show_page_hides_print_buttons()
    {
        $this->order->update(['status' => 'dibatalkan']);

        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.orders.show', $this->order->id));

        $response->assertStatus(200);
        $response->assertSee('Pesanan Dibatalkan • Struk / Nota Tidak Tersedia');
        $response->assertDontSee('Cetak Faktur (A4 / PDF)');
    }

    public function test_cancelled_topup_invoice_disables_print_share_and_copy_actions()
    {
        $wallet = Wallet::create([
            'owner_role' => 'customer',
            'owner_id' => $this->customer->id,
            'balance' => 0,
        ]);

        $topup = Topup::create([
            'wallet_id' => $wallet->id,
            'amount' => 50000,
            'status' => 'batal',
            'channel' => 'BCA Virtual Account',
            'va_number' => '80777081233445566',
        ]);

        $response = $this->actingAs($this->customer, 'customer')
            ->get(route('customer.wallet.topup.invoice', ['id' => $topup->id, 'format' => 'struk']));

        $response->assertStatus(200);
        $response->assertSee('Top-Up Dibatalkan / Gagal');
        $response->assertSee('Salin Teks (Dibatalkan)');
        $response->assertSee('Bagikan Foto Struk (Nonaktif)');
        $response->assertSee('Cetak Struk (Nonaktif)');
        $response->assertSee('Struk Tidak Dapat Disalin (Top-Up Dibatalkan)');
        $response->assertDontSee('Tips Cetak');
    }
}
