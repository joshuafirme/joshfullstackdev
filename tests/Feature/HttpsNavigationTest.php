<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Setting;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class HttpsNavigationTest extends TestCase
{
    #[TestWith(['settings', Setting::class])]
    #[TestWith(['profile', Profile::class])]
    public function test_admin_singleton_navigation_stays_https_behind_an_http_proxy(string $resource, string $model): void
    {
        config(['app.url' => 'https://portfolio.example']);
        $this->app->getProvider(AppServiceProvider::class)->boot();
        $admin = User::factory()->administrator()->create();
        $record = $model::firstOrFail();

        $response = $this->actingAs($admin)
            ->get('http://portfolio.example/admin/content/'.$resource);

        $response->assertRedirect('https://portfolio.example/admin/content/'.$resource.'/'.$record->id.'/edit');
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Content/Edit')
                ->where('resource', $resource)
                ->where('record.id', $record->id));
    }

    public function test_local_http_settings_navigation_remains_available(): void
    {
        config(['app.url' => 'http://localhost:8000']);
        $this->app->getProvider(AppServiceProvider::class)->boot();
        $admin = User::factory()->administrator()->create();
        $settings = Setting::firstOrFail();

        $this->actingAs($admin)
            ->get('http://localhost:8000/admin/content/settings')
            ->assertRedirect('http://localhost:8000/admin/content/settings/'.$settings->id.'/edit');
    }
}
