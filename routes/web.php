<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortfolioController::class, 'home'])->name('home');
Route::get('/projects', [PortfolioController::class, 'projects'])->name('projects.index');
Route::get('/projects/{project:slug}', [PortfolioController::class, 'show'])->name('projects.show');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
Route::get('/cv', [MediaController::class, 'cv'])->name('cv');
Route::get('/media/{media}', [MediaController::class, 'show'])->name('media.show');
Route::get('/sitemap.xml', [PortfolioController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PortfolioController::class, 'robots'])->name('robots');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'create'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'store'])->middleware('throttle:login')->name('login.store');
});
Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:manage-content'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::post('/projects/reorder', [ProjectController::class, 'reorder'])->name('projects.reorder');
    Route::post('/projects/{id}/restore', [ProjectController::class, 'restore'])->whereNumber('id')->name('projects.restore');
    Route::post('/projects/{project}/publish', [ProjectController::class, 'publish'])->name('projects.publish');
    Route::get('/projects/{project}/preview', [PortfolioController::class, 'preview'])->name('projects.preview');
    Route::resource('projects', ProjectController::class)->except('show');
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::patch('/media/{media}', [MediaController::class, 'update'])->name('media.update');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
    Route::resource('inquiries', InquiryController::class)->only('index', 'show', 'update', 'destroy')->parameters(['inquiries' => 'inquiry']);
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->middleware('throttle:10,1')->name('account.update');
    Route::get('/content/{resource}', [ContentController::class, 'index'])->name('content.index');
    Route::get('/content/{resource}/create', [ContentController::class, 'create'])->name('content.create');
    Route::post('/content/{resource}', [ContentController::class, 'store'])->name('content.store');
    Route::get('/content/{resource}/{id}/edit', [ContentController::class, 'edit'])->whereNumber('id')->name('content.edit');
    Route::put('/content/{resource}/{id}', [ContentController::class, 'update'])->whereNumber('id')->name('content.update');
    Route::delete('/content/{resource}/{id}', [ContentController::class, 'destroy'])->whereNumber('id')->name('content.destroy');
});

require __DIR__.'/workspace.php';

require __DIR__.'/finance.php';
