<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\BookingOffer;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\Driver\DispatchService;
use App\Services\Driver\DriverVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DispatchService $dispatch,
        private readonly DriverVerificationService $verification,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        if (! $driver) {
            return redirect()->route('driver.register')
                ->with('status', 'Daftarkan diri Anda sebagai pengemudi terlebih dahulu.');
        }

        return view('driver.dashboard', [
            'driver' => $driver,
            'vehicle' => Vehicle::where('driver_id', $driver->id)->where('is_active', true)->first(),
            'offer' => BookingOffer::with('booking.category')
                ->where('driver_user_id', $request->user()->id)
                ->where('status', 'offered')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->first(),
        ]);
    }

    public function toggleOnline(Request $request): RedirectResponse
    {
        $driver = Driver::where('user_id', $request->user()->id)->firstOrFail();

        try {
            $this->verification->setOnline($driver, $request->boolean('online'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('driver.dashboard')
            ->with('status', $request->boolean('online') ? 'Anda sekarang online.' : 'Anda sekarang offline.');
    }

    public function location(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $driver = Driver::where('user_id', $request->user()->id)->firstOrFail();
        $this->dispatch->recordLocation($driver, (float) $data['lat'], (float) $data['lng']);

        return response()->json(['ok' => true]);
    }
}
