<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Shared\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate(['module' => ['nullable', 'string', 'max:80']]);

        return view('pages.super-admin.audit-logs', [
            'logs' => AuditLog::with('user')->when($filters['module'] ?? null, fn ($query, $module) => $query->where('module', $module))->latest('id')->paginate(30)->withQueryString(),
            'modules' => AuditLog::distinct()->orderBy('module')->pluck('module', 'module'),
        ]);
    }
}
