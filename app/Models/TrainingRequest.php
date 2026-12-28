<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Employee\Models\Employee;

class TrainingRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'duration_hours' => 'float',
        'cost' => 'float',
        'decided_at' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
