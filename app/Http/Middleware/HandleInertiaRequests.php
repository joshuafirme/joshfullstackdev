<?php

namespace App\Http\Middleware;

use App\Models\ContactInquiry;
use App\Models\Media;
use App\Models\Profile;
use App\Models\Setting;
use App\Services\ContentRegistry;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    protected $withoutSsr = ['admin*'];

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'profile' => fn () => Profile::with('photo', 'cv')->first(),
            'settings' => fn () => Setting::first(),
            'auth' => fn () => ['user' => $request->user()?->only('id', 'name', 'email', 'is_admin')],
            'flash' => fn () => ['success' => $request->session()->get('success'), 'error' => $request->session()->get('error')],
            'admin' => fn () => $request->user()?->is_admin && $request->is('admin*') ? [
                'navigation' => app(ContentRegistry::class)->navigation(),
                'unread' => ContactInquiry::whereNull('read_at')->whereNull('archived_at')->count(),
                'media' => Media::latest('id')->get(),
            ] : null,
        ];
    }
}
