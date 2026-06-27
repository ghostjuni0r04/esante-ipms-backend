<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    protected $fillable = [
        'pharmacien_id', 'medicament_id', 'quantite_disponible', 'seuil_alerte', 'statut',
    ];

    public function pharmacien(): BelongsTo
    {
        return $this->belongsTo(Pharmacien::class);
    }

    public function medicament(): BelongsTo
    {
        return $this->belongsTo(Medicament::class);
    }
}