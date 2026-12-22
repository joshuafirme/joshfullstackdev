<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactInquiry;
use App\Models\Project;
use App\Models\Setting;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'Total projects' => Project::count(),
                'Published' => Project::published()->count(),
                'Drafts' => Project::where('publication_status', 'draft')->count(),
                'Featured' => Project::where('is_featured', true)->count(),
                'Unread inquiries' => ContactInquiry::whereNull('read_at')->whereNull('archived_at')->count(),
            ],
            'recentProjects' => Project::latest('updated_at')->limit(6)->get(['id', 'title', 'publication_status', 'updated_at']),
            'activities' => ActivityLog::latest('id')->limit(12)->get(),
            'analyticsConfigured' => (bool) Setting::value('analytics_domain'),
        ]);
    }
}
