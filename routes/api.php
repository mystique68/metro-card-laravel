<?php

use App\Http\Controllers\MetroCardController;
use Illuminate\Support\Facades\Route;

Route::post('/cards', [MetroCardController::class, 'issue']);
Route::post('/cards/{cardId}/recharge', [MetroCardController::class, 'recharge']);
Route::post('/cards/{cardId}/check-in', [MetroCardController::class, 'checkIn']);
Route::post('/cards/{cardId}/check-out', [MetroCardController::class, 'checkOut']);
