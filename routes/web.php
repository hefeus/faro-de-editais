<?php

use App\Http\Controllers\LicitacaoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LicitacaoController::class, 'index'])->name('licitacoes.index');
Route::get('licitacoes/{licitacao}', [LicitacaoController::class, 'show'])->name('licitacoes.show');

require __DIR__.'/settings.php';
