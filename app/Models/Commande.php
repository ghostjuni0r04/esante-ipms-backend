<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Commande extends Model
{
    protected $fillable = [
        'patient_id', 'pharmacie_id', 'montant_total', 'mode_paiement', 'statut_paiement',
    ];

    protected $casts = [
        'montant_total' => 'decimal:2',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function pharmacie(): BelongsTo
    {
        return $this->belongsTo(Pharmacie::class);
    }

    public function livraison(): HasOne
    {
        return $this->hasOne(Livraison::class);
    }
}