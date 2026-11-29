<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\BookingOffer;
use App\Services\Driver\DispatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OfferController extends Controller
{
    public function __construct(private readonly DispatchService $dispatch) {}

    public function accept(Request $request, BookingOffer $offer): RedirectResponse
    {
        // Tawaran milik pengemudi lain dijawab 404, supaya tidak bisa ditebak.
        abort_unless((int) $offer->driver_user_id === (int) $request->user()->id, 404);

        try {
            $this->dispatch->accept($offer, $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('driver.dashboard')->with('status', 'Pesanan diterima. Segera menuju lokasi penjemputan.');
    }

    public function reject(Request $request, BookingOffer $offer): RedirectResponse
    {
        abort_unless((int) $offer->driver_user_id === (int) $request->user()->id, 404);

        try {
            $this->dispatch->reject($offer, $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('driver.dashboard')->with('status', 'Tawaran ditolak.');
    }
}
