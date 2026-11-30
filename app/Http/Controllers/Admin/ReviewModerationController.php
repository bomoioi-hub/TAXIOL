<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewModerationController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.reviews.index', [
            'reviews' => Review::with(['booking', 'reviewer'])->latest('id')->paginate(20),
        ]);
    }

    public function hide(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate([
            'hidden_reason' => ['required', 'string', 'max:255'],
        ], [
            'hidden_reason.required' => 'Alasan penyembunyian wajib diisi.',
        ]);

        $review->update(['is_hidden' => true, 'hidden_reason' => $data['hidden_reason']]);

        $this->audit->record('review.hide', $review, ['is_hidden' => false], [
            'is_hidden' => true,
            'hidden_reason' => $data['hidden_reason'],
        ]);

        return back()->with('status', 'Ulasan disembunyikan dari publik.');
    }

    public function show(Review $review): RedirectResponse
    {
        $review->update(['is_hidden' => false, 'hidden_reason' => null]);

        $this->audit->record('review.show', $review, ['is_hidden' => true], ['is_hidden' => false]);

        return back()->with('status', 'Ulasan ditampilkan kembali.');
    }
}
