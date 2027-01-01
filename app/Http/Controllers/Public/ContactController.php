<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ContactRequest;
use App\Models\Shared\ContactInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('pages.public.contact');
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        ContactInquiry::create($request->validated());

        return redirect()->route('public.contact')->with('success', 'Message sent. We will reply by email.');
    }
}
