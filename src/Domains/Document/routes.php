<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Tarmac\Domains\Document\Http\Controllers\DocumentController;

Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
