<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { competitions } from '@/League/fixtures';

const props = defineProps({ myTeamId: Number, leagueTable: Array, cups: Object });
const competition = ref('campionato');
const isLeague = computed(() => competition.value === 'campionato');
const isItalian = computed(() => competition.value === 'coppa');
const isEuropean = computed(() => ['champions', 'europa'].includes(competition.value));
const cup = computed(() => props.cups[competition.value]);
const teamCompetitions = computed(() => Object.fromEntries(
    ['europa', 'champions'].flatMap(key =>
        Object.keys(props.cups?.[key]?.teams ?? {}).map(id => [id, key])
    )
));
const rounds = computed(() => Object.keys(cup.value?.days ?? {}).map(Number));
const selectedDay = ref(null);
const round = computed(() => rounds.value.includes(selectedDay.value) ? selectedDay.value
    : rounds.value.filter(day => cup.value.days[day].status === 'complete').at(-1) ?? rounds.value[0]);
const day = computed(() => cup.value?.days[round.value]);
const ties = computed(() => cup.value?.playoffs ? [...cup.value.playoffs.semifinals, cup.value.playoffs.final] : []);
const number = new Intl.NumberFormat('it-IT', { maximumFractionDigits: 2 });
const euro = new Intl.NumberFormat('it-IT', { style: 'currency', currency: 'EUR' });
const format = value => value == null ? '—' : number.format(value);
const teamInitials = name => name.trim().slice(0, 3).toUpperCase();
</script>

<template>
    <Head title="Classifica di lega" />
    <AuthenticatedLayout>
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-7">
            <p class="text-sm text-slate-600">Lega <span aria-hidden="true">›</span> Classifica</p>
            <div class="my-4 flex flex-wrap items-end justify-between gap-3">
                <h1 class="text-2xl font-extrabold text-slate-900">Classifica</h1>
                <label class="text-xs font-bold text-slate-600">Competizione
                    <select v-model="competition" class="block min-w-44 rounded-lg border-slate-300 text-sm">
                        <option v-for="(item, key) in competitions" :key="key" :value="key">{{ item.name }}</option>
                    </select>
                </label>
            </div>
            <div
                class="overflow-hidden rounded-xl border border-slate-200 bg-white"
                :class="{ 'european-standings': isEuropean }"
                :data-competition="competition"
            >
                <div class="competition-banner">
                    <img :src="`/images/competitions/${competition}.webp`" alt="">
                    <div v-if="isEuropean" class="european-banner-title">
                        <span class="competition-trophy" aria-hidden="true">
                            <svg viewBox="0 0 64 72"><use :href="`/images/trofei.svg#cup-${competition}`" /></svg>
                        </span>
                        <div>
                            <p class="competition-stage">Fase a gironi</p>
                            <h2>{{ competitions[competition].name }}</h2>
                        </div>
                    </div>
                    <h2 v-else class="text-xl font-extrabold tracking-tight sm:text-3xl">{{ competitions[competition].name }}</h2>
                </div>
                <div v-if="isLeague" class="overflow-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-100"><tr><th class="p-3">Pos.</th><th class="p-3">Squadra</th><th class="p-3 text-right">Giocate</th><th class="p-3 text-right">Punti</th><th class="p-3 text-right">Totale</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(team, index) in leagueTable" :key="team.id" :class="{ 'bg-indigo-50 font-bold text-indigo-900': team.id === myTeamId }">
                                <td class="p-3">{{ index + 1 }}</td>
                                <th scope="row" class="p-3">
                                    <span class="flex items-center gap-2">
                                        <span class="grid h-6 w-6 shrink-0 place-items-center">
                                            <img
                                                v-if="teamCompetitions[team.id]"
                                                :src="`/images/competitions/${teamCompetitions[team.id]}-badge.png`"
                                                :alt="competitions[teamCompetitions[team.id]].name"
                                                class="h-5 w-5 object-contain"
                                                width="20"
                                                height="20"
                                            >
                                        </span>
                                        {{ team.team_name }}
                                    </span>
                                </th>
                                <td class="p-3 text-right">{{ team.games_played }}</td><td class="p-3 text-right">{{ team.league_points }}</td><td class="p-3 text-right">{{ number.format(team.total_points) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else-if="!cup?.ready" class="p-5 text-sm text-slate-600">
                    {{ isItalian ? 'La Coppa Italia richiede dieci squadre iscritte alla lega.' : 'Il girone sarà visibile dopo la selezione delle cinque partecipanti.' }}
                </p>
                <template v-else>
                    <h3 v-if="isEuropean" class="px-4 pb-0 pt-4 text-base font-bold">Classifica generale</h3>
                    <div class="overflow-auto" :class="{ 'european-table-wrap': isEuropean }">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-100"><tr><th class="p-3">Pos.</th><th class="p-3">Squadra</th><th class="p-3 text-right">Turni</th><th class="p-3 text-right">Fantapunti totali</th><th class="cup-points p-3 text-right">Punti</th><th v-if="isItalian" class="p-3 text-right">Premi</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="team in cup.table" :key="team.id" :class="{ 'bg-indigo-50 text-indigo-900': !isEuropean && team.id === myTeamId, 'european-own': isEuropean && team.id === myTeamId }">
                                    <td class="p-3">{{ team.position ?? '—' }}</td>
                                    <th scope="row" class="p-3">
                                        <span v-if="isEuropean" class="team-initials" aria-hidden="true">{{ teamInitials(team.name) }}</span>
                                        {{ team.name }}
                                        <span v-if="isEuropean && team.id === myTeamId" class="european-own-label">La tua squadra</span>
                                        <span v-if="cup.playoffs?.qualified.includes(team.id)" class="ml-1 rounded bg-emerald-100 px-2 py-1 text-xs text-emerald-900">Qualificata</span>
                                        <span v-if="isItalian && cup.winner === team.id" class="ml-1 rounded bg-amber-100 px-2 py-1 text-xs text-amber-900">Vincitrice</span>
                                    </th>
                                    <td class="p-3 text-right">{{ team.played }}</td>
                                    <td class="p-3 text-right">{{ format(team.fantasy_score) }}</td>
                                    <td class="cup-points p-3 text-right font-bold">{{ team.points }}</td>
                                    <td v-if="isItalian" class="whitespace-nowrap p-3 text-right">{{ euro.format(team.prize_cents / 100) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <section class="border-t border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2 p-4">
                            <h3 class="font-bold">{{ isItalian ? 'Dettaglio Giornata' : 'Fase a gironi' }}</h3>
                            <label class="text-sm">Giornata di Serie A
                                <select :value="round" class="ml-1 rounded-lg border-slate-300 text-sm" @change="selectedDay = Number($event.target.value)">
                                    <option v-for="item in rounds" :key="item" :value="item">{{ item }}ª</option>
                                </select>
                            </label>
                        </div>
                        <p v-if="day.status !== 'complete'" class="px-4 pb-4 text-sm text-slate-600">I punti di giornata saranno assegnati quando tutti i fantapunteggi saranno disponibili.</p>
                        <div class="overflow-auto" :class="{ 'european-table-wrap': isEuropean }">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-100"><tr><th class="p-3">Pos.</th><th class="p-3">Squadra</th><th class="p-3 text-right">Fantapunti</th><th class="cup-points p-3 text-right">Punti</th><th v-if="isItalian" class="p-3 text-right">Premio</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="team in day.rows" :key="team.id" :class="{ 'bg-indigo-50': !isEuropean && team.id === myTeamId, 'european-own': isEuropean && team.id === myTeamId }">
                                        <td class="p-3">{{ team.position ?? '—' }}</td>
                                        <th scope="row" class="p-3">
                                            <span v-if="isEuropean" class="team-initials" aria-hidden="true">{{ teamInitials(team.name) }}</span>
                                            {{ team.name }}
                                            <span v-if="isEuropean && team.id === myTeamId" class="european-own-label">La tua squadra</span>
                                        </th>
                                        <td class="p-3 text-right">{{ format(team.fantasy_score) }}</td><td class="cup-points p-3 text-right">{{ team.points ?? '—' }}</td>
                                        <td v-if="isItalian" class="whitespace-nowrap p-3 text-right">{{ day.status === 'complete' ? euro.format(team.prize_cents / 100) : '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <section v-if="ties.length" class="border-t border-slate-200 p-4">
                        <h3 class="mb-3 font-bold">Semifinali e finale</h3>
                        <p v-if="cup.complete && !cup.playoffs.qualified.length" class="mb-3 text-sm text-slate-600">Parità anche nei fantapunti totali al quarto posto. Il regolamento deve determinare l’ultima qualificata prima di registrare il sorteggio.</p>
                        <div class="grid gap-3 md:grid-cols-3">
                            <article v-for="tie in ties" :key="tie.phase" class="cup-tie rounded-xl border border-slate-200 p-3 text-sm">
                                <h4 class="font-bold">{{ tie.phase }}</h4>
                                <p class="my-1">{{ tie.first ? `${tie.first} – ${tie.second}` : 'Abbinamento in attesa' }}</p>
                                <p v-for="leg in tie.legs" :key="leg.series_round" class="text-slate-600">
                                    {{ leg.series_round }}ª Serie A
                                    <template v-if="leg.first_score != null && leg.second_score != null"> · {{ format(leg.first_score) }}–{{ format(leg.second_score) }}</template>
                                </p>
                                <p v-if="tie.winner" class="mt-2 font-bold text-emerald-900">{{ tie.phase === 'Finale' ? 'Vincitrice' : 'Qualificata' }} · {{ cup.teams[tie.winner] }}</p>
                            </article>
                        </div>
                    </section>
                </template>
            </div>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.competition-banner {
    position: relative;
    isolation: isolate;
    display: flex;
    align-items: flex-end;
    min-height: clamp(6.5rem, 15vw, 10.5rem);
    padding: clamp(1rem, 3vw, 1.75rem);
    background: #101b39;
    color: #fff;
}

.competition-banner img, .competition-banner::after {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}

.competition-banner img {
    z-index: -2;
    object-fit: cover;
    object-position: center;
}

.competition-banner::after {
    content: '';
    z-index: -1;
    background:
        linear-gradient(0deg, #0b142bd6 0%, transparent 58%),
        linear-gradient(90deg, #0b142bde 0%, #0b142b70 58%, #0b142b25 100%);
}

.european-standings {
    --cup-panel: #090e34;
    --cup-header: #101b58;
    --cup-row: #0e1648;
    --cup-alt: #111b59;
    --cup-own: #1c3685;
    --cup-points: #3537ce;
    --cup-border: #343d80;
    --cup-accent: #92f6ff;
    --cup-muted: #c1caf9;
    background: var(--cup-panel);
    border-color: var(--cup-border);
    color: #f6f7ff;
}
.european-standings[data-competition="europa"] {
    --cup-panel: #100e10;
    --cup-header: #291913;
    --cup-row: #171617;
    --cup-alt: #211b19;
    --cup-own: #432617;
    --cup-points: #823419;
    --cup-border: #523a2d;
    --cup-accent: #ffad66;
    --cup-muted: #fbc9ad;
}
.european-banner-title { display: flex; align-items: center; gap: clamp(.6rem, 2vw, 1.15rem); }
.european-banner-title h2 {
    font-size: clamp(1.3rem, 4vw, 2.45rem);
    line-height: 1.05;
    font-weight: 900;
    text-transform: uppercase;
}
.competition-trophy {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: clamp(2.65rem, 7vw, 4.65rem);
    aspect-ratio: 1;
    border-radius: .9rem;
    border: 1px solid var(--cup-muted);
    background: var(--cup-panel);
}
.competition-trophy svg { width: 66%; height: 66%; }
.competition-stage {
    margin-bottom: .3rem;
    color: var(--cup-accent);
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .13em;
    text-transform: uppercase;
}
.european-table-wrap {
    margin: .75rem 1rem 1rem;
    border: 1px solid var(--cup-border);
    border-radius: .55rem;
}
.european-table-wrap thead { background: var(--cup-header); color: var(--cup-muted); }
.european-table-wrap thead th { font-size: .69rem; text-transform: uppercase; }
.european-table-wrap tbody tr { background: var(--cup-row); border-color: var(--cup-border); }
.european-table-wrap tbody tr:nth-child(even) { background: var(--cup-alt); }
.european-table-wrap tbody tr.european-own { background: var(--cup-own); }
.european-own td:first-child { box-shadow: inset 3px 0 var(--cup-accent); }
.european-table-wrap tbody .cup-points { background: var(--cup-points); font-size: 1rem; font-weight: 800; }
.european-table-wrap .european-own .cup-points { background: var(--cup-accent); color: #171925; }
.team-initials {
    display: inline-block;
    min-width: 2rem;
    margin-right: .25rem;
    border-radius: .25rem;
    padding: .14rem .22rem;
    background: var(--cup-muted);
    color: var(--cup-panel);
    font-size: .63rem;
    font-weight: 800;
    text-align: center;
}
.european-own-label {
    display: inline-block;
    margin-left: .35rem;
    color: var(--cup-accent);
    font-size: .63rem;
    font-weight: 800;
    white-space: nowrap;
    text-transform: uppercase;
}
.european-standings section, .european-standings .cup-tie { border-color: var(--cup-border); }
.european-standings .cup-tie { background: var(--cup-row); }
.european-standings .cup-tie .text-slate-600 { color: var(--cup-muted); }
.european-standings .cup-tie .text-emerald-900 { color: #a7f3d0; }
.european-standings select {
    background-color: var(--cup-header);
    border-color: var(--cup-border);
    color: inherit;
    color-scheme: dark;
}
@media (max-width: 640px) {
    .european-table-wrap { margin-right: .5rem; margin-left: .5rem; }
    .european-table-wrap .p-3 { padding: .5rem .35rem; }
    .european-table-wrap table { font-size: .75rem; }
    .european-own-label { display: block; margin-left: 0; }
}
</style>
