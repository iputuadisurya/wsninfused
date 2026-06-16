<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = [
        'mr_number',
        'name',
        'date_of_birth',
        'gender',
        'phone',
        'address',
        'notes',
    ];

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }
}
