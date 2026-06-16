<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Session extends Model
{
    protected $table = 'infusion_sessions';

    protected $fillable = [
        'patient_id',
        'gateway_device_id',
        'node_device_id',
        'target_volume_ml',
        'total_infused_ml',
        'drop_factor',
        'status',
        'started_at',
        'ended_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'target_volume_ml' => 'decimal:2',
            'total_infused_ml' => 'decimal:2',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function gatewayDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'gateway_device_id');
    }

    public function nodeDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'node_device_id');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(SessionReading::class, 'infusion_session_id');
    }

    public function alarms(): HasMany
    {
        return $this->hasMany(SessionAlarm::class, 'infusion_session_id');
    }
}
