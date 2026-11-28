<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditLogger;
use App\Services\PlatformStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatsSettingsController extends Controller
{
    private const KEYS = ['trips', 'drivers', 'satisfaction'];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly PlatformStats $stats,
    ) {}

    public function edit(): View
    {
        $overrides = [];

        foreach (self::KEYS as $key) {
            $overrides[$key] = SystemSetting::getValue("stats.{$key}_override");
        }

        return view('admin.settings.stats', [
            'current' => $this->stats->all(),
            'overrides' => $overrides,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'trips_override' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'drivers_override' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'satisfaction_override' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $before = [];
        $after = [];

        foreach (self::KEYS as $key) {
            $storeKey = "stats.{$key}_override";
            $value = $data["{$key}_override"] ?? null;

            $before[$key] = SystemSetting::getValue($storeKey);
            $after[$key] = $value;

            SystemSetting::putValue(
                $storeKey,
                $value !== null ? (string) $value : null,
                false,
                $request->user()->id,
            );
        }

        $this->audit->record('settings.stats.update', null, $before, $after);

        return redirect()
            ->route('admin.settings.stats.edit')
            ->with('status', 'Pengaturan statistik berhasil disimpan.');
    }
}
