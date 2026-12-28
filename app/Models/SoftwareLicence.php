<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Employee\Models\Employee;

class SoftwareLicence extends Model
{
    protected $guarded = [];

    protected $casts = [
        'renewal_date' => 'date',
        'cost_per_seat' => 'float',
    ];

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'software_licence_assignments');
    }
}
