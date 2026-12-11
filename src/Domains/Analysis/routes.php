<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Tarmac\Domains\Analysis\Http\Controllers\AnalysisController;

Route::get('parses/{parse}/analyses', [AnalysisController::class, 'index'])->name('analyses.index');
Route::post('parses/{parse}/splits', [AnalysisController::class, 'split'])->name('analyses.split');
Route::post('parses/{parse}/outlines', [AnalysisController::class, 'outline'])->name('analyses.outline');
Route::post('parses/{parse}/schemas', [AnalysisController::class, 'schema'])->name('analyses.schema');
Route::get('analyses/{analysis}', [AnalysisController::class, 'show'])->name('analyses.show');
