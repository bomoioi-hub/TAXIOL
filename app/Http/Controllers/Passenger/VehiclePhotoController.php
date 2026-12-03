<?php

namespace App\Http\Controllers\Passenger;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Services\Driver\DriverDocumentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VehiclePhotoController extends Controller
{
    public function __construct(private readonly DriverDocumentService $documents) {}

    public function __invoke(Request $request, Booking $booking): Response
    {
        // Hanya penumpang pada pesanan ini yang boleh melihat foto kendaraan driver-nya.
        abort_unless((int) $booking->passenger_id === (int) $request->user()->id, 404);

        $driverId = Driver::where('user_id', $booking->driver_user_id)->value('id');
        abort_unless($driverId, 404);

        $document = DriverDocument::where('driver_id', $driverId)
            ->where('doc_type', 'vehicle_photo')
            ->first();
        abort_unless($document, 404);

        return response($this->documents->read($document), 200, [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
