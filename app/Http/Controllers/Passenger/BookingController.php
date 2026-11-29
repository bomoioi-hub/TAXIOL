<?php

namespace App\Http\Controllers\Passenger;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Booking\BookingQuoteService;
use App\Services\Booking\BookingService;
use App\Services\Booking\BookingStatusService;
use App\Services\Booking\BookingTransitionException;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingQuoteService $quotes,
        private readonly BookingService $bookings,
        private readonly BookingStatusService $statuses,
    ) {}

    public function confirm(Request $request): View|RedirectResponse
    {
        $draft = $this->draft($request);

        if (! $draft) {
            return redirect()->route('home')->with('status', 'Pilih lokasi dan kategori kendaraan terlebih dahulu.');
        }

        $quote = null;
        $error = null;

        try {
            $quote = $this->quotes->quote($draft, $request->user(), $request->query('promo'));
        } catch (ValidationException $e) {
            $error = collect($e->errors())->flatten()->first();
        }

        return view('passenger.booking.confirm', [
            'draft' => $draft,
            'quote' => $quote,
            'error' => $error,
            'promo' => $request->query('promo'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $draft = $this->draft($request);

        if (! $draft) {
            return redirect()->route('home')->with('status', 'Pilih lokasi dan kategori kendaraan terlebih dahulu.');
        }

        $data = $request->validate([
            'quoted_total' => ['required', 'integer', 'min:0'],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ]);

        $backToConfirm = fn (array $errors) => redirect()
            ->route('booking.confirm', array_filter(['promo' => $data['promo_code'] ?? null]))
            ->withErrors($errors);

        try {
            $quote = $this->quotes->quote($draft, $request->user(), $data['promo_code'] ?? null);
        } catch (ValidationException $e) {
            return $backToConfirm($e->errors());
        }

        // Tarif harus sama dengan yang ditampilkan. Jika berubah, pengguna meninjau ulang sebelum memesan.
        if ($quote['total'] !== (int) $data['quoted_total']) {
            return $backToConfirm(['quoted_total' => 'Tarif telah berubah. Periksa kembali rincian sebelum memesan.']);
        }

        try {
            $booking = $this->bookings->create($request->user(), $draft, $quote);
        } catch (ValidationException $e) {
            return $backToConfirm($e->errors());
        }

        $request->session()->forget('booking_draft');

        return redirect()
            ->route('booking.show', $booking)
            ->with('status', 'Pesanan Anda berhasil dibuat.');
    }

    public function history(Request $request): View
    {
        return view('passenger.booking.history', [
            'bookings' => Booking::with('category')
                ->where('passenger_id', $request->user()->id)
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function show(Request $request, Booking $booking): View
    {
        $this->ensureOwner($request, $booking);

        $booking->load(['category', 'driver', 'histories.user', 'reviews']);

        return view('passenger.booking.show', [
            'booking' => $booking,
            'myReview' => $booking->reviews->firstWhere('reviewer_id', $request->user()->id),
        ]);
    }

    public function status(Request $request, Booking $booking): JsonResponse
    {
        $this->ensureOwner($request, $booking);

        return response()->json([
            'status' => $booking->status->value,
            'label' => $booking->status->label(),
            'active' => $booking->status->isActive(),
        ]);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureOwner($request, $booking);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->statuses->cancelByPassenger($booking, $request->user(), $data['reason'] ?? null);
        } catch (BookingTransitionException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return redirect()
            ->route('booking.show', $booking)
            ->with('status', 'Pesanan telah dibatalkan.');
    }

    /**
     * Membaca draft dari session dan menolaknya jika sudah kedaluwarsa.
     *
     * @return array<string, mixed>|null
     */
    private function draft(Request $request): ?array
    {
        $draft = $request->session()->get('booking_draft');

        if (! is_array($draft)) {
            return null;
        }

        $savedAt = Carbon::parse($draft['saved_at'] ?? '2000-01-01T00:00:00+07:00');

        if ($savedAt->copy()->addMinutes((int) config('taxiol.booking.draft_ttl_minutes'))->isPast()) {
            $request->session()->forget('booking_draft');

            return null;
        }

        return $draft;
    }

    private function ensureOwner(Request $request, Booking $booking): void
    {
        // Pesanan milik penumpang lain dijawab 404, bukan 403, supaya keberadaannya tidak bisa ditebak.
        abort_unless($booking->passenger_id === $request->user()->id, 404);
    }
}
