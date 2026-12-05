<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Files\FileController;
use App\Http\Controllers\Files\FileUploadController;
use App\Http\Controllers\ShareLinks\SharedFileController;
use App\Http\Controllers\ShareLinks\ShareLinkController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('files', [FileController::class, 'index'])->name('files.index');
    Route::delete('files/{file}', [FileController::class, 'destroy'])->name('files.destroy');

    Route::post('files/uploads', [FileUploadController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('files.uploads.store');
    Route::post('files/{file}/complete', [FileUploadController::class, 'complete'])->name('files.uploads.complete');

    Route::get('share-links', [ShareLinkController::class, 'index'])->name('share-links.index');
    Route::post('files/{file}/share-links', [ShareLinkController::class, 'store'])->name('share-links.store');
    Route::patch('share-links/{shareLink}', [ShareLinkController::class, 'update'])->name('share-links.update');
    Route::delete('share-links/{shareLink}', [ShareLinkController::class, 'destroy'])->name('share-links.destroy');
});

Route::middleware('throttle:60,1')->group(function () {
    Route::get('s/{token}', [SharedFileController::class, 'show'])->name('shared.show');
    Route::get('s/{token}/preview', [SharedFileController::class, 'preview'])->name('shared.preview');
    Route::get('s/{token}/download', [SharedFileController::class, 'download'])->name('shared.download');
});

require __DIR__.'/settings.php';
