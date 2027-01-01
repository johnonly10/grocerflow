<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SupplierRequest;
use App\Models\Supplier\Supplier;
use App\Services\Shared\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return view('pages.admin.suppliers.index', [
            'suppliers' => Supplier::withCount('purchaseOrders')
                ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereAny(['name', 'code', 'contact_person'], 'like', "%{$search}%"))
                ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.suppliers.form', ['supplier' => new Supplier(['status' => 'active'])]);
    }

    public function store(SupplierRequest $request, AuditLogger $audit): RedirectResponse
    {
        return $this->save($request, new Supplier, $audit);
    }

    public function edit(Supplier $supplier): View
    {
        return view('pages.admin.suppliers.form', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier, AuditLogger $audit): RedirectResponse
    {
        return $this->save($request, $supplier, $audit);
    }

    private function save(SupplierRequest $request, Supplier $supplier, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $supplier, $audit) {
            $old = $supplier->exists ? Arr::only($supplier->getOriginal(), array_keys($request->validated())) : null;
            $supplier->fill($request->validated())->save();
            $audit->record($old ? 'supplier.updated' : 'supplier.created', 'procurement', $supplier, $old, $request->validated());
        });

        return redirect()->route('admin.suppliers.index')->with('success', "{$supplier->name} was saved.");
    }
}
