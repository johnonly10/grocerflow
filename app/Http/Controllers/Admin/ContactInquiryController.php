<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shared\ContactInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactInquiryController extends Controller
{
    public function index(): View
    {
        return view('pages.admin.inquiries.index', [
            'inquiries' => ContactInquiry::orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(20),
        ]);
    }

    public function resolve(ContactInquiry $inquiry): RedirectResponse
    {
        $inquiry->forceFill(['status' => 'resolved', 'resolved_at' => now()])->save();

        return back()->with('success', 'Inquiry marked as resolved.');
    }
}
