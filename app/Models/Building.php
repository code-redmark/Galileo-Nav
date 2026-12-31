<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    protected $fillable = ['name'];

    protected $primaryKey = 'building_id';

    public $timestamps = false;

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'building_id', 'building_id');
    }
}
