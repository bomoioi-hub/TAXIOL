<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Complaint;
use App\Services\Complaint\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function __construct(private readonly ComplaintService $complaints) {}

    public function create(Request $request, Booking $booking): View
    {
        $this->ensureParticipant($request, $booking);

        return view('complaints.create', [
            'booking' => $booking->load('category'),
            'categories' => Complaint::CATEGORIES,
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureParticipant($request, $booking);

        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Complaint::CATEGORIES))],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $this->complaints->file($booking, $request->user(), $data['category'], $data['description']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('complaint.create', $booking)
            ->with('status', 'Pengaduan Anda sudah kami terima dan akan ditinjau administrator.');
    }

    private function ensureParticipant(Request $request, Booking $booking): void
    {
        // Pesanan yang bukan milik pengguna ini dijawab 404.
        abort_unless(
            in_array((int) $request->user()->id, [(int) $booking->passenger_id, (int) $booking->driver_user_id], true),
            404
        );
    }
}
