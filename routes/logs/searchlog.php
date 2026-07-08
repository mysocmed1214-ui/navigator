<?php

use App\Http\Controllers\UIRenderer\RenderController;
use Illuminate\Support\Facades\Route;


Route::get('/search-logs', [RenderController::class, 'searchlog'])->name('search.logs');
Route::post('/search-logs', [App\Http\Controllers\Logs\SearchLogsController::class, 'store'])->name('search.logs.store');
Route::delete('/search-logs/bulk', [App\Http\Controllers\Logs\SearchLogsController::class, 'bulkDestroy'])->name('search.logs.bulk-delete');
Route::get('/search-logs/export-all', [App\Http\Controllers\Logs\SearchLogsController::class, 'exportAll'])->name('search.logs.export-all');
