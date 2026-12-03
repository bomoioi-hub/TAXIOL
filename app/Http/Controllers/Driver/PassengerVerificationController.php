<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingVerification;
use App\Services\Verification\BookingVerificationService;
use App\Services\Verification\VerificationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PassengerVerificationController extends Controller
{
    public function __construct(private readonly BookingVerificationService $verification) {}

    public function show(Request $request, Booking $booking): View
    {
        $this->ensureDriver($request, $booking);

        return view('driver.verification', [
            'booking' => $booking->load(['passenger', 'category']),
            'record' => BookingVerification::where('booking_id', $booking->id)->first(),
            'canStart' => $this->verification->canStartTrip($booking),
        ]);
    }

    public function verify(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureDriver($request, $booking);

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.digits' => 'Kode verifikasi terdiri dari 6 digit angka.',
        ]);

        try {
            $this->verification->verifyPassengerByCode($booking, $request->user(), $data['code']);
        } catch (VerificationException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return redirect()->route('driver.verification.show', $booking)
            ->with('status', 'Penumpang berhasil diverifikasi.');
    }

    private function ensureDriver(Request $request, Booking $booking): void
    {
        // Pesanan milik driver lain dijawab 404, supaya keberadaannya tidak bisa ditebak.
        abort_unless((int) $booking->driver_user_id === (int) $request->user()->id, 404);
    }
}
