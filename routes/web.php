<?php

use App\Http\Controllers\BuktiNotaController;
use App\Http\Controllers\LaporanPdfController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/bukti-nota/{buktiNota}', [BuktiNotaController::class, 'unduh'])
        ->name('bukti-nota.unduh');

    Route::get('/laporan/pdf', [LaporanPdfController::class, 'unduh'])
        ->name('laporan.pdf');
});
