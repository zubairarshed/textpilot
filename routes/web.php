<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TextSummaryController;
use Inertia\Inertia;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::inertia('/toolkit', 'Toolkit')->name('toolkit');

Route::post('/toolkit/summarize', [TextSummaryController::class, 'summarize'])
    ->name('toolkit.summarize');

Route::post('/toolkit/rewrite', [TextSummaryController::class, 'rewrite'])
    ->name('toolkit.rewrite');

Route::post('/toolkit/extract', [TextSummaryController::class, 'extract'])
    ->name('toolkit.extract');

        
require __DIR__.'/settings.php';
