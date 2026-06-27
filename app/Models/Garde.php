<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Garde extends Model
{
    protected $fillable = [
        'pharmacie_id', 'date', 'heure_debut', 'heure_fin',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function pharmacie(): BelongsTo
    {
        return $this->belongsTo(Pharmacie::class);
    }
}