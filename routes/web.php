<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/assistants');

Route::resource('assistants', AssistantController::class)->except('show');
Route::post('assistants/{assistant}/chat', ChatController::class)->name('assistants.chat');

Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
Route::delete('settings/key', [SettingsController::class, 'disconnect'])->name('settings.disconnect');
