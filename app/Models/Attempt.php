<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Attempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'participant_id',
        'challenge_id',
        'answers',
        'score',
        'time_taken',
    ];

    protected $casts = [
        'answers' => 'array',
    ];

    // ─── Relationships ─────────────────────────────────────────────────────

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    public function challenge()
    {
        return $this->belongsTo(Challenge::class);
    }
}