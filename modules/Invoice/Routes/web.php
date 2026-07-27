<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Invoice\App\Http\Controllers\InvoiceController;

/*
 * Modul Invoice — pembuatan RAB/invoice berjenjang (kategori → sub-kelompok → item).
 * Semua route berada di bawah izin modul `invoice`.
 */
Route::middleware(['auth'])
    ->prefix('invoices')
    ->name('invoices.')
    ->middleware('module.permission:invoice,read')
    ->group(function (): void {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');

        // Wajib sebelum /{invoice} supaya "create" tidak tertangkap sebagai ID.
        Route::get('/create', [InvoiceController::class, 'create'])
            ->middleware('module.permission:invoice,create')
            ->name('create');
        Route::post('/', [InvoiceController::class, 'store'])
            ->middleware('module.permission:invoice,create')
            ->name('store');

        Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show');
        Route::get('/{invoice}/print', [InvoiceController::class, 'print'])->name('print');
        Route::get('/{invoice}/edit', [InvoiceController::class, 'edit'])
            ->middleware('module.permission:invoice,update')
            ->name('edit');
        Route::put('/{invoice}', [InvoiceController::class, 'update'])
            ->middleware('module.permission:invoice,update')
            ->name('update');
        Route::delete('/{invoice}', [InvoiceController::class, 'destroy'])
            ->middleware('module.permission:invoice,delete')
            ->name('destroy');
    });
