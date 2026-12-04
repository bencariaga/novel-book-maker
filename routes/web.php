<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FranchiseController;
use App\Http\Controllers\NovelController;
use App\Http\Controllers\ProfileController;
use App\Livewire\Pages\Characters\Index as CharacterIndexPage;
use App\Livewire\Pages\Characters\Show as CharacterShowPage;
use App\Livewire\Pages\Novels\Workspace as NovelWorkspacePage;
use App\Livewire\Pages\Search\Index as SearchIndexPage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => Auth::guard()->check() ? redirect()->route('dashboard') : view('pages.login'));

Route::middleware('guest')
    ->controller(AuthController::class)
    ->group(function () {
        Route::get('/login', 'showLogin')->name('login');
        Route::post('/login', 'login')->middleware('throttle:5,1')->name('login.store');
        Route::get('/register', 'showRegister')->name('register');
        Route::post('/register', 'register')->middleware('throttle:5,1')->name('register.store');
        Route::get('/forgot-password', 'showForgotPassword')->name('password.request');
        Route::post('/forgot-password', 'sendResetLink')->middleware('throttle:3,1')->name('password.email');
        Route::get('/reset-password/{token}', 'showResetPassword')->name('password.reset');
        Route::post('/reset-password', 'resetPassword')->middleware('throttle:5,1')->name('password.update');
    });

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/search', SearchIndexPage::class)->name('search.index');

    // Profile Management
    Route::prefix('profile')
        ->name('profile.')
        ->controller(ProfileController::class)
        ->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
            Route::put('/password', 'updatePassword')->name('password');
        });

    // Novels Library & Workspace
    Route::get('/novels', [NovelController::class, 'index'])->name('novels.index');
    Route::post('/novels', [NovelController::class, 'store'])->name('novels.store');
    Route::delete('/novels/{novel:slug}', [NovelController::class, 'destroy'])->name('novels.destroy');
    Route::prefix('novels/{novel:slug}')
        ->name('novels.')
        ->group(function () {
            Route::get('/', [NovelController::class, 'show'])->name('show');
            Route::get('/write', NovelWorkspacePage::class)->name('write');
        });

    // Franchises Library & Worldbuilding
    Route::get('/franchises', [FranchiseController::class, 'index'])->name('franchises.index');
    Route::post('/franchises', [FranchiseController::class, 'store'])->name('franchises.store');
    Route::delete('/franchises/{franchise:slug}', [FranchiseController::class, 'destroy'])->name('franchises.destroy');
    Route::prefix('franchises/{franchise:slug}')
        ->name('franchises.')
        ->controller(FranchiseController::class)
        ->group(function () {
            Route::get('/', 'show')->name('show');
            Route::get('/story-planning', 'storyPlanning')->name('story-planning');
            Route::get('/worldbuilding', 'worldbuilding')->name('worldbuilding');
        });

    // Characters Bible
    Route::prefix('characters')
        ->name('characters.')
        ->group(function () {
            Route::get('/', CharacterIndexPage::class)->name('index');
            Route::get('/{character}', CharacterShowPage::class)->name('show');
        });
});
