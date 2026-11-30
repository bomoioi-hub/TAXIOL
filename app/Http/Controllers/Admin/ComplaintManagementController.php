<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\Complaint\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ComplaintManagementController extends Controller
{
    public function __construct(private readonly ComplaintService $complaints) {}

    public function index(): View
    {
        return view('admin.complaints.index', [
            'complaints' => Complaint::with(['booking', 'reporter', 'against'])->latest('id')->paginate(20),
        ]);
    }

    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['in_review', 'resolved', 'closed'])],
            'resolution_note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->complaints->review($complaint, $request->user(), $data['status'], $data['resolution_note'] ?? null);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'Pengaduan diperbarui.');
    }
}
