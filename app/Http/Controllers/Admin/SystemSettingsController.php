<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditLogger;
use App\Support\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingsController extends Controller
{
    /**
     * Nama field form => [kunci pengaturan, aturan validasi].
     */
    private const FIELDS = [
        'booking_min_lead_minutes' => ['booking.min_lead_minutes', ['nullable', 'integer', 'between:1,1440']],
        'booking_max_schedule_days' => ['booking.max_schedule_days', ['nullable', 'integer', 'between:1,365']],
        'booking_max_distance_km' => ['booking.max_distance_km', ['nullable', 'numeric', 'between:1,1000']],
        'dispatch_radius_km' => ['dispatch.radius_km', ['nullable', 'numeric', 'between:0.5,50']],
        'contact_email' => ['contact.email', ['nullable', 'email', 'max:150']],
        'contact_phone' => ['contact.phone', ['nullable', 'string', 'max:20']],
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    public function edit(): View
    {
        $values = [];

        foreach (self::FIELDS as $field => [$key]) {
            $values[$field] = AppSettings::get($key);
        }

        return view('admin.settings.system', ['values' => $values]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (self::FIELDS as $field => [, $fieldRules]) {
            $rules[$field] = $fieldRules;
        }

        $data = $request->validate($rules);

        $old = [];
        $new = [];

        foreach (self::FIELDS as $field => [$key]) {
            $storeKey = 'system.'.$key;
            $value = $data[$field] ?? null;

            $old[$key] = SystemSetting::getValue($storeKey);
            $new[$key] = $value;

            SystemSetting::putValue(
                $storeKey,
                filled($value) ? (string) $value : null,
                false,
                $request->user()->id,
            );
        }

        $this->audit->record('settings.system.update', null, $old, $new);

        return redirect()
            ->route('admin.settings.system.edit')
            ->with('status', 'Pengaturan sistem disimpan.');
    }
}
