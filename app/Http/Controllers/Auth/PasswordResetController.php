<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('pages.auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        Password::sendResetLink($request->validate(['email' => ['required', 'string', 'email']]));

        // The same answer for every address, so the form does not reveal which accounts exist.
        return back()->with('success', 'If an account uses that address, a reset link is on its way.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('pages.auth.reset-password', ['token' => $token, 'email' => (string) $request->string('email')]);
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset($request->validated(), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        });

        return $status === Password::PasswordReset
            ? redirect()->route('login')->with('success', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __(Password::InvalidToken)]);
    }
}
