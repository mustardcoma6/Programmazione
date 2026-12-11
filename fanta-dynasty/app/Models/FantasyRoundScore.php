<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FantasyRoundScore extends Model
{
    protected $fillable = ['league_id', 'participant_id', 'series_round', 'fantasy_score'];

    protected function casts(): array
    {
        return ['series_round' => 'integer', 'participant_id' => 'integer', 'fantasy_score' => 'decimal:2'];
    }
}
