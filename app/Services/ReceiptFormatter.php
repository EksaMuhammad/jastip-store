<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Topup;
use Illuminate\Support\Str;

class ReceiptFormatter
{
    public const COLUMN_WIDTH = 32;

    /**
     * Format garis lurus penuh dengan karakter tertentu.
     */
    public static function line(string $char = '-', int $w = self::COLUMN_WIDTH): string
    {
        return str_repeat($char, $w) . "\n";
    }

    /**
     * Format teks rata tengah.
     */
    public static function center(string $text, int $w = self::COLUMN_WIDTH): string
    {
        $text = trim($text);
        if (mb_strlen($text) >= $w) {
            return mb_substr($text, 0, $w) . "\n";
        }
        $leftPadding = (int) floor(($w - mb_strlen($text)) / 2);
        return str_repeat(' ', $leftPadding) . $text . "\n";
    }

    /**
     * Format baris rata kiri-kanan dengan padding spasi dinamis.
     * Dijamin tidak akan melebihi lebar $w karakter.
     * Jika teks kiri terlalu panjang, teks kiri akan di-wrap ke baris sebelumnya.
     */
    public static function row(string $left, string $right, int $w = self::COLUMN_WIDTH): string
    {
        $left = rtrim($left);
        $right = trim($right);
        $rightLen = mb_strlen($right);

        // Jika digabung melebihi $w - 1 (minimal 1 spasi pemisah)
        if (mb_strlen($left) + $rightLen + 1 > $w) {
            $maxLeftLen = $w - $rightLen - 1;
            if ($maxLeftLen > 4) {
                // Potong teks kiri atau wrap
                $firstLeft = mb_substr($left, 0, $maxLeftLen);
                $spaces = $w - mb_strlen($firstLeft) - $rightLen;
                return $firstLeft . str_repeat(' ', max(1, $spaces)) . $right . "\n";
            } else {
                // Teks kiri di baris sendiri, teks kanan di baris berikutnya rata kanan
                $spaces = max(0, $w - $rightLen);
                return mb_substr($left, 0, $w) . "\n" . str_repeat(' ', $spaces) . $right . "\n";
            }
        }

        $spaces = $w - mb_strlen($left) - $rightLen;
        return $left . str_repeat(' ', max(1, $spaces)) . $right . "\n";
    }

    /**
     * Bungkus teks panjang menjadi baris-baris berukuran maksimal $w karakter.
     */
    public static function wrap(string $text, string $prefix = '', int $w = self::COLUMN_WIDTH): string
    {
        $text = trim($text);
        if (empty($text)) {
            return '';
        }

        $availWidth = $w - mb_strlen($prefix);
        if ($availWidth <= 0) {
            $prefix = '';
            $availWidth = $w;
        }

        $words = preg_split('/\s+/', $text);
        $lines = [];
        $currentLine = '';

        foreach ($words as $word) {
            if ($currentLine === '') {
                $currentLine = $word;
            } elseif (mb_strlen($currentLine . ' ' . $word) <= $availWidth) {
                $currentLine .= ' ' . $word;
            } else {
                $lines[] = $currentLine;
                $currentLine = $word;
            }
        }
        if ($currentLine !== '') {
            $lines[] = $currentLine;
        }

        $output = '';
        foreach ($lines as $i => $line) {
            $output .= ($i === 0 ? $prefix : str_repeat(' ', mb_strlen($prefix))) . mb_substr($line, 0, $availWidth) . "\n";
        }
        return $output;
    }

    /**
     * Resolusi nama kurir / jastiper riil.
     */
    public static function resolveJastiperName(Order $order): string
    {
        $acceptedOffer = $order->relationLoaded('offers')
            ? $order->offers->firstWhere('status', 'accepted')
            : $order->offers()->where('status', 'accepted')->with('jastiper')->first();

        return $order->jastiper?->name
            ?: $acceptedOffer?->jastiper?->name
            ?: ($order->relationLoaded('offers') ? $order->offers->first()?->jastiper?->name : null)
            ?: $order->offers()->with('jastiper')->latest()->first()?->jastiper?->name
            ?: 'Mitra JastipKuy';
    }

    /**
     * Format Struk Belanja Kasir Teks Monospace TEPAT 32 Kolom untuk Order.
     */
    public static function formatOrder(Order $order): string
    {
        $w = self::COLUMN_WIDTH;
        $out = '';

        // Header Toko / Perusahaan
        $out .= self::center('JASTIPKUY', $w);
        $out .= self::center('STRUK BELANJA KASIR', $w);
        $out .= self::center('PT JASTIPKUY SOLUSI INDONESIA', $w);
        $out .= self::center('Grand Slipi Tower Lt.9 Jakbar', $w);
        $out .= self::center('0812-1999-9820 | jastipkuy.com', $w);
        $out .= self::line('-', $w);

        // Metadata Order
        $noStruk = 'ORD-' . str_pad($order->id, 5, '0', STR_PAD_LEFT);
        $out .= self::row('No. Struk', $noStruk, $w);
        $out .= self::row('Waktu', $order->created_at->format('d/m/y H:i'), $w);

        $jastiperName = self::resolveJastiperName($order);
        $out .= self::row('Kurir', Str::limit($jastiperName, 17, ''), $w);

        $customerName = $order->customer->name ?? 'Customer';
        $out .= self::row('Pelanggan', Str::limit($customerName, 17, ''), $w);

        $recipientName = $order->recipient_name ?: ($order->customer->name ?? '-');
        $out .= self::row('Penerima', Str::limit($recipientName, 17, ''), $w);

        if (!empty($order->destination_address)) {
            $out .= self::wrap($order->destination_address, 'Tujuan   : ', $w);
        }

        $out .= self::line('-', $w);
        $out .= self::row('ITEM / QTY x HARGA', 'TOTAL', $w);
        $out .= self::line('-', $w);

        // Daftar Items
        $items = $order->orderItems;
        $subtotalItems = 0;

        if ($items && $items->isNotEmpty()) {
            foreach ($items as $it) {
                $uP = (float) ($it->actual_price ?: $it->estimated_price ?: 0);
                $qty = (int) ($it->quantity ?: 1);
                $rT = $uP * $qty;
                $subtotalItems += $rT;

                // Nama item (di-wrap jika > 32 kolom)
                $out .= self::wrap(strtoupper($it->clean_name), '', $w);

                // Baris perhitungan: Qty x Harga .... Total
                $leftCalc = '  ' . $qty . ' x ' . number_format($uP, 0, ',', '.');
                $rightTotal = number_format($rT, 0, ',', '.');
                $out .= self::row($leftCalc, $rightTotal, $w);

                if (!empty($it->merchant_name)) {
                    $out .= self::wrap('[Toko: ' . $it->merchant_name . ']', '  ', $w);
                }
            }
        } else {
            $desc = $order->description ?: 'Pesanan Belanja Titip';
            $downpayment = (float) ($order->downpayment_amount ?? 0);
            $subtotalItems = $downpayment;
            $out .= self::wrap(strtoupper($desc), '', $w);
            $out .= self::row('  1 x ' . number_format($downpayment, 0, ',', '.'), number_format($downpayment, 0, ',', '.'), $w);
        }

        // Addons jika ada
        if ($order->relationLoaded('addons') && $order->addons) {
            foreach ($order->addons as $addon) {
                if ($addon->status === 'paid' || $addon->status === 'disetujui') {
                    $addonPrice = (float) $addon->price;
                    $subtotalItems += $addonPrice;
                    $out .= self::wrap('[+] ' . strtoupper($addon->description), '', $w);
                    $out .= self::row('  1 x ' . number_format($addonPrice, 0, ',', '.'), number_format($addonPrice, 0, ',', '.'), $w);
                }
            }
        }

        $out .= self::line('-', $w);

        // Rincian Biaya
        $deliveryFee = (float) ($order->agreed_fare ?? $order->estimated_fare ?? 0);
        $serviceFee = 2000.0;
        $multiStopFee = (is_array($order->multi_stops) && count($order->multi_stops) > 1) ? (count($order->multi_stops) - 1) * 3000.0 : 0.0;
        $insuranceFee = $order->has_insurance ? (float) ($order->insurance_fee ?? 2000) : 0.0;

        $grandTotal = $subtotalItems + $deliveryFee + $serviceFee + $multiStopFee + $insuranceFee;
        if ($grandTotal <= 0 && $deliveryFee > 0) {
            $grandTotal = $deliveryFee + $serviceFee + $insuranceFee;
        }

        $out .= self::row('Subtotal', number_format($subtotalItems, 0, ',', '.'), $w);
        $out .= self::row('Ongkir Kurir', number_format($deliveryFee, 0, ',', '.'), $w);
        $out .= self::row('Biaya Layanan', number_format($serviceFee, 0, ',', '.'), $w);

        if ($multiStopFee > 0) {
            $out .= self::row('Multi-Toko', number_format($multiStopFee, 0, ',', '.'), $w);
        }
        if ($insuranceFee > 0) {
            $out .= self::row('Asuransi', number_format($insuranceFee, 0, ',', '.'), $w);
        }

        $out .= self::line('=', $w);

        // TOTAL BAYAR (Angka 'Rp' hanya di baris total)
        $out .= self::row('TOTAL', 'Rp ' . number_format($grandTotal, 0, ',', '.'), $w);

        // Metode & Status Bayar
        $paymentMethod = $order->payments->first()
            ? strtoupper($order->payments->first()->payment_method ?? 'SALDO E-WALLET')
            : 'SALDO E-WALLET';
        $out .= self::row('Metode', Str::limit($paymentMethod, 18, ''), $w);

        $isPaid = in_array($order->status, ['deal', 'diproses', 'barang_diambil', 'sedang_diantar', 'tiba_tujuan', 'selesai']);
        $statusText = $isPaid ? 'LUNAS' : strtoupper($order->status);
        $out .= self::row('Status', $statusText, $w);

        $out .= self::line('-', $w);

        // Kode Order & Penutup
        $orderCode = '*ORD' . str_pad($order->id, 6, '0', STR_PAD_LEFT) . '-' . $order->created_at->format('Ymd') . '*';
        $out .= self::center($orderCode, $w);
        $out .= "\n";
        $out .= self::center('Terima kasih atas', $w);
        $out .= self::center('kunjungan Anda', $w);
        $out .= self::center('=== JASTIPKUY ===', $w);

        return $out;
    }

    /**
     * Format Struk Bukti Top-Up Kasir Teks Monospace TEPAT 32 Kolom untuk Topup.
     */
    public static function formatTopup(Topup $topup, Customer $customer): string
    {
        $w = self::COLUMN_WIDTH;
        $out = '';

        $out .= self::center('JASTIPKUY', $w);
        $out .= self::center('STRUK BUKTI TOP-UP KASIR', $w);
        $out .= self::center('PT JASTIPKUY SOLUSI INDONESIA', $w);
        $out .= self::center('Grand Slipi Tower Lt.9 Jakbar', $w);
        $out .= self::center('0812-1999-9820 | Divisi Escrow', $w);
        $out .= self::line('-', $w);

        $noStruk = 'TOPUP-' . str_pad($topup->id, 5, '0', STR_PAD_LEFT);
        $out .= self::row('No. Struk', $noStruk, $w);
        $out .= self::row('Waktu', $topup->created_at->format('d/m/y H:i'), $w);
        $out .= self::row('Pelanggan', Str::limit($customer->name ?? 'Customer', 17, ''), $w);
        $out .= self::row('ID Akun', '#CUST-' . str_pad($customer->id, 4, '0', STR_PAD_LEFT), $w);

        $method = strtoupper($topup->channel ?: ($topup->method ?: 'TRANSFER / VA'));
        $out .= self::row('Metode', Str::limit($method, 17, ''), $w);

        if (!empty($topup->va_number)) {
            $out .= self::row('No. VA/Rek', $topup->va_number, $w);
        }
        if (!empty($topup->gateway_reference)) {
            $out .= self::row('Ref. GTW', Str::limit($topup->gateway_reference, 17, ''), $w);
        }

        $out .= self::line('-', $w);
        $out .= self::row('KETERANGAN', 'JUMLAH', $w);
        $out .= self::line('-', $w);

        $out .= self::row('Isi Saldo E-Wallet', number_format($topup->amount, 0, ',', '.'), $w);
        $out .= self::row('Biaya Admin', '0', $w);

        $out .= self::line('=', $w);
        $out .= self::row('TOTAL DITERIMA', 'Rp ' . number_format($topup->amount, 0, ',', '.'), $w);
        $out .= self::row('Status Saldo', 'AKTIF', $w);
        $out .= self::row('Status Top-Up', 'BERHASIL', $w);
        $out .= self::line('-', $w);

        $topupCode = '*TOPUP' . str_pad($topup->id, 5, '0', STR_PAD_LEFT) . '-' . $topup->created_at->format('Ymd') . '*';
        $out .= self::center($topupCode, $w);
        $out .= "\n";
        $out .= self::center('Terima kasih atas', $w);
        $out .= self::center('transaksi Anda', $w);
        $out .= self::center('=== JASTIPKUY ===', $w);

        return $out;
    }
}
