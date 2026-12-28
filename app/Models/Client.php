<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $guarded = [];

    protected $casts = [
        'share_lateness_history' => 'boolean',
    ];

    public function placements()
    {
        return $this->hasMany(Placement::class);
    }

    public function activePlacements()
    {
        return $this->hasMany(Placement::class)->whereIn('status', ['Active', 'Pending Client']);
    }
}
