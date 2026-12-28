<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Employee\Models\Employee;

class Certification extends Model
{
    protected $guarded = [];

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'required_for_role' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
