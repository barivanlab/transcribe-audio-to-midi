<?php

use App\Http\Controllers\TranscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/transcribe', [TranscriptionController::class, 'create'])->name('transcribe.create');
Route::post('/transcribe', [TranscriptionController::class, 'store'])->name('transcribe.store');
Route::get('/transcribe/{id}', [TranscriptionController::class, 'show'])->name('transcribe.show');
Route::get('/transcribe/{id}/status', [TranscriptionController::class, 'status'])->name('transcribe.status');
Route::get('/transcribe/{id}/musicxml', [TranscriptionController::class, 'musicxml'])->name('transcribe.musicxml');
Route::get('/transcribe/{id}/download/{type}', [TranscriptionController::class, 'download'])->name('transcribe.download');
