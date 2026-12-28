<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShiftPattern extends Model
{
    protected $guarded = [];

    protected $casts = [
        'working_days' => 'array',
        'is_flexible' => 'boolean',
        'break_paid' => 'boolean',
        'is_active' => 'boolean',
        'daily_hours_target' => 'float',
        'shift_allowance_amount' => 'float',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
