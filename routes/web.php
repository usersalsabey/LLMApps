<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->name('chat.')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('index');
    Route::post('/chat/sessions', [ChatController::class, 'storeSession'])->name('sessions.store');
    Route::delete('/chat/sessions/{chatSession}', [ChatController::class, 'destroySession'])->name('sessions.destroy');
    Route::post('/chat/sessions/{chatSession}/messages', [ChatController::class, 'storeMessage'])->name('messages.store');
});

require __DIR__.'/auth.php';

require __DIR__.'/asn5.php';
