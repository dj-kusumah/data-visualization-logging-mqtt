<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogTemperature extends Model
{
    protected $table = 'log_temperatures';

    protected $fillable = ['t', 'h', 'p'];

    protected $casts = [
        't' => 'float',
        'h' => 'float',
        'p' => 'float',
    ];
}
