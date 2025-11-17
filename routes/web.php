<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CsvUploadController;

// Redirect root to the CSV uploader page
Route::get('/', [CsvUploadController::class, 'index'])->name('csv.index');

// CSV upload routes
Route::get('/csv-upload', [CsvUploadController::class, 'index'])->name('csv.upload');
Route::post('/csv-upload', [CsvUploadController::class, 'upload'])->name('csv.process');
Route::get('/csv/history', [CsvUploadController::class, 'history'])->name('csv.history');
