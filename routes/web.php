<?php

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\TitleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::post('locale', LocaleController::class)->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('titles/search', [TitleController::class, 'search'])
        ->middleware('throttle:120,1')
        ->name('titles.search');

    Route::resource('series', SeriesController::class)->except(['index', 'show']);

    // Placeholders until the next tasks build these screens.
    Route::inertia('series', 'coming-soon', ['title' => 'nav.series'])->name('series.index');
    Route::inertia('friends', 'coming-soon', ['title' => 'nav.friends'])->name('friends.index');
    Route::inertia('notes', 'coming-soon', ['title' => 'nav.notes'])->name('notes.index');
});

require __DIR__.'/settings.php';
