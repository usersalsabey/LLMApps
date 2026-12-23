<?php

use App\Http\Controllers\Asn5\ChatController;
use App\Http\Controllers\Asn5\PersonaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('asn5')->name('asn5.')->group(function () {
    Route::resource('personas', PersonaController::class)->except('show');
    Route::post('chat', [ChatController::class, 'store'])->name('chat.store');
});
