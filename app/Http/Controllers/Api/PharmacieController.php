<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pharmacie;
use Illuminate\Http\Request;

class PharmacieController extends Controller
{
    /**
     * Liste toutes les pharmacies avec leurs coordonnées pour la carte
     */
    public function index()
    {
        // On récupère toutes les pharmacies de la base
        $pharmacies = Pharmacie::all();

        return response()->json([
            'pharmacies' => $pharmacies
        ]);
    }
}