<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Shared\AuditLog;
use App\Models\User;
use App\Services\Shared\SalesReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(SalesReportService $reports): View
    {
        return view('pages.super-admin.dashboard', [
            'month' => $reports->summary(today()->startOfMonth(), today()),
            'dailyRevenue' => $reports->dailyRevenue(today()->subDays(29), today()),
            'roles' => Role::cases(),
            'userCounts' => User::where('is_active', true)->toBase()->selectRaw('roletype, COUNT(*) AS total')->groupBy('roletype')->pluck('total', 'roletype'),
            'recentActivity' => AuditLog::with('user')->latest('id')->limit(8)->get(),
        ]);
    }
}
