<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable('nama', 'slug', 'tugas')]
class Role extends Model
{
    use HasUuids;

    protected $table = 'role';

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }
}
