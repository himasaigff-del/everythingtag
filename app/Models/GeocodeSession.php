<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeocodeSession extends Model
{
    protected $fillable = [
        'user_id', 'place', 'lat', 'lng', 'response', 'api_called', 'api_called_at'
    ];

    protected $casts = [
        'api_called' => 'boolean',
        'api_called_at' => 'datetime',
    ];
}
