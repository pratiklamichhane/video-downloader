<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VideoDownloaderController;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/', [VideoDownloaderController::class, 'index'])->name('home');
Route::post('/download', [VideoDownloaderController::class, 'download'])->name('download');
Route::get('/download-progress/{id}', [VideoDownloaderController::class, 'progress'])->name('download.progress');
Route::get('/download-file/{filename}', [VideoDownloaderController::class, 'downloadFile'])->name('download.file');
Route::delete('/delete-file/{filename}', [VideoDownloaderController::class, 'deleteFile'])->name('delete.file');
Route::get('/downloads', [VideoDownloaderController::class, 'listDownloads'])->name('downloads.list');
