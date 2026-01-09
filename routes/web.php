<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\AudioController;

Route::get('/', [AudioController::class, 'index']);
Route::post('/upload-audio', [AudioController::class, 'store']);
Route::patch('/audio/{audio}', [AudioController::class, 'update']);
Route::delete('/audio/{audio}', [AudioController::class, 'destroy']);
