<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Livraison;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CommandeController extends Controller
{
    /**
     * Liste des commandes (s'adapte si c'est un patient ou un pharmacien)
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Cas 1 : L'utilisateur connecté est un patient
        if ($user->patient) {
            $commandes = Commande::where('patient_id', $user->patient->id)
                ->with(['pharmacie', 'livraison'])
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json(['commandes' => $commandes]);
        }

        // Cas 2 : L'utilisateur connecté est un pharmacien
        if ($user->pharmacien) {
            $pharmacieIds = $user->pharmacien->pharmacies()->pluck('id');

            $commandes = Commande::whereIn('pharmacie_id', $pharmacieIds)
                ->with(['patient.user', 'livraison'])
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json(['commandes' => $commandes]);
        }

        return response()->json(['message' => 'Accès non autorisé'], 403);
    }

    /**
     * Créer une commande avec sa livraison (action du patient)
     */
    public function store(Request $request)
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return response()->json(['message' => 'Seul un patient peut commander'], 403);
        }

        $validator = Validator::make($request->all(), [
            'pharmacie_id' => 'required|exists:pharmacies,id',
            'montant_total' => 'required|numeric|min:0',
            'mode_paiement' => 'required|in:orange_money,wave',
            'adresse' => 'required|string|max:255', // Ajouté pour la livraison
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $validator->errors(),
            ], 422);
        }

        // 1. Création de la commande
        $commande = Commande::create([
            'patient_id' => $patient->id,
            'pharmacie_id' => $request->pharmacie_id,
            'montant_total' => $request->montant_total,
            'mode_paiement' => $request->mode_paiement,
            'statut_paiement' => 'paye',
        ]);

        // 2. Création automatique de la livraison liée
        Livraison::create([
            'commande_id' => $commande->id,
            'adresse' => $request->adresse,
            'statut' => 'en_cours', // Valeur par défaut de ta migration
        ]);

        // On recharge la commande avec sa livraison pour la réponse
        $commande->load('livraison');

        return response()->json([
            'message' => 'Commande passée avec succès et livraison planifiée',
            'commande' => $commande,
        ], 201);
    }

    /**
     * Marquer une livraison comme livrée (action du pharmacien)
     */
    public function livrer(Request $request, $id)
    {
        $pharmacien = $request->user()->pharmacien;

        if (! $pharmacien) {
            return response()->json(['message' => 'Accès réservé aux pharmaciens'], 403);
        }

        // Sécurité : On s'assure que la commande appartient bien à la pharmacie du pharmacien connecté
       $pharmacieIds = $pharmacien->pharmacies()->pluck('id');

        $commande = Commande::whereIn('pharmacie_id', $pharmacieIds)
            ->with('livraison')
            ->findOrFail($id);
        if (! $commande->livraison) {
            return response()->json(['message' => 'Aucune livraison associée à cette commande'], 444);
        }

        // Mise à jour du statut (on utilise 'livre' sans accent comme défini dans ta migration)
        $commande->livraison->update([
            'statut' => 'livre',
            'date' => now(),
        ]);

        return response()->json([
            'message' => 'La commande a été marquée comme livrée',
            'livraison' => $commande->livraison
        ]);
    }
}