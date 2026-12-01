<?php

namespace App\Console\Commands;

use App\Services\OrderExpirationService;
use Illuminate\Console\Command;

class ExpireUnmatchedOrders extends Command
{
    protected $signature = 'orders:expire-unmatched {--minutes= : Batas waktu pencarian dalam menit (default dari config/jastip.php atau 60 menit)}';

    protected $description = 'Batalkan otomatis pesanan yang sedang mencari jastiper dan sudah melewati batas waktu (default 1 jam / 60 menit).';

    public function handle(OrderExpirationService $expirationService): int
    {
        $minutesOption = $this->option('minutes');
        $minutes = $minutesOption !== null ? (int) $minutesOption : null;

        $count = $expirationService->expireUnmatchedSearchingOrders($minutes);

        $limitInfo = $minutes ?? $expirationService->getSearchTimeoutMinutes();
        $this->info("Selesai. {$count} pesanan dibatalkan otomatis karena melebihi batas waktu pencarian ({$limitInfo} menit).");

        return self::SUCCESS;
    }
}

