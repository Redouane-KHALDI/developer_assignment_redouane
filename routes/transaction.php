<?php

use App\Http\Controllers\Transaction\TransactionController;
use Illuminate\Support\Facades\Route;


Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/upload', [TransactionController::class, 'upload'])->name('transactions.upload');
    Route::post('/transactions/import', [TransactionController::class, 'import'])->name('transactions.import');
});
