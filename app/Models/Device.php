<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    protected $fillable = [
        'name',
        'serial_number',
        'type',
        'gateway_id',
        'status',
        'api_token',
        'last_ping_at',
    ];

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'gateway_id');
    }

    public function nodes(): HasMany
    {
        return $this->hasMany(Device::class, 'gateway_id');
    }

    public function sessionsAsGateway(): HasMany
    {
        return $this->hasMany(Session::class, 'gateway_device_id');
    }
}
