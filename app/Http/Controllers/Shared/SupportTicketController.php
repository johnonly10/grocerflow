<?php

namespace App\Http\Controllers\Shared;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shared\SupportTicketRequest;
use App\Models\Support\SupportTicket;
use App\Models\User;
use App\Services\Shared\SupportTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.shared.support.index', [
            'tickets' => SupportTicket::where('created_by', $request->user()->id)->latest('id')->paginate(15),
        ]);
    }

    public function store(SupportTicketRequest $request, SupportTicketService $tickets): RedirectResponse
    {
        $ticket = $tickets->open($request->user(), $request->validated());

        return redirect()->route('support.show', $ticket)->with('success', 'Ticket sent to IT.');
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        Gate::authorize('view', $ticket);
        $canManage = $request->user()->can('manage', SupportTicket::class);

        return view('pages.shared.support.show', [
            'ticket' => $ticket->load(['creator', 'assignee']),
            'comments' => $ticket->comments()->with('author')->when(! $canManage, fn ($query) => $query->where('is_internal', false))->oldest('id')->get(),
            'canManage' => $canManage,
            'technicians' => $canManage
                ? User::where('roletype', Role::It)->where('is_active', true)->orderBy('first_name')->get()->pluck('name', 'id')
                : [],
        ]);
    }

    public function comment(Request $request, SupportTicket $ticket, SupportTicketService $tickets): RedirectResponse
    {
        Gate::authorize('view', $ticket);
        $data = $request->validate(['comment' => ['required', 'string', 'max:5000'], 'is_internal' => ['nullable', 'boolean']]);

        $tickets->comment($ticket, $request->user(), $data['comment'], $request->boolean('is_internal') && $request->user()->can('manage', SupportTicket::class));

        return redirect()->route('support.show', $ticket)->with('success', 'Reply added.');
    }
}
