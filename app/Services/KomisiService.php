<?php

namespace App\Services;

use App\Models\Komisi;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Titik pusat perhitungan & pencatatan komisi platform (Brief Sprint 8
 * Bagian 3 §2.2). Dipanggil oleh OrderCompletionService setiap order
 * berpindah ke status 'selesai'.
 *
 * Persentase komisi diambil dari config('jastip.komisi.percentage') —
 * JANGAN di-hardcode ulang di sini.
 */
class KomisiService
{
    public function __construct(private WalletService $walletService)
    {
    }

    /**
     * Potong komisi dari agreed_fare order, simpan row Komisi, lalu kredit
     * net_amount ke wallet jastiper yang mengerjakan order tsb.
     *
     * Idempotent: kalau order ini SUDAH punya Komisi (misal completion
     * ter-trigger dua kali dari jalur berbeda), row lama langsung
     * dikembalikan tanpa memotong komisi/kredit wallet lagi kedua kalinya.
     */
    public function potongKomisi(Order $order): Komisi
    {
        return DB::transaction(function () use ($order) {
            // Guard idempotency — kunci row order dulu supaya dua request yang
            // hampir bersamaan (jalur jastiper vs jalur customer) tidak lolos
            // pengecekan existing() ini berbarengan.
            $order = Order::where('id', $order->id)->lockForUpdate()->first();

            $existing = Komisi::where('order_id', $order->id)->first();
            if ($existing) {
                return $existing;
            }

            $grossAmount = (float) $order->agreed_fare;
            $percentage = (float) config('jastip.komisi.percentage');
            $commissionAmount = round($grossAmount * $percentage / 100, 2);
            $netAmount = round($grossAmount - $commissionAmount, 2);
            $itemMarkupProfit = (float) ($order->merchant_markup_profit ?? 0);

            $komisi = Komisi::create([
                'order_id' => $order->id,
                'gross_amount' => $grossAmount,
                'commission_percentage' => $percentage,
                'commission_amount' => $commissionAmount,
                'net_amount' => $netAmount,
                'item_markup_amount' => $itemMarkupProfit,
            ]);

            // Hitung nilai HPP barang yang dibayar customer di muka (tanpa markup margin platform)
            $prepaidItemTotal = max(0, round($order->prepaid_items_total - $itemMarkupProfit, 2));

            // Periksa apakah toko/merchant sudah aktif dan disetel di dashboard
            $activeMerchant = $order->resolveMerchant();
            $isCashlessMerchant = $activeMerchant && $activeMerchant->isConfiguredAndActive();

            if ($prepaidItemTotal > 0 && $isCashlessMerchant) {
                // CASE 1: Merchant SUDAH AKTIF / DISETEL
                // Customer bayar full harga barang, dana HPP masuk otomatis ke Saldo Dompet Merchant
                // Jastiper TIDAK menalangi cash dan TIDAK menerima penggantian barang (hanya ongkir)
                $merchantWallet = $activeMerchant->wallet()->firstOrCreate([], ['balance' => 0]);
                $this->walletService->credit(
                    $merchantWallet,
                    $prepaidItemTotal,
                    'merchant_sales',
                    $order->id,
                    "Hasil penjualan barang pesanan #{$order->id} ({$activeMerchant->name})"
                );
            }

            $jastiper = $order->jastiper;
            $reimbursementAmount = $prepaidItemTotal;

            // CASE 2 (Toko Non-Mitra): Verifikasi nota akhir yang sudah di-ACC customer / sistem
            if (!$isCashlessMerchant && $order->actual_items_total !== null && in_array($order->customer_settlement_status, ['approved', 'auto_approved'], true)) {
                $actualItemsTotal = round((float) $order->actual_items_total, 2);
                if ($actualItemsTotal < $prepaidItemTotal) {
                    $refundToCustomer = round($prepaidItemTotal - $actualItemsTotal, 2);
                    if ($refundToCustomer > 0 && $order->customer) {
                        $customerWallet = $order->customer->wallet()->firstOrCreate([], ['balance' => 0]);
                        $this->walletService->credit(
                            $customerWallet,
                            $refundToCustomer,
                            'refund',
                            $order->id,
                            "Pengembalian selisih nota akhir pesanan #{$order->id}"
                        );
                    }
                    $reimbursementAmount = $actualItemsTotal;
                }
            }

            if ($jastiper) {
                // Provisioning wallet jastiper
                $wallet = $jastiper->wallet()->firstOrCreate([], ['balance' => 0]);

                if ($commissionAmount > 0) {
                    // 1. Catat kredit pendapatan order (gross)
                    $this->walletService->credit(
                        $wallet,
                        $grossAmount,
                        'order_completion',
                        $order->id,
                        "Pendapatan order #{$order->id}"
                    );

                    // 2. Catat debit potongan komisi platform
                    $this->walletService->debit(
                        $wallet,
                        $commissionAmount,
                        'komisi',
                        $order->id,
                        "Potongan komisi platform ({$percentage}%) order #{$order->id}"
                    );
                } else {
                    $this->walletService->credit(
                        $wallet,
                        $netAmount,
                        'order_completion',
                        $order->id,
                        "Pendapatan bersih order #{$order->id}"
                    );
                }

                // 3. CASE 2: Toko Baru / Belum Aktif / Titip Belanja Biasa
                // Penggantian belanja sesuai nota akhir yang sudah disetujui customer
                if ($reimbursementAmount > 0 && !$isCashlessMerchant) {
                    $this->walletService->credit(
                        $wallet,
                        $reimbursementAmount,
                        'item_reimbursement',
                        $order->id,
                        "Penggantian belanja (nota akhir) order #{$order->id}"
                    );
                }
            }

            return $komisi;
        });
    }
}