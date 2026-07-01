<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConsultationController;
use App\Http\Controllers\Api\OrdonnanceController;
use App\Http\Controllers\Api\PharmacienController;
use App\Http\Controllers\Api\RendezVousController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ═══════════════════════════════════════════════
// ROUTES PUBLIQUES (pas besoin d'être connecté)
// ═══════════════════════════════════════════════
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Pharmacies publiques (géolocalisation)
Route::get('/pharmacies', [PharmacienController::class, 'pharmacies']);

// ═══════════════════════════════════════════════
// ROUTES PROTÉGÉES (token Sanctum requis)
// ═══════════════════════════════════════════════
Route::middleware('auth:sanctum')->group(function () {

    // Auth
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

    // Consultations
    Route::get('/consultations', [ConsultationController::class, 'index']);
    Route::post('/consultations', [ConsultationController::class, 'store']);
    Route::get('/consultations/{id}', [ConsultationController::class, 'show']);

    // Ordonnances
    Route::get('/ordonnances', [OrdonnanceController::class, 'index']);
    Route::post('/ordonnances', [OrdonnanceController::class, 'store']);
    Route::get('/ordonnances/{id}', [OrdonnanceController::class, 'show']);
    Route::put('/ordonnances/{id}/delivrer', [OrdonnanceController::class, 'delivrer']);

    // Pharmacien
    Route::get('/pharmacien/profil', [PharmacienController::class, 'profil']);
    Route::put('/pharmacien/profil', [PharmacienController::class, 'updateProfil']);
    Route::get('/stock', [PharmacienController::class, 'stock']);
    Route::post('/stock', [PharmacienController::class, 'addStock']);
    Route::put('/stock/{id}', [PharmacienController::class, 'updateStock']);
    Route::post('/pharmacien/garde', [PharmacienController::class, 'declarerGarde']);
});