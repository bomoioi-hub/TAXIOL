<?php

namespace App\Console\Commands;

use App\Services\Driver\DispatchService;
use Illuminate\Console\Command;

class DispatchBookings extends Command
{
    protected $signature = 'taxiol:dispatch';

    protected $description = 'Mengirim tawaran pesanan ke pengemudi dan menangani tawaran yang kedaluwarsa.';

    public function handle(DispatchService $dispatch): int
    {
        $promoted = $dispatch->promoteScheduled();
        $expired = $dispatch->expireStale();
        $cancelled = $dispatch->cancelTimedOut();
        $offered = $dispatch->dispatchWaiting();
        $pruned = $dispatch->pruneLocations();

        $this->info("Terjadwal dimulai: {$promoted}, tawaran kedaluwarsa: {$expired}, dibatalkan: {$cancelled}, tawaran baru: {$offered}, lokasi dihapus: {$pruned}.");

        return self::SUCCESS;
    }
}
