<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RendezVousController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Routes publiques (pas besoin d'être connecté)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Routes protégées (token Sanctum requis)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Rendez-vous
    Route::get('/rendez-vous', [RendezVousController::class, 'index']);
    Route::post('/rendez-vous', [RendezVousController::class, 'store']);
    Route::put('/rendez-vous/{id}/annuler', [RendezVousController::class, 'annuler']);
    Route::put('/rendez-vous/{id}/confirmer', [RendezVousController::class, 'confirmer']);
});