<?php

namespace App\Services\Shared;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** The rule behind every approval: decided once, and by someone other than the requester. */
class ApprovalGuard
{
    /** @param list<string> $openStatuses */
    public static function check(Model $lockedRecord, int $requesterId, User $approver, array $openStatuses = ['pending']): void
    {
        if (! in_array($lockedRecord->status, $openStatuses, true)) {
            throw new BusinessRuleException('This request has already been decided.');
        }

        if ($requesterId === $approver->id) {
            throw new BusinessRuleException('Someone other than the requester must decide this.');
        }
    }
}
