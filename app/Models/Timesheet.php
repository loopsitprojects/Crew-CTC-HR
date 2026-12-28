<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Employee\Models\Employee;

class Timesheet extends Model
{
    protected $guarded = [];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'locked_at' => 'datetime',
        'is_adjustment' => 'boolean',
        'total_hours' => 'float',
        'billable_hours' => 'float',
        'overtime_hours' => 'float',
        'internal_hours' => 'float',
        'bench_hours' => 'float',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
