<?php

namespace App\Http\Controllers\IT;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Support\SupportTicket;
use App\Services\IT\SystemHealthService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(SystemHealthService $health): View
    {
        $unresolved = [TicketStatus::Open, TicketStatus::InProgress];

        return view('pages.it.dashboard', [
            'checks' => $health->checks(),
            'openTicketCount' => SupportTicket::whereIn('status', $unresolved)->count(),
            'unassignedTicketCount' => SupportTicket::whereIn('status', $unresolved)->whereNull('assigned_to')->count(),
            'tickets' => SupportTicket::with('creator')->whereIn('status', $unresolved)->latest('id')->limit(6)->get(),
        ]);
    }
}
