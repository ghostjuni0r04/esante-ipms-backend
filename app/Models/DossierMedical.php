<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DossierMedical extends Model
{
    protected $table = 'dossier_medicals';

    protected $fillable = [
        'patient_id', 'date_creation', 'allergies', 'maladies_chroniques',
    ];

    protected $casts = [
        'date_creation' => 'date',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}