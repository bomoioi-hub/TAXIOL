<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\VehicleCategory;
use App\Services\Driver\DriverDocumentService;
use App\Services\Driver\DriverRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    private const DOCUMENT_LABELS = [
        'ktp' => 'KTP',
        'sim' => 'SIM',
        'stnk' => 'STNK',
        'vehicle_photo' => 'Foto kendaraan',
    ];

    public function __construct(
        private readonly DriverRegistrationService $registration,
        private readonly DriverDocumentService $documents,
    ) {}

    public function create(Request $request): View
    {
        $driver = Driver::where('user_id', $request->user()->id)->first();

        return view('driver.register', [
            'driver' => $driver,
            'categories' => VehicleCategory::active()->orderBy('sort_order')->get(),
            'documentLabels' => self::DOCUMENT_LABELS,
            'uploaded' => $driver ? $driver->documents()->pluck('doc_type')->all() : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account' => ['required', 'digits_between:5,20'],
            'category_id' => ['required', 'integer', 'exists:vehicle_categories,id'],
            'plate_number' => ['required', 'string', 'max:15'],
            'make' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:60'],
            'year' => ['required', 'integer', 'between:2000,'.(date('Y') + 1)],
            'color' => ['nullable', 'string', 'max:30'],
        ]);

        try {
            $this->registration->register(
                $request->user(),
                ['bank_name' => $data['bank_name'], 'bank_account' => $data['bank_account']],
                [
                    'category_id' => $data['category_id'],
                    'plate_number' => $data['plate_number'],
                    'make' => $data['make'],
                    'model' => $data['model'],
                    'year' => $data['year'],
                    'color' => $data['color'] ?? null,
                ],
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('driver.register')
            ->with('status', 'Data pendaftaran tersimpan. Sekarang unggah dokumen Anda.');
    }

    public function uploadDocument(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'doc_type' => ['required', 'in:ktp,sim,stnk,vehicle_photo'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $driver = Driver::where('user_id', $request->user()->id)->firstOrFail();

        try {
            $this->documents->store($driver, $data['doc_type'], $request->file('file'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $this->registration->refreshSubmissionStatus($driver);

        return redirect()->route('driver.register')
            ->with('status', 'Dokumen berhasil diunggah.');
    }
}
