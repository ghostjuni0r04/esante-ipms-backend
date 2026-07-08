<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Medecin;
use Illuminate\Http\Request;

class MedecinController extends Controller
{
    /**
     * Liste de tous les médecins (pour prise de RDV par un patient)
     */
    public function index(Request $request)
    {
        $medecins = Medecin::with('user')->get()->map(function ($medecin) {
            return [
                'id' => $medecin->id,
                'nom' => $medecin->user->name ?? 'Inconnu',
                'specialite' => $medecin->specialite,
            ];
        });

        return response()->json(['medecins' => $medecins]);
    }
   
}