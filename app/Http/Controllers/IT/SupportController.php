<?php

namespace App\Http\Controllers\IT;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\IT\UpdateTicketRequest;
use App\Models\Support\SupportTicket;
use App\Services\Shared\SupportTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', Rule::enum(TicketStatus::class)]]);

        return view('pages.it.support', [
            'tickets' => SupportTicket::with(['creator', 'assignee'])
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function update(UpdateTicketRequest $request, SupportTicket $ticket, SupportTicketService $tickets): RedirectResponse
    {
        $tickets->update($ticket, $request->validated());

        return redirect()->route('support.show', $ticket)->with('success', 'Ticket updated.');
    }
}
