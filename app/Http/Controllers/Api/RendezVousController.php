<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RendezVous;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RendezVousController extends Controller
{
    /**
     * Liste des RDV du patient ou médecin connecté
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($patient = $user->patient) {
            $rdvs = RendezVous::where('patient_id', $patient->id)
                ->with(['medecin.user'])
                ->orderBy('date', 'desc')
                ->get();
        } elseif ($medecin = $user->medecin) {
            $rdvs = RendezVous::where('medecin_id', $medecin->id)
                ->with(['patient.user'])
                ->orderBy('date', 'desc')
                ->get();
        } else {
            return response()->json(['message' => 'Rôle non autorisé pour cette action'], 403);
        }

        return response()->json(['rendez_vous' => $rdvs]);
    }

    /**
     * Créer un nouveau rendez-vous (action du patient)
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $patient = $user->patient;

        if (! $patient) {
            return response()->json(['message' => 'Seul un patient peut prendre un rendez-vous'], 403);
        }

        $validator = Validator::make($request->all(), [
            'medecin_id' => 'required|exists:medecins,id',
            'date' => 'required|date|after:now',
            'motif' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $validator->errors(),
            ], 422);
        }

        $rdv = RendezVous::create([
            'medecin_id' => $request->medecin_id,
            'patient_id' => $patient->id,
            'date' => $request->date,
            'motif' => $request->motif,
            'statut' => 'confirme',
        ]);

        return response()->json([
            'message' => 'Rendez-vous créé avec succès',
            'rendez_vous' => $rdv,
        ], 201);
    }

    /**
     * Annuler un rendez-vous
     */
    public function annuler(Request $request, $id)
    {
        $rdv = RendezVous::findOrFail($id);
        $user = $request->user();

        // Vérifie que c'est bien le patient ou le médecin concerné
        $estPatient = $user->patient && $user->patient->id === $rdv->patient_id;
        $estMedecin = $user->medecin && $user->medecin->id === $rdv->medecin_id;

        if (! $estPatient && ! $estMedecin) {
            return response()->json(['message' => 'Action non autorisée'], 403);
        }

        $rdv->update(['statut' => 'annule']);

        return response()->json([
            'message' => 'Rendez-vous annulé',
            'rendez_vous' => $rdv,
        ]);
    }

    /**
     * Confirmer un rendez-vous (action du médecin)
     */
    public function confirmer(Request $request, $id)
    {
        $rdv = RendezVous::findOrFail($id);
        $user = $request->user();

        if (! $user->medecin || $user->medecin->id !== $rdv->medecin_id) {
            return response()->json(['message' => 'Action non autorisée'], 403);
        }

        $rdv->update(['statut' => 'confirme']);

        return response()->json([
            'message' => 'Rendez-vous confirmé',
            'rendez_vous' => $rdv,
        ]);
    }
    /**
     * Liste des patients uniques suivis par le médecin connecté
     */
    public function mesPatients(Request $request)
    {
        $user = $request->user();
        $medecin = $user->medecin;

        if (! $medecin) {
            return response()->json(['message' => 'Rôle non autorisé pour cette action'], 403);
        }

        $rdvs = RendezVous::where('medecin_id', $medecin->id)
            ->with(['patient.user'])
            ->orderBy('date', 'desc')
            ->get();

        $patients = $rdvs->pluck('patient')
            ->filter()
            ->unique('id')
            ->values()
            ->map(function ($patient) use ($rdvs) {
                $dernierRdv = $rdvs->where('patient_id', $patient->id)->first();
                return [
                    'id' => $patient->id,
                    'nom' => $patient->user->name ?? 'Inconnu',
                    'derniere_visite' => $dernierRdv->date ?? null,
                ];
            });

        return response()->json(['patients' => $patients]);
    }
}