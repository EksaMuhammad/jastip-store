<?php

namespace App\Console\Commands;

use App\Services\OrderExpirationService;
use Illuminate\Console\Command;

class ExpireStaleProcessingOrders extends Command
{
    protected $signature = 'orders:expire-processing {--minutes= : Batas waktu persiapan belanja dalam menit (default 60 menit)}';

    protected $description = 'Batalkan otomatis pesanan yang sedang diproses jika jastiper tidak kunjung mengupdate status belanja/ambil barang dalam batas waktu (default 1 jam / 60 menit).';

    public function handle(OrderExpirationService $expirationService): int
    {
        $minutesOption = $this->option('minutes');
        $minutes = $minutesOption !== null ? (int) $minutesOption : null;

        $count = $expirationService->expireStaleProcessingOrders($minutes);

        $limitInfo = $minutes ?? $expirationService->getProcessingTimeoutMinutes();
        $this->info("Selesai. {$count} pesanan diproses dibatalkan otomatis dan direfund karena jastiper tidak update status ({$limitInfo} menit).");

        return self::SUCCESS;
    }
}

