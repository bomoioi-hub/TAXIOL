<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PricingRule;
use App\Models\VehicleCategory;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PricingRuleController extends Controller
{
    private const AUDITED = ['category_id', 'rule_type', 'value', 'starts_at', 'ends_at', 'is_active'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        $order = array_keys(PricingRule::TYPES);

        $rules = PricingRule::with('category')
            ->orderBy('id')
            ->get()
            ->sortBy(fn (PricingRule $rule) => array_search($rule->rule_type, $order, true))
            ->values();

        return view('admin.pricing.index', [
            'rules' => $rules,
            'types' => PricingRule::TYPES,
            'categories' => VehicleCategory::orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->assertNoDuplicate($data, null);

        $rule = PricingRule::create($data);
        $this->audit->record('pricing.create', $rule, [], $data);

        return redirect()->route('admin.pricing.index')->with('status', 'Aturan tarif berhasil ditambahkan.');
    }

    public function edit(PricingRule $rule): View
    {
        return view('admin.pricing.edit', [
            'rule' => $rule,
            'types' => PricingRule::TYPES,
            'categories' => VehicleCategory::orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, PricingRule $rule): RedirectResponse
    {
        $data = $this->validated($request);
        $this->assertNoDuplicate($data, $rule);

        $old = $rule->only(self::AUDITED);
        $rule->update($data);

        $this->audit->record('pricing.update', $rule, $old, $data);

        return redirect()->route('admin.pricing.index')->with('status', 'Aturan tarif berhasil diperbarui.');
    }

    public function destroy(PricingRule $rule): RedirectResponse
    {
        $old = $rule->only(self::AUDITED);
        $rule->delete();

        $this->audit->record('pricing.delete', $rule, $old, []);

        return redirect()->route('admin.pricing.index')->with('status', 'Aturan tarif dihapus.');
    }

    private function validated(Request $request): array
    {
        $isNight = $request->input('rule_type') === 'night_percent';

        $data = $request->validate([
            'category_id' => ['nullable', Rule::exists('vehicle_categories', 'id')],
            'rule_type' => ['required', Rule::in(array_keys(PricingRule::TYPES))],
            'value' => ['required', 'numeric', 'min:0', $isNight ? 'max:100' : 'max:100000000'],
            'starts_at' => [Rule::requiredIf($isNight), 'date_format:H:i'],
            'ends_at' => [Rule::requiredIf($isNight), 'date_format:H:i'],
        ]);

        return [
            'category_id' => $data['category_id'] ?? null,
            'rule_type' => $data['rule_type'],
            'value' => $data['value'],
            'starts_at' => $isNight ? $data['starts_at'] : null,
            'ends_at' => $isNight ? $data['ends_at'] : null,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function assertNoDuplicate(array $data, ?PricingRule $current): void
    {
        if ($data['rule_type'] === 'night_percent') {
            return;
        }

        $exists = PricingRule::query()
            ->where('rule_type', $data['rule_type'])
            ->when(
                $data['category_id'],
                fn ($q, $categoryId) => $q->where('category_id', $categoryId),
                fn ($q) => $q->whereNull('category_id'),
            )
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'rule_type' => 'Aturan jenis ini untuk cakupan yang sama sudah ada. Ubah aturan yang lama.',
            ]);
        }
    }
}
