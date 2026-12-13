<?php

use App\Http\Controllers\PrintController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::middleware(['auth'])->group(function () {
    Route::get('/cetak/rekam-medis/{patient}', [PrintController::class, 'medicalRecord'])->name('print.medical-record');
    Route::get('/cetak/invoice/{transaction}', [PrintController::class, 'invoice'])->name('print.invoice');
    Route::get('/cetak/kuitansi/{payment}', [PrintController::class, 'receipt'])->name('print.receipt');
    Route::get('/laporan/export/{format}', [PrintController::class, 'report'])->whereIn('format', ['pdf', 'excel', 'print'])->name('reports.export');
});
