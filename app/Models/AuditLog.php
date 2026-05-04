<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'action'];

    public function user()
    {
        return $this->belongsTo(Participant::class, 'user_id');
    }
}