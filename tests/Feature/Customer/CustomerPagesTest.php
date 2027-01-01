<?php

use App\Enums\Role;
use App\Models\Loyalty\MembershipTier;
use App\Models\Sales\Sale;
use App\Models\User;
use App\Models\Voucher\Voucher;
use App\Services\Customer\LoyaltyService;

function saleFor(User $customer, string $total): Sale
{
    return Sale::create([
        'sale_number' => 'SALE-'.$customer->id.'-'.Sale::count(), 'cashier_id' => userWithRole(Role::Cashier)->id, 'customer_id' => $customer->id,
        'status' => 'completed', 'total_amount' => $total, 'sold_at' => now(),
    ]);
}

it('shows customers only their own purchases and points', function () {
    [$ana, $ben] = User::factory(2)->create();
    $loyalty = app(LoyaltyService::class);
    $anaSale = saleFor($ana, '100.00');
    $benSale = saleFor($ben, '900.00');
    $loyalty->earnFromSale($loyalty->enroll($ana), $anaSale);
    $loyalty->earnFromSale($loyalty->enroll($ben), $benSale);

    $this->actingAs($ana)->get(route('customer.dashboard'))->assertSee($anaSale->sale_number)->assertDontSee($benSale->sale_number);
    $this->get(route('customer.membership.index'))->assertSee($ana->customerProfile->member_number)->assertDontSee($ben->customerProfile->member_number)->assertDontSee($benSale->sale_number);
});

it('applies the tier multiplier and moves members up a tier', function () {
    $customer = User::factory()->create();
    $loyalty = app(LoyaltyService::class);
    $profile = $loyalty->enroll($customer);

    expect($loyalty->earnFromSale($profile, saleFor($customer, '50099.99')))->toBe(500)
        ->and($profile->membership()->first()->membership_tier_id)->toBe(MembershipTier::firstWhere('name', 'Silver')->id)
        ->and($loyalty->earnFromSale($profile, saleFor($customer, '1000.00')))->toBe(11);
});

it('earns nothing on an expired membership', function () {
    $customer = User::factory()->create();
    $loyalty = app(LoyaltyService::class);
    $profile = $loyalty->enroll($customer);
    $profile->membership()->update(['expires_at' => today()->subDay()]);

    expect($loyalty->earnFromSale($profile, saleFor($customer, '1000.00')))->toBe(0);
});

it('lists only vouchers that are available now', function () {
    foreach (['Current' => ['status' => 'active'], 'Draft' => ['status' => 'draft'], 'Expired' => ['status' => 'active', 'expires_at' => now()->subDay()], 'Gone' => ['status' => 'active', 'remaining_quantity' => 0]] as $name => $state) {
        Voucher::create(['code' => $name, 'name' => "{$name} voucher", ...$state]);
    }

    $this->actingAs(User::factory()->create())->get(route('customer.vouchers.index'))
        ->assertSee('Current voucher')->assertDontSee('Draft voucher')->assertDontSee('Expired voucher')->assertDontSee('Gone voucher');
});

it('updates the profile without touching email or role', function () {
    $customer = User::factory()->create(['email' => 'me@example.com']);

    $this->actingAs($customer)->put(route('customer.profile.update'), ['first_name' => 'New', 'last_name' => 'Name', 'address' => 'Silang', 'email' => 'x@example.com', 'roletype' => 'super_admin'])->assertRedirect();

    $customer->refresh();
    expect($customer->name)->toBe('New Name')->and($customer->email)->toBe('me@example.com')->and($customer->roletype)->toBe(Role::Customer)->and($customer->customerProfile->address)->toBe('Silang');
});
