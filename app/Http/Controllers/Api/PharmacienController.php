<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\Medicament;
use App\Models\Pharmacie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PharmacienController extends Controller
{
    /**
     * Profil de l'officine du pharmacien connecté
     */
    public function profil(Request $request)
    {
        $user = $request->user();
        $pharmacien = $user->pharmacien;

        if (! $pharmacien) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        return response()->json([
            'pharmacien' => $pharmacien->load('user', 'pharmacies'),
        ]);
    }

    /**
     * Mettre à jour le profil du pharmacien
     */
    public function updateProfil(Request $request)
    {
        $user = $request->user();
        $pharmacien = $user->pharmacien;

        if (! $pharmacien) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $validator = Validator::make($request->all(), [
            'telephone' => 'nullable|string',
            'nom'       => 'nullable|string',
            'adresse'   => 'nullable|string',
            'latitude'  => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'horaires_ouverture' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $pharmacien->update($request->only(['telephone']));

        return response()->json([
            'message'    => 'Profil mis à jour',
            'pharmacien' => $pharmacien,
        ]);
    }

    /**
     * Liste du stock du pharmacien connecté
     */
    public function stock(Request $request)
    {
        $user = $request->user();
        $pharmacien = $user->pharmacien;

        if (! $pharmacien) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $stocks = Stock::where('pharmacien_id', $pharmacien->id)
            ->with('medicament')
            ->get();

        return response()->json(['stock' => $stocks]);
    }

    /**
     * Ajouter un médicament au stock
     */
    public function addStock(Request $request)
    {
        $user = $request->user();
        $pharmacien = $user->pharmacien;

        if (! $pharmacien) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $validator = Validator::make($request->all(), [
            'medicament_id'       => 'required|exists:medicaments,id',
            'quantite_disponible' => 'required|integer|min:0',
            'seuil_alerte'        => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Vérifie si ce médicament est déjà dans le stock
        $stock = Stock::where('pharmacien_id', $pharmacien->id)
            ->where('medicament_id', $request->medicament_id)
            ->first();

        if ($stock) {
            // Mettre à jour la quantité
            $stock->update([
                'quantite_disponible' => $stock->quantite_disponible + $request->quantite_disponible,
                'seuil_alerte'        => $request->seuil_alerte ?? $stock->seuil_alerte,
                'statut'              => 'disponible',
            ]);
            $message = 'Stock mis à jour';
        } else {
            // Créer une nouvelle entrée
            $stock = Stock::create([
                'pharmacien_id'       => $pharmacien->id,
                'medicament_id'       => $request->medicament_id,
                'quantite_disponible' => $request->quantite_disponible,
                'seuil_alerte'        => $request->seuil_alerte ?? 5,
                'statut'              => 'disponible',
            ]);
            $message = 'Médicament ajouté au stock';
        }

        // Vérifier si le stock est sous le seuil d'alerte
        if ($stock->quantite_disponible <= $stock->seuil_alerte) {
            $stock->update(['statut' => 'epuise']);
        }

        return response()->json([
            'message' => $message,
            'stock'   => $stock->load('medicament'),
        ], 201);
    }

    /**
     * Mettre à jour une quantité de stock
     */
    public function updateStock(Request $request, $id)
    {
        $user = $request->user();
        $pharmacien = $user->pharmacien;

        if (! $pharmacien) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $stock = Stock::where('id', $id)
            ->where('pharmacien_id', $pharmacien->id)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'quantite_disponible' => 'required|integer|min:0',
            'seuil_alerte'        => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $stock->update([
            'quantite_disponible' => $request->quantite_disponible,
            'seuil_alerte'        => $request->seuil_alerte ?? $stock->seuil_alerte,
            'statut'              => $request->quantite_disponible <= ($request->seuil_alerte ?? $stock->seuil_alerte)
                ? 'epuise' : 'disponible',
        ]);

        return response()->json([
            'message' => 'Stock mis à jour',
            'stock'   => $stock->load('medicament'),
        ]);
    }

    /**
     * Liste des pharmacies avec coordonnées GPS (géolocalisation simplifiée)
     */
    public function pharmacies(Request $request)
    {
        $query = Pharmacie::with('pharmacien.user');

        // Filtrer par garde
        if ($request->has('garde') && $request->garde == 1) {
            $query->where('statut_garde', true);
        }

        $pharmacies = $query->get();

        return response()->json(['pharmacies' => $pharmacies]);
    }

    /**
     * Déclarer une pharmacie de garde
     */
    public function declarerGarde(Request $request)
    {
        $user = $request->user();
        $pharmacien = $user->pharmacien;

        if (! $pharmacien) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $pharmacie = Pharmacie::where('pharmacien_id', $pharmacien->id)->first();

        if (! $pharmacie) {
            return response()->json(['message' => 'Aucune pharmacie associée à ce compte'], 404);
        }

        $pharmacie->update(['statut_garde' => ! $pharmacie->statut_garde]);

        return response()->json([
            'message'   => $pharmacie->statut_garde ? 'Pharmacie déclarée de garde' : 'Garde terminée',
            'pharmacie' => $pharmacie,
        ]);
    }
}