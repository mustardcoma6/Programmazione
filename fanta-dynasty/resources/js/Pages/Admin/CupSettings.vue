<script setup>
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { readSheet } from 'read-excel-file/browser';
import { computed, reactive, ref, watch } from 'vue';
import { competitions } from '@/League/fixtures';
import { parseFantasyScoreRows } from '@/League/fixtureExcel';

const props = defineProps({ teams: Array, cupSettings: Object, cups: Object, scores: Array });
const europe = ['champions', 'europa'];
const config = reactive(Object.fromEntries(europe.map(name => [
    name + '_teams', props.cupSettings?.[name + '_teams']?.map(Number) ?? [],
])));
const rounds = computed(() => {
    const european = props.cups.champions;
    const playoffRounds = [...european.playoffs.semifinals, european.playoffs.final]
        .flatMap(tie => tie.legs.map(leg => leg.series_round));
    return [...new Set([...Object.keys(european.days).map(Number), ...playoffRounds, ...Object.keys(props.cups.coppa.days).map(Number)])]
        .sort((a, b) => a - b);
});
const round = ref(rounds.value[0]);
const drafts = ref([]);
const file = ref(null);
const preview = ref([]);
const drawCompetition = ref('champions');
const semifinals = ref([]);
const final = ref(null);

function bindDraw(tie) {
    return {
        first_id: tie.first_id ?? '',
        second_id: tie.second_id ?? '',
        winner: tie.winner ?? '',
        legs: Object.fromEntries(tie.legs.map(leg => [leg.series_round, {
            first_score: leg.first_score ?? '', second_score: leg.second_score ?? '',
        }])),
    };
}

watch(() => [round.value, props.scores], () => {
    const saved = new Map(props.scores.filter(entry => entry.series_round === round.value).map(entry => [entry.participant_id, entry.fantasy_score]));
    drafts.value = props.teams.map(team => ({
        id: team.id, name: team.team_name, fantasy_score: saved.get(team.id) ?? '', original: saved.get(team.id) ?? '',
    }));
}, { immediate: true });

watch(() => [drawCompetition.value, props.cups], () => {
    const playoffs = props.cups[drawCompetition.value].playoffs;
    semifinals.value = playoffs.semifinals.map(bindDraw);
    final.value = bindDraw(playoffs.final);
}, { immediate: true });

const status = reactive({ busy: false, error: '', saved: '' });
function reset() { status.error = status.saved = ''; }

async function run(action, message) {
    status.busy = true;
    reset();
    try {
        await action();
        status.saved = message;
    } catch (failure) {
        status.error = Object.values(failure.response?.data?.errors ?? {}).flat()[0] || failure.message || 'Impossibile salvare i dati.';
    } finally {
        status.busy = false;
    }
}

function save(name, payload, message, afterSave) {
    return run(async () => {
        await axios.post(route(name, undefined, false), payload);
        afterSave?.();
        await new Promise(resolve => router.reload({ only: ['cups', 'scores', 'cupSettings'], onFinish: resolve }));
    }, message);
}

function inspect() {
    return run(async () => {
        if (!/\.xlsx$/i.test(file.value.name) || file.value.size > 5 * 1024 * 1024) {
            throw new Error('Seleziona un file Excel .xlsx fino a 5 MB.');
        }
        preview.value = parseFantasyScoreRows(await readSheet(file.value));
    }, '');
}

const nullable = value => value === '' ? null : value;
const changedScores = computed(() => drafts.value.filter(item => {
    const score = value => value === '' ? null : Number(value);
    return score(item.fantasy_score) !== score(item.original);
}).map(item => ({ id: item.id, fantasy_score: nullable(item.fantasy_score) })));
const payloadFor = tie => ({
    first_id: nullable(tie.first_id), second_id: nullable(tie.second_id), winner: nullable(tie.winner),
    legs: Object.fromEntries(Object.entries(tie.legs).map(([day, scores]) => [day, {
        first_score: nullable(scores.first_score), second_score: nullable(scores.second_score),
    }])),
});

function saveDraw() {
    return save('admin.cups.draw', {
        competition: drawCompetition.value,
        semifinals: semifinals.value.map(payloadFor),
        final: final.value.first_id ? payloadFor(final.value) : null,
    }, 'Tabellone salvato. Le finaliste compaiono dopo la registrazione di entrambe le semifinali.');
}
</script>

<template>
    <div class="space-y-5">
        <p v-if="status.error" role="alert" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-900">{{ status.error }}</p>
        <p v-if="status.saved" role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900">{{ status.saved }}</p>
        <section class="panel">
            <h2 class="heading">Squadre delle coppe</h2>
            <p class="mt-2 text-sm text-slate-600">Scegli cinque partecipanti per ciascun girone europeo. In Coppa Italia partecipano tutte le squadre della lega.</p>
            <form class="mt-4" @submit.prevent="save('admin.cups.settings', config, 'Partecipanti salvate.')">
                <div class="mb-4 grid gap-3 sm:grid-cols-2">
                    <fieldset v-for="name in europe" :key="name" class="rounded-lg border border-slate-200 p-3" :disabled="status.busy">
                        <legend class="px-1 text-sm font-bold">{{ competitions[name].name }} · {{ config[name + '_teams'].length }}/5</legend>
                        <label v-for="team in teams" :key="team.id" class="my-1.5 flex items-center gap-2 text-sm">
                            <input v-model="config[name + '_teams']" type="checkbox" :value="team.id" class="rounded border-slate-400 text-indigo-700">
                            {{ team.team_name }}
                        </label>
                    </fieldset>
                </div>
                <button class="button" :disabled="status.busy">Salva partecipanti</button>
            </form>
        </section>

        <section class="panel">
            <h2 class="heading">Importa fantapunteggi da Excel</h2>
            <p class="mt-2 text-sm text-slate-600">Nel primo foglio usa le colonne <strong>Giornata</strong> (di Serie A), <strong>Squadra</strong> e <strong>Fantapunteggio</strong>. Inserisci una riga per squadra e giornata.</p>
            <div class="my-3 flex flex-wrap items-center gap-3">
                <input type="file" accept=".xlsx" aria-label="File Excel dei fantapunteggi" :disabled="status.busy" class="max-w-full text-sm" @change="file = $event.target.files[0]; preview = []; reset()">
                <button type="button" class="button" :disabled="!file || status.busy" @click="inspect">Controlla file</button>
            </div>
            <template v-if="preview.length">
                <p class="mb-2 text-sm">{{ preview.length }} punteggi per {{ new Set(preview.map(row => row.series_round)).size }} giornate.</p>
                <div class="mb-3 max-h-60 overflow-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 bg-slate-100"><tr><th class="p-2">Giornata</th><th class="p-2">Squadra</th><th class="p-2">Fantapunteggio</th></tr></thead>
                        <tbody><tr v-for="(row, index) in preview" :key="index"><td class="p-2">{{ row.series_round }}ª</td><td class="p-2">{{ row.team }}</td><td class="p-2">{{ row.fantasy_score.toLocaleString('it-IT') }}</td></tr></tbody>
                    </table>
                </div>
                <button class="button" :disabled="status.busy" @click="save('admin.cups.import-scores', { scores: preview }, 'Fantapunteggi importati.', () => { preview = []; })">Importa punteggi</button>
            </template>
        </section>

        <section class="panel">
            <h2 class="heading">Correggi una giornata</h2>
            <form class="mt-4" @submit.prevent="save('admin.cups.scores', {
                series_round: round,
                scores: changedScores,
            }, 'Fantapunteggi salvati.')">
                <fieldset :disabled="status.busy">
                    <label class="text-sm font-bold">Giornata di Serie A
                        <select v-model="round" class="ml-2 rounded-lg border-slate-300 text-sm">
                            <option v-for="day in rounds" :key="day" :value="day">{{ day }}ª giornata</option>
                        </select>
                    </label>
                    <div class="my-4 grid gap-2 sm:grid-cols-2">
                        <label v-for="item in drafts" :key="item.id" class="flex items-center justify-between gap-2 rounded bg-slate-50 p-2 text-sm">
                            {{ item.name }}
                            <input v-model="item.fantasy_score" :aria-label="'Fantapunteggio ' + item.name" type="number" step=".01" min="0" max="999.99" class="number">
                        </label>
                    </div>
                    <button class="button" :disabled="!changedScores.length || status.busy">Salva giornata</button>
                </fieldset>
            </form>
        </section>

        <section class="panel">
            <h2 class="heading">Sorteggio e risultati ufficiali</h2>
            <p class="mt-2 text-sm text-slate-600">Riporta gli abbinamenti e le vincitrici dal sistema che usi per le partite. Per il ritorno, mantieni i risultati accanto alla rispettiva squadra.</p>
            <label class="mt-3 block text-sm font-bold">Competizione
                <select v-model="drawCompetition" class="ml-2 rounded-lg border-slate-300 text-sm" :disabled="status.busy">
                    <option v-for="name in europe" :key="name" :value="name">{{ competitions[name].name }}</option>
                </select>
            </label>
            <p v-if="!cups[drawCompetition].playoffs.qualified.length" class="mt-3 text-sm text-slate-600">Il tabellone si apre quando la classifica individua le quattro qualificate.</p>
            <form v-else class="mt-4 space-y-3" @submit.prevent="saveDraw">
                <fieldset v-for="(tie, index) in [...semifinals, ...(final.first_id ? [final] : [])]" :key="index" class="space-y-2 rounded-lg border border-slate-200 p-3 text-sm" :disabled="status.busy">
                    <legend class="px-1 font-bold">{{ index < 2 ? 'Semifinale ' + (index + 1) : 'Finale' }}</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label v-for="(side, sideIndex) in ['first', 'second']" :key="side" class="grid gap-1">
                            Squadra {{ sideIndex + 1 }}
                            <select v-model="tie[side + '_id']" class="rounded border-slate-300 text-sm" :disabled="index === 2" required @change="tie.winner = ''; Object.values(tie.legs).forEach(leg => { leg.first_score = leg.second_score = ''; })">
                                <option value="">Seleziona</option>
                                <option v-for="id in cups[drawCompetition].playoffs.qualified" :key="id" :value="id">{{ cups[drawCompetition].teams[id] }}</option>
                            </select>
                        </label>
                    </div>
                    <div v-for="(leg, day) in tie.legs" :key="day" class="flex flex-wrap items-center gap-2">
                        <span class="w-24 font-semibold">{{ day }}ª Serie A</span>
                        <input v-model="leg.first_score" :aria-label="'Risultato squadra 1, giornata ' + day" type="number" step=".01" min="0" max="999.99" class="number">
                        <input v-model="leg.second_score" :aria-label="'Risultato squadra 2, giornata ' + day" type="number" step=".01" min="0" max="999.99" class="number">
                    </div>
                    <label class="block">Vincitrice ufficiale
                        <select v-model="tie.winner" class="ml-2 rounded border-slate-300 text-sm">
                            <option value="">In attesa</option>
                            <option v-for="id in [...new Set([tie.first_id, tie.second_id].filter(Boolean))]" :key="id" :value="id">{{ cups[drawCompetition].teams[id] }}</option>
                        </select>
                    </label>
                </fieldset>
                <button class="button" :disabled="status.busy">Salva tabellone</button>
            </form>
        </section>
        <p v-if="status.error" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-900">{{ status.error }}</p>
        <p v-if="status.saved" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900">{{ status.saved }}</p>
    </div>
</template>

<style scoped>
.panel { @apply rounded-2xl border border-slate-200 bg-white p-5 sm:p-7; }
.heading { @apply text-xl font-extrabold text-slate-900; }
.button { @apply rounded-lg bg-indigo-700 px-4 py-2 text-sm font-bold text-white disabled:opacity-50; }
.number { @apply w-24 rounded-md border-slate-300 text-sm; }
</style>
