<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { competitions } from '@/League/fixtures';

const props = defineProps({ myTeamId: Number, leagueTable: Array, cups: Object });
const competition = ref('campionato');
const isLeague = computed(() => competition.value === 'campionato');
const isItalian = computed(() => competition.value === 'coppa');
const cup = computed(() => props.cups[competition.value]);
const rounds = computed(() => Object.keys(cup.value?.days ?? {}).map(Number));
const selectedDay = ref(null);
const round = computed(() => rounds.value.includes(selectedDay.value) ? selectedDay.value
    : rounds.value.filter(day => cup.value.days[day].status === 'complete').at(-1) ?? rounds.value[0]);
const day = computed(() => cup.value?.days[round.value]);
const ties = computed(() => cup.value?.playoffs ? [...cup.value.playoffs.semifinals, cup.value.playoffs.final] : []);
const number = new Intl.NumberFormat('it-IT', { maximumFractionDigits: 2 });
const euro = new Intl.NumberFormat('it-IT', { style: 'currency', currency: 'EUR' });
const format = value => value == null ? '—' : number.format(value);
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
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="competition-banner">
                    <img :src="`/images/competitions/${competition}.webp`" alt="">
                    <h2 class="text-xl font-extrabold tracking-tight sm:text-3xl">{{ competitions[competition].name }}</h2>
                </div>
                <div v-if="isLeague" class="overflow-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-100"><tr><th class="p-3">Pos.</th><th class="p-3">Squadra</th><th class="p-3 text-right">Giocate</th><th class="p-3 text-right">Punti</th><th class="p-3 text-right">Totale</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(team, index) in leagueTable" :key="team.id" :class="{ 'bg-indigo-50 font-bold text-indigo-900': team.id === myTeamId }">
                                <td class="p-3">{{ index + 1 }}</td><th scope="row" class="p-3">{{ team.team_name }}</th><td class="p-3 text-right">{{ team.games_played }}</td><td class="p-3 text-right">{{ team.league_points }}</td><td class="p-3 text-right">{{ number.format(team.total_points) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else-if="!cup?.ready" class="p-5 text-sm text-slate-600">
                    {{ isItalian ? 'La Coppa Italia richiede dieci squadre iscritte alla lega.' : 'Il girone sarà visibile dopo la selezione delle cinque partecipanti.' }}
                </p>
                <template v-else>
                    <div class="overflow-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-100"><tr><th class="p-3">Pos.</th><th class="p-3">Squadra</th><th class="p-3 text-right">Turni</th><th class="p-3 text-right">Fantapunti totali</th><th class="p-3 text-right">Punti F1</th><th v-if="isItalian" class="p-3 text-right">Premi</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="team in cup.table" :key="team.id" :class="{ 'bg-indigo-50 text-indigo-900': team.id === myTeamId }">
                                    <td class="p-3">{{ team.position ?? '—' }}</td>
                                    <th scope="row" class="p-3">{{ team.name }}
                                        <span v-if="cup.playoffs?.qualified.includes(team.id)" class="ml-1 rounded bg-emerald-100 px-2 py-1 text-xs text-emerald-900">Qualificata</span>
                                        <span v-if="isItalian && cup.winner === team.id" class="ml-1 rounded bg-amber-100 px-2 py-1 text-xs text-amber-900">Vincitrice</span>
                                    </th>
                                    <td class="p-3 text-right">{{ team.played }}</td>
                                    <td class="p-3 text-right">{{ format(team.fantasy_score) }}</td>
                                    <td class="p-3 text-right font-bold">{{ team.points }}</td>
                                    <td v-if="isItalian" class="whitespace-nowrap p-3 text-right">{{ euro.format(team.prize_cents / 100) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <section class="border-t border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2 p-4">
                            <h3 class="font-bold">Dettaglio Formula Uno</h3>
                            <label class="text-sm">Giornata di Serie A
                                <select :value="round" class="ml-1 rounded-lg border-slate-300 text-sm" @change="selectedDay = Number($event.target.value)">
                                    <option v-for="item in rounds" :key="item" :value="item">{{ item }}ª</option>
                                </select>
                            </label>
                        </div>
                        <p v-if="day.status !== 'complete'" class="px-4 pb-4 text-sm text-slate-600">I punti di giornata saranno assegnati quando tutti i fantapunteggi saranno disponibili.</p>
                        <div class="overflow-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-100"><tr><th class="p-3">Pos.</th><th class="p-3">Squadra</th><th class="p-3 text-right">Fantapunti</th><th class="p-3 text-right">Punti F1</th><th v-if="isItalian" class="p-3 text-right">Premio</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="team in day.rows" :key="team.id" :class="{ 'bg-indigo-50': team.id === myTeamId }">
                                        <td class="p-3">{{ team.position ?? '—' }}</td><th scope="row" class="p-3">{{ team.name }}</th>
                                        <td class="p-3 text-right">{{ format(team.fantasy_score) }}</td><td class="p-3 text-right">{{ team.points ?? '—' }}</td>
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
                            <article v-for="tie in ties" :key="tie.phase" class="rounded-xl border border-slate-200 p-3 text-sm">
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
</style>
