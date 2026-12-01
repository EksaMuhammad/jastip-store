<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Topup;
use App\Models\Wallet;
use App\Models\Wilayah;
use App\Services\ReceiptFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptFormatterTest extends TestCase
{
    use RefreshDatabase;

    public function test_helpers_guarantee_exact_32_characters_per_line(): void
    {
        // Line helper
        $line = ReceiptFormatter::line('-', 32);
        $this->assertEquals(33, strlen($line)); // 32 chars + 1 newline
        $this->assertEquals(str_repeat('-', 32), trim($line));

        // Center helper
        $center = ReceiptFormatter::center('JASTIPKUY', 32);
        $this->assertLessThanOrEqual(32, mb_strlen(rtrim($center, "\n")));
        $this->assertStringContainsString('JASTIPKUY', $center);

        // Row helper normal
        $row = ReceiptFormatter::row('No. Struk', 'ORD-00049', 32);
        $this->assertEquals(32, mb_strlen(rtrim($row, "\n")));

        // Row helper long left
        $longRow = ReceiptFormatter::row('Nama Item Sangat Panjang Sekali Melebihi Kolom', '24.000', 32);
        $lines = explode("\n", trim($longRow));
        foreach ($lines as $l) {
            $this->assertLessThanOrEqual(32, mb_strlen($l));
        }

        // Wrap helper
        $wrapped = ReceiptFormatter::wrap('Jl. Raya Sukodono No. 123 RT 05 RW 02 Sidoarjo Jawa Timur', 'Tujuan: ', 32);
        $wrapLines = explode("\n", trim($wrapped));
        foreach ($wrapLines as $wl) {
            $this->assertLessThanOrEqual(32, mb_strlen($wl));
        }
    }

    public function test_format_order_never_exceeds_32_characters_per_line(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
            'default_radius_km' => 10.0,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'name' => 'Joni Customer',
            'phone_number' => '081234567890',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'wilayah_id' => $wilayah->id,
            'category' => 'beli-antar',
            'weight_category' => 'ringan',
            'description' => 'Kopi Kenangan Mantan Large',
            'status' => 'selesai',
            'estimated_fare' => 30500,
            'agreed_fare' => 30500,
            'destination_address' => 'Sedengan Mijen, Krian, Sidoarjo',
            'recipient_name' => 'Joni Customer',
            'recipient_phone' => '081234567890',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'name' => 'KOPI KENANGAN MANTAN LARGE',
            'merchant_name' => 'Kopi Kenangan - Sidoarjo',
            'quantity' => 1,
            'estimated_price' => 24000,
            'actual_price' => 24000,
        ]);

        $order->load(['customer', 'orderItems', 'payments', 'offers.jastiper']);

        $receiptText = ReceiptFormatter::formatOrder($order);

        $this->assertStringContainsString('JASTIPKUY', $receiptText);
        $this->assertStringContainsString('STRUK BELANJA KASIR', $receiptText);
        $this->assertStringContainsString('ORD-' . str_pad($order->id, 5, '0', STR_PAD_LEFT), $receiptText);
        $this->assertStringContainsString('KOPI KENANGAN MANTAN LARGE', $receiptText);
        $this->assertStringContainsString('24.000', $receiptText);
        $this->assertStringContainsString('30.500', $receiptText);
        $this->assertStringContainsString('2.000', $receiptText);
        $this->assertStringContainsString('Rp 56.500', $receiptText);
        $this->assertStringNotContainsString('reimbursement', strtolower($receiptText));
        $this->assertStringNotContainsString('pembukuan', strtolower($receiptText));

        // Verifikasi ketat setiap baris <= 32 karakter
        $lines = explode("\n", $receiptText);
        foreach ($lines as $index => $line) {
            $len = mb_strlen($line);
            $this->assertLessThanOrEqual(
                32,
                $len,
                "Baris ke-" . ($index + 1) . " melebihi 32 karakter ({$len} karakter): \"{$line}\""
            );
        }
    }

    public function test_format_topup_never_exceeds_32_characters_per_line(): void
    {
        $wilayah = Wilayah::create([
            'name' => 'Sidoarjo',
            'latitude' => -7.4478,
            'longitude' => 112.7183,
            'default_radius_km' => 10.0,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'name' => 'Budi Santoso Super Panjang',
            'phone_number' => '081299887766',
            'password' => bcrypt('password'),
            'wilayah_id' => $wilayah->id,
        ]);

        $wallet = Wallet::create([
            'owner_role' => 'customer',
            'owner_id' => $customer->id,
            'balance' => 500000,
        ]);

        $topup = Topup::create([
            'wallet_id' => $wallet->id,
            'amount' => 500000,
            'status' => 'berhasil',
            'channel' => 'BCA Virtual Account',
            'va_number' => '80777081299887766',
            'verified_at' => now(),
        ]);

        $receiptText = ReceiptFormatter::formatTopup($topup, $customer);

        $this->assertStringContainsString('JASTIPKUY', $receiptText);
        $this->assertStringContainsString('STRUK BUKTI TOP-UP KASIR', $receiptText);
        $this->assertStringContainsString('Rp 500.000', $receiptText);
        $this->assertStringNotContainsString('reimbursement', strtolower($receiptText));

        // Verifikasi ketat setiap baris <= 32 karakter
        $lines = explode("\n", $receiptText);
        foreach ($lines as $index => $line) {
            $len = mb_strlen($line);
            $this->assertLessThanOrEqual(
                32,
                $len,
                "Baris ke-" . ($index + 1) . " melebihi 32 karakter ({$len} karakter): \"{$line}\""
            );
        }
    }
}

