<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\LicitacaoController;
use App\Http\Controllers\SavedLicitacaoController;
use App\Mail\DailyAlertDigest;
use App\Models\Licitacao;
use Illuminate\Http\Request;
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

Route::middleware(['auth', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('usuarios', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('usuarios/{user}/suspensao', [Admin\UserSuspensionController::class, 'store'])->name('users.suspend');
    Route::delete('usuarios/{user}/suspensao', [Admin\UserSuspensionController::class, 'destroy'])->name('users.unsuspend');
});

Route::middleware(['guest', 'throttle:10,1'])->prefix('auth/google')->name('google.')->group(function () {
    Route::get('redirect', [GoogleAuthController::class, 'redirect'])->name('redirect');
    Route::get('callback', [GoogleAuthController::class, 'callback'])->name('callback');
});

if (app()->isLocal()) {
    Route::middleware('auth')->get('dev/mail/resumo', function (Request $request) {
        $alert = $request->user()->alerts()->latest('id')->firstOrFail();
        $licitacoes = Licitacao::query()->matching($alert->filters())->latest('publicada_em')->limit(5)->get();

        return new DailyAlertDigest($alert, $licitacoes, $licitacoes->count());
    })->name('dev.mail.digest');
}

require __DIR__.'/settings.php';
