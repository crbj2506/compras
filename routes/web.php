<?php

use App\Http\Controllers\Push\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'compras.dashboard')
    ->middleware(['auth'])
    ->name('dashboard');

Route::view('historico', 'compras.historico')
    ->middleware(['auth'])
    ->name('compras.historico');

Route::view('requisicoes/nova', 'compras.nova')
    ->middleware(['auth', 'role:solicitante'])
    ->name('requisicoes.nova');

Route::view('ssa/planilha', 'compras.planilha')
    ->middleware(['auth', 'role:ssa'])
    ->name('ssa.planilha');

Route::middleware(['auth'])->prefix('push')->group(function () {
    Route::get('public-key', [PushSubscriptionController::class, 'publicKey'])->name('push.public-key');
    Route::post('subscribe', [PushSubscriptionController::class, 'subscribe'])->name('push.subscribe');
    Route::post('unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->name('push.unsubscribe');
});

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
