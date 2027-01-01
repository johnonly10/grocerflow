<?php

namespace App\Models\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['performed_by', 'maintenance_type', 'component', 'status', 'description', 'scheduled_at', 'completed_at', 'result_notes'])]
class MaintenanceRecord extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
