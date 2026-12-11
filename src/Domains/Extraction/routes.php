<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Tarmac\Domains\Extraction\Http\Controllers\ExtractionController;

Route::get('parses/{parse}/extractions', [ExtractionController::class, 'index'])->name('extractions.index');
Route::post('parses/{parse}/extractions', [ExtractionController::class, 'store'])->name('extractions.store');
Route::get('extractions/{extraction}', [ExtractionController::class, 'show'])->name('extractions.show');
