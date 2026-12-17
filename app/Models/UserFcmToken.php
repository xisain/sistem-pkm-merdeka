<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'personal_access_token_id',
    'token',
    'platform',
    'last_used_at',
])]
class UserFcmToken extends Model
{
    use HasUuids;

    protected $table = 'user_fcm_tokens';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'personal_access_token_id' => 'integer',
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
