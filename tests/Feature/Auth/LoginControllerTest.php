<?php

use App\Enums\Role;
use App\Models\User;

it('sends each role to its own dashboard after sign-in', function (Role $role) {
    $user = userWithRole($role);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route($role->dashboardRoute()));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
})->with(Role::cases());

it('refuses a wrong password and an inactive account with the same message', function () {
    $active = User::factory()->create();
    $inactive = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['email' => $active->email, 'password' => 'wrong'])->assertSessionHasErrors(['email' => __('auth.failed')]);
    $this->post(route('login.store'), ['email' => $inactive->email, 'password' => 'password'])->assertSessionHasErrors(['email' => __('auth.failed')]);
    $this->assertGuest();
});

it('limits repeated sign-in attempts', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
    $this->assertGuest();
});

it('signs out a user who is deactivated during a session', function () {
    $user = userWithRole(Role::Cashier);
    $this->actingAs($user)->get(route('cashier.dashboard'))->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get(route('cashier.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('signs the user out', function () {
    $this->actingAs(User::factory()->create())->post(route('logout'))->assertRedirect(route('public.home'));
    $this->assertGuest();
});
