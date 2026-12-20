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
        $r = $dispatch->runCycle();

        $this->info("Terjadwal dimulai: {$r['promoted']}, tawaran kedaluwarsa: {$r['expired']}, dibatalkan: {$r['cancelled']}, tawaran baru: {$r['offered']}, lokasi dihapus: {$r['pruned']}.");

        return self::SUCCESS;
    }
}
