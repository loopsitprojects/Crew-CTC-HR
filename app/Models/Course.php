<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'issues_certificate' => 'boolean',
        'duration_hours' => 'float',
        'cost' => 'float',
    ];

    public function assignments()
    {
        return $this->hasMany(CourseAssignment::class);
    }
}
