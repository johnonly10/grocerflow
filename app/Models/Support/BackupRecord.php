<?php

namespace App\Models\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['initiated_by', 'disk', 'file_name', 'storage_path', 'file_size', 'status', 'checksum', 'started_at', 'completed_at', 'failure_reason'])]
class BackupRecord extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }
}
