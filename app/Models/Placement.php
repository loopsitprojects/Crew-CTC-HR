<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Employee\Models\Employee;

class Placement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'working_days' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_flexible' => 'boolean',
        'is_primary' => 'boolean',
        'is_billable' => 'boolean',
        'hourly_bill_rate' => 'float',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function costCentre()
    {
        return $this->belongsTo(CostCentre::class);
    }
}
