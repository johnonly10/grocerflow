<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfirmPasswordController extends Controller
{
    public function create(): View
    {
        return view('pages.auth.confirm-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password']]);
        $request->session()->passwordConfirmed();

        return redirect()->intended(route($request->user()->roletype->dashboardRoute()))
            ->with('success', 'Password confirmed. If you were saving or approving something, do it again now.');
    }
}
