<?php

namespace App\Services\Shared;

use App\Models\Shared\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Call inside the business transaction, so an action and its audit entry succeed or fail together. */
class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function record(string $action, string $module, ?Model $subject = null, ?array $old = null, ?array $new = null, ?string $reason = null, ?User $actor = null): void
    {
        $actor ??= auth()->user();

        AuditLog::create([
            'user_id' => $actor?->id,
            'user_role' => $actor?->roletype->value,
            'action' => $action,
            'module' => $module,
            'auditable_type' => $subject ? class_basename($subject) : null,
            'auditable_id' => $subject?->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
        ]);
    }
}
