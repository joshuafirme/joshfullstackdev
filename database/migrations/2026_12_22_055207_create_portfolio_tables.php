<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('path')->unique();
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt')->nullable();
            $table->string('disk')->default('local');
            $table->timestamps();
        });
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('headline');
            $table->text('hero_heading');
            $table->text('hero_description');
            $table->longText('about');
            $table->string('email');
            $table->string('location');
            $table->json('social_links')->nullable();
            $table->json('highlights')->nullable();
            $table->text('ai_heading')->nullable();
            $table->text('ai_description')->nullable();
            $table->foreignId('photo_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('cv_id')->nullable()->constrained('media')->nullOnDelete();
            $table->timestamps();
        });
        foreach (['project_categories', 'skill_categories'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->string('icon')->nullable();
                $table->text('description')->nullable();
                $table->unsignedInteger('display_order')->default(0);
                $table->timestamps();
            });
        }
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skill_category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('featured_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('client')->nullable();
            $table->text('short_description');
            foreach (['overview', 'business_problem', 'solution', 'role', 'architecture', 'challenges', 'results'] as $column) {
                $table->longText($column)->nullable();
            }
            $table->json('features')->nullable();
            $table->json('hidden_sections')->nullable();
            $table->string('illustration')->default('network');
            $table->string('external_url')->nullable();
            $table->string('status')->default('Ongoing');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('publication_status')->default('draft');
            $table->unsignedInteger('display_order')->default(0);
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['publication_status', 'display_order']);
        });
        Schema::create('project_skill', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'skill_id']);
        });
        Schema::create('project_media', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->unsignedInteger('display_order')->default(0);
            $table->primary(['project_id', 'media_id']);
        });
        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->string('company');
            $table->string('position');
            $table->string('employment_type')->nullable();
            $table->string('location')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->longText('responsibilities')->nullable();
            $table->longText('achievements')->nullable();
            $table->string('website')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });
        Schema::create('educations', function (Blueprint $table) {
            $table->id();
            $table->string('institution');
            $table->string('degree');
            $table->string('period');
            $table->longText('achievements')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });
        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('issuer');
            $table->string('credential_url')->nullable();
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->date('issued_at')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });
        Schema::create('contact_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('subject');
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['archived_at', 'read_at', 'created_at']);
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name');
            $table->string('seo_title');
            $table->text('seo_description');
            $table->text('footer_content')->nullable();
            foreach (['logo_id', 'favicon_id', 'og_image_id'] as $column) {
                $table->foreignId($column)->nullable()->constrained('media')->nullOnDelete();
            }
            $table->json('hidden_sections')->nullable();
            $table->boolean('maintenance_mode')->default(false);
            $table->string('analytics_domain')->nullable();
            $table->string('analytics_url')->nullable();
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'settings', 'contact_inquiries', 'certifications', 'educations', 'experiences', 'project_media', 'project_skill', 'projects', 'skills', 'skill_categories', 'project_categories', 'profiles', 'media'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
