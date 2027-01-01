<?php

namespace App\Http\Controllers\IT;

use App\Http\Controllers\Controller;
use App\Models\Shared\AuditLog;
use Illuminate\View\View;

class SecurityEventController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.it.security', [
            'failedToday' => AuditLog::where('action', 'auth.failed')->where('created_at', '>=', today())->count(),
            'events' => AuditLog::with('user')->where('module', 'auth')->latest('id')->paginate(30),
        ]);
    }
}
