<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** Reads the answer sent by the shared.decision-form component. */
    protected function isApproval(Request $request): bool
    {
        return $request->validate(['decision' => ['required', 'in:approve,reject']])['decision'] === 'approve';
    }
}
