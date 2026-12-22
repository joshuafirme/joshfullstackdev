<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactInquiry;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function store(ContactRequest $request): RedirectResponse
    {
        ContactInquiry::create($request->safe()->only(['name', 'email', 'subject', 'message']));

        return back()->with('success', 'Thank you. Your message has been received. I will get back to you by email.');
    }
}
