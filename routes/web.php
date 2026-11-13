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

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/search', SearchIndexPage::class)->name('search.index');
    Route::get('/franchises/{franchise:slug}', [FranchiseController::class, 'show'])->name('franchises.show');
    Route::get('/franchises/{franchise:slug}/worldbuilding', [FranchiseController::class, 'worldbuilding'])->name('franchises.worldbuilding');
    Route::get('/franchises/{franchise:slug}/story-planning', [FranchiseController::class, 'storyPlanning'])->name('franchises.story-planning');
    Route::get('/novels/{novel:slug}', [NovelController::class, 'show'])->name('novels.show');
    Route::get('/novels/{novel:slug}/write', NovelWorkspacePage::class)->name('novels.write');
    Route::get('/characters', CharacterIndexPage::class)->name('characters.index');
    Route::get('/characters/{character}', CharacterShowPage::class)->name('characters.show');
});
