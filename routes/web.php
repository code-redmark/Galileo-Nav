<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\MapGraphController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'show'])->name('home');
Route::post('/', [HomeController::class, 'lookup'])->name('home.lookup');
Route::get('/maps/{building}/graph', [MapGraphController::class, 'show'])
    ->where('building', '[a-zA-Z0-9_-]+')
    ->middleware('signed')
    ->name('maps.graph');
