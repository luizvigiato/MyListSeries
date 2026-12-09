<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\TitleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::post('locale', LocaleController::class)->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('titles/search', [TitleController::class, 'search'])
        ->middleware('throttle:120,1')
        ->name('titles.search');

    Route::resource('notes', NoteController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('series', SeriesController::class);
    Route::patch('series/{series}/review', [SeriesController::class, 'review'])->name('series.review');
    Route::patch('series/{series}/next-episode', [SeriesController::class, 'nextEpisode'])->name('series.next-episode');
    Route::patch('series/{series}/next-season', [SeriesController::class, 'nextSeason'])->name('series.next-season');

    // Placeholders until the next tasks build these screens.
    Route::inertia('friends', 'coming-soon', ['title' => 'nav.friends'])->name('friends.index');
});

require __DIR__.'/settings.php';
