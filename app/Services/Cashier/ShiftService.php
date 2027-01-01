<?php

namespace App\Services\Cashier;

use App\Exceptions\BusinessRuleException;
use App\Models\Sales\CashierShift;
use App\Models\Sales\CashierShiftClosing;
use App\Models\User;
use App\Services\Shared\AuditLogger;
use App\Services\Shared\DocumentNumber;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    public function __construct(private AuditLogger $audit) {}

    public function current(User $cashier): ?CashierShift
    {
        return CashierShift::where('cashier_id', $cashier->id)->where('status', 'open')->first();
    }

    public function open(User $cashier, string $openingCash): CashierShift
    {
        return DB::transaction(function () use ($cashier, $openingCash) {
            // Locking the cashier stops two requests from opening two shifts.
            User::whereKey($cashier->id)->lockForUpdate()->firstOrFail();

            if ($this->current($cashier)) {
                throw new BusinessRuleException('You already have an open shift.');
            }

            $shift = CashierShift::create([
                'shift_number' => DocumentNumber::make('SHIFT'),
                'cashier_id' => $cashier->id,
                'opening_cash' => $openingCash,
                'expected_cash' => $openingCash,
                'status' => 'open',
                'opened_at' => now(),
            ]);
            $this->audit->record('shift.opened', 'pos', $shift, null, ['opening_cash' => $openingCash]);

            return $shift;
        });
    }

    public function close(User $cashier, string $countedCash, ?string $notes): CashierShift
    {
        return DB::transaction(function () use ($cashier, $countedCash, $notes) {
            $shift = $this->lockOpenShift($cashier);
            $variance = bcsub($countedCash, $shift->expected_cash, 2);

            $shift->update([
                'closing_cash' => $countedCash,
                'cash_variance' => $variance,
                'status' => 'closed',
                'closed_at' => now(),
                'closing_notes' => $notes,
            ]);
            CashierShiftClosing::create([
                'cashier_shift_id' => $shift->id,
                'closed_by' => $cashier->id,
                'counted_cash' => $countedCash,
                'expected_cash' => $shift->expected_cash,
                'variance' => $variance,
                'payment_breakdown' => ['cash' => $shift->cash_sales, 'non_cash' => $shift->non_cash_sales],
                'notes' => $notes,
                'closed_at' => now(),
            ]);
            $this->audit->record('shift.closed', 'pos', $shift, null, ['counted_cash' => $countedCash, 'variance' => $variance]);

            return $shift;
        });
    }

    /** Must run inside a transaction. */
    public function lockOpenShift(User $cashier): CashierShift
    {
        return CashierShift::where('cashier_id', $cashier->id)->where('status', 'open')->lockForUpdate()->first()
            ?? throw new BusinessRuleException('Open a shift first.');
    }
}
