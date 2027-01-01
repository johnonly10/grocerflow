<?php

namespace App\Models\Support;

use App\Enums\TicketStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['ticket_number', 'created_by', 'assigned_to', 'category', 'priority', 'status', 'subject', 'description', 'resolved_at', 'closed_at'])]
class SupportTicket extends Model
{
    public const CATEGORIES = ['account', 'hardware', 'pos', 'membership', 'other'];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => TicketStatus::class, 'resolved_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return HasMany<SupportTicketComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(SupportTicketComment::class);
    }
}
