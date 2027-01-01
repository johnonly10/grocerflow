<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cashier\CloseShiftRequest;
use App\Http\Requests\Cashier\OpenShiftRequest;
use App\Services\Cashier\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Number;

class ShiftController extends Controller
{
    public function __construct(private ShiftService $shifts) {}

    public function open(OpenShiftRequest $request): RedirectResponse
    {
        $this->shifts->open($request->user(), (string) $request->validated('opening_cash'));

        return redirect()->route('cashier.pos.index')->with('success', 'Shift opened.');
    }

    public function close(CloseShiftRequest $request): RedirectResponse
    {
        $shift = $this->shifts->close($request->user(), (string) $request->validated('counted_cash'), $request->validated('notes'));

        return redirect()->route('cashier.dashboard')->with('success', 'Shift closed. Cash difference: '.Number::currency((float) $shift->cash_variance).'.');
    }
}
