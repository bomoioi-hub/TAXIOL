<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PromotionController extends Controller
{
    private const AUDITED = [
        'code', 'title', 'description', 'discount_type', 'discount_value', 'max_discount',
        'valid_from', 'valid_until', 'show_in_announcement', 'is_active',
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.promotions.index', [
            'promotions' => Promotion::orderByDesc('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.promotions.form', [
            'promotion' => new Promotion([
                'discount_type' => 'percent',
                'show_in_announcement' => true,
                'is_active' => true,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $promotion = Promotion::create($data);

        $this->audit->record('promotion.create', $promotion, [], $this->auditable($promotion));

        return redirect()->route('admin.promotions.index')->with('status', "Promo {$promotion->code} berhasil dibuat.");
    }

    public function edit(Promotion $promotion): View
    {
        return view('admin.promotions.form', ['promotion' => $promotion, 'isEdit' => true]);
    }

    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        $data = $this->validated($request, $promotion);
        $old = $this->auditable($promotion);

        $promotion->update($data);

        $this->audit->record('promotion.update', $promotion, $old, $this->auditable($promotion->fresh()));

        return redirect()->route('admin.promotions.index')->with('status', "Promo {$promotion->code} berhasil diperbarui.");
    }

    private function validated(Request $request, ?Promotion $current): array
    {
        $unique = Rule::unique('promotions', 'code');

        if ($current) {
            $unique->ignore($current->id);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', $unique],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
        ], [
            'code.regex' => 'Kode hanya boleh berisi huruf besar, angka, garis bawah, dan tanda hubung.',
        ]);

        if ($data['discount_type'] === 'percent' && $data['discount_value'] > 100) {
            throw ValidationException::withMessages([
                'discount_value' => 'Diskon persen tidak boleh lebih dari 100.',
            ]);
        }

        $from = filled($data['valid_from'] ?? null) ? Carbon::parse($data['valid_from']) : null;
        $until = filled($data['valid_until'] ?? null) ? Carbon::parse($data['valid_until']) : null;

        if ($from && $until && $until->lt($from)) {
            throw ValidationException::withMessages([
                'valid_until' => 'Waktu berakhir harus setelah waktu mulai.',
            ]);
        }

        return [
            'code' => $data['code'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'max_discount' => $data['max_discount'] ?? null,
            'valid_from' => $from,
            'valid_until' => $until,
            'show_in_announcement' => $request->boolean('show_in_announcement'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function auditable(Promotion $promotion): array
    {
        return collect($promotion->only(self::AUDITED))
            ->map(fn ($value) => $value instanceof \DateTimeInterface ? $value->toIso8601String() : $value)
            ->all();
    }
}
