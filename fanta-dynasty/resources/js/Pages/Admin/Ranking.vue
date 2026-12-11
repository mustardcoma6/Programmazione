<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import '../../../css/societa.css';

const props = defineProps({ ranking: Array });
const form = useForm({
    adjustments: Object.fromEntries(props.ranking.map(team => [team.id, team.adjustment])),
});
const updates = computed(() => props.ranking
    .filter(team => form.adjustments[team.id] !== '' && Number(form.adjustments[team.id]) !== team.adjustment)
    .map(team => ({ id: team.id, points: form.adjustments[team.id] })));

const format = new Intl.NumberFormat('it-IT');
const competitions = [
    { key: 'champions', label: 'Champions' },
    { key: 'europa', label: 'Europa' },
    { key: 'coppa', label: 'Coppa Italia' },
];

function save() {
    if (!updates.value.length || form.processing) return;

    form.transform(() => ({ adjustments: updates.value }))
        .patch(route('admin.rankings.update'), { preserveScroll: true });
}
</script>

<template>
    <Head title="Gestione Ranking" />
    <AuthenticatedLayout>
        <div class="societa-page">
            <section class="societa-hero" aria-labelledby="ranking-admin-title">
                <div>
                    <p class="societa-team">Gestione</p>
                    <h1 id="ranking-admin-title">Gestione Ranking</h1>
                </div>
            </section>

            <form class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5" @submit.prevent="save">
                <h2 class="text-xl font-bold">Punti delle squadre</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Il totale somma base storica, bonus delle coppe e rettifica manuale. Usa un numero negativo per togliere punti oppure zero per azzerare la rettifica.
                </p>
                <p v-if="!ranking.length" class="mt-4 text-sm text-slate-600">La lega non ha ancora squadre.</p>
                <template v-else>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full whitespace-nowrap text-left text-sm">
                            <thead class="bg-slate-100">
                                <tr>
                                    <th class="p-3" scope="col">Squadra</th>
                                    <th class="p-3 text-right" scope="col">Base storica</th>
                                    <th v-for="cup in competitions" :key="cup.key" class="p-3 text-right" scope="col">{{ cup.label }}</th>
                                    <th class="p-3 text-right" scope="col">Rettifica</th>
                                    <th class="p-3 text-right" scope="col">Totale</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="team in ranking" :key="team.id">
                                    <th class="p-3" scope="row">{{ team.name }}</th>
                                    <td class="p-3 text-right">{{ format.format(team.base) }}</td>
                                    <td v-for="cup in competitions" :key="cup.key" class="p-3 text-right">{{ format.format(team.bonuses[cup.key] ?? 0) }}</td>
                                    <td class="p-3 text-right">
                                        <input
                                            v-model.number="form.adjustments[team.id]"
                                            type="number" step="1" min="-1000000" max="1000000" required
                                            :aria-label="`Rettifica per ${team.name}`"
                                            :disabled="form.processing"
                                            class="w-24 rounded-md border-slate-300 text-right text-sm"
                                        >
                                    </td>
                                    <td class="p-3 text-right font-bold">
                                        {{ format.format(team.base + team.automatic + Number(form.adjustments[team.id])) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <ul v-if="Object.keys(form.errors).length" class="mt-4 text-sm text-red-700" role="alert">
                        <li v-for="(message, field) in form.errors" :key="field">{{ message }}</li>
                    </ul>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            :disabled="!updates.length || form.processing"
                            class="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-bold text-white disabled:opacity-50"
                        >
                            Salva rettifiche
                        </button>
                        <p v-if="form.recentlySuccessful" class="text-sm text-emerald-700" role="status">Rettifiche salvate.</p>
                    </div>
                </template>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
