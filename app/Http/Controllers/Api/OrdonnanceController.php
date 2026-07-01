<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ordonnance;
use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrdonnanceController extends Controller
{
    /**
     * Liste des ordonnances (médecin, patient ou pharmacien)
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($medecin = $user->medecin) {
            $ordonnances = Ordonnance::where('medecin_id', $medecin->id)
                ->with(['patient.user', 'medicaments'])
                ->orderBy('date', 'desc')
                ->get();
        } elseif ($patient = $user->patient) {
            $ordonnances = Ordonnance::where('patient_id', $patient->id)
                ->with(['medecin.user', 'medicaments'])
                ->orderBy('date', 'desc')
                ->get();
        } elseif ($pharmacien = $user->pharmacien) {
            $ordonnances = Ordonnance::where('pharmacien_id', $pharmacien->id)
                ->orWhere('statut', 'en_attente')
                ->with(['patient.user', 'medecin.user', 'medicaments'])
                ->orderBy('date', 'desc')
                ->get();
        } else {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        return response()->json(['ordonnances' => $ordonnances]);
    }

    /**
     * Créer une ordonnance (action du médecin)
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $medecin = $user->medecin;

        if (! $medecin) {
            return response()->json(['message' => 'Seul un médecin peut créer une ordonnance'], 403);
        }

        $validator = Validator::make($request->all(), [
            'consultation_id' => 'required|exists:consultations,id',
            'patient_id'      => 'required|exists:patients,id',
            'instructions'    => 'nullable|string',
            'medicaments'     => 'required|array|min:1',
            'medicaments.*.medicament_id' => 'required|exists:medicaments,id',
            'medicaments.*.quantite'      => 'required|integer|min:1',
            'medicaments.*.posologie'     => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $ordonnance = Ordonnance::create([
            'consultation_id' => $request->consultation_id,
            'medecin_id'      => $medecin->id,
            'patient_id'      => $request->patient_id,
            'date'            => now(),
            'statut'          => 'en_attente',
            'instructions'    => $request->instructions,
        ]);

        // Attacher les médicaments avec quantité et posologie
        $medicaments = [];
        foreach ($request->medicaments as $med) {
            $medicaments[$med['medicament_id']] = [
                'quantite'  => $med['quantite'],
                'posologie' => $med['posologie'] ?? null,
            ];
        }
        $ordonnance->medicaments()->attach($medicaments);

        return response()->json([
            'message'    => 'Ordonnance créée avec succès',
            'ordonnance' => $ordonnance->load('medicaments'),
        ], 201);
    }

    /**
     * Détail d'une ordonnance
     */
    public function show(Request $request, $id)
    {
        $ordonnance = Ordonnance::with([
            'medecin.user', 'patient.user', 'medicaments'
        ])->findOrFail($id);

        $user = $request->user();
        $estMedecin   = $user->medecin && $user->medecin->id === $ordonnance->medecin_id;
        $estPatient   = $user->patient && $user->patient->id === $ordonnance->patient_id;
        $estPharmacien = $user->pharmacien !== null;

        if (! $estMedecin && ! $estPatient && ! $estPharmacien) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        return response()->json(['ordonnance' => $ordonnance]);
    }

    /**
     * Valider et délivrer une ordonnance (action du pharmacien)
     */
    public function delivrer(Request $request, $id)
    {
        $user = $request->user();
        $pharmacien = $user->pharmacien;

        if (! $pharmacien) {
            return response()->json(['message' => 'Seul un pharmacien peut délivrer une ordonnance'], 403);
        }

        $ordonnance = Ordonnance::findOrFail($id);

        if ($ordonnance->statut !== 'en_attente') {
            return response()->json(['message' => 'Cette ordonnance a déjà été traitée'], 422);
        }

        $ordonnance->update([
            'statut'        => 'delivree',
            'pharmacien_id' => $pharmacien->id,
        ]);

        return response()->json([
            'message'    => 'Ordonnance délivrée avec succès',
            'ordonnance' => $ordonnance->load('medicaments'),
        ]);
    }
}