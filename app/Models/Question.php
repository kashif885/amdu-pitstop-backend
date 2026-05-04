<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'challenge_id',
        'text',
        'type',
        'image_url',
        'options',
        'correct_answer',
        'time_limit',
    ];

    protected $casts = [
        'options' => 'array', // stored as JSON, auto-decoded
    ];

    // ─── Relationships ─────────────────────────────────────────────────────

    public function challenge()
    {
        return $this->belongsTo(Challenge::class);
    }
}