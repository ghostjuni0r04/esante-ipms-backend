<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PharmacieSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // On insère 3 pharmacies de test à Dakar rattachées au pharmacien ID 1
        DB::table('pharmacies')->insert([
            [
                'nom' => 'Pharmacie de la Liberté',
                'adresse' => 'Liberté 6, Dakar',
                'latitude' => 14.715800,
                'longitude' => -17.456100,
                'pharmacien_id' => 1, // Ajouté pour respecter la contrainte
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nom' => 'Pharmacie Sacré-Cœur',
                'adresse' => 'Sacré-Cœur 3, Dakar',
                'latitude' => 14.713500,
                'longitude' => -17.464500,
                'pharmacien_id' => 1, // Ajouté pour respecter la contrainte
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nom' => 'Pharmacie du Plateau',
                'adresse' => 'Place de l\'Indépendance, Dakar',
                'latitude' => 14.668500,
                'longitude' => -17.434500,
                'pharmacien_id' => 1, // Ajouté pour respecter la contrainte
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}