<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    protected $table = 'classrooms';

    protected $primaryKey = 'room_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class, 'building_id', 'building_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'classroom_id', 'room_id');
    }
}
