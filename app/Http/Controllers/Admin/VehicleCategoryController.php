<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VehicleCategory;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleCategoryController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => VehicleCategory::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new VehicleCategory([
                'capacity_min' => 1,
                'capacity_max' => 4,
                'sort_order' => 0,
                'is_active' => true,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(creating: true));

        $category = VehicleCategory::create(['code' => $data['code']] + $this->payload($request, $data));

        $this->audit->record('category.create', $category, [], $category->only([
            'code', 'name', 'base_fare', 'capacity_min', 'capacity_max',
        ]));

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$category->name} berhasil ditambahkan.");
    }

    public function edit(VehicleCategory $category): View
    {
        return view('admin.categories.form', ['category' => $category, 'isEdit' => true]);
    }

    public function update(Request $request, VehicleCategory $category): RedirectResponse
    {
        $data = $request->validate($this->rules(creating: false));

        $payload = $this->payload($request, $data);
        $old = $category->only(array_keys($payload));

        $category->update($payload);

        $this->audit->record('category.update', $category, $old, $payload);

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$category->name} berhasil diperbarui.");
    }

    private function rules(bool $creating): array
    {
        return [
            'code' => $creating
                ? ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/', 'unique:vehicle_categories,code']
                : ['prohibited'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'capacity_min' => ['required', 'integer', 'between:1,20'],
            'capacity_max' => ['required', 'integer', 'between:1,20', 'gte:capacity_min'],
            'base_fare' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'facilities' => ['nullable', 'string', 'max:1000'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'between:0,999'],
        ];
    }

    private function payload(Request $request, array $data): array
    {
        $facilities = collect(preg_split('/\R/', (string) ($data['facilities'] ?? '')))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();

        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'capacity_min' => $data['capacity_min'],
            'capacity_max' => $data['capacity_max'],
            'base_fare' => $data['base_fare'] ?? null,
            'facilities' => $facilities,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'],
        ];
    }
}
