<?php

namespace App\Http\Controllers;

use App\Http\Requests\MediaRequest;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\Profile;
use App\Services\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['search' => 'nullable|string|max:200', 'type' => 'nullable|in:image,document']);
        $query = Media::query()->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('alt', 'like', "%{$s}%")));
        if (($filters['type'] ?? '') === 'image') {
            $query->where('mime_type', 'like', 'image/%');
        }
        if (($filters['type'] ?? '') === 'document') {
            $query->where('mime_type', 'application/pdf');
        }

        return Inertia::render('Admin/Media', ['media' => $query->latest('id')->paginate(24)->withQueryString(), 'filters' => $filters]);
    }

    public function store(MediaRequest $request, MediaStorage $storage): RedirectResponse
    {
        foreach ($request->file('files') as $file) {
            $media = $storage->store($file, $request->input('alt'));
            ActivityLog::record('Uploaded media', $media);
        }

        return back()->with('success', 'Files uploaded.');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        Gate::authorize('update', $media);
        $media->update($request->validate(['name' => 'required|string|max:255', 'alt' => 'nullable|string|max:255']));
        ActivityLog::record('Updated media', $media);

        return back()->with('success', 'Media details saved.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        Gate::authorize('delete', $media);
        if ($media->isReferenced()) {
            return back()->with('error', 'This file is used by content. Remove its references before deleting it.');
        }
        Storage::disk($media->disk)->delete($media->path);
        ActivityLog::record('Deleted media', $media);
        $media->delete();

        return back()->with('success', 'File deleted.');
    }

    public function show(Request $request, Media $media): StreamedResponse
    {
        abort_unless($request->user()?->is_admin || $media->isPubliclyReferenced(), 404);
        abort_unless(Storage::disk($media->disk)->exists($media->path), 404);
        $headers = ['Content-Type' => $media->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => $request->user()?->is_admin ? 'private, no-store' : 'public, max-age=86400'];
        if ($media->mime_type === 'application/pdf') {
            return Storage::disk($media->disk)->download($media->path, $media->name, $headers);
        }

        return Storage::disk($media->disk)->response($media->path, $media->name, $headers, 'inline');
    }

    public function cv(Request $request): StreamedResponse
    {
        $profile = Profile::with('cv')->firstOrFail();
        abort_unless($profile->cv, 404);

        return $this->show($request, $profile->cv);
    }
}
