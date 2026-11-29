<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Services\Driver\DriverDocumentService;
use App\Services\Driver\DriverVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DriverVerificationController extends Controller
{
    public function __construct(
        private readonly DriverVerificationService $verification,
        private readonly DriverDocumentService $documents,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->input('status', Driver::STATUS_PENDING);

        $drivers = Driver::with('user')
            ->when($status !== 'all', fn ($q) => $q->where('verification_status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.drivers.index', ['drivers' => $drivers, 'status' => $status]);
    }

    public function show(Driver $driver): View
    {
        return view('admin.drivers.show', [
            'driver' => $driver->load(['user', 'documents', 'vehicles.category']),
        ]);
    }

    public function approve(Request $request, Driver $driver): RedirectResponse
    {
        try {
            $this->verification->approve($driver, $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.drivers.show', $driver)->with('status', 'Pengemudi disetujui.');
    }

    public function reject(Request $request, Driver $driver): RedirectResponse
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $this->verification->reject($driver, $request->user(), $data['rejection_reason']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.drivers.show', $driver)->with('status', 'Pengemudi ditolak.');
    }

    public function document(DriverDocument $document): Response
    {
        return response($this->documents->read($document), 200, [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => 'inline; filename="'.$document->doc_type.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
