<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('resets a password with the emailed token', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success');

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))->assertOk();
        $this->post(route('password.update'), ['token' => $notification->token, 'email' => $user->email, 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])
            ->assertRedirect(route('login'));

        return true;
    });
    expect(Hash::check('newsecret1', $user->fresh()->password))->toBeTrue();
});

it('gives the same answer for an unknown address', function () {
    Notification::fake();

    $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHas('success')->assertSessionHasNoErrors();
    Notification::assertNothingSent();
});
