<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import { competitions, dateLabel, matchLabel, matchStyle, scoreLabel } from '@/League/fixtures';

const props = defineProps({
    teams: { type: Array, default: () => [] },
    fixtures: { type: Array, default: () => [] },
    myTeamId: Number,
});

const team = ref(props.myTeamId ?? props.teams[0]?.id);
const status = ref('all');
const competition = ref('');
const selectedRound = ref('');
const selectedMatch = ref(null);
const details = ref(null);
const today = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Europe/Rome', year: 'numeric', month: '2-digit', day: '2-digit',
}).format(new Date());

const filtered = computed(() => props.fixtures.filter(match =>
    (match.home_id === team.value || match.away_id === team.value)
    && (!competition.value || match.competition === competition.value)
    && (status.value === 'all' || (status.value === 'played' ? match.home_score != null : match.home_score == null))
));

const groups = computed(() => {
    const rounds = new Map();
    const phases = new Map();

    for (const match of filtered.value) {
        const seriesRound = match.series_round;
        const leagueRound = match.competition === 'campionato' ? match.round : null;

        if (seriesRound || leagueRound) {
            const number = seriesRound ?? leagueRound;
            const key = seriesRound ? `serie-a-${number}` : `campionato-${number}`;
            const label = `${number}ª giornata di ${seriesRound ? 'Serie A' : 'campionato'}`;
            if (!rounds.has(key)) rounds.set(key, { key, number, label, matches: [] });
            rounds.get(key).matches.push(match);
            continue;
        }

        const key = JSON.stringify([match.competition, match.phase]);
        if (!phases.has(key)) {
            phases.set(key, {
                key, label: `${competitions[match.competition].name} · ${match.phase}`, matches: [],
            });
        }
        phases.get(key).matches.push(match);
    }

    return {
        rounds: [...rounds.values()].sort((a, b) => a.number - b.number),
        phases: [...phases.values()],
    };
});

const isPending = match => match.home_score == null && match.away_score == null;
const nextRound = computed(() => groups.value.rounds.find(group =>
    group.matches.some(match => isPending(match) && (!match.match_date || match.match_date >= today))
) ?? groups.value.rounds.find(group => group.matches.some(isPending)));

const activeRound = computed(() => groups.value.rounds.find(group => group.key === selectedRound.value)
    ?? nextRound.value ?? groups.value.rounds.at(-1));
const activeIndex = computed(() => groups.value.rounds.indexOf(activeRound.value));

watch([team, competition, status], () => { selectedRound.value = ''; });

function moveRound(delta) {
    const target = groups.value.rounds[activeIndex.value + delta];
    if (target) selectedRound.value = target.key;
}

async function showMatch(match) {
    selectedMatch.value = match;
    await nextTick();
    details.value.showModal();
}
</script>

<template>
    <Head title="Calendario di lega" />
    <AuthenticatedLayout>
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-7">
            <p class="text-sm text-slate-600">Lega <span aria-hidden="true">›</span> Calendario</p>
            <div class="my-4 flex flex-wrap items-end justify-between gap-4">
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Calendario</h1>
                <div class="flex flex-wrap gap-3 text-xs font-bold text-slate-600">
                    <div>
                        <label for="calendar-team">Squadra</label>
                        <select id="calendar-team" v-model="team" class="block max-w-[190px] rounded-lg border-slate-300 text-sm">
                            <option v-for="item in teams" :key="item.id" :value="item.id">{{ item.team_name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="calendar-status">Partite</label>
                        <select id="calendar-status" v-model="status" class="block rounded-lg border-slate-300 text-sm">
                            <option value="all">Tutte</option>
                            <option value="upcoming">Da giocare</option>
                            <option value="played">Con risultato</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mb-4 flex flex-wrap gap-2" aria-label="Filtra per competizione">
                <button
                    v-for="(item, key) in competitions"
                    :key="key"
                    type="button"
                    class="event-chip rounded-md border border-transparent px-2 py-1 text-xs font-bold"
                    :style="matchStyle(key)"
                    :aria-pressed="competition === key"
                    @click="competition = competition === key ? '' : key"
                >
                    {{ item.name }}
                </button>
            </div>

            <section v-if="activeRound" aria-label="Scorri le giornate" class="mb-4 rounded-xl border border-slate-200 bg-white p-3 sm:px-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2 sm:gap-3">
                        <button type="button" class="control" :disabled="activeIndex <= 0" @click="moveRound(-1)">
                            <span aria-hidden="true">‹</span> Precedente
                        </button>
                        <button type="button" class="control" :disabled="activeIndex >= groups.rounds.length - 1" @click="moveRound(1)">
                            Successiva <span aria-hidden="true">›</span>
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-600">
                        <label for="calendar-round">Vai alla giornata</label>
                        <select id="calendar-round" :value="activeRound.key" class="rounded-lg border-slate-300 text-sm" @change="selectedRound = $event.target.value">
                            <option v-for="round in groups.rounds" :key="round.key" :value="round.key">{{ round.label }}</option>
                        </select>
                    </div>
                </div>
            </section>

            <p v-if="!activeRound && !groups.phases.length" class="rounded-xl border bg-white p-4 text-slate-600">
                Nessuna partita per i filtri selezionati.
            </p>

            <div v-else class="space-y-4">
                <section
                    v-for="group in [activeRound, ...groups.phases].filter(Boolean)"
                    :key="group.key"
                    class="overflow-hidden rounded-xl border border-slate-200 bg-white"
                >
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-4 py-3 sm:px-5">
                        <h2 class="text-base font-extrabold text-slate-900" aria-live="polite">{{ group.label }}</h2>
                        <span v-if="group.key === nextRound?.key" class="rounded-full bg-indigo-50 px-2 py-1 text-xs font-bold text-indigo-800">Prossima da giocare</span>
                    </div>
                    <div class="overflow-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead class="bg-slate-100 text-slate-700">
                                <tr><th scope="col" class="p-3">Competizione</th><th scope="col" class="p-3">Partita</th><th scope="col" class="p-3">Campo</th><th scope="col" class="p-3">Esito</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="match in group.matches" :key="match.id">
                                    <td class="p-3">
                                        <span class="event-chip inline-block rounded-md border-l-2 px-2 py-1 font-bold" :style="matchStyle(match.competition)">
                                            {{ competitions[match.competition].name }}
                                        </span>
                                    </td>
                                    <td class="p-3">
                                        <button type="button" class="text-left font-bold text-slate-900 hover:text-indigo-700 hover:underline" @click="showMatch(match)">
                                            {{ matchLabel(match) }}
                                            <span class="block text-xs font-normal text-slate-600">{{ match.phase }}</span>
                                        </button>
                                    </td>
                                    <td class="p-3">{{ match.home_id === team ? 'Casa' : 'Trasferta' }}</td>
                                    <td class="whitespace-nowrap p-3">{{ scoreLabel(match) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <dialog ref="details" aria-labelledby="fixture-title" class="w-[min(420px,calc(100%-24px))] rounded-2xl border border-slate-200 p-5 text-slate-900 backdrop:bg-slate-900/50">
                <form method="dialog" class="float-right"><button class="control" aria-label="Chiudi dettaglio">×</button></form>
                <template v-if="selectedMatch">
                    <p class="text-sm font-bold text-indigo-700">{{ competitions[selectedMatch.competition].name }}</p>
                    <h2 id="fixture-title" class="mt-2 text-xl font-extrabold">{{ matchLabel(selectedMatch) }}</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ selectedMatch.phase }} · {{ selectedMatch.home_id === team ? 'In casa' : 'In trasferta' }} · {{ scoreLabel(selectedMatch) }}
                    </p>
                    <p v-if="selectedMatch.match_date" class="mt-2 text-sm text-slate-600">{{ dateLabel(selectedMatch.match_date) }}</p>
                </template>
            </dialog>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.control { border:1px solid #d5deed;border-radius:8px;background:#fff;color:#253353;padding:5px 10px;font-weight:700; }
.control:disabled { opacity:.45;cursor:default; }
.event-chip { background:var(--event-bg);color:var(--event-ink); }
.event-chip[aria-pressed="true"],span.event-chip { border-color:var(--event-accent); }
</style>
