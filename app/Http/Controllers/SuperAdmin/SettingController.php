<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\SettingRequest;
use App\Services\Shared\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(private SettingService $settings) {}

    public function edit(): View
    {
        return view('pages.super-admin.settings', ['settings' => $this->settings->all()]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $this->settings->save($request->validated());

        return redirect()->route('super-admin.settings.edit')->with('success', 'Settings saved.');
    }
}
