<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Customer\CustomerAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('pages.auth.register');
    }

    public function store(RegisterRequest $request, CustomerAccountService $accounts): RedirectResponse
    {
        Auth::login($accounts->register($request->validated()));
        $request->session()->regenerate();

        return redirect()->route('customer.dashboard')->with('success', 'Your membership is ready.');
    }
}
