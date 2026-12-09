<?php

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::post('locale', LocaleController::class)->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    // Placeholders until phases 2-4 build these screens.
    Route::inertia('series', 'coming-soon', ['title' => 'nav.series'])->name('series.index');
    Route::inertia('series/create', 'coming-soon', ['title' => 'nav.add'])->name('series.create');
    Route::inertia('friends', 'coming-soon', ['title' => 'nav.friends'])->name('friends.index');
    Route::inertia('notes', 'coming-soon', ['title' => 'nav.notes'])->name('notes.index');
});

require __DIR__.'/settings.php';
