<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Employee\Models\Employee;

class Asset extends Model
{
    protected $guarded = [];

    protected $casts = [
        'specs' => 'array',
        'purchase_date' => 'date',
        'warranty_expiry_date' => 'date',
        'reserved_for_start_date' => 'date',
        'status_since_date' => 'date',
        'data_wiped_at' => 'date',
        'byod_confirmed_at' => 'datetime',
        'signed_at' => 'datetime',
        'encryption_on' => 'boolean',
        'mdm_enrolled' => 'boolean',
        'antivirus_installed' => 'boolean',
        'data_wiped' => 'boolean',
        'byod_checklist_confirmed' => 'boolean',
        'cost' => 'float',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'assigned_employee_id');
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function costCentre()
    {
        return $this->belongsTo(CostCentre::class);
    }

    public function events()
    {
        return $this->hasMany(AssetEvent::class)->latest();
    }
}
