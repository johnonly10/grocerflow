<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Finance\Expense;
use App\Models\Inventory\InventoryAdjustment;
use App\Models\Inventory\InventoryChecklist;
use App\Models\Inventory\InventoryIncident;
use App\Models\Procurement\PurchaseOrder;
use App\Models\Procurement\PurchaseRequest;
use App\Models\Product\Product;
use App\Models\Sales\TransactionAuthorization;
use App\Models\User;
use App\Services\Shared\SalesReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SalesReportService $reports): View
    {
        $canViewSales = $request->user()->hasPermission(Permission::ViewSalesReports);

        return view('pages.admin.dashboard', [
            'today' => $canViewSales ? $reports->summary(today(), today()) : null,
            'dailyRevenue' => $canViewSales ? $reports->dailyRevenue(today()->subDays(13), today()) : null,
            'lowStockCount' => Product::active()->lowStock()->count(),
            'lowStockProducts' => Product::active()->lowStock()->withAvailability()->orderBy('name')->orderBy('id')->limit(8)->get(),
            'waiting' => $this->waiting($request->user()),
        ]);
    }

    /** @return array<string, array{route: string, count: int}> Requests this user is allowed to decide. */
    private function waiting(User $user): array
    {
        return collect([
            'Stock adjustments' => ['approve-inventory-adjustment', 'admin.inventory.adjustments.index', fn () => InventoryAdjustment::where('status', 'pending')->count()],
            'Stock incidents' => ['verify-inventory-incident', 'admin.incidents.index', fn () => InventoryIncident::whereIn('status', ['pending', 'verified'])->count()],
            'Stock counts' => ['approve-inventory-adjustment', 'admin.counts.index', fn () => InventoryChecklist::where('status', 'pending')->count()],
            'Purchase requests' => ['review-purchase-request', 'admin.purchase-requests.index', fn () => PurchaseRequest::where('status', 'pending')->count()],
            'Purchase orders' => ['approve-purchase-order', 'admin.purchase-orders.index', fn () => PurchaseOrder::where('status', 'pending')->count()],
            'Refunds' => ['approve-refund', 'admin.authorizations.index', fn () => TransactionAuthorization::where('status', 'pending')->where('action_type', 'refund')->count()],
            'Voids' => ['approve-void', 'admin.authorizations.index', fn () => TransactionAuthorization::where('status', 'pending')->where('action_type', 'void')->count()],
            'Expenses' => ['approve-expense', 'admin.expenses.index', fn () => Expense::where('status', 'pending')->count()],
        ])->filter(fn (array $item) => $user->can($item[0]))->map(fn (array $item) => ['route' => $item[1], 'count' => $item[2]()])->filter(fn (array $item) => $item['count'] > 0)->all();
    }
}
