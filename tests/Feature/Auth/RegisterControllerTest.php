<?php

use App\Enums\Role;
use App\Models\User;

it('creates a customer with a membership and ignores a submitted role', function () {
    $this->post(route('register.store'), [
        'first_name' => 'Ana', 'last_name' => 'Cruz', 'email' => 'ana@example.com',
        'password' => 'grocery123', 'password_confirmation' => 'grocery123',
        'roletype' => 'super_admin', 'is_active' => true,
    ])->assertRedirect(route('customer.dashboard'));

    $user = User::firstWhere('email', 'ana@example.com');
    expect($user->roletype)->toBe(Role::Customer)
        ->and($user->customerProfile->membership->tier->name)->toBe('Regular')
        ->and($user->customerProfile->loyaltyAccount->points_balance)->toBe(0);
});

it('rejects an email that is already used and a weak password', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->post(route('register.store'), ['first_name' => 'A', 'last_name' => 'B', 'email' => 'taken@example.com', 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertSessionHasErrors(['email', 'password']);
});
