<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    private const AUDITED = [
        'customer_name', 'rating', 'content', 'reviewed_on', 'is_published',
        'consent_at', 'sort_order', 'avatar_path',
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.testimonials.index', [
            'testimonials' => Testimonial::orderBy('sort_order')->orderByDesc('reviewed_on')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.testimonials.form', [
            'testimonial' => new Testimonial([
                'rating' => 5,
                'reviewed_on' => now()->toDateString(),
                'sort_order' => 0,
                'is_published' => false,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $testimonial = Testimonial::create($data);

        $this->audit->record('testimonial.create', $testimonial, [], $this->auditable($testimonial));

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimoni berhasil ditambahkan.');
    }

    public function edit(Testimonial $testimonial): View
    {
        return view('admin.testimonials.form', ['testimonial' => $testimonial, 'isEdit' => true]);
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $this->validated($request, $testimonial);
        $old = $this->auditable($testimonial);

        $testimonial->update($data);

        $this->audit->record('testimonial.update', $testimonial, $old, $this->auditable($testimonial->fresh()));

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimoni berhasil diperbarui.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $old = $this->auditable($testimonial);

        if ($testimonial->avatar_path) {
            Storage::disk('public')->delete($testimonial->avatar_path);
        }

        $testimonial->delete();

        $this->audit->record('testimonial.delete', $testimonial, $old, []);

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimoni dihapus.');
    }

    private function validated(Request $request, ?Testimonial $current): array
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'content' => ['required', 'string', 'min:10', 'max:1000'],
            'reviewed_on' => ['required', 'date', 'before_or_equal:today'],
            'sort_order' => ['required', 'integer', 'between:0,999'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $publish = $request->boolean('is_published');
        $consentGiven = $request->boolean('consent');
        $hasConsent = $consentGiven || $current?->consent_at !== null;

        if ($publish && ! $hasConsent) {
            throw ValidationException::withMessages([
                'consent' => 'Centang izin pelanggan sebelum testimoni diterbitkan.',
            ]);
        }

        $payload = [
            'customer_name' => $data['customer_name'],
            'rating' => $data['rating'],
            'content' => $data['content'],
            'reviewed_on' => $data['reviewed_on'],
            'sort_order' => $data['sort_order'],
            'is_published' => $publish,
            'consent_at' => $current?->consent_at ?? ($consentGiven ? now() : null),
        ];

        if ($request->hasFile('avatar')) {
            if ($current?->avatar_path) {
                Storage::disk('public')->delete($current->avatar_path);
            }

            $payload['avatar_path'] = $request->file('avatar')->store('testimonial-avatars', 'public');
        }

        return $payload;
    }

    private function auditable(Testimonial $testimonial): array
    {
        return collect($testimonial->only(self::AUDITED))
            ->map(fn ($value) => $value instanceof \DateTimeInterface ? $value->toIso8601String() : $value)
            ->all();
    }
}
