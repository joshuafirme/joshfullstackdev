<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    public function test_image_upload_is_optimized_and_reusable_media_is_protected(): void
    {
        Storage::fake('local');
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->post('/admin/media', ['files' => [UploadedFile::fake()->image('real-project.png', 1000, 700)], 'alt' => 'Project architecture'])->assertSessionHasNoErrors();
        $media = Media::where('alt', 'Project architecture')->firstOrFail();
        $this->assertSame('image/webp', $media->mime_type);
        Storage::disk('local')->assertExists($media->path);
        $project = Project::factory()->published()->create(['featured_image_id' => $media->id]);
        $this->delete('/admin/media/'.$media->id)->assertSessionHas('error');
        $this->assertModelExists($media);
        $project->update(['featured_image_id' => null]);
        $this->delete('/admin/media/'.$media->id)->assertSessionHas('success');
        $this->assertModelMissing($media);
        Storage::disk('local')->assertMissing($media->path);
    }

    public function test_active_file_formats_are_rejected(): void
    {
        Storage::fake('local');
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->post('/admin/media', ['files' => [UploadedFile::fake()->create('attack.svg', 1, 'image/svg+xml')]])->assertSessionHasErrors('files.0');
        $this->assertDatabaseMissing('media', ['name' => 'attack.svg']);
    }

    public function test_guest_upload_requires_authentication(): void
    {
        $this->post('/admin/media')->assertRedirect('/admin/login');
    }

    public function test_gallery_media_remains_protected_after_project_is_trashed(): void
    {
        Storage::fake('local');
        $admin = User::factory()->administrator()->create();
        $media = Media::factory()->create();
        Storage::disk('local')->put($media->path, 'test file');
        $project = Project::factory()->create();
        $project->gallery()->attach($media);
        $project->delete();
        $this->actingAs($admin)->delete('/admin/media/'.$media->id)->assertSessionHas('error');
        $this->assertModelExists($media);
        Storage::disk('local')->assertExists($media->path);
    }
}
