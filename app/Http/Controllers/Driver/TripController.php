<?php

namespace App\Http\Controllers\Driver;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Booking\BookingStatusService;
use App\Services\Booking\BookingTransitionException;
use App\Services\Trip\TripCompletionService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripController extends Controller
{
    public function __construct(
        private readonly BookingStatusService $statuses,
        private readonly TripCompletionService $completion,
    ) {}

    public function show(Request $request, Booking $booking): View
    {
        $this->ensureDriver($request, $booking);

        return view('driver.trip', ['booking' => $booking->load(['category', 'payment'])]);
    }

    public function arrive(Request $request, Booking $booking): RedirectResponse
    {
        return $this->step($request, $booking, fn () => $this->statuses->transition(
            $booking, BookingStatus::DriverArriving, $request->user(), 'Pengemudi tiba di lokasi.'
        ));
    }

    public function pickup(Request $request, Booking $booking): RedirectResponse
    {
        return $this->step($request, $booking, fn () => $this->statuses->transition(
            $booking, BookingStatus::PassengerPickedUp, $request->user(), 'Penumpang dijemput.'
        ));
    }

    public function start(Request $request, Booking $booking): RedirectResponse
    {
        return $this->step($request, $booking, fn () => $this->statuses->transition(
            $booking, BookingStatus::InProgress, $request->user(), 'Perjalanan dimulai.'
        ));
    }

    public function finish(Request $request, Booking $booking): RedirectResponse
    {
        return $this->step($request, $booking, fn () => $this->completion->finish($booking, $request->user()));
    }

    public function cash(Request $request, Booking $booking): RedirectResponse
    {
        return $this->step($request, $booking, fn () => $this->completion->confirmCash($booking, $request->user()));
    }

    private function step(Request $request, Booking $booking, Closure $action): RedirectResponse
    {
        $this->ensureDriver($request, $booking);

        try {
            $action();
        } catch (BookingTransitionException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        return redirect()->route('driver.trip.show', $booking)->with('status', 'Status perjalanan diperbarui.');
    }

    private function ensureDriver(Request $request, Booking $booking): void
    {
        // Pesanan milik pengemudi lain dijawab 404, supaya tidak bisa ditebak.
        abort_unless((int) $booking->driver_user_id === (int) $request->user()->id, 404);
    }
}
