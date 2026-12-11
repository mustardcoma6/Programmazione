<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeagueTrophy extends Model
{
    protected $fillable = ['league_id', 'winner_id', 'winner_name', 'season', 'competition'];

    public const COMPETITIONS = ['campionato', 'coppa', 'champions', 'europa'];

    protected function casts(): array
    {
        return ['season' => 'integer', 'winner_id' => 'integer'];
    }
}
