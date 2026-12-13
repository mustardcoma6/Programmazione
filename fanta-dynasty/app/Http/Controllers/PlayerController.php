<?php

namespace App\Http\Controllers;

use App\Models\{RealPlayer, Roster, PrimaveraRoster, Auction, LineupDetail, Autobid};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class PlayerController extends Controller
{
    public function index() {
        $league = auth()->user()->leagues()->first();
        if (!$league) return redirect()->route('dashboard');
        $soldIds = Roster::where('league_id', $league->id)->pluck('real_player_id');
        $primaIds = PrimaveraRoster::where('league_id', $league->id)->pluck('real_player_id');
        $excluded = $soldIds->merge($primaIds)->unique()->toArray();
        $available = RealPlayer::whereNotIn('id', $excluded)->orderByRaw("FIELD(role, 'P', 'D', 'C', 'A')")->orderBy('name', 'asc')->get();
        return Inertia::render('Players/Index', ['players' => $available]);
    }

    public function adminIndex() {
        $league = auth()->user()->leagues()->first();
        $players = RealPlayer::orderByRaw("FIELD(role, 'P', 'D', 'C', 'A')")->orderBy('name', 'asc')->get();
        if ($league) {
            foreach ($players as $p) {
                $p->owner = Roster::where('real_player_id', $p->id)->where('league_id', $league->id)->with('user')->first();
                $p->primavera_owner = PrimaveraRoster::where('real_player_id', $p->id)->where('league_id', $league->id)->with('user')->first();
            }
        }
        return Inertia::render('Admin/Players', ['players' => $players]);
    }

    public function store(Request $request) { 
        $request->validate(['name' => 'required', 'role' => 'required|in:P,D,C,A', 'real_team' => 'required']); 
        RealPlayer::create(['name' => $request->name, 'role' => $request->role, 'real_team' => $request->real_team, 'initial_value' => 1, 'quotation' => 1]); 
        return back(); 
    }

    public function bulkImport(Request $request)
    {
        $user = $request->user();
        abort_unless($user->leagues()->where('leagues.admin_id', $user->id)->exists(), 403);

        $data = $request->validate([
            'players_list' => ['required', 'array', 'min:1'],
            'players_list.*.name' => ['required', 'string', 'max:255'],
            'players_list.*.role' => ['required', 'in:P,D,C,A'],
            'players_list.*.team' => ['required', 'string', 'max:255'],
            'players_list.*.quotation' => ['required', 'integer', 'between:0,2147483647'],
        ], [
            'players_list.*.quotation.integer' => 'Le quotazioni devono essere numeri interi.',
        ]);

        $key = fn (string $value): string => Str::lower(Str::squish($value));

        $counts = DB::transaction(function () use ($data, $key): array {
            $players = RealPlayer::query()->lockForUpdate()->get()->groupBy(fn (RealPlayer $player) => $key($player->name));
            $counts = ['added' => 0, 'updated' => 0, 'unchanged' => 0];
            $seen = [];

            foreach ($data['players_list'] as $row) {
                $name = Str::squish($row['name']);
                $team = Str::squish($row['team']);
                $role = $row['role'];
                $quotation = (int) $row['quotation'];
                $matches = $players->get($key($name), collect());

                if ($matches->count() > 1) {
                    $matches = $matches->filter(fn (RealPlayer $player) =>
                        $player->role === $role && $key($player->real_team) === $key($team)
                    );

                    if ($matches->count() !== 1) {
                        throw ValidationException::withMessages([
                            'players_list' => "Omonimia per {$name}. Verifica ruolo e squadra prima di sincronizzare.",
                        ]);
                    }
                }

                $player = $matches->first();
                $identity = $player ? 'existing:'.$player->id : 'new:'.$key($name);
                $rowIdentity = [$key($name), $role, $key($team), $quotation];

                if (isset($seen[$identity])) {
                    if ($seen[$identity] !== $rowIdentity) {
                        throw ValidationException::withMessages([
                            'players_list' => "La lista contiene dati discordanti per {$name}. Correggi le righe e riprova.",
                        ]);
                    }
                    continue;
                }
                $seen[$identity] = $rowIdentity;

                if (!$player) {
                    RealPlayer::create([
                        'name' => $name, 'role' => $role, 'real_team' => $team,
                        'quotation' => $quotation, 'initial_value' => $quotation,
                    ]);
                    $counts['added']++;
                } elseif ((int) $player->quotation !== $quotation) {
                    $player->update(['quotation' => $quotation]);
                    $counts['updated']++;
                } else {
                    $counts['unchanged']++;
                }
            }

            return $counts;
        }, 3);

        return back()->with('message', "Listone sincronizzato. Aggiunti {$counts['added']} · Quote aggiornate {$counts['updated']} · Invariati {$counts['unchanged']}.");
    }

    public function massUpdateQuotations(Request $request) { 
        $list = $request->input('list_to_update'); 
        if (is_array($list)) {
            foreach ($list as $item) { 
                $player = RealPlayer::where('name', 'LIKE', trim($item['name']))->first(); 
                if ($player) $player->update(['quotation' => (int)$item['quotation']]); 
            } 
        }
        return back(); 
    }

    // --- CANCELLAZIONE ATOMICA (METODO SENIOR) ---
    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            // 1. Eliminiamo i figli (Aste e Autobid)
            $auctionIds = DB::table('auctions')->where('real_player_id', $id)->pluck('id');
            if ($auctionIds->isNotEmpty()) {
                DB::table('autobids')->whereIn('auction_id', $auctionIds)->delete();
            }
            DB::table('auctions')->where('real_player_id', $id)->delete();

            // 2. Eliminiamo dalle squadre (Pro e Primavera)
            DB::table('rosters')->where('real_player_id', $id)->delete();
            DB::table('primavera_rosters')->where('real_player_id', $id)->delete();

            // 3. Eliminiamo dalle formazioni
            DB::table('lineup_details')->where('real_player_id', $id)->delete();

            // 4. Eliminiamo il giocatore dal listone
            DB::table('real_players')->where('id', $id)->delete();
        });

        return back()->with('message', 'Giocatore rimosso ovunque.');
    }
}
