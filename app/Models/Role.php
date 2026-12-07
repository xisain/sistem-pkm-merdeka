<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'slug', 'tugas'])]
class Role extends Model
{
    use HasUuids;

    /**
     * @var list<string>
     */
    public const array SYSTEM_SLUGS = [
        'admin',
        'programmer',
        'kapus',
        'kepala_tu',
        'pegawai',
    ];

    protected $table = 'role';

    public function isSystemRole(): bool
    {
        return in_array($this->slug, self::SYSTEM_SLUGS, true);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }
}
