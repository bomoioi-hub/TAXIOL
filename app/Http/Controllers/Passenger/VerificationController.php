<?php

namespace App\Http\Controllers\Passenger;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingVerification;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\Vehicle;
use App\Services\Verification\BookingVerificationService;
use App\Services\Verification\VerificationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function __construct(private readonly BookingVerificationService $verification) {}

    public function show(Request $request, Booking $booking): View
    {
        $this->ensureOwner($request, $booking);

        $record = BookingVerification::where('booking_id', $booking->id)->first();

        $driver = $booking->driver_user_id
            ? Driver::with('user')->where('user_id', $booking->driver_user_id)->first()
            : null;

        $vehicle = $driver
            ? Vehicle::with('category')->where('driver_id', $driver->id)->where('is_active', true)->first()
            : null;

        $hasVehiclePhoto = $driver
            ? DriverDocument::where('driver_id', $driver->id)->where('doc_type', 'vehicle_photo')->exists()
            : false;

        // Hanya status kode yang dikirim ke tampilan, bukan hash-nya.
        $codeActive = $record !== null
            && $record->verification_code_hash !== null
            && $record->code_expires_at !== null
            && $record->code_expires_at->isFuture();

        return view('passenger.verification.show', [
            'booking' => $booking,
            'record' => $record,
            'driver' => $driver,
            'vehicle' => $vehicle,
            'codeActive' => $codeActive,
            'hasVehiclePhoto' => $hasVehiclePhoto,
        ]);
    }

    public function issueCode(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureOwner($request, $booking);

        try {
            $code = $this->verification->issueCode($booking, $request->user());
        } catch (VerificationException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return redirect()->route('passenger.verification.show', $booking)
            ->with('verification_code', $code)
            ->with('status', 'Kode baru dibuat. Tunjukkan kode ini kepada pengemudi. Kode tidak akan ditampilkan lagi.');
    }

    public function verifyPlate(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureOwner($request, $booking);

        $data = $request->validate([
            'plate' => ['required', 'string', 'max:15'],
        ], [
            'plate.required' => 'Masukkan nomor polisi kendaraan yang datang.',
        ]);

        try {
            $this->verification->verifyDriverByPlate($booking, $request->user(), $data['plate']);
        } catch (VerificationException $e) {
            return back()->withErrors(['plate' => $e->getMessage()]);
        }

        return redirect()->route('passenger.verification.show', $booking)
            ->with('status', 'Pengemudi berhasil diverifikasi.');
    }

    private function ensureOwner(Request $request, Booking $booking): void
    {
        abort_unless((int) $booking->passenger_id === (int) $request->user()->id, 404);
    }
}
