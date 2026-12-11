<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Tarmac\Domains\Parse\Http\Controllers\ParseController;

Route::get('documents/{document}/parses', [ParseController::class, 'index'])->name('parses.index');
Route::post('documents/{document}/parses', [ParseController::class, 'store'])->name('parses.store');
Route::get('parses/{parse}', [ParseController::class, 'show'])->name('parses.show');
