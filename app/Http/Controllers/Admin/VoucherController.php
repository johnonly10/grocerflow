<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VoucherRequest;
use App\Models\Voucher\Voucher;
use App\Services\Customer\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(private VoucherService $vouchers) {}

    public function index(): View
    {
        return view('pages.admin.vouchers.index', [
            'vouchers' => Voucher::withCount(['claims', 'claims as redeemed_count' => fn ($query) => $query->where('status', 'redeemed')])->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.vouchers.form', ['voucher' => new Voucher(['discount_type' => 'fixed', 'minimum_spend' => 0, 'points_required' => 0, 'status' => 'draft'])]);
    }

    public function store(VoucherRequest $request): RedirectResponse
    {
        $this->vouchers->save(new Voucher, $request->validated());

        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher created.');
    }

    public function edit(Voucher $voucher): View
    {
        return view('pages.admin.vouchers.form', ['voucher' => $voucher]);
    }

    public function update(VoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $this->vouchers->save($voucher, $request->validated());

        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher saved.');
    }
}
