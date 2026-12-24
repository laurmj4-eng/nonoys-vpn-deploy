<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Release extends Model
{
    protected $guarded = [];

    protected $casts = [
        'version_code' => 'integer',
        'apk_size' => 'integer',
        'mandatory' => 'boolean',
        'is_active' => 'boolean',
        'published_at' => 'datetime',
    ];
}
