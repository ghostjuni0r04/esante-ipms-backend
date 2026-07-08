<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Medicament extends Model
{
   protected $fillable = [
        'dci', 'dosage', 'categorie_therapeutique', 'forme', 'ordonnance_obligatoire', 'prix',
    ];

    protected $casts = [
        'ordonnance_obligatoire' => 'boolean',
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function ordonnances(): BelongsToMany
    {
        return $this->belongsToMany(Ordonnance::class, 'ordonnance_medicament')
            ->withPivot('quantite', 'posologie')
            ->withTimestamps();
    }
}