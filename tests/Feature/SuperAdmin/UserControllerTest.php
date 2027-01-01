<?php

use App\Enums\Role;
use App\Models\Shared\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->superAdmin = userWithRole(Role::SuperAdmin);
    $this->actingAs($this->superAdmin)->withSession(['auth.password_confirmed_at' => time()]);
});

function userData(array $overrides = []): array
{
    return [...['first_name' => 'Lea', 'last_name' => 'Reyes', 'email' => 'lea@example.com', 'roletype' => 'cashier', 'is_active' => 1, 'password' => 'grocery123', 'password_confirmation' => 'grocery123'], ...$overrides];
}

it('creates staff without writing the password to the audit log', function () {
    $this->post(route('super-admin.users.store'), userData())->assertRedirect(route('super-admin.users.index'));

    $user = User::firstWhere('email', 'lea@example.com');
    expect($user->roletype)->toBe(Role::Cashier)->and(Hash::check('grocery123', $user->password))->toBeTrue()
        ->and(AuditLog::sole()->toJson())->not->toContain('grocery123')->not->toContain($user->password);
});

it('keeps the password when it is left empty', function () {
    $user = userWithRole(Role::Cashier);

    $this->put(route('super-admin.users.update', $user), userData(['password' => '', 'password_confirmation' => '', 'roletype' => 'customer', 'is_active' => 0]))->assertRedirect();

    $user->refresh();
    expect(Hash::check('password', $user->password))->toBeTrue()->and($user->is_active)->toBeFalse()->and($user->customerProfile)->not->toBeNull();
});

it('stops Super Admins from locking themselves out', function () {
    $this->put(route('super-admin.users.update', $this->superAdmin), userData(['roletype' => 'admin']))->assertSessionHas('error');
    $this->put(route('super-admin.users.update', $this->superAdmin), userData(['roletype' => 'super_admin', 'is_active' => 0]))->assertSessionHas('error');

    expect($this->superAdmin->fresh()->isSuperAdmin())->toBeTrue()->and($this->superAdmin->fresh()->is_active)->toBeTrue();
});

it('asks for the password before accounts can be changed', function () {
    $this->flushSession();

    $this->actingAs($this->superAdmin)->post(route('super-admin.users.store'), userData())->assertRedirect(route('password.confirm'));
    expect(User::where('email', 'lea@example.com')->exists())->toBeFalse();

    $this->post(route('password.confirm.store'), ['password' => 'wrong'])->assertSessionHasErrors('password');
    $this->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertRedirect()
        ->assertSessionHas('success', 'Password confirmed. If you were saving or approving something, do it again now.');
    $this->get(route('super-admin.users.create'))->assertOk();
});
