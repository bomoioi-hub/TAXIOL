<?php

namespace App\Services\Complaint;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

class ComplaintService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function file(Booking $booking, User $reporter, string $category, string $description): Complaint
    {
        if (! in_array($booking->status, [BookingStatus::Completed, BookingStatus::Cancelled], true)) {
            throw ValidationException::withMessages([
                'description' => 'Pengaduan hanya dapat dibuat setelah perjalanan selesai atau dibatalkan.',
            ]);
        }

        $alreadyOpen = Complaint::where('booking_id', $booking->id)
            ->where('reporter_user_id', $reporter->id)
            ->open()
            ->exists();

        if ($alreadyOpen) {
            throw ValidationException::withMessages([
                'description' => 'Anda sudah memiliki pengaduan yang sedang diproses untuk pesanan ini.',
            ]);
        }

        $isPassenger = (int) $reporter->id === (int) $booking->passenger_id;

        $complaint = Complaint::create([
            'booking_id' => $booking->id,
            'reporter_user_id' => $reporter->id,
            'against_user_id' => $isPassenger ? $booking->driver_user_id : $booking->passenger_id,
            'category' => $category,
            'description' => $description,
            'status' => 'open',
        ]);

        $this->audit->record('complaint.create', $complaint, [], [
            'category' => $category,
            'booking_id' => $booking->id,
        ]);

        return $complaint;
    }

    /**
     * Admin mengubah status pengaduan. Status selesai atau ditutup wajib disertai catatan.
     *
     * @throws ValidationException
     */
    public function review(Complaint $complaint, User $admin, string $status, ?string $note): Complaint
    {
        $closing = in_array($status, ['resolved', 'closed'], true);

        if ($closing && blank($note)) {
            throw ValidationException::withMessages([
                'resolution_note' => 'Catatan penyelesaian wajib diisi untuk pengaduan yang diselesaikan atau ditutup.',
            ]);
        }

        $old = ['status' => $complaint->status];

        $complaint->update([
            'status' => $status,
            'resolution_note' => $closing ? $note : $complaint->resolution_note,
            'handled_by_user_id' => $admin->id,
            'resolved_at' => $closing ? now() : null,
        ]);

        $this->audit->record('complaint.update', $complaint, $old, ['status' => $status]);

        return $complaint->refresh();
    }
}
