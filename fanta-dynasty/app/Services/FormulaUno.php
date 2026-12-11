<?php

namespace App\Services;

class FormulaUno
{
    public const EUROPEAN_ROUNDS = [17, 18, 19, 20, 21, 22, 23, 24, 25, 26];
    public const ITALIAN_ROUNDS = [34, 35, 36, 37, 38];
    public const EUROPEAN_POINTS = [10, 9, 8, 7, 6];
    public const ITALIAN_POINTS = [10, 8, 7, 6, 5, 4, 3, 2, 1, 0];
    public const SEMIFINAL_ROUNDS = [30, 31];
    public const FINAL_ROUND = 34;
    public const ITALIAN_DAILY_PRIZE = 34;

    public function standings(array $teams, array $scores, array $rounds, array $points, int $dailyPrize = 0): array
    {
        $table = [];
        foreach ($teams as $id => $name) {
            $table[$id] = ['id' => $id, 'name' => $name, 'points' => 0, 'score_exact' => 0, 'played' => 0, 'prize_cents' => 0];
        }

        $days = [];
        foreach ($rounds as $round) {
            $day = $this->day($teams, $scores[$round] ?? [], $points, $dailyPrize);
            $days[$round] = $day;
            if ($day['status'] !== 'complete') {
                continue;
            }

            foreach ($day['rows'] as $entry) {
                $id = $entry['id'];
                $table[$id]['points'] += $entry['points'];
                $table[$id]['score_exact'] += $entry['score_exact'];
                $table[$id]['played']++;
                $table[$id]['prize_cents'] += $entry['prize_cents'];
            }
        }

        usort($table, fn ($a, $b) =>
            [$b['points'], $b['score_exact']] <=> [$a['points'], $a['score_exact']]
        );

        $previousRecord = null;
        $place = null;
        foreach ($table as $index => &$team) {
            $record = [$team['points'], $team['score_exact']];
            if ($record !== $previousRecord) {
                $place = $index + 1;
            }
            $previousRecord = $record;
            $team['position'] = $team['played'] > 0 ? $place : null;
            $team['fantasy_score'] = $team['score_exact'] / 100;
        }
        unset($team);

        return [
            'table' => $table,
            'days' => $days,
            'complete' => count(array_filter($days, fn ($day) => $day['status'] === 'complete')) === count($rounds),
        ];
    }

    private function day(array $teams, array $scores, array $points, int $dailyPrize): array
    {
        $rows = [];
        foreach ($teams as $id => $name) {
            $score = $scores[$id]['fantasy_score'] ?? null;
            $rows[] = [
                'id' => $id, 'name' => $name,
                'fantasy_score' => $score === null ? null : (float) $score,
                'score_exact' => $score === null ? null : (int) round((float) $score * 100),
                'position' => null, 'points' => null, 'prize_cents' => 0,
            ];
        }

        $unscored = count(array_filter($rows, fn ($row) => $row['score_exact'] === null));
        if (!$rows || $unscored > 0 || count($rows) !== count($points)) {
            return ['status' => 'pending', 'rows' => $rows, 'winners' => []];
        }

        usort($rows, fn ($a, $b) => $b['score_exact'] <=> $a['score_exact']);
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['score_exact']][] = $row;
        }

        $winningGroup = reset($groups);
        usort($winningGroup, fn ($a, $b) => $a['id'] <=> $b['id']);
        $winners = array_column($winningGroup, 'id');
        $shares = intdiv($dailyPrize * 100, count($winners));
        $remainder = $dailyPrize * 100 % count($winners);
        $rows = [];
        $place = 0;
        foreach ($groups as $group) {
            foreach ($group as $row) {
                $winnerIndex = $place === 0 ? array_search($row['id'], $winners, true) : null;
                $prize = $winnerIndex === null ? 0 : $shares + (int) ($winnerIndex < $remainder);
                $rows[] = [...$row, 'position' => $place + 1, 'points' => $points[$place], 'prize_cents' => $prize];
            }
            $place++;
        }

        return ['status' => 'complete', 'rows' => $rows, 'winners' => $winners];
    }

    public function qualified(array $standings): array
    {
        $table = $standings['table'];
        if (!$standings['complete'] || count($table) !== 5 || $table[3]['position'] === $table[4]['position']) {
            return [];
        }

        return array_column(array_slice($table, 0, 4), 'id');
    }

    public function playoffs(array $standings, array $teams, array $draw): array
    {
        $qualified = $this->qualified($standings);
        $semifinals = [];
        $finalists = [];
        $semiDraw = $draw['semifinals'] ?? [];
        // If a correction changes who qualifies, any incompatible draw is provisional.
        $drawTeams = array_merge(...array_map(fn ($tie) => [$tie['first_id'], $tie['second_id']], $semiDraw));
        $validDraw = count($qualified) === 4 && count($drawTeams) === 4
            && count(array_unique($drawTeams)) === 4 && !array_diff($drawTeams, $qualified);

        foreach (['Semifinale 1', 'Semifinale 2'] as $index => $phase) {
            $saved = $validDraw ? $semiDraw[$index] : [];
            $tie = $this->tie($phase, $saved, $teams, self::SEMIFINAL_ROUNDS);
            $semifinals[] = $tie;
            if ($tie['winner']) {
                $finalists[] = $tie['winner'];
            }
        }

        $final = $draw['final'] ?? [];
        if (count($finalists) !== 2) {
            $final = [];
        } else {
            if (($final['first_id'] ?? null) !== $finalists[0] || ($final['second_id'] ?? null) !== $finalists[1]) {
                $final = [];
            }
            $final = [...$final, 'first_id' => $finalists[0], 'second_id' => $finalists[1]];
        }

        return [
            'semifinals' => $semifinals,
            'final' => $this->tie('Finale', $final, $teams, [self::FINAL_ROUND]),
            'qualified' => $qualified,
        ];
    }

    private function tie(string $phase, array $saved, array $teams, array $rounds): array
    {
        $firstId = $saved['first_id'] ?? null;
        $secondId = $saved['second_id'] ?? null;
        $winner = $saved['winner'] ?? null;
        $legs = [];

        foreach ($rounds as $round) {
            $score = $saved['legs'][$round] ?? [];
            $legs[] = [
                'series_round' => $round,
                'first_score' => $score['first_score'] ?? null,
                'second_score' => $score['second_score'] ?? null,
            ];
        }

        return [
            'phase' => $phase, 'first_id' => $firstId, 'second_id' => $secondId,
            'first' => $teams[$firstId] ?? null, 'second' => $teams[$secondId] ?? null,
            'legs' => $legs, 'winner' => $winner,
            'status' => $winner ? 'complete' : 'pending',
        ];
    }
}
