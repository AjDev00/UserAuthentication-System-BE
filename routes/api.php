<?php

use App\Http\Controllers\ManualAuthController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\VerificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/auth/register', [ManualAuthController::class, 'register']);
Route::post('/auth/login', [ManualAuthController::class, 'login']);
Route::post('/auth/verify', [VerificationController::class, 'verify']);