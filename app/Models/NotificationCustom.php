<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationCustom extends Model
{
    protected $table = 'notifications_custom';

    protected $fillable = [
        'user_id', 'type', 'contenu', 'date', 'lue',
    ];

    protected $casts = [
        'date' => 'datetime',
        'lue' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}