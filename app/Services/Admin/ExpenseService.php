<?php

namespace App\Services\Admin;

use App\Enums\Permission;
use App\Models\Finance\Expense;
use App\Models\User;
use App\Services\Shared\ApprovalGuard;
use App\Services\Shared\AuditLogger;
use App\Services\Shared\DocumentNumber;
use App\Services\Shared\Notifier;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier) {}

    /** @param array<string, mixed> $data */
    public function record(User $user, array $data): Expense
    {
        return DB::transaction(function () use ($user, $data) {
            $expense = Expense::create([...$data, 'expense_number' => DocumentNumber::make('EXP'), 'recorded_by' => $user->id, 'status' => 'pending']);
            $this->audit->record('expense.recorded', 'finance', $expense, null, $data);
            $this->notifier->holders(Permission::ApproveExpense, "{$user->name} recorded an expense.", route('admin.expenses.index'), $user);

            return $expense;
        });
    }

    public function decide(Expense $expense, User $approver, bool $approve): void
    {
        DB::transaction(function () use ($expense, $approver, $approve) {
            $expense = Expense::lockForUpdate()->findOrFail($expense->id);
            ApprovalGuard::check($expense, $expense->recorded_by, $approver);
            $expense->update(['status' => $approve ? 'approved' : 'rejected', 'approved_by' => $approver->id, 'approved_at' => now()]);
            $this->audit->record("expense.{$expense->status}", 'finance', $expense);
            $this->notifier->user($expense->recorded_by, "Expense {$expense->expense_number} was {$expense->status}.", route('admin.expenses.index'));
        });
    }
}
