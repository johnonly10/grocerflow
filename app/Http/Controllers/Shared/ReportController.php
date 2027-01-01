<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shared\ReportRequest;
use App\Services\Shared\SalesReportService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(ReportRequest $request, SalesReportService $reports): View
    {
        [$from, $to] = [$request->from(), $request->to()];
        $summary = $reports->summary($from, $to);
        $byPrice = $reports->byPrice($from, $to, $summary);
        $profit = $request->user()->can('view-financial-reports') ? $reports->profit($from, $to) : null;
        $profitByPrice = $profit ? $reports->profitByPrice($from, $to, $byPrice, $profit) : null;

        return view('pages.shared.reports', [
            'layout' => $request->routeIs('admin.*') ? 'layouts.admin' : 'layouts.super-admin',
            'profit' => $profit,
            'profitByPrice' => $profitByPrice,
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'byPrice' => $byPrice,
            'dailyRevenue' => $reports->dailyRevenue($from, $to),
            'wholesaleProducts' => $reports->wholesaleProducts($from, $to, $profitByPrice['wholesale']['tax'] ?? null),
            'topProducts' => $reports->topProducts($from, $to, $profit['tax'] ?? null),
        ]);
    }
}
