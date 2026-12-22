<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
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

    #[TestWith(['png'])]
    #[TestWith(['jpg'])]
    public function test_profile_photograph_upload_is_resized_and_can_be_saved(string $extension): void
    {
        Storage::fake('local');
        $admin = User::factory()->administrator()->create();
        $profile = Profile::firstOrFail();
        $editUrl = '/admin/content/profile/'.$profile->id.'/edit';

        $this->actingAs($admin)->from($editUrl)->post('/admin/media', [
            'files' => [UploadedFile::fake()->image('portrait.'.$extension, 3000, 2000)],
            'alt' => 'Professional profile photograph',
        ])->assertRedirect($editUrl)->assertSessionHasNoErrors();

        $media = Media::where('name', 'portrait.'.$extension)->firstOrFail();
        Storage::disk('local')->assertExists($media->path);
        $image = getimagesizefromstring(Storage::disk('local')->get($media->path));
        $this->assertSame(2400, $image[0]);
        $this->assertSame(1600, $image[1]);
        $this->assertContains($image['mime'], ['image/webp', 'image/png']);
        $this->assertSame($image['mime'], $media->mime_type);
        $this->assertSame(2400, $media->width);
        $this->assertSame(1600, $media->height);
        $this->assertSame(Storage::disk('local')->size($media->path), $media->size);

        $this->put('/admin/content/profile/'.$profile->id, [
            ...$profile->only($profile->getFillable()),
            'photo_id' => $media->id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'photo_id' => $media->id]);
        $this->get('/media/'.$media->id)->assertOk()->assertHeader('Content-Type', $media->mime_type);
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
