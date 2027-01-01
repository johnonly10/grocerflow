<?php

namespace App\Http\Controllers\IT;

use App\Http\Controllers\Controller;
use App\Models\Support\SystemHealthLog;
use App\Services\IT\SystemHealthService;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function __invoke(SystemHealthService $health): View
    {
        return view('pages.it.monitoring', ['checks' => $health->checks(), 'environment' => $health->environment(), 'problems' => SystemHealthLog::where('status', 'failing')->latest('id')->limit(10)->get()]);
    }
}
