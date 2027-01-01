<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoyaltySettingsRequest;
use App\Models\Loyalty\LoyaltyRule;
use App\Models\Loyalty\MembershipTier;
use App\Services\Shared\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LoyaltySettingsController extends Controller
{
    public function edit(): View
    {
        return view('pages.admin.loyalty-settings', ['rule' => LoyaltyRule::current() ?? new LoyaltyRule(['spend_amount' => 100, 'points_awarded' => 1]), 'tiers' => MembershipTier::orderBy('minimum_points')->get()]);
    }

    /** A changed rule starts a new record, so it stays clear which rule applied when. */
    public function update(LoyaltySettingsRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $audit) {
            $data = $request->validated();
            $current = LoyaltyRule::current();

            if (! $current || bccomp((string) $current->spend_amount, (string) $data['spend_amount'], 2) !== 0 || $current->points_awarded !== (int) $data['points_awarded']) {
                LoyaltyRule::where('is_active', true)->update(['is_active' => false, 'ends_at' => now()]);
                LoyaltyRule::create(['name' => 'Purchase rule from '.now()->format('Y-m-d H:i'), 'spend_amount' => $data['spend_amount'], 'points_awarded' => $data['points_awarded'], 'is_active' => true, 'starts_at' => now()]);
            }

            foreach (MembershipTier::findMany(array_keys($data['tiers'])) as $tier) {
                $tier->update($data['tiers'][$tier->id]);
            }

            $audit->record('loyalty.updated', 'loyalty', null, $current?->only(['spend_amount', 'points_awarded']), $data);
        });

        return redirect()->route('admin.loyalty.edit')->with('success', 'Loyalty settings saved.');
    }
}
