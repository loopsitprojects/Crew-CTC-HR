<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Candidate extends Model
{
    protected $guarded = [];

    protected $casts = [
        'offer_expires_at' => 'date',
    ];

    public function vacancy()
    {
        return $this->belongsTo(JobVacancy::class, 'job_vacancy_id');
    }

    public function interviews()
    {
        return $this->hasMany(CandidateInterview::class);
    }
}
