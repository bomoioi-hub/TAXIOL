<?php

namespace Tests\Feature;

use App\Http\Middleware\RunDispatchOnRequest;
use App\Services\Driver\DispatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class WebDispatchTest extends TestCase
{
    use RefreshDatabase;

    private function fakeDispatch(int $times): void
    {
        $mock = Mockery::mock(DispatchService::class);
        $mock->shouldReceive('runCycle')->times($times)->andReturn([
            'promoted' => 0, 'expired' => 0, 'cancelled' => 0, 'offered' => 0, 'pruned' => 0,
        ]);
        $this->app->instance(DispatchService::class, $mock);
    }

    public function test_disabled_by_default(): void
    {
        $this->fakeDispatch(0);

        $this->get('/')->assertOk();
        $this->assertFalse(Cache::has(RunDispatchOnRequest::CACHE_KEY));
    }

    public function test_runs_once_per_window_when_enabled(): void
    {
        config(['taxiol.dispatch.web_trigger' => true]);
        $this->fakeDispatch(1);

        $this->get('/')->assertOk();
        $this->get('/')->assertOk();

        $this->assertTrue(Cache::has(RunDispatchOnRequest::CACHE_KEY));
    }
}
