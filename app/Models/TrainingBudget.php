<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingBudget extends Model
{
    protected $guarded = [];

    protected $casts = [
        'annual_budget' => 'float',
        'spent_amount' => 'float',
        'committed_amount' => 'float',
    ];

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
