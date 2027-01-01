<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Support\SupportTicket;
use App\Models\User;

class SupportTicketPolicy
{
    public function view(User $user, SupportTicket $ticket): bool
    {
        return $ticket->created_by === $user->id || $this->manage($user);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission(Permission::ManageSupportTickets);
    }
}
