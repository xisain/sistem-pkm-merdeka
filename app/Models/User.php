<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Master\Pegawai;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'username', 'email', 'password', 'role_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function roles(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class, 'user_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'user_id');
    }

    public function absensiHariIni(): HasOne
    {
        return $this->hasOne(Absensi::class, 'user_id')
            ->whereDate('tanggal', now('Asia/Jakarta')->toDateString());
    }

    public function fcmTokens(): HasMany
    {
        return $this->hasMany(UserFcmToken::class, 'user_id');
    }

    /**
     * Route notifications for the FCM channel.
     *
     * @return list<string>
     */
    public function routeNotificationForFcm(): array
    {
        return $this->fcmTokens()
            ->pluck('token')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Determine if the user holds any of the given role slugs.
     */
    public function hasRole(string ...$slugs): bool
    {
        $userRoleSlug = $this->role?->slug;

        if ($userRoleSlug === null) {
            return false;
        }

        return in_array($userRoleSlug, $slugs, true);
    }

    /**
     * Resolve the landing URL matching the user's role.
     */
    public function homeUrl(): string
    {
        return match ($this->role?->slug) {
            'admin' => route('admin.dashboard'),
            'programmer' => route('programmer.dashboard'),
            'kapus' => route('kepala-puskesmas.dashboard'),
            'kepala_tu' => route('kepala-tu.dashboard'),
            'pegawai' => route('pegawai.dashboard'),
            default => route('dashboard'),
        };
    }
}
