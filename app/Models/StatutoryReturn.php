<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatutoryReturn extends Model
{
    protected $guarded = [];

    protected $casts = [
        'due_date' => 'date',
        'settled_at' => 'datetime',
        'amount' => 'float',
    ];

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
