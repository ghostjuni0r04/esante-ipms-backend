<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacie extends Model
{
    protected $fillable = [
        'pharmacien_id', 'nom', 'adresse', 'latitude', 'longitude',
        'telephone', 'horaires_ouverture', 'statut_garde',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'statut_garde' => 'boolean',
    ];

    public function pharmacien(): BelongsTo
    {
        return $this->belongsTo(Pharmacien::class);
    }

    public function gardes(): HasMany
    {
        return $this->hasMany(Garde::class);
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class);
    }
}