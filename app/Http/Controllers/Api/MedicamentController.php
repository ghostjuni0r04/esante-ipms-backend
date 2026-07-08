<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Medicament;
use App\Models\Stock;
use Illuminate\Http\Request;

class MedicamentController extends Controller
{
    /**
     * Recherche de médicaments par nom/DCI
     */
    public function index(Request $request)
    {
        $query = Medicament::query();

        if ($request->has('q') && $request->q !== '') {
            $query->where('dci', 'LIKE', '%' . $request->q . '%')
                  ->orWhere('categorie_therapeutique', 'LIKE', '%' . $request->q . '%');
        }

        $medicaments = $query->get();

        return response()->json(['medicaments' => $medicaments]);
    }

    /**
     * Disponibilité d'un médicament dans les pharmacies
     */
    public function disponibilite($id)
    {
        $medicament = Medicament::findOrFail($id);

        $stocks = Stock::where('medicament_id', $id)
            ->where('statut', 'disponible')
            ->where('quantite_disponible', '>', 0)
            ->with(['pharmacien.user', 'pharmacien.pharmacies'])
            ->get()
            ->map(function ($stock) {
                $pharmacie = $stock->pharmacien->pharmacies->first();
                return [
                    'pharmacien' => $stock->pharmacien->user->name,
                    'pharmacie'  => $pharmacie,
                    'quantite'   => $stock->quantite_disponible,
                    'statut'     => $stock->statut,
                ];
            });

        return response()->json([
            'medicament'       => $medicament,
            'disponible_dans'  => $stocks,
            'total_pharmacies' => $stocks->count(),
        ]);
    }
    /**
     * Créer un nouveau médicament dans le catalogue
     */
    public function store(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'dci'                     => 'required|string|max:255',
            'dosage'                  => 'nullable|string|max:100',
            'categorie_therapeutique' => 'nullable|string|max:255',
            'forme'                   => 'required|in:comprime,sirop,injectable,pommade,autre',
            'ordonnance_obligatoire'  => 'required|boolean',
            'prix'                    => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $medicament = Medicament::create($request->all());

        return response()->json([
            'message'    => 'Médicament créé avec succès',
            'medicament' => $medicament,
        ], 201);
    }
}