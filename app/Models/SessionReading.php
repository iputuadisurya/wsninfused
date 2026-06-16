<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionReading extends Model
{
    protected $fillable = [
        'infusion_session_id',
        'node_device_id',
        'drops_per_minute',
        'calculated_volume_ml',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'drops_per_minute' => 'decimal:2',
            'calculated_volume_ml' => 'decimal:2',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class, 'infusion_session_id');
    }

    public function nodeDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'node_device_id');
    }
}
