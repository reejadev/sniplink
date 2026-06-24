<?php

use App\Http\Controllers\RedirectController;
use App\Http\Controllers\QrCodeDownloadController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::livewire('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::livewire('urls/{urlId}/analytics', 'url-analytics')
    ->middleware(['auth', 'verified'])
    ->name('url.analytics');

Route::get('urls/{urlId}/qr/download', QrCodeDownloadController::class)
    ->middleware(['auth'])
    ->name('url.qr.download');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';

Route::get('/{shortCode}', [RedirectController::class, 'redirect'])
    ->where('shortCode', '[a-zA-Z0-9]{6}');
