<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FantasyCupSetting extends Model
{
    protected $fillable = ['league_id', 'champions_teams', 'europa_teams', 'champions_draw', 'europa_draw'];

    protected function casts(): array
    {
        return ['champions_teams' => 'array', 'europa_teams' => 'array', 'champions_draw' => 'array', 'europa_draw' => 'array'];
    }
}
