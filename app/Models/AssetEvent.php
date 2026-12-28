<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetEvent extends Model
{
    protected $guarded = [];

    protected $casts = [
        'cost' => 'float',
    ];
}
