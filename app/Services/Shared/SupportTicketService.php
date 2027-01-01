<?php

namespace App\Services\Shared;

use App\Enums\Permission;
use App\Enums\TicketStatus;
use App\Models\Support\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SupportTicketService
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier) {}

    /** @param array{category: string, priority: string, subject: string, description: string} $data */
    public function open(User $user, array $data): SupportTicket
    {
        $ticket = SupportTicket::create([...$data, 'ticket_number' => DocumentNumber::make('TKT'), 'created_by' => $user->id, 'status' => TicketStatus::Open]);
        $this->notifier->holders(Permission::ManageSupportTickets, "New ticket: {$ticket->subject}", route('support.show', $ticket), $user);

        return $ticket;
    }

    /** The sender hears about replies, except internal notes. The assigned technician hears about the sender's replies. */
    public function comment(SupportTicket $ticket, User $author, string $comment, bool $isInternal): void
    {
        $ticket->comments()->create(['user_id' => $author->id, 'comment' => $comment, 'is_internal' => $isInternal]);
        $recipientId = $author->id === $ticket->created_by ? $ticket->assigned_to : ($isInternal ? null : $ticket->created_by);

        if ($recipientId) {
            $this->notifier->user($recipientId, "New reply on: {$ticket->subject}", route('support.show', $ticket));
        }
    }

    /** @param array{status: string, priority: string, assigned_to?: int|null} $data */
    public function update(SupportTicket $ticket, array $data): void
    {
        DB::transaction(function () use ($ticket, $data) {
            $old = $ticket->only(['status', 'priority', 'assigned_to']);
            $ticket->fill($data);
            $statusChanged = $ticket->isDirty('status');

            if ($statusChanged) {
                $ticket->resolved_at = match ($ticket->status) {
                    TicketStatus::Resolved => now(),
                    TicketStatus::Closed => $ticket->resolved_at,
                    default => null,
                };
                $ticket->closed_at = $ticket->status === TicketStatus::Closed ? now() : null;
            }

            $ticket->save();
            $this->audit->record('ticket.updated', 'support', $ticket, $old, $ticket->only(array_keys($old)));

            if ($statusChanged) {
                $this->notifier->user($ticket->created_by, "{$ticket->subject} is now ".strtolower($ticket->status->label()).'.', route('support.show', $ticket));
            }
        });
    }
}
