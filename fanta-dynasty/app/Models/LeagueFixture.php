<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeagueFixture extends Model
{
    public const COMPETITIONS = [
        'campionato' => 'Campionato',
        'champions' => 'Champions League',
        'europa' => 'Europa League',
        'coppa' => 'Coppa Italia',
    ];

    protected $fillable = [
        'league_id', 'home_id', 'away_id', 'competition', 'phase', 'group_name',
        'round', 'series_round', 'match_date', 'home_score', 'away_score',
    ];

    protected function casts(): array
    {
        return [
            'home_id' => 'integer', 'away_id' => 'integer', 'round' => 'integer',
            'series_round' => 'integer', 'home_score' => 'integer', 'away_score' => 'integer',
        ];
    }

    public function home(): BelongsTo
    {
        return $this->belongsTo(LeagueParticipant::class, 'home_id');
    }

    public function away(): BelongsTo
    {
        return $this->belongsTo(LeagueParticipant::class, 'away_id');
    }
}
