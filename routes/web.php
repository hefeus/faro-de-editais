<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\LicitacaoController;
use App\Http\Controllers\SavedLicitacaoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LicitacaoController::class, 'index'])->name('licitacoes.index');
Route::get('licitacoes/{licitacao}', [LicitacaoController::class, 'show'])->name('licitacoes.show');

Route::middleware('auth')->group(function () {
    Route::get('salvas', [SavedLicitacaoController::class, 'index'])->name('salvas.index');
    Route::post('licitacoes/{licitacao}/salvar', [SavedLicitacaoController::class, 'store'])->name('salvas.store');
    Route::delete('licitacoes/{licitacao}/salvar', [SavedLicitacaoController::class, 'destroy'])->name('salvas.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('alertas', [AlertController::class, 'index'])->name('alertas.index');
    Route::post('alertas', [AlertController::class, 'store'])->name('alertas.store');
    Route::put('alertas/{alert}', [AlertController::class, 'update'])->name('alertas.update');
    Route::delete('alertas/{alert}', [AlertController::class, 'destroy'])->name('alertas.destroy');
});

require __DIR__.'/settings.php';
