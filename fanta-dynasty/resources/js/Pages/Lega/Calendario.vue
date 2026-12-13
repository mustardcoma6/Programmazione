<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import { competitions, dateLabel, isPending, matchLabel, matchStyle, scoreLabel } from '@/League/fixtures';

const props = defineProps({
    fixtures: { type: Array, default: () => [] },
    myTeamId: Number,
});

const competition = ref('');
const selectedRound = ref('');
const selectedMatch = ref(null);
const details = ref(null);
const today = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Europe/Rome', year: 'numeric', month: '2-digit', day: '2-digit',
}).format(new Date());

const rounds = computed(() => {
    const groups = new Map();

    for (const match of props.fixtures) {
        if (competition.value && match.competition !== competition.value) continue;

        const number = match.series_round ?? (match.competition === 'campionato' ? match.round : null);
        const hasNumber = number != null;
        const key = hasNumber
            ? (match.series_round == null ? 'campionato-' : 'serie-a-') + number
            : JSON.stringify([match.competition, match.phase]);

        if (!groups.has(key)) {
            const label = hasNumber
                ? number + 'ª giornata di ' + (match.series_round == null ? 'campionato' : 'Serie A')
                : competitions[match.competition].name + ' · ' + match.phase;
            groups.set(key, { key, number, label, matches: [] });
        }

        groups.get(key).matches.push(match);
    }

    return [...groups.values()].sort((a, b) => (a.number ?? Infinity) - (b.number ?? Infinity));
});

const nextRound = computed(() => rounds.value.find(round =>
    round.matches.some(match => isPending(match) && (!match.match_date || match.match_date >= today))
) ?? rounds.value.find(round => round.matches.some(isPending)));

const activeRound = computed(() => rounds.value.find(round => round.key === selectedRound.value)
    ?? nextRound.value ?? rounds.value.at(-1));
const activeIndex = computed(() => rounds.value.indexOf(activeRound.value));

const tables = computed(() => Object.keys(competitions).map(key => ({
    key,
    matches: activeRound.value?.matches.filter(match => match.competition === key) ?? [],
})).filter(table => table.matches.length));

function moveRound(delta) {
    const target = rounds.value[activeIndex.value + delta];
    if (target) selectedRound.value = target.key;
}

function isMyMatch(match) {
    return props.myTeamId != null && (match.home_id === props.myTeamId || match.away_id === props.myTeamId);
}

function venueLabel(match) {
    if (match.is_formula || !isMyMatch(match)) return '';
    return match.home_id === props.myTeamId ? 'In casa' : 'In trasferta';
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
            <h1 class="my-4 text-2xl font-extrabold tracking-tight text-slate-900">Calendario</h1>

            <div class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Filtra per competizione">
                <button type="button" class="control" :aria-pressed="!competition" @click="competition = ''">
                    Tutte le competizioni
                </button>
                <button
                    v-for="(item, key) in competitions"
                    :key="key"
                    type="button"
                    class="event-chip rounded-lg border px-3 py-1.5 text-xs font-bold"
                    :style="matchStyle(key)"
                    :aria-pressed="competition === key"
                    @click="competition = key"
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
                        <button type="button" class="control" :disabled="activeIndex >= rounds.length - 1" @click="moveRound(1)">
                            Successiva <span aria-hidden="true">›</span>
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-600">
                        <label for="calendar-round">Vai alla giornata</label>
                        <select id="calendar-round" :value="activeRound.key" class="max-w-full rounded-lg border-slate-300 text-sm" @change="selectedRound = $event.target.value">
                            <option v-for="round in rounds" :key="round.key" :value="round.key">{{ round.label }}</option>
                        </select>
                    </div>
                </div>
            </section>

            <p v-if="!activeRound" class="rounded-xl border bg-white p-4 text-slate-600">
                Nessuna partita in calendario per questa competizione.
            </p>

            <div v-else class="space-y-4">
                <div class="flex flex-wrap items-center gap-2" aria-live="polite">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ activeRound.label }}</h2>
                    <span v-if="activeRound.key === nextRound?.key" class="rounded-full bg-indigo-50 px-2 py-1 text-xs font-bold text-indigo-800">Prossima da giocare</span>
                </div>

                <section
                    v-for="table in tables"
                    :key="table.key"
                    :aria-labelledby="'calendar-table-' + table.key"
                    class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
                >
                    <div class="calendar-banner px-4 py-4 sm:px-5" :data-competition="table.key">
                        <h3 :id="'calendar-table-' + table.key" class="text-lg font-extrabold">{{ competitions[table.key].name }}</h3>
                    </div>
                    <table class="w-full text-left text-xs sm:text-sm" :aria-labelledby="'calendar-table-' + table.key" :style="matchStyle(table.key)">
                        <thead class="calendar-columns">
                            <tr>
                                <th scope="col" class="p-3 sm:px-5">{{ table.matches.every(match => match.is_formula) ? 'Squadra' : 'Partita' }}</th>
                                <th scope="col" class="p-3 text-right sm:px-5">Esito</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="match in table.matches" :key="match.id" :class="{ 'calendar-my-match': isMyMatch(match) }">
                                <td class="border-l-4 border-transparent p-3 sm:px-4">
                                    <button type="button" class="text-left font-bold text-slate-900 hover:text-indigo-700 hover:underline" @click="showMatch(match)">
                                        {{ matchLabel(match) }}
                                    </button>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-600">
                                        <span v-if="match.phase">{{ match.phase }}</span>
                                        <span v-if="isMyMatch(match)" class="calendar-team-label rounded-full px-2 py-0.5 font-bold">La tua squadra</span>
                                        <span v-if="venueLabel(match)">{{ venueLabel(match) }}</span>
                                    </div>
                                </td>
                                <td class="p-3 text-right font-semibold text-slate-800 sm:px-5">{{ scoreLabel(match) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>
            </div>

            <dialog ref="details" aria-labelledby="fixture-title" class="w-[min(420px,calc(100%-24px))] rounded-2xl border border-slate-200 p-5 text-slate-900 backdrop:bg-slate-900/50">
                <form method="dialog" class="float-right"><button class="control" aria-label="Chiudi dettaglio">×</button></form>
                <template v-if="selectedMatch">
                    <p class="text-sm font-bold text-indigo-700">{{ competitions[selectedMatch.competition].name }}</p>
                    <h2 id="fixture-title" class="mt-2 text-xl font-extrabold">{{ matchLabel(selectedMatch) }}</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ [selectedMatch.phase, venueLabel(selectedMatch), scoreLabel(selectedMatch)].filter(Boolean).join(' · ') }}
                    </p>
                    <p v-if="selectedMatch.match_date" class="mt-2 text-sm text-slate-600">{{ dateLabel(selectedMatch.match_date) }}</p>
                </template>
            </dialog>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.control {
    border: 1px solid #d5deed;
    border-radius: 8px;
    background: #fff;
    color: #253353;
    padding: 5px 10px;
    font-size: .75rem;
    font-weight: 700;
}
.control:disabled { opacity: .45; cursor: default; }
.control[aria-pressed="true"] { border-color: #263d75; background: #263d75; color: #fff; }
.event-chip { background: var(--event-bg); color: var(--event-ink); border-color: transparent; }
.event-chip[aria-pressed="true"] { border-color: var(--event-ink); box-shadow: inset 0 0 0 1px var(--event-ink); }

.calendar-banner {
    color: #fff;
    background: linear-gradient(112deg, #0d1934 17%, #172b58 68%, #233d83);
}
.calendar-banner[data-competition="campionato"] { background: linear-gradient(112deg, #0d2236 17%, #103a49 68%, #175751); }
.calendar-banner[data-competition="europa"] { background: linear-gradient(112deg, #3c211a 17%, #7d3517 68%, #973d13); }
.calendar-banner[data-competition="coppa"] { background: linear-gradient(112deg, #321521 17%, #631f39 68%, #832748); }
.calendar-columns, .calendar-my-match { background: var(--event-bg); }
.calendar-columns, .calendar-team-label { color: var(--event-ink); }
.calendar-my-match > td:first-child { border-left-color: var(--event-accent); }
.calendar-team-label { background: #fff; }
</style>
