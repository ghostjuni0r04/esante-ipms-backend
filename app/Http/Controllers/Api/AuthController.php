<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Medecin;
use App\Models\Patient;
use App\Models\Pharmacien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * Inscription d'un nouvel utilisateur (Patient, Médecin ou Pharmacien)
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => ['required', Rule::in(['patient', 'medecin', 'pharmacien'])],

            // Champs spécifiques Médecin
            'specialite' => 'required_if:role,medecin|string',
            'numero_ordre' => 'required_if:role,medecin|string',

            // Champs spécifiques Patient
            'date_naissance' => 'nullable|date',
            'telephone' => 'nullable|string',

            // Champs spécifiques Pharmacien
            'matricule' => 'required_if:role,pharmacien|string',
            'numero_licence' => 'required_if:role,pharmacien|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Création du profil spécifique selon le rôle
        switch ($request->role) {
            case 'medecin':
                Medecin::create([
                    'user_id' => $user->id,
                    'specialite' => $request->specialite,
                    'numero_ordre' => $request->numero_ordre,
                ]);
                break;

            case 'patient':
                Patient::create([
                    'user_id' => $user->id,
                    'date_naissance' => $request->date_naissance,
                    'telephone' => $request->telephone,
                ]);
                break;

           case 'pharmacien':
                $pharmacien = Pharmacien::create([
                    'user_id' => $user->id,
                    'matricule' => $request->matricule,
                    'numero_licence' => $request->numero_licence,
                    'telephone' => $request->telephone,
                    'statut_validation' => 'en_attente',
                ]);

                $pharmacien->pharmacies()->create([
                    'nom' => $request->nom_pharmacie ?? $request->name . ' - Pharmacie',
                    'adresse' => $request->adresse_pharmacie ?? 'Adresse non renseignée',
                    'latitude' => $request->latitude ?? 14.6928,
                    'longitude' => $request->longitude ?? -17.4467,
                ]);
                break;
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Inscription réussie',
            'user' => $user,
            'role' => $request->role,
            'token' => $token,
        ], 201);
    }

    /**
     * Connexion d'un utilisateur existant
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Email ou mot de passe incorrect',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Connexion réussie',
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * Déconnexion (invalide le token courant)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie',
        ]);
    }

    /**
     * Retourne les infos de l'utilisateur connecté, avec son profil spécifique
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $profil = null;
        $role = null;

        if ($medecin = $user->medecin) {
            $profil = $medecin;
            $role = 'medecin';
        } elseif ($patient = $user->patient) {
            $profil = $patient;
            $role = 'patient';
        } elseif ($pharmacien = $user->pharmacien) {
            $profil = $pharmacien;
            $role = 'pharmacien';
        } elseif ($admin = $user->administrateur) {
            $profil = $admin;
            $role = 'administrateur';
        }

        return response()->json([
            'user' => $user,
            'role' => $role,
            'profil' => $profil,
        ]);
    }
}