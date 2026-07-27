<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\MasterData\App\Http\Controllers\CustomerController;
use Modules\MasterData\App\Http\Controllers\ItemCategoryController;
use Modules\MasterData\App\Http\Controllers\ItemController;
use Modules\MasterData\App\Http\Controllers\SupplierController;
use Modules\MasterData\App\Http\Controllers\UnitController;

/*
 * Modul MasterData — data acuan yang dipakai seluruh dokumen transaksi.
 * Tiap entitas punya modul izin sendiri supaya hak akses bisa dipisah
 * (mis. staf boleh melihat item tapi tidak boleh mengubah pelanggan).
 */
Route::middleware(['auth'])->prefix('master')->name('master.')->group(function (): void {

    Route::prefix('customers')->name('customers.')
        ->middleware('module.permission:master-customer,read')
        ->group(function (): void {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::post('/', [CustomerController::class, 'store'])
                ->middleware('module.permission:master-customer,create')->name('store');
            Route::put('/{customer}', [CustomerController::class, 'update'])
                ->middleware('module.permission:master-customer,update')->name('update');
            Route::delete('/{customer}', [CustomerController::class, 'destroy'])
                ->middleware('module.permission:master-customer,delete')->name('destroy');
        });

    Route::prefix('suppliers')->name('suppliers.')
        ->middleware('module.permission:master-supplier,read')
        ->group(function (): void {
            Route::get('/', [SupplierController::class, 'index'])->name('index');
            Route::post('/', [SupplierController::class, 'store'])
                ->middleware('module.permission:master-supplier,create')->name('store');
            Route::put('/{supplier}', [SupplierController::class, 'update'])
                ->middleware('module.permission:master-supplier,update')->name('update');
            Route::delete('/{supplier}', [SupplierController::class, 'destroy'])
                ->middleware('module.permission:master-supplier,delete')->name('destroy');
        });

    Route::prefix('units')->name('units.')
        ->middleware('module.permission:master-unit,read')
        ->group(function (): void {
            Route::get('/', [UnitController::class, 'index'])->name('index');
            Route::post('/', [UnitController::class, 'store'])
                ->middleware('module.permission:master-unit,create')->name('store');
            Route::put('/{unit}', [UnitController::class, 'update'])
                ->middleware('module.permission:master-unit,update')->name('update');
            Route::delete('/{unit}', [UnitController::class, 'destroy'])
                ->middleware('module.permission:master-unit,delete')->name('destroy');
        });

    Route::prefix('item-categories')->name('item-categories.')
        ->middleware('module.permission:master-item-category,read')
        ->group(function (): void {
            Route::get('/', [ItemCategoryController::class, 'index'])->name('index');
            Route::post('/', [ItemCategoryController::class, 'store'])
                ->middleware('module.permission:master-item-category,create')->name('store');
            Route::put('/{item_category}', [ItemCategoryController::class, 'update'])
                ->middleware('module.permission:master-item-category,update')->name('update');
            Route::delete('/{item_category}', [ItemCategoryController::class, 'destroy'])
                ->middleware('module.permission:master-item-category,delete')->name('destroy');
        });

    Route::prefix('items')->name('items.')
        ->middleware('module.permission:master-item,read')
        ->group(function (): void {
            Route::get('/', [ItemController::class, 'index'])->name('index');
            Route::post('/', [ItemController::class, 'store'])
                ->middleware('module.permission:master-item,create')->name('store');
            Route::put('/{item}', [ItemController::class, 'update'])
                ->middleware('module.permission:master-item,update')->name('update');
            Route::delete('/{item}', [ItemController::class, 'destroy'])
                ->middleware('module.permission:master-item,delete')->name('destroy');
        });
});
