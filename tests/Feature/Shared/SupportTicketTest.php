<?php

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Support\SupportTicket;
use App\Models\User;
use App\Services\Shared\SupportTicketService;

function ticketFrom(User $user): SupportTicket
{
    return app(SupportTicketService::class)->open($user, ['category' => 'pos', 'priority' => 'high', 'subject' => 'Scanner broken', 'description' => 'No light']);
}

it('lets a user send a ticket and read it', function () {
    $this->actingAs(userWithRole(Role::Cashier))->post(route('support.store'), ['category' => 'hardware', 'priority' => 'normal', 'subject' => 'Printer', 'description' => 'Jammed'])
        ->assertRedirect(route('support.show', SupportTicket::sole()));
    $this->get(route('support.show', SupportTicket::sole()))->assertOk()->assertSee('Jammed');
});

it('hides tickets from other users', function () {
    $ticket = ticketFrom(User::factory()->create());
    $this->actingAs(User::factory()->create());

    $this->get(route('support.show', $ticket))->assertForbidden();
    $this->post(route('support.comment', $ticket), ['comment' => 'Hi'])->assertForbidden();
});

it('hides internal notes from the sender, who cannot write them', function () {
    $sender = User::factory()->create();
    $ticket = ticketFrom($sender);

    $this->actingAs(userWithRole(Role::It))->post(route('support.comment', $ticket), ['comment' => 'Secret note', 'is_internal' => 1])->assertRedirect();
    $this->get(route('support.show', $ticket))->assertSee('Secret note');

    $this->actingAs($sender)->post(route('support.comment', $ticket), ['comment' => 'Any news?', 'is_internal' => 1]);
    $this->get(route('support.show', $ticket))->assertDontSee('Secret note')->assertSee('Any news?');
});

it('lets IT assign and resolve a ticket', function () {
    $technician = userWithRole(Role::It);
    $ticket = ticketFrom(User::factory()->create());

    $this->actingAs($technician)->patch(route('it.support.update', $ticket), ['status' => 'resolved', 'priority' => 'low', 'assigned_to' => $technician->id])->assertRedirect();
    expect($ticket->fresh()->status)->toBe(TicketStatus::Resolved)->and($ticket->fresh()->resolved_at)->not->toBeNull();

    $this->patch(route('it.support.update', $ticket), ['status' => 'open', 'priority' => 'low', 'assigned_to' => User::factory()->create()->id])->assertSessionHasErrors('assigned_to');
});
