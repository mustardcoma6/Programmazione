<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { competitions, dateLabel, matchLabel, matchStyle, scoreLabel } from '@/League/fixtures';

const props = defineProps({
    teams: { type: Array, default: () => [] },
    fixtures: { type: Array, default: () => [] },
    myTeamId: Number,
});

const team = ref(props.myTeamId ?? props.teams[0]?.id);
const status = ref('all');
const competition = ref('');
const view = ref('month');
const selected = ref(null);
const details = ref(null);
const teamFixtures = computed(() => props.fixtures.filter(match => match.home_id === team.value || match.away_id === team.value));
const pendingDate = teamFixtures.value.find(match => match.match_date && match.home_score == null)?.match_date;
const initialMonth = pendingDate ? new Date(pendingDate + 'T00:00:00Z') : new Date();
const month = ref(new Date(Date.UTC(initialMonth.getUTCFullYear(), initialMonth.getUTCMonth(), 1)));
const monthTitle = computed(() => new Intl.DateTimeFormat('it-IT', {
    month: 'long', year: 'numeric', timeZone: 'UTC',
}).format(month.value));

const filtered = computed(() => teamFixtures.value.filter(match =>
    (!competition.value || match.competition === competition.value)
    && (status.value === 'all' || (status.value === 'played' ? match.home_score != null : match.home_score == null))
));
const undated = computed(() => filtered.value.filter(match => !match.match_date).length);
const tableGroups = computed(() => {
    const matches = [...filtered.value].sort((a, b) =>
        (a.series_round ?? a.round ?? 999) - (b.series_round ?? b.round ?? 999)
        || (a.match_date ?? '').localeCompare(b.match_date ?? '') || a.id - b.id
    );
    const midpoint = Math.ceil(matches.length / 2);
    return [matches.slice(0, midpoint), matches.slice(midpoint)].filter(group => group.length);
});

const days = computed(() => {
    const year = month.value.getUTCFullYear();
    const index = month.value.getUTCMonth();
    const offset = (month.value.getUTCDay() + 6) % 7;
    const count = new Date(Date.UTC(year, index + 1, 0)).getUTCDate();
    const byDate = new Map();
    for (const match of filtered.value) {
        if (!match.match_date) continue;
        if (!byDate.has(match.match_date)) byDate.set(match.match_date, []);
        byDate.get(match.match_date).push(match);
    }
    return Array.from({ length: Math.ceil((offset + count) / 7) * 7 }, (_, position) => {
        const date = new Date(Date.UTC(year, index, 1 + position - offset));
        const iso = date.toISOString().slice(0, 10);
        return { iso, number: date.getUTCDate(), outside: date.getUTCMonth() !== index, matches: byDate.get(iso) || [] };
    });
});

function moveMonth(delta) {
    month.value = new Date(Date.UTC(month.value.getUTCFullYear(), month.value.getUTCMonth() + delta, 1));
}

function showMatch(match) {
    selected.value = match;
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
                    <label>Squadra
                        <select v-model="team" class="block max-w-[190px] rounded-lg border-slate-300 text-sm">
                            <option v-for="item in teams" :key="item.id" :value="item.id">{{ item.team_name }}</option>
                        </select>
                    </label>
                    <label>Partite
                        <select v-model="status" class="block rounded-lg border-slate-300 text-sm">
                            <option value="all">Tutte</option>
                            <option value="upcoming">Da giocare</option>
                            <option value="played">Con risultato</option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div v-if="view === 'month'" class="flex items-center gap-3">
                    <button class="control" aria-label="Mese precedente" @click="moveMonth(-1)">‹</button>
                    <h2 class="min-w-[140px] text-center font-extrabold capitalize text-slate-800" aria-live="polite">{{ monthTitle }}</h2>
                    <button class="control" aria-label="Mese successivo" @click="moveMonth(1)">›</button>
                </div>
                <div class="ml-auto flex gap-2">
                    <button class="control" :aria-pressed="view === 'month'" @click="view = 'month'">Mese</button>
                    <button class="control" :aria-pressed="view === 'table'" @click="view = 'table'">Tabella</button>
                </div>
            </div>
            <div class="mb-3 flex flex-wrap gap-2" aria-label="Filtra per competizione">
                <button v-for="(item, key) in competitions" :key="key" class="event-chip rounded-md border border-transparent px-2 py-1 text-xs font-bold" :style="matchStyle(key)" :aria-pressed="competition === key" @click="competition = competition === key ? '' : key">
                    {{ item.name }}
                </button>
            </div>

            <section v-if="view === 'month'" aria-label="Calendario mensile" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="grid grid-cols-7 border-b bg-slate-100 text-xs font-bold text-slate-600">
                    <span v-for="day in ['Lun','Mar','Mer','Gio','Ven','Sab','Dom']" :key="day" class="p-2">{{ day }}</span>
                </div>
                <div class="grid grid-cols-7">
                    <div v-for="day in days" :key="day.iso" class="min-h-[72px] min-w-0 border-b border-r border-slate-200 p-1 sm:min-h-[99px] sm:p-2" :class="{ 'bg-slate-50 text-slate-500': day.outside }">
                        <span class="text-xs font-bold" :aria-label="dateLabel(day.iso)">{{ day.number }}</span>
                        <button v-for="match in day.matches" :key="match.id" class="event-chip mt-1 block w-full break-words rounded border-l-[3px] p-1 text-left text-[11px] leading-tight sm:p-1.5 sm:text-xs" :style="matchStyle(match.competition)" :aria-label="competitions[match.competition].name + ', ' + matchLabel(match)" @click="showMatch(match)">
                            <strong>{{ matchLabel(match) }}</strong>
                            <span class="mt-0.5 hidden sm:block">{{ competitions[match.competition].name }}</span>
                        </button>
                    </div>
                </div>
                <p v-if="undated" class="p-3 text-sm text-slate-600">
                    {{ undated }} partite senza data nella vista <button class="font-bold text-indigo-700 underline" @click="view = 'table'">Tabella</button>.
                </p>
            </section>

            <section v-else aria-label="Tabella partite" class="grid gap-4 lg:grid-cols-2">
                <p v-if="!tableGroups.length" class="rounded-xl border bg-white p-4 text-slate-600">Nessuna partita per i filtri selezionati.</p>
                <div v-for="(group, index) in tableGroups" :key="index" class="overflow-auto rounded-xl border border-slate-200 bg-white">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-100"><tr><th class="p-2">Giornata</th><th class="p-2">Partita</th><th class="p-2">Campo</th><th class="p-2">Esito</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="match in group" :key="match.id">
                                <td class="p-2">{{ match.phase }}</td>
                                <td class="p-2"><button class="event-chip rounded px-1.5 py-1 text-left font-semibold" :style="matchStyle(match.competition)" @click="showMatch(match)">{{ matchLabel(match) }}<span class="sr-only"> · {{ competitions[match.competition].name }}</span></button></td>
                                <td class="p-2">{{ match.home_id === team ? 'Casa' : 'Trasferta' }}</td>
                                <td class="p-2">{{ scoreLabel(match) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <dialog ref="details" aria-labelledby="fixture-title" class="w-[min(420px,calc(100%-24px))] rounded-2xl border border-slate-200 p-5 text-slate-900 backdrop:bg-slate-900/50">
                <form method="dialog" class="float-right"><button class="control" aria-label="Chiudi dettaglio">×</button></form>
                <template v-if="selected">
                    <p class="text-sm font-bold text-indigo-700">{{ competitions[selected.competition].name }}</p>
                    <h2 id="fixture-title" class="mt-2 text-xl font-extrabold">{{ matchLabel(selected) }}</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ selected.phase }} · {{ selected.home_id === team ? 'In casa' : 'In trasferta' }} · {{ scoreLabel(selected) }}
                    </p>
                    <p v-if="selected.match_date" class="mt-2 text-sm text-slate-600">{{ dateLabel(selected.match_date) }}</p>
                </template>
            </dialog>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.control { border:1px solid #d5deed;border-radius:8px;background:#fff;color:#253353;padding:5px 10px;font-weight:700; }
.control[aria-pressed="true"] { background:#e8edff;color:#253ca8; }
.event-chip { background:var(--event-bg);color:var(--event-ink); }
.event-chip[aria-pressed="true"],button.event-chip.border-l-\[3px\] { border-color:var(--event-accent); }
</style>
