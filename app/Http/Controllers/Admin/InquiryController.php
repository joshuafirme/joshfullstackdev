<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InquiryController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['search' => 'nullable|string|max:200', 'status' => 'nullable|in:unread,read,archived']);
        $query = ContactInquiry::query()->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('subject', 'like', "%{$s}%")));
        if (($filters['status'] ?? '') === 'archived') {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
            if (($filters['status'] ?? '') === 'unread') {
                $query->whereNull('read_at');
            }
            if (($filters['status'] ?? '') === 'read') {
                $query->whereNotNull('read_at');
            }
        }

        return Inertia::render('Admin/Inquiries', ['inquiries' => $query->latest('id')->paginate(20)->withQueryString(), 'filters' => $filters]);
    }

    public function show(ContactInquiry $inquiry): Response
    {
        if (! $inquiry->read_at) {
            $inquiry->update(['read_at' => now()]);
        }

        return Inertia::render('Admin/Inquiry', ['inquiry' => $inquiry]);
    }

    public function update(Request $request, ContactInquiry $inquiry): RedirectResponse
    {
        $data = $request->validate(['action' => 'required|in:read,unread,archive,unarchive']);
        $inquiry->update(match ($data['action']) {
            'read' => ['read_at' => now()],
            'unread' => ['read_at' => null],
            'archive' => ['archived_at' => now()],
            'unarchive' => ['archived_at' => null],
        });
        ActivityLog::record('Updated inquiry status', $inquiry);

        return back()->with('success', 'Inquiry updated.');
    }

    public function destroy(ContactInquiry $inquiry): RedirectResponse
    {
        ActivityLog::record('Deleted inquiry', $inquiry);
        $inquiry->delete();

        return redirect()->route('admin.inquiries.index')->with('success','Inquiry deleted.');
    }
}
