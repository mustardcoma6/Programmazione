<script setup>
import { computed, ref } from 'vue';
import axios from 'axios';
import { readSheet } from 'read-excel-file/browser';
import { parseFixtureRows } from '@/League/fixtureExcel';
import { competitions, matchStyle, scoreLabel } from '@/League/fixtures';

const competition = ref('campionato');
const file = ref(null);
const preview = ref([]);
const dates = ref({});
const error = ref('');
const message = ref('');
const busy = ref(false);

const keyFor = match => match.series_round
    ? `serie-${match.series_round}`
    : `${match.group_name || ''}-${match.phase}`;

const dateGroups = computed(() => [...new Map(preview.value.map(match => [
    keyFor(match), match.series_round ? `Serie A · ${match.series_round}ª giornata` : match.phase,
])).entries()]);

const countTeams = computed(() => new Set(preview.value.flatMap(match => [match.home_id, match.away_id])).size);

function resetPreview() {
    preview.value = [];
    dates.value = {};
    error.value = '';
    message.value = '';
}

function changeFile(event) {
    file.value = event.target.files[0] ?? null;
    resetPreview();
}

function explain(failure) {
    const errors = failure.response?.data?.errors;
    return Object.values(errors || {}).flat()[0] || failure.message || 'Impossibile completare l’importazione.';
}

async function inspectFile() {
    if (!file.value) return;
    resetPreview();
    busy.value = true;
    try {
        if (!/\.xlsx$/i.test(file.value.name) || file.value.size > 5 * 1024 * 1024) {
            throw new Error('Seleziona un file Excel .xlsx fino a 5 MB.');
        }
        const rows = await readSheet(file.value);
        const matches = parseFixtureRows(rows, competition.value);
        if (!matches.length) throw new Error('Nessuna partita riconosciuta nel primo foglio.');

        const { data } = await axios.post(route('admin.calendar.preview', undefined, false), {
            competition: competition.value, matches,
        });
        preview.value = data.matches;
    } catch (failure) {
        error.value = explain(failure);
    } finally {
        busy.value = false;
    }
}

async function publish() {
    busy.value = true;
    error.value = '';
    try {
        const { data } = await axios.post(route('admin.calendar.publish', undefined, false), {
            competition: competition.value,
            matches: preview.value.map(match => ({
                ...match, match_date: dates.value[keyFor(match)] || match.match_date || null,
            })),
        });
        message.value = `Partite pubblicate in ${competitions[competition.value].name}: ${data.count}.`;
        preview.value = [];
    } catch (failure) {
        error.value = explain(failure);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7" aria-labelledby="calendar-import-title">
        <h2 id="calendar-import-title" class="text-xl font-extrabold text-slate-900">Importa calendario da Excel</h2>
        <fieldset :disabled="busy" class="mt-4">
            <legend class="mb-2 text-sm font-bold text-slate-700">Calendario di destinazione</legend>
            <div class="grid grid-cols-2 gap-2 md:grid-cols-4">
                <label v-for="(item, key) in competitions" :key="key" class="choice flex items-center gap-2 rounded-lg border p-3 text-sm font-bold" :style="matchStyle(key)">
                    <input v-model="competition" type="radio" name="competition" :value="key" @change="resetPreview">
                    {{ item.name }}
                </label>
            </div>
            <label class="mt-4 block text-sm font-bold text-slate-700" for="fixture-file">File Excel (.xlsx)</label>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <input id="fixture-file" type="file" accept=".xlsx" class="max-w-full text-sm" @change="changeFile">
                <button type="button" class="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-bold text-white disabled:opacity-50" :disabled="!file || busy" @click="inspectFile">Controlla file</button>
            </div>
        </fieldset>
        <p class="mt-3 text-sm text-slate-600">Per le coppe usa le colonne Casa, Trasferta e Giornata o Fase. Puoi aggiungere Data, Giornata Serie A, Girone e Risultato. Si legge il primo foglio.</p>
        <p v-if="busy" role="status" class="mt-3 text-sm text-slate-700">Elaborazione in corso…</p>
        <p v-if="error" role="alert" class="mt-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-900">{{ error }}</p>
        <p v-if="message" role="status" class="mt-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900">{{ message }}</p>
        <div v-if="preview.length" class="mt-5 border-t border-slate-200 pt-5">
            <h3 class="font-extrabold text-slate-900">{{ competitions[competition].name }} · {{ preview.length }} partite · {{ countTeams }} squadre</h3>
            <details class="my-4 rounded-lg bg-slate-50 p-3">
                <summary class="cursor-pointer text-sm font-bold">Assegna le date alle giornate o alle fasi</summary>
                <p class="my-2 text-sm text-slate-600">I campi vuoti mantengono le date lette dall’Excel o già salvate.</p>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <label v-for="[key, label] in dateGroups" :key="key" class="text-xs font-semibold">
                        {{ label }}
                        <input v-model="dates[key]" :disabled="busy" type="date" class="block w-full rounded-md border-slate-300 text-sm">
                    </label>
                </div>
            </details>
            <div class="max-h-80 overflow-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 bg-slate-100"><tr><th class="p-2">Giornata o fase</th><th class="p-2">Partita</th><th class="p-2">Risultato</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(match, index) in preview" :key="index">
                            <td class="p-2">{{ match.phase }}</td><td class="p-2">{{ match.home }} – {{ match.away }}</td><td class="p-2">{{ scoreLabel(match) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <button type="button" class="mt-4 rounded-lg bg-indigo-700 px-4 py-2 text-sm font-bold text-white disabled:opacity-50" :disabled="busy" @click="publish">Pubblica in {{ competitions[competition].name }}</button>
        </div>
    </section>
</template>

<style scoped>
.choice:has(input:checked) { background:var(--event-bg);border-color:var(--event-accent);color:var(--event-ink); }
.choice input { color:var(--event-accent); }
</style>
