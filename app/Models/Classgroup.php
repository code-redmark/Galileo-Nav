<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classgroup extends Model
{
    protected $table = 'classgroups';

    protected $primaryKey = 'group_id';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'classgroup_id', 'group_id');
    }
}
