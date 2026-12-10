<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { competitions, matchLabel, matchStyle, scoreLabel } from '@/League/fixtures';

const props = defineProps({
    myTeamId: Number,
    leagueTable: Array,
    cupTables: Object,
    knockouts: Object,
});
const competition = ref('campionato');
const isLeague = computed(() => competition.value === 'campionato');
const tables = computed(() => props.cupTables[competition.value] || {});
const knockout = computed(() => props.knockouts[competition.value] || []);
const cupColumns = ['Giocate', 'Vinte', 'Pari', 'Perse', 'Diff. reti', 'Punti'];
const cupFields = ['played', 'wins', 'draws', 'losses', 'difference', 'points'];
const number = new Intl.NumberFormat('it-IT', { maximumFractionDigits: 2 });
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
                <h2 class="competition-title px-5 py-4 text-lg font-extrabold" :style="matchStyle(competition)">{{ competitions[competition].name }}</h2>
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
                <template v-else>
                    <section v-for="(table, group) in tables" :key="group" class="overflow-auto">
                        <h3 class="px-5 py-3 font-bold">{{ group }}</h3>
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-100"><tr><th class="p-3">Pos.</th><th class="p-3">Squadra</th><th v-for="column in cupColumns" :key="column" class="p-3 text-right">{{ column }}</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(team, index) in table" :key="team.id" :class="{ 'bg-indigo-50 font-bold text-indigo-900': team.id === myTeamId }">
                                    <td class="p-3">{{ index + 1 }}</td><th scope="row" class="p-3">{{ team.name }}</th><td v-for="field in cupFields" :key="field" class="p-3 text-right">{{ team[field] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </section>
                    <section v-if="knockout.length" class="overflow-auto">
                        <h3 class="px-5 py-3 font-bold">Eliminazione diretta</h3>
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-100"><tr><th class="p-3">Fase</th><th class="p-3">Incontro</th><th class="p-3">Risultato</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="match in knockout" :key="match.id" :class="{ 'bg-indigo-50 font-bold text-indigo-900': match.home_id === myTeamId || match.away_id === myTeamId }">
                                    <td class="p-3">{{ match.phase }}</td><td class="p-3">{{ matchLabel(match) }}</td><td class="p-3">{{ scoreLabel(match) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </section>
                    <p v-if="!Object.keys(tables).length && !knockout.length" class="p-5 text-sm text-slate-600">Il calendario di questa competizione non è ancora stato importato.</p>
                </template>
            </div>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.competition-title { background:var(--event-bg);color:var(--event-ink); }
</style>
