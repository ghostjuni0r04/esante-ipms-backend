<?php

use App\Http\Controllers\Api\MedicamentController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\NotificationController;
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

    // Messagerie
    Route::get('/messages', [MessageController::class, 'index']);
    Route::get('/messages/{contactId}', [MessageController::class, 'historique']);
    Route::post('/messages', [MessageController::class, 'store']);
    Route::put('/messages/{id}/lu', [MessageController::class, 'marquerLu']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/lu', [NotificationController::class, 'marquerLue']);
    Route::put('/notifications/toutes/lu', [NotificationController::class, 'marquerToutesLues']);

    // Admin
    Route::get('/admin/stats', [AdminController::class, 'stats']);
    Route::get('/admin/users', [AdminController::class, 'users']);
    Route::put('/admin/users/{id}/suspendre', [AdminController::class, 'suspendre']);
    Route::put('/admin/pharmaciens/{id}/valider', [AdminController::class, 'validerPharmacien']);

    // Médicaments
    Route::get('/medicaments', [MedicamentController::class, 'index']);
    Route::get('/medicaments/{id}/disponibilite', [MedicamentController::class, 'disponibilite']);
});