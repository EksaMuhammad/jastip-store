<?php

namespace App\Services;

use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderCancellationLog;
use App\Models\Setting;
use App\Models\Wallet;
use App\Models\Jastiper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderExpirationService
{
    /**
     * Dapatkan batas waktu pencarian jastiper dalam menit (dari Setting admin atau default config/jastip.php 60 menit).
     */
    public function getSearchTimeoutMinutes(): int
    {
        return (int) Setting::get('order_search_timeout_minutes', config('jastip.order_search.timeout_minutes', 60));
    }

    /**
     * Batalkan otomatis semua order yang sedang mencari jastiper dan sudah melewati batas waktu (default 60 menit).
     *
     * Kriteria order yang terkena:
     * 1. Status 'menunggu_tawaran' atau 'ada_tawaran'
     * 2. Belum ada jastiper yang deal (jastiper_id IS NULL)
     * 3. Waktu pencarian (berdasarkan updated_at atau created_at) sudah melebihi timeout (default 60 menit).
     *    Catatan: jika customer sempat memperluas radius via customerExpandOrderRadius,
     *    $order->touch() memperbarui updated_at, sehingga memberi tambahan waktu pencarian.
     *
     * @param int|null $timeoutMinutes Jika null, ambil dari config (default 60 menit).
     * @return int Jumlah pesanan yang berhasil dibatalkan oleh sistem.
     */
    public function expireUnmatchedSearchingOrders(?int $timeoutMinutes = null): int
    {
        $minutes = $timeoutMinutes ?? $this->getSearchTimeoutMinutes();
        $cutoff = now()->subMinutes($minutes);

        $expiredOrders = Order::whereIn('status', ['menunggu_tawaran', 'ada_tawaran'])
            ->whereNull('jastiper_id')
            ->where('updated_at', '<=', $cutoff)
            ->with(['customer'])
            ->get();

        $count = 0;

        foreach ($expiredOrders as $order) {
            $cancelled = $this->cancelSearchingOrder($order, $minutes);
            if ($cancelled) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Periksa dan batalkan satu pesanan secara on-the-fly jika telah melewati batas waktu pencarian.
     *
     * @param Order $order
     * @param int|null $timeoutMinutes
     * @return bool True jika dibatalkan karena timeout, false jika masih dalam batas waktu atau tidak memenuhi syarat.
     */
    public function expireIfSearchingTimeout(Order $order, ?int $timeoutMinutes = null): bool
    {
        if (!in_array($order->status, ['menunggu_tawaran', 'ada_tawaran'], true) || !is_null($order->jastiper_id)) {
            return false;
        }

        $minutes = $timeoutMinutes ?? $this->getSearchTimeoutMinutes();
        $cutoff = now()->subMinutes($minutes);

        $baseTime = $order->updated_at ?? $order->created_at;
        if ($baseTime && $baseTime->lte($cutoff)) {
            return $this->cancelSearchingOrder($order, $minutes);
        }

        return false;
    }

    /**
     * Hitung sisa detik waktu pencarian untuk order tertentu sebelum otomatis dibatalkan sistem.
     *
     * @param Order $order
     * @param int|null $timeoutMinutes
     * @return int Sisa waktu dalam detik (minimal 0).
     */
    public function calculateRemainingSearchSeconds(Order $order, ?int $timeoutMinutes = null): int
    {
        $minutes = $timeoutMinutes ?? $this->getSearchTimeoutMinutes();
        $totalSeconds = $minutes * 60;

        $baseTime = $order->updated_at ?? $order->created_at ?? now();
        $elapsedSeconds = $baseTime->diffInSeconds(now());

        return max(0, $totalSeconds - $elapsedSeconds);
    }

    /**
     * Eksekusi pembatalan order pencarian di dalam DB transaction yang aman.
     */
    protected function cancelSearchingOrder(Order $order, int $timeoutMinutes): bool
    {
        return DB::transaction(function () use ($order, $timeoutMinutes) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->first();

            if (!$locked || !in_array($locked->status, ['menunggu_tawaran', 'ada_tawaran'], true) || !is_null($locked->jastiper_id)) {
                return false;
            }

            $reason = "Batas waktu pencarian jastiper telah habis (otomatis dibatalkan sistem setelah {$timeoutMinutes} menit tanpa kesepakatan jastiper).";

            $locked->update([
                'status' => 'dibatalkan',
                'cancelled_by_role' => 'system',
                'cancelled_by_id' => null,
                'cancellation_reason' => $reason,
            ]);

            // Tolak semua tawaran pending yang belum sempat dipilih
            Offer::where('order_id', $locked->id)
                ->where('status', 'pending')
                ->update(['status' => 'rejected']);

            // Catat log aktivitas sistem
            ActivityLogger::logOrder(
                $locked,
                action: 'order_expired',
                title: "Pesanan #{$locked->id} Dibatalkan Sistem",
                description: "Pesanan #{$locked->id} otomatis dibatalkan sistem karena batas waktu pencarian jastiper telah habis ({$timeoutMinutes} menit tanpa deal).",
                actor: null,
                category: 'pesanan',
                properties: [
                    'timeout_minutes' => $timeoutMinutes,
                    'reason' => 'search_timeout_unmatched',
                ]
            );

            // Beritahu customer via WhatsApp jika nomor tersedia
            if ($locked->customer && $locked->customer->phone_number) {
                try {
                    WhatsAppService::sendMessage(
                        $locked->customer->phone_number,
                        "Halo {$locked->customer->name}, pesanan jastip #{$locked->id} otomatis dibatalkan oleh sistem karena belum mendapatkan jastiper dalam batas waktu {$timeoutMinutes} menit. Anda dapat membuat pesanan baru kapan saja. Terima kasih! 🙏"
                    );
                } catch (\Throwable $e) {
                    Log::warning("Gagal mengirim WA notifikasi pembatalan expired order #{$locked->id}: {$e->getMessage()}");
                }
            }

            return true;
        });
    }

    /**
     * Dapatkan batas waktu persiapan belanja jastiper (status 'diproses') dalam menit (dari Setting admin atau default config/jastip.php 60 menit).
     */
    public function getProcessingTimeoutMinutes(): int
    {
        return (int) Setting::get('order_processing_timeout_minutes', config('jastip.order_processing.timeout_minutes', 60));
    }

    /**
     * Batalkan otomatis semua order berstatus 'diproses' yang telah melewati batas waktu (default 60 menit)
     * tanpa adanya pembaruan status ambil barang dari jastiper, sekaligus mengecek keaktifan jastiper.
     *
     * @param int|null $timeoutMinutes Jika null, ambil dari config (default 60 menit).
     * @return int Jumlah pesanan yang berhasil dibatalkan otomatis oleh sistem.
     */
    public function expireStaleProcessingOrders(?int $timeoutMinutes = null): int
    {
        $minutes = $timeoutMinutes ?? $this->getProcessingTimeoutMinutes();
        $cutoff = now()->subMinutes($minutes);

        $staleOrders = Order::where('status', 'diproses')
            ->where('updated_at', '<=', $cutoff)
            ->with(['customer', 'jastiper', 'payments'])
            ->get();

        $count = 0;

        foreach ($staleOrders as $order) {
            if ($this->cancelStaleProcessingOrder($order, $minutes)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Periksa dan batalkan satu pesanan 'diproses' secara on-the-fly jika telah melewati batas waktu persiapan belanja.
     */
    public function expireIfProcessingTimeout(Order $order, ?int $timeoutMinutes = null): bool
    {
        if ($order->status !== 'diproses') {
            return false;
        }

        $minutes = $timeoutMinutes ?? $this->getProcessingTimeoutMinutes();
        $cutoff = now()->subMinutes($minutes);

        $baseTime = $order->updated_at ?? $order->created_at;
        if ($baseTime && $baseTime->lte($cutoff)) {
            return $this->cancelStaleProcessingOrder($order, $minutes);
        }

        return false;
    }

    /**
     * Eksekusi pembatalan order diproses yang stale / jastiper tidak aktif di dalam DB transaction yang aman.
     * Mengembalikan dana 100% penuh ke saldo dompet customer.
     */
    protected function cancelStaleProcessingOrder(Order $order, int $timeoutMinutes): bool
    {
        return DB::transaction(function () use ($order, $timeoutMinutes) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->first();

            if (!$locked || $locked->status !== 'diproses' || $locked->hasBoughtItems()) {
                return false;
            }

            // Pengecekan keaktifan jastiper
            $jastiper = $locked->jastiper;
            $isJastiperOffline = false;
            $jastiperName = $jastiper ? $jastiper->name : 'Mitra Jastiper';

            if ($jastiper) {
                if ($jastiper->work_status === 'offline' || !$jastiper->is_available) {
                    $isJastiperOffline = true;
                }
            }

            if ($isJastiperOffline) {
                $reason = "Otomatis dibatalkan sistem: Mitra jastiper ({$jastiperName}) terdeteksi offline / GPS tidak aktif dan tidak memperbarui status pesanan selama lebih dari {$timeoutMinutes} menit. Dana 100% dikembalikan ke Saldo Dompet.";
            } else {
                $reason = "Otomatis dibatalkan sistem: Batas waktu persiapan belanja ({$timeoutMinutes} menit) telah terlampaui tanpa pembaruan status ambil barang dari mitra jastiper ({$jastiperName}). Dana 100% dikembalikan ke Saldo Dompet.";
            }

            // Ambil total dana riil yang sudah dibayarkan customer
            $paidPayments = (float) $locked->payments()->whereIn('status', ['lunas', 'verified'])->sum('amount');
            $totalRefund = $paidPayments > 0 ? $paidPayments : (float) ($locked->downpayment_amount > 0 ? $locked->downpayment_amount : ($locked->agreed_fare + ($locked->total_amount ?: 0)));

            // Update order
            $locked->update([
                'status' => 'dibatalkan',
                'cancelled_by_role' => 'system',
                'cancelled_by_id' => null,
                'cancellation_reason' => $reason,
            ]);

            // Release jastiper jika ada
            if ($jastiper) {
                if ($jastiper->work_status !== \App\Models\Jastiper::STATUS_OFFLINE) {
                    $jastiper->setWorkStatus(\App\Models\Jastiper::STATUS_TERSEDIA);
                    $jastiper->save();
                }
            }

            // Log Cancellation
            OrderCancellationLog::create([
                'order_id' => $locked->id,
                'cancelled_by_role' => 'system',
                'cancelled_by_id' => 0,
                'stage' => 'sebelum_diambil',
                'reason' => $reason,
                'total_refund' => $totalRefund,
                'jastiper_compensation' => 0,
            ]);

            // Catat log aktivitas sistem
            ActivityLogger::logOrder(
                $locked,
                action: 'order_expired',
                title: "Pesanan #{$locked->id} Dibatalkan Sistem (Timeout Jastiper)",
                description: $reason . ($totalRefund > 0 ? ' Refund Rp ' . number_format($totalRefund, 0, ',', '.') . ' telah dikembalikan ke Saldo Dompet customer.' : ''),
                actor: null,
                category: 'pesanan',
                properties: [
                    'timeout_minutes' => $timeoutMinutes,
                    'jastiper_offline' => $isJastiperOffline,
                    'total_refund' => $totalRefund,
                ]
            );

            // Refund 100% ke saldo dompet customer
            if ($totalRefund > 0 && $locked->customer) {
                $customerWallet = $locked->customer->wallet ?: Wallet::firstOrCreate(
                    ['owner_role' => 'customer', 'owner_id' => $locked->customer->id],
                    ['balance' => 0]
                );
                app(WalletService::class)->credit(
                    $customerWallet,
                    $totalRefund,
                    'refund_pembatalan',
                    $locked->id,
                    "Refund 100% otomatis pembatalan pesanan #{$locked->id} (timeout persiapan belanja jastiper)"
                );
            }

            // WhatsApp notifications
            if ($locked->customer && $locked->customer->phone_number) {
                try {
                    $refundFormatted = 'Rp ' . number_format($totalRefund, 0, ',', '.');
                    WhatsAppService::sendMessage(
                        $locked->customer->phone_number,
                        "Halo {$locked->customer->name}, pesanan jastip #{$locked->id} otomatis dibatalkan sistem karena mitra jastiper tidak memperbarui status belanja dalam {$timeoutMinutes} menit. Seluruh dana Anda sebesar {$refundFormatted} telah dikembalikan 100% ke saldo dompet Jastip Anda. 🙏"
                    );
                } catch (\Throwable $e) {
                    Log::warning("Gagal mengirim WA notifikasi pembatalan order diproses #{$locked->id}: {$e->getMessage()}");
                }
            }

            if ($jastiper && $jastiper->phone_number) {
                try {
                    WhatsAppService::sendMessage(
                        $jastiper->phone_number,
                        "Pesanan \"{$locked->description}\" (#{$locked->id}) otomatis dibatalkan sistem karena telah melewati batas waktu persiapan belanja {$timeoutMinutes} menit tanpa update status ambil barang."
                    );
                } catch (\Throwable $e) {
                    Log::warning("Gagal mengirim WA notifikasi ke jastiper order diproses #{$locked->id}: {$e->getMessage()}");
                }
            }

            return true;
        });
    }

    /**
     * Dapatkan batas waktu auto-selesai setelah paket tiba di tujuan dalam jam (default 24 jam).
     */
    public function getDeliveredTimeoutHours(): int
    {
        return (int) Setting::get('order_delivered_timeout_hours', config('jastip.order_delivered_timeout_hours', 24));
    }

    /**
     * Selesaikan otomatis pesanan yang sudah berstatus 'tiba_tujuan' jika customer tidak melakukan konfirmasi
     * dalam batas waktu (default 24 jam) dan tidak ada komplain aktif.
     * Dana Virtual Escrow otomatis dicairkan ke saldo dompet jastiper.
     */
    public function autoCompleteDeliveredOrders(?int $timeoutHours = null): int
    {
        $hours = $timeoutHours ?? $this->getDeliveredTimeoutHours();
        $cutoff = now()->subHours($hours);

        $deliveredOrders = Order::where('status', 'tiba_tujuan')
            ->where(function ($q) {
                $q->whereNull('customer_settlement_status')
                  ->orWhere('customer_settlement_status', '!=', 'disputed');
            })
            ->where(function ($q) use ($cutoff) {
                $q->where('delivery_time', '<=', $cutoff)
                  ->orWhere(function ($q2) use ($cutoff) {
                      $q2->whereNull('delivery_time')
                         ->where('updated_at', '<=', $cutoff);
                  });
            })
            ->with(['jastiper', 'customer'])
            ->get();

        $count = 0;
        foreach ($deliveredOrders as $order) {
            try {
                if ($order->actual_items_total !== null && $order->customer_settlement_status === 'pending') {
                    $order->update([
                        'customer_settlement_status' => 'auto_approved',
                        'customer_settlement_at' => now(),
                    ]);
                    $order = $order->fresh();
                }
                app(OrderCompletionService::class)->completeOrder($order, 'system');
                ActivityLogger::logOrder(
                    $order,
                    action: 'order_completed',
                    title: "Pesanan #{$order->id} Selesai Otomatis",
                    description: "Pesanan #{$order->id} otomatis diselesaikan sistem setelah {$hours} jam berstatus tiba di tujuan tanpa komplain. Dana diteruskan ke dompet jastiper.",
                    actor: null,
                    category: 'pesanan',
                    properties: ['completed_by' => 'system', 'timeout_hours' => $hours]
                );
                $count++;
            } catch (\Throwable $e) {
                Log::warning("Gagal auto-complete order #{$order->id}: {$e->getMessage()}");
            }
        }

        return $count;
    }
}

