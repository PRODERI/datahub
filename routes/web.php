<?php

use App\Livewire\Profiles\ProfileIndex;
use App\Livewire\Profiles\ProfileShow;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'company.access'])
    ->prefix('companies/{company}')
    ->name('companies.')
    ->group(function () {
        Route::livewire('profiles', ProfileIndex::class)->name('profiles.index');
        Route::livewire('profiles/{profile}', ProfileShow::class)->name('profiles.show');
    });

require __DIR__.'/settings.php';
