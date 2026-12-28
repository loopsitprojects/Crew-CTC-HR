<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SnoozedAlert extends Model
{
    protected $guarded = [];

    protected $casts = [
        'snoozed_until' => 'datetime',
    ];
}
