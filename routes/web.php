<?php

use App\Http\Controllers\CoverSearchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MangaController;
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

    // External API behind a cache; tighter limit (§11.5).
    Route::get('covers/search', [CoverSearchController::class, 'search'])
        ->middleware('throttle:30,1')
        ->name('covers.search');

    Route::resource('notes', NoteController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('series', SeriesController::class);
    Route::patch('series/{series}/review', [SeriesController::class, 'review'])->name('series.review');
    Route::patch('series/{series}/next-episode', [SeriesController::class, 'nextEpisode'])->name('series.next-episode');
    Route::patch('series/{series}/next-season', [SeriesController::class, 'nextSeason'])->name('series.next-season');
    Route::patch('series/{series}/finished', [SeriesController::class, 'finished'])->name('series.finished');

    Route::resource('mangas', MangaController::class)->except(['show']);
    Route::patch('mangas/{manga}/next-chapter', [MangaController::class, 'nextChapter'])->name('mangas.next-chapter');
    Route::patch('mangas/{manga}/finished', [MangaController::class, 'finished'])->name('mangas.finished');

    Route::get('friends', [FriendController::class, 'index'])->name('friends.index');
    Route::get('friends/{user}', [FriendController::class, 'show'])->name('friends.show');
    Route::post('friends/{user}', [FriendController::class, 'store'])->middleware('throttle:30,1')->name('friends.store');
    Route::patch('friends/{friendship}', [FriendController::class, 'update'])->name('friends.update');
    Route::delete('friends/{friendship}', [FriendController::class, 'destroy'])->name('friends.destroy');
});

require __DIR__.'/settings.php';
