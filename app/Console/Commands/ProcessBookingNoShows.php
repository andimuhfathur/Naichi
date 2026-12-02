<?php

namespace App\Console\Commands;

use App\Services\BookingLifecycleService;
use Illuminate\Console\Command;

class ProcessBookingNoShows extends Command
{
    protected $signature = 'booking:process-no-shows';

    protected $description = 'Memproses booking yang melewati batas check-in';

    public function handle(
        BookingLifecycleService $lifecycleService
    ): int {
        $processed = $lifecycleService->processNoShows();

        $this->info(
            "Berhasil memproses {$processed} booking no-show."
        );

        return self::SUCCESS;
    }
}
