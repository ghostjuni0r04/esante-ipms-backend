<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Medecin;
use App\Models\Patient;
use App\Models\Pharmacien;
use App\Models\RendezVous;
use App\Models\Consultation;
use App\Models\Ordonnance;
use App\Models\Commande;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * Vérifier que l'utilisateur est admin
     */
    private function checkAdmin(Request $request)
    {
        return $request->user()->administrateur !== null;
    }

    /**
     * Statistiques globales de la plateforme
     */
    public function stats(Request $request)
    {
        if (! $this->checkAdmin($request)) {
            return response()->json(['message' => 'Accès réservé aux administrateurs'], 403);
        }

        return response()->json([
            'stats' => [
                'utilisateurs' => [
                    'total'       => User::count(),
                    'medecins'    => Medecin::count(),
                    'patients'    => Patient::count(),
                    'pharmaciens' => Pharmacien::count(),
                ],
                'activite' => [
                    'rendez_vous'   => RendezVous::count(),
                    'consultations' => Consultation::count(),
                    'ordonnances'   => Ordonnance::count(),
                    'commandes'     => Commande::count(),
                ],
                'ordonnances_par_statut' => [
                    'en_attente' => Ordonnance::where('statut', 'en_attente')->count(),
                    'delivrees'  => Ordonnance::where('statut', 'delivree')->count(),
                    'expirees'   => Ordonnance::where('statut', 'expiree')->count(),
                ],
            ],
        ]);
    }

    /**
     * Liste de tous les utilisateurs
     */
    public function users(Request $request)
    {
        if (! $this->checkAdmin($request)) {
            return response()->json(['message' => 'Accès réservé aux administrateurs'], 403);
        }

        $users = User::with(['medecin', 'patient', 'pharmacien', 'administrateur'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($user) {
                $role = 'inconnu';
                if ($user->medecin) $role = 'medecin';
                elseif ($user->patient) $role = 'patient';
                elseif ($user->pharmacien) $role = 'pharmacien';
                elseif ($user->administrateur) $role = 'administrateur';

                return [
                    'id'         => $user->id,
                    'name'       => $user->name,
                    'email'      => $user->email,
                    'role'       => $role,
                    'created_at' => $user->created_at,
                ];
            });

        return response()->json(['users' => $users]);
    }

    /**
     * Suspendre un compte utilisateur
     */
    public function suspendre(Request $request, $id)
    {
        if (! $this->checkAdmin($request)) {
            return response()->json(['message' => 'Accès réservé aux administrateurs'], 403);
        }

        $user = User::findOrFail($id);

        // Supprimer tous les tokens (déconnexion forcée)
        $user->tokens()->delete();

        return response()->json([
            'message' => "Compte de {$user->name} suspendu avec succès",
        ]);
    }

    /**
     * Valider l'inscription d'un pharmacien (simulé)
     */
    public function validerPharmacien(Request $request, $id)
    {
        if (! $this->checkAdmin($request)) {
            return response()->json(['message' => 'Accès réservé aux administrateurs'], 403);
        }

        $pharmacien = Pharmacien::findOrFail($id);
        $pharmacien->update(['statut_validation' => 'valide']);

        return response()->json([
            'message'    => 'Pharmacien validé avec succès',
            'pharmacien' => $pharmacien->load('user'),
        ]);
    }
}