<?php

namespace App\Http\Middleware;

use App\Services\Driver\DispatchService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Pengganti cron untuk hosting yang tidak menyediakan penjadwal (mis. InfinityFree).
 *
 * Setelah respons dikirim, jalankan satu putaran dispatch jika putaran terakhir sudah
 * lewat dari batas waktu. Halaman pesanan penumpang memeriksa status setiap beberapa
 * detik, sehingga dispatch tetap berjalan selama ada pengguna aktif.
 */
class RunDispatchOnRequest
{
    public const CACHE_KEY = 'taxiol:web-dispatch';

    public function __construct(private readonly DispatchService $dispatch) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('taxiol.dispatch.web_trigger')) {
            return;
        }

        $seconds = max(10, (int) config('taxiol.dispatch.web_trigger_seconds', 30));

        // Cache::add hanya berhasil untuk request pertama dalam jendela waktu.
        if (! Cache::add(self::CACHE_KEY, now()->timestamp, $seconds)) {
            return;
        }

        try {
            $this->dispatch->runCycle();
        } catch (Throwable $e) {
            Log::warning('Dispatch dari request web gagal: '.$e->getMessage());
        }
    }
}
