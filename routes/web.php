<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FranchiseController;
use App\Http\Controllers\NovelController;
use App\Livewire\Pages\Characters\Index as CharacterIndexPage;
use App\Livewire\Pages\Characters\Show as CharacterShowPage;
use App\Livewire\Pages\Novels\Workspace as NovelWorkspacePage;
use App\Livewire\Pages\Search\Index as SearchIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('pages.login'));

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->name('login.store');
    Route::get('/forgot-password', 'showForgotPassword')->name('password.request');
    Route::post('/forgot-password', 'sendResetLink')->name('password.email');
    Route::get('/reset-password/{token}', 'showResetPassword')->name('password.reset');
    Route::post('/reset-password', 'resetPassword')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/search', SearchIndexPage::class)->name('search.index');

    Route::prefix('franchises/{franchise:slug}')->name('franchises.')->controller(FranchiseController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::get('/story-planning', 'storyPlanning')->name('story-planning');
        Route::get('/worldbuilding', 'worldbuilding')->name('worldbuilding');
    });

    Route::prefix('novels/{novel:slug}')->name('novels.')->group(function () {
        Route::get('/', [NovelController::class, 'show'])->name('show');
        Route::get('/write', NovelWorkspacePage::class)->name('write');
    });

    Route::prefix('characters')->name('characters.')->group(function () {
        Route::get('/', CharacterIndexPage::class)->name('index');
        Route::get('/{character}', CharacterShowPage::class)->name('show');
    });
});
