<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Account');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()]]);
        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();
        ActivityLog::record('Changed password', $request->user());

        return back()->with('success', 'Password updated.');
    }
}
