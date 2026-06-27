<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Ordonnance extends Model
{
    protected $fillable = [
        'consultation_id', 'medecin_id', 'patient_id', 'pharmacien_id',
        'date', 'statut', 'instructions',
    ];

    protected $casts = [
        'date' => 'datetime',
    ];

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function medecin(): BelongsTo
    {
        return $this->belongsTo(Medecin::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function pharmacien(): BelongsTo
    {
        return $this->belongsTo(Pharmacien::class);
    }

    public function medicaments(): BelongsToMany
    {
        return $this->belongsToMany(Medicament::class, 'ordonnance_medicament')
            ->withPivot('quantite', 'posologie')
            ->withTimestamps();
    }
}