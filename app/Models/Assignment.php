<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assignment extends Model
{
    protected $fillable = [
        'classgroup_id',
        'day',
        'lesson_number',
        'classroom_id',
    ];

    public $timestamps = false;

    public function classgroup(): BelongsTo
    {
        return $this->belongsTo(Classgroup::class, 'classgroup_id', 'group_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id', 'room_id');
    }
}
