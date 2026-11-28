<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    private const SECRET_KEYS = ['password', 'remember_token', 'meta_token', 'fonnte_token'];

    public function record(string $action, ?Model $subject, array $old = [], array $new = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'old_values' => $this->redact($old) ?: null,
            'new_values' => $this->redact($new) ?: null,
            'ip_address' => request()->ip(),
        ]);
    }

    private function redact(array $values): array
    {
        foreach (self::SECRET_KEYS as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '[disembunyikan]';
            }
        }

        return $values;
    }
}
