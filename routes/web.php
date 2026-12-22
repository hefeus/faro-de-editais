<?php

use App\Http\Controllers\LicitacaoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LicitacaoController::class, 'index'])->name('licitacoes.index');

require __DIR__.'/settings.php';
