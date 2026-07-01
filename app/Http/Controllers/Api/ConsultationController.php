<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\RendezVous;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ConsultationController extends Controller
{
    /**
     * Liste des consultations du médecin ou patient connecté
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($medecin = $user->medecin) {
            $consultations = Consultation::where('medecin_id', $medecin->id)
                ->with(['patient.user', 'ordonnances'])
                ->orderBy('date', 'desc')
                ->get();
        } elseif ($patient = $user->patient) {
            $consultations = Consultation::where('patient_id', $patient->id)
                ->with(['medecin.user', 'ordonnances'])
                ->orderBy('date', 'desc')
                ->get();
        } else {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        return response()->json(['consultations' => $consultations]);
    }

    /**
     * Créer une consultation (action du médecin)
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $medecin = $user->medecin;

        if (! $medecin) {
            return response()->json(['message' => 'Seul un médecin peut créer une consultation'], 403);
        }

        $validator = Validator::make($request->all(), [
            'patient_id'      => 'required|exists:patients,id',
            'rendez_vous_id'  => 'nullable|exists:rendez_vous,id',
            'date'            => 'required|date',
            'type'            => 'required|in:presentielle,video',
            'notes_cliniques' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $consultation = Consultation::create([
            'medecin_id'      => $medecin->id,
            'patient_id'      => $request->patient_id,
            'rendez_vous_id'  => $request->rendez_vous_id,
            'date'            => $request->date,
            'type'            => $request->type,
            'notes_cliniques' => $request->notes_cliniques,
        ]);

        // Mettre à jour le statut du RDV si lié
        if ($request->rendez_vous_id) {
            RendezVous::where('id', $request->rendez_vous_id)
                ->update(['statut' => 'effectue']);
        }

        return response()->json([
            'message'      => 'Consultation créée avec succès',
            'consultation' => $consultation,
        ], 201);
    }

    /**
     * Détail d'une consultation
     */
    public function show(Request $request, $id)
    {
        $consultation = Consultation::with([
            'medecin.user', 'patient.user', 'ordonnances.medicaments'
        ])->findOrFail($id);

        $user = $request->user();
        $estMedecin = $user->medecin && $user->medecin->id === $consultation->medecin_id;
        $estPatient = $user->patient && $user->patient->id === $consultation->patient_id;

        if (! $estMedecin && ! $estPatient) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        return response()->json(['consultation' => $consultation]);
    }
}