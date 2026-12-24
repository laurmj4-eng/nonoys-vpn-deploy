<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfigPack extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'is_extra' => 'boolean',
        'published_at' => 'datetime',
    ];
}
