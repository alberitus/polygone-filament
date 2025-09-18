<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FloorPlan extends Model
{
    protected $fillable = [
        'name',
        'layout',
    ];

    protected $casts = [
        'layout' => 'array', // otomatis cast JSON ke array
    ];
}
