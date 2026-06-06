<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionProcess extends Model
{
    protected $fillable = [
        'headquarters_id', 'type', 'total_products', 'completed_products',
        'resources_consumed', 'started_at', 'cycle_duration', 'stopped_at',
    ];

    protected $casts = [
        'resources_consumed' => 'array',
        'started_at'         => 'datetime',
        'stopped_at'         => 'datetime',
    ];

    public function headquarters(): BelongsTo
    {
        return $this->belongsTo(Headquarters::class);
    }

    // Активен ли процесс (не остановлен и не завершён)
    public function isActive(): bool
    {
        return $this->stopped_at === null && $this->completed_products < $this->total_products;
    }
}