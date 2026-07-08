<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MapLayer extends Model
{
    protected $fillable = [
        'name',
        'file_name',
        'file_type',
        'geojson_data',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];}
