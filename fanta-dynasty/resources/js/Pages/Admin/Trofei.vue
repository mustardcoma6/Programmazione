<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { trophyCompetitions, trophyName, trophySeason } from '@/League/trophies';
import '../../../css/societa.css';

const props = defineProps({
    leagueName: String,
    season: Number,
    teams: Array,
    candidates: Object,
    trophies: Array,
});

const selectedSeason = ref(props.season);
const seasons = computed(() => [...new Set([props.season, ...props.trophies.map(item => item.season)])].sort((a, b) => b - a));
const listed = computed(() => Object.fromEntries(props.trophies
    .filter(item => item.season === selectedSeason.value)
    .map(item => [item.competition, item])));
const officialCandidates = computed(() => selectedSeason.value === props.season ? props.candidates : {});
const sources = {
    campionato: 'Classifica del campionato',
    coppa: 'Classifica finale Formula Uno',
    champions: 'Risultato ufficiale della finale',
    europa: 'Risultato ufficiale della finale',
};
const seasonForm = useForm({ season: props.season });
const publishForm = useForm({ season: props.season, competition: '', winner_id: null });
const manualForm = useForm({ season: props.season - 1, competition: 'campionato', winner_id: '' });
const correctionForm = useForm({ winner_id: '' });
const correcting = ref(null);
const message = computed(() => usePage().props.flash?.message);
const errors = computed(() => Object.values({
    ...seasonForm.errors, ...publishForm.errors, ...manualForm.errors, ...correctionForm.errors,
}));
const saving = computed(() => seasonForm.processing || publishForm.processing || manualForm.processing || correctionForm.processing);
watch(selectedSeason, () => { correcting.value = null; });

watch(() => props.season, (year) => {
    seasonForm.season = year;
    selectedSeason.value = year;
    manualForm.season = year - 1;
});

function saveSeason() {
    if (confirm('Associ i risultati correnti a questa stagione? Cambia stagione solo quando hai caricato i risultati corrispondenti.')) {
        seasonForm.patch(route('admin.trophies.season'), { preserveScroll: true });
    }
}
function publish(competition) {
    const candidate = officialCandidates.value[competition];
    if (!candidate) return;
    if (competition === 'campionato' && !confirm('Il campionato è concluso? Confermando assegni il titolo alla prima classificata.')) return;

    publishForm.season = selectedSeason.value;
    publishForm.competition = competition;
    publishForm.winner_id = candidate.id;
    publishForm.post(route('admin.trophies.publish'), { preserveScroll: true });
}
function store() {
    const year = manualForm.season;
    manualForm.post(route('admin.trophies.store'), {
        preserveScroll: true,
        onSuccess: () => { selectedSeason.value = year; },
    });
}
function editWinner(item) {
    correcting.value = item.id;
    correctionForm.winner_id = item.winner_id ?? '';
}
function correct() {
    correctionForm.patch(route('admin.trophies.correct', { trophy: correcting.value }), {
        preserveScroll: true,
        onSuccess: () => { correcting.value = null; },
    });
}
</script>

<template>
    <Head title="Gestione Trofei" />
    <AuthenticatedLayout>
        <div class="societa-page">
            <section class="societa-hero">
                <div>
                    <p class="societa-team">{{ leagueName }}</p>
                    <h1>Gestione Trofei</h1>
                </div>
            </section>
            <form class="panel flex flex-wrap items-end gap-3" @submit.prevent="saveSeason">
                <label class="field">Stagione dei risultati correnti
                    <input v-model.number="seasonForm.season" type="number" min="1900" max="2100" step="1" required>
                </label>
                <button class="action" :disabled="saving || seasonForm.season === season">Salva stagione</button>
                <p class="w-full text-sm text-slate-600">Indica l’anno di inizio. Le assegnazioni automatiche usano i risultati presenti in Gestione calendario e Gestione campionato.</p>
            </form>

            <p v-if="message" class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900" role="status">{{ message }}</p>
            <ul v-if="errors.length" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">
                <li v-for="error in errors" :key="error">{{ error }}</li>
            </ul>

            <section class="panel" aria-labelledby="assignments-title">
                <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
                    <h2 id="assignments-title">Assegnazioni</h2>
                    <label class="field">Stagione
                        <select v-model.number="selectedSeason">
                            <option v-for="year in seasons" :key="year" :value="year">{{ trophySeason(year) }}</option>
                        </select>
                    </label>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[35rem] text-left text-sm">
                        <thead class="bg-slate-100">
                            <tr><th class="p-3" scope="col">Competizione</th><th class="p-3" scope="col">Vincitrice</th><th class="p-3" scope="col">Stato</th><th class="p-3" scope="col">Azione</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="key in trophyCompetitions" :key="key">
                                <th class="p-3" scope="row">{{ trophyName(key) }}</th>
                                <td class="p-3">
                                    {{ listed[key]?.winner_name ?? officialCandidates[key]?.team_name ?? '—' }}
                                    <small v-if="officialCandidates[key] && !listed[key]" class="block text-slate-600">{{ sources[key] }}</small>
                                </td>
                                <td class="p-3">
                                    <span v-if="listed[key]" class="state bg-emerald-100 text-emerald-900">Pubblicato</span>
                                    <span v-else-if="officialCandidates[key]" class="state bg-amber-100 text-amber-900">Da confermare</span>
                                    <span v-else class="state bg-slate-100 text-slate-700">In attesa</span>
                                </td>
                                <td class="p-3">
                                    <button v-if="listed[key]" type="button" class="text-sm font-bold text-indigo-700" :disabled="saving" @click="editWinner(listed[key])">Correggi</button>
                                    <button v-else-if="officialCandidates[key]" type="button" class="action" :disabled="saving" @click="publish(key)">Conferma e pubblica</button>
                                    <span v-else>—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <form v-if="correcting !== null" class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="correct">
                    <label class="field">Vincitrice corretta
                        <select v-model="correctionForm.winner_id" required>
                            <option value="">Seleziona squadra</option>
                            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.team_name }}</option>
                        </select>
                    </label>
                    <button class="action" :disabled="saving">Salva correzione</button>
                    <button type="button" class="text-sm font-bold text-slate-600" @click="correcting = null">Annulla</button>
                </form>
            </section>

            <form class="panel" @submit.prevent="store">
                <h2>Aggiungi un titolo storico</h2>
                <p class="mb-3 text-sm text-slate-600">Inserisci una vittoria di una stagione precedente.</p>
                <div class="flex flex-wrap items-end gap-3">
                    <label class="field">Anno di inizio stagione
                        <input v-model.number="manualForm.season" type="number" min="1900" :max="season - 1" step="1" required>
                    </label>
                    <label class="field">Competizione
                        <select v-model="manualForm.competition">
                            <option v-for="key in trophyCompetitions" :key="key" :value="key">{{ trophyName(key) }}</option>
                        </select>
                    </label>
                    <label class="field">Squadra
                        <select v-model="manualForm.winner_id" required>
                            <option value="">Seleziona squadra</option>
                            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.team_name }}</option>
                        </select>
                    </label>
                    <button class="action" :disabled="saving">Salva titolo</button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.panel { margin-top:15px; padding:14px 16px; border:1px solid #dce4ef; border-radius:14px; background:#fff; }
.field { display:grid; gap:4px; max-width:100%; color:#52647a; font-size:.84rem; font-weight:700; }
.field input, .field select { max-width:100%; border-color:#cdd8e9; border-radius:8px; color:#13224a; font-size:.86rem; }
.action { border-radius:7px; padding:7px 10px; background:#294ab0; color:#fff; font-size:.85rem; font-weight:750; white-space:nowrap; }
.state { display:inline-block; padding:2px 6px; border-radius:6px; font-size:.78rem; font-weight:750; white-space:nowrap; }
</style>
