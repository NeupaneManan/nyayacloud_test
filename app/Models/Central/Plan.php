<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $connection = 'pgsql';

    protected $fillable = [
        'name',       // e.g. starter, professional, enterprise
        'price',
        'max_lawyers',
        'max_cases',
        'features',
        'is_active',
    ];

    protected $casts = [
        'features' => 'array',
        'is_active' => 'boolean',
    ];
}