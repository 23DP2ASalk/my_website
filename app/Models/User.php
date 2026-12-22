<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_COACH = 'coach';
    public const ROLE_PLAYER = 'player';
    public const ROLE_MANAGER = 'manager';
    public const ROLE_ANALYZER = 'analyzer';

    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_COACH,
        self::ROLE_PLAYER,
        self::ROLE_MANAGER,
        self::ROLE_ANALYZER,
    ];

    public const REGISTRABLE_ROLES = [
        self::ROLE_PLAYER,
        self::ROLE_COACH,
        self::ROLE_MANAGER,
        self::ROLE_ANALYZER,
    ];

    public const ADMIN_ASSIGNABLE_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_COACH,
        self::ROLE_PLAYER,
        self::ROLE_MANAGER,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_admin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Get the user's statistics
     */
    public function statistics(): HasMany
    {
        return $this->hasMany(Statistic::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class)->withTimestamps();
    }

    public function createdTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'created_by');
    }

    public function analyzerApplications(): HasMany
    {
        return $this->hasMany(AnalyzerApplication::class);
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->is_admin === true || $this->role === self::ROLE_ADMIN;
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }
}
