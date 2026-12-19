<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'is_active',
        'google_id',
        'profile_picture_url',
        'email_verified',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be appended to arrays.
     *
     * @var array
     */
    protected $appends = ['is_super_admin'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
        'is_active' => 'boolean',
        'email_verified' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public const OWNER_EMAIL = 'thegrownd17@gmail.com';
    public const ASSIGNABLE_ROLES = ['member', 'vip', 'editor', 'admin'];

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->hasOwnerEmail()) {
                $user->role = $user->email_verified ? 'owner' : 'member';
            } elseif ($user->role === 'owner') {
                $user->role = 'member';
            } elseif (!$user->role || ($user->isDirty('is_admin') && !$user->isDirty('role'))) {
                // Existing seeders and the CLI still create admins through is_admin.
                $user->role = $user->is_admin ? 'admin' : 'member';
            }

            $user->is_admin = in_array($user->role, ['owner', 'admin'], true);
        });
    }

    public function hasOwnerEmail(): bool
    {
        return strtolower((string) $this->email) === self::OWNER_EMAIL;
    }

    public function canReview(): bool
    {
        return $this->is_admin || $this->role === 'editor';
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'owner' && $this->email_verified && $this->hasOwnerEmail();
    }

    public function getIsSuperAdminAttribute(): bool
    {
        return $this->isSuperAdmin();
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [];
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
}
