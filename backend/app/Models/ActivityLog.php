<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    /** La tabla no tiene updated_at: los logs son inmutables. */
    public const UPDATED_AT = null;

        protected $fillable = [
        'task_id',
        'user_id',
        'action',
        'old_status',
        'new_status',
        'created_at',   // ← NUEVO: la hora real del cambio viene del evento
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Usuario que hizo el cambio (null si fue el sistema). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}