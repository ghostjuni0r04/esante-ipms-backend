<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacien extends Model
{
    protected $fillable = [
        'user_id', 'matricule', 'numero_licence', 'telephone', 'statut_validation',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pharmacies(): HasMany
    {
        return $this->hasMany(Pharmacie::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function ordonnancesRecues(): HasMany
    {
        return $this->hasMany(Ordonnance::class);
    }
}