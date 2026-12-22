<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    public const SPORT_TYPES = [
        'Basketball',
        'Football',
        'Volleyball',
        'IceHockey',
        'Floorball',
        'Handball',
        'Rugby',
        'Baseball',
        'Tennis',
        'TableTennis',
        'Badminton',
        'Swimming',
        'Athletics',
    ];

    public const SPORT_TYPE_LABELS = [
        'Basketball' => 'Basketbols',
        'Football' => 'Futbols',
        'Volleyball' => 'Volejbols',
        'IceHockey' => 'Hokejs',
        'Floorball' => 'Florbols',
        'Handball' => 'Rokasbumba',
        'Rugby' => 'Regbijs',
        'Baseball' => 'Beisbols',
        'Tennis' => 'Teniss',
        'TableTennis' => 'Galda teniss',
        'Badminton' => 'Badmintons',
        'Swimming' => 'Peldēšana',
        'Athletics' => 'Vieglatlētika',
    ];

    public const SPORT_STAT_FIELDS = [
        'IceHockey' => [
            'goals' => 'Vārti',
            'assists' => 'Rezultatīvas piespēles',
            'shots' => 'Metieni',
            'saves' => 'Atvairījumi',
            'penalty_minutes' => 'Soda minūtes',
        ],
        'Floorball' => [
            'goals' => 'Vārti',
            'assists' => 'Rezultatīvas piespēles',
            'shots' => 'Metieni',
            'saves' => 'Atvairījumi',
            'penalty_minutes' => 'Soda minūtes',
        ],
        'Handball' => [
            'goals' => 'Vārti',
            'assists' => 'Piespēles',
            'shots' => 'Metieni',
            'saves' => 'Atvairījumi',
            'turnovers' => 'Kļūdas',
        ],
        'Rugby' => [
            'tries' => 'Piespēles zonā',
            'conversions' => 'Realizācijas',
            'points' => 'Punkti',
            'tackles' => 'Atņemšanas',
            'penalties' => 'Soda sitieni',
        ],
        'Baseball' => [
            'hits' => 'Sitieni pa bumbu',
            'runs' => 'Pieskārieni mājām',
            'rbis' => 'Izraidīšanas punkti',
            'strikeouts' => 'Izslēgumi',
            'errors' => 'Kļūdas',
        ],
        'Tennis' => [
            'games_won' => 'Uzvarētie geimi',
            'aces' => 'Eisi',
            'double_faults' => 'Dubultkļūdas',
            'first_serve_percent' => 'Pirmais serves %',
            'winners' => 'Uzvarētie sitieni',
        ],
        'TableTennis' => [
            'games_won' => 'Uzvarētās partijas',
            'points_won' => 'Uzvarētie punkti',
            'aces' => 'Eisi',
            'errors' => 'Kļūdas',
            'winners' => 'Uzvarētie sitieni',
        ],
        'Badminton' => [
            'games_won' => 'Uzvarētās partijas',
            'points_won' => 'Uzvarētie punkti',
            'aces' => 'Eisi',
            'errors' => 'Kļūdas',
            'winners' => 'Uzvarētie sitieni',
        ],
        'Swimming' => [
            'distance_m' => 'Distance (m)',
            'time_seconds' => 'Laiks (sek.)',
            'laps' => 'Garums',
            'personal_bests' => 'Personīgie rekordi',
            'place' => 'Vieta',
        ],
        'Athletics' => [
            'distance_m' => 'Distance (m)',
            'time_seconds' => 'Laiks (sek.)',
            'height_m' => 'Augstums (m)',
            'attempts' => 'Mēģinājumi',
            'place' => 'Vieta',
        ],
    ];

    protected $fillable = [
        'name',
        'created_by',
        'sport_type',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function statistics(): HasMany
    {
        return $this->hasMany(Statistic::class);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }
}
