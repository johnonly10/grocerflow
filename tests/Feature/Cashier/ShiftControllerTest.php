<?php

use App\Enums\Role;
use App\Models\Sales\CashierShift;
use App\Models\Sales\CashierShiftClosing;

beforeEach(fn () => $this->actingAs(userWithRole(Role::Cashier)));

it('opens one shift at a time', function () {
    $this->post(route('cashier.shift.open'), ['opening_cash' => '500'])->assertRedirect(route('cashier.pos.index'));
    $this->post(route('cashier.shift.open'), ['opening_cash' => '100'])->assertSessionHas('error', 'You already have an open shift.');

    expect(CashierShift::sole()->expected_cash)->toBe('500.00');
});

it('closes a shift and records the cash difference', function () {
    $this->post(route('cashier.shift.open'), ['opening_cash' => '500']);
    $this->patch(route('cashier.shift.close'), ['counted_cash' => '480.50', 'notes' => 'Short'])->assertRedirect(route('cashier.dashboard'));

    expect(CashierShift::sole()->only(['status', 'cash_variance']))->toBe(['status' => 'closed', 'cash_variance' => '-19.50'])
        ->and((float) CashierShiftClosing::sole()->variance)->toBe(-19.5);

    $this->patch(route('cashier.shift.close'), ['counted_cash' => '1'])->assertSessionHas('error', 'Open a shift first.');
});

it('rejects a negative cash amount', function () {
    $this->post(route('cashier.shift.open'), ['opening_cash' => '-1'])->assertSessionHasErrors('opening_cash');
});
