<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Employee\Models\Employee;

class CourseAssignment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'date',
        'hr_verified' => 'boolean',
        'verified_at' => 'datetime',
        'last_reminded_at' => 'datetime',
        'hours_logged' => 'float',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
