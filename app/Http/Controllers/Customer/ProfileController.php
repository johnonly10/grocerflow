<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ProfileRequest;
use App\Services\Customer\CustomerAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('pages.customer.profile', ['user' => $request->user()->load('customerProfile')]);
    }

    public function update(ProfileRequest $request, CustomerAccountService $accounts): RedirectResponse
    {
        $accounts->updateProfile($request->user(), $request->validated());

        return redirect()->route('customer.profile.edit')->with('success', 'Profile saved.');
    }
}
