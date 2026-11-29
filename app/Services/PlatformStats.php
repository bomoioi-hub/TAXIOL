<?php

namespace App\Services;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlatformStats
{
    /**
     * @return array{trips: ?int, satisfaction: ?float, drivers: ?int, service_hours: string}
     */
    public function all(): array
    {
        return [
            'trips' => $this->override('trips') !== null
                ? (int) $this->override('trips')
                : $this->count('bookings', fn ($q) => $q->where('status', 'completed')),
            'satisfaction' => $this->satisfaction(),
            'drivers' => $this->override('drivers') !== null
                ? (int) $this->override('drivers')
                : $this->count('drivers', fn ($q) => $q->where('verification_status', 'approved')),
            'service_hours' => (string) config('taxiol.service_hours'),
        ];
    }

    private function override(string $key): ?string
    {
        $value = SystemSetting::getValue("stats.{$key}_override");

        return filled($value) ? (string) $value : null;
    }

    private function count(string $table, Closure $scope): ?int
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        return (int) $scope(DB::table($table))->count();
    }

    private function satisfaction(): ?float
    {
        if ($this->override('satisfaction') !== null) {
            return (float) $this->override('satisfaction');
        }

        if (! Schema::hasTable('reviews') || ! Schema::hasColumn('reviews', 'rating')) {
            return null;
        }

        $average = DB::table('reviews')->where('is_hidden', false)->avg('rating');

        return $average === null ? null : round(((float) $average / 5) * 100, 1);
    }
}
