<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import '../../../css/societa.css';

const props = defineProps({
    myData: Object,
    myPlayers: Array,
    rosterValue: Number,
});

const roles = [
    { code: '', label: 'Tutti' },
    { code: 'P', label: 'Portieri' },
    { code: 'D', label: 'Difensori' },
    { code: 'C', label: 'Centrocampisti' },
    { code: 'A', label: 'Attaccanti' },
];

const role = ref('');
const onlyExpiring = ref(false);
const isExpiring = item => !item.is_primavera && Number(item.contract_years) <= 1;
const visiblePlayers = computed(() => props.myPlayers.filter(item => (
    (!role.value || item.player.role === role.value) && (!onlyExpiring.value || isExpiring(item))
)));

const number = new Intl.NumberFormat('it-IT');
const euro = new Intl.NumberFormat('it-IT', { style: 'currency', currency: 'EUR' });
const getEuroValue = item => euro.format(0.26 * (Number(item.player.quotation ?? item.player.initial_value) || 0));

const addedYears = ref({});
const addedClausola = ref({});
const yearsToAdd = item => addedYears.value[item.id] ?? 0;
const changeAdded = (item, delta) => {
    addedYears.value[item.id] = Math.max(0, yearsToAdd(item) + delta);
};

const expirationDate = item => `30/06/${2026 + Number(item.contract_years) + yearsToAdd(item)}`;
const yearForm = useForm({ roster_id: null, new_years: 1, clausola_investment: 0 });

function saveContract(item) {
    if (yearForm.processing || yearsToAdd(item) === 0 || !confirm(`Confermi il rinnovo per ${item.player.name}?`)) return;

    yearForm.roster_id = item.id;
    yearForm.new_years = Number(item.contract_years) + yearsToAdd(item);
    yearForm.clausola_investment = Number.parseInt(addedClausola.value[item.id], 10) || 0;
    yearForm.post(route('market.update-years'), {
        preserveScroll: true,
        onSuccess: () => {
            delete addedYears.value[item.id];
            delete addedClausola.value[item.id];
            alert('Operazione completata!');
        },
    });
}
</script>

<template>
    <Head title="La mia rosa" />
    <AuthenticatedLayout>
        <div class="societa-page">
            <section class="societa-hero" aria-labelledby="roster-title">
                <div>
                    <p v-if="myData.team_name" class="societa-team">{{ myData.team_name }}</p>
                    <h1 id="roster-title">La mia rosa</h1>
                </div>
                <dl class="societa-metrics">
                    <div><dt>Budget anni</dt><dd>{{ number.format(myData.years_budget) }}</dd></div>
                    <div><dt>Crediti</dt><dd>{{ number.format(myData.remaining_budget) }} <small>cr</small></dd></div>
                    <div><dt>Valore rosa</dt><dd>{{ number.format(rosterValue ?? 0) }} <small>cr</small></dd></div>
                </dl>
            </section>

            <section class="societa-contracts" aria-labelledby="contracts-title">
                <div class="societa-section-header">
                    <h2 id="contracts-title">Contratti</h2>
                    <div class="societa-filters" aria-label="Filtri della rosa" role="group">
                        <button
                            v-for="item in roles" :key="item.code" type="button" class="societa-filter"
                            :aria-pressed="role === item.code" @click="role = item.code"
                        >
                            {{ item.label }}
                        </button>
                        <button type="button" class="societa-filter" :aria-pressed="onlyExpiring" @click="onlyExpiring = !onlyExpiring">
                            In scadenza
                        </button>
                    </div>
                </div>

                <div v-if="visiblePlayers.length" class="societa-table-wrap">
                    <table class="societa-table">
                        <thead>
                            <tr>
                                <th scope="col">Calciatore</th>
                                <th scope="col">Clausola</th>
                                <th scope="col">Anni</th>
                                <th scope="col">Scadenza</th>
                                <th scope="col">Rinnova</th>
                                <th scope="col">Costo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in visiblePlayers" :key="`${item.is_primavera ? 'vivaio' : 'rosa'}-${item.id}`">
                                <th scope="row">
                                    <div class="societa-player-name">
                                        <span class="societa-role" :data-role="item.player.role">{{ item.player.role }}</span>
                                        {{ item.player.name }}
                                        <span v-if="item.is_primavera" class="societa-junior">Primavera</span>
                                    </div>
                                </th>
                                <td>
                                    <span class="societa-cell-label" aria-hidden="true">Clausola</span>
                                    <template v-if="item.is_primavera">Contratto vivaio</template>
                                    <input
                                        v-else-if="yearsToAdd(item) > 0" v-model="addedClausola[item.id]"
                                        type="number" class="societa-clause" :aria-label="`Investimento nella clausola di ${item.player.name} in crediti`"
                                        placeholder="+ cr" :disabled="yearForm.processing"
                                    >
                                    <template v-else>{{ item.release_clause > 0 ? number.format(item.release_clause) + ' cr' : 'No' }}</template>
                                </td>
                                <td>
                                    <span class="societa-cell-label" aria-hidden="true">Anni</span>
                                    {{ item.is_primavera ? '—' : item.contract_years }}
                                </td>
                                <td>
                                    <span class="societa-cell-label" aria-hidden="true">Scadenza</span>
                                    <span class="societa-date" :class="{ 'societa-date-soon': isExpiring(item) && !yearsToAdd(item) }">
                                        {{ item.is_primavera ? 'Indeterminata' : expirationDate(item) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="societa-cell-label" aria-hidden="true">Rinnova</span>
                                    <span v-if="item.is_primavera">Gestito da Admin</span>
                                    <div v-else class="societa-renew">
                                        <div class="societa-stepper">
                                            <button
                                                type="button" :disabled="!yearsToAdd(item) || yearForm.processing"
                                                :aria-label="`Riduci rinnovo di ${item.player.name}`" @click="changeAdded(item, -1)"
                                            >−</button>
                                            <output>+{{ yearsToAdd(item) }}</output>
                                            <button
                                                type="button" :disabled="yearForm.processing"
                                                :aria-label="`Aumenta rinnovo di ${item.player.name}`" @click="changeAdded(item, 1)"
                                            >+</button>
                                        </div>
                                        <button v-if="yearsToAdd(item) > 0" type="button" class="societa-save" :disabled="yearForm.processing" @click="saveContract(item)">
                                            Salva
                                        </button>
                                    </div>
                                </td>
                                <td class="societa-cost">
                                    <span class="societa-cell-label" aria-hidden="true">Costo</span>
                                    <strong>{{ number.format(item.purchase_price) }} cr</strong>
                                    <small>{{ getEuroValue(item) }}</small>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="societa-empty">{{ myPlayers.length ? 'Nessun giocatore corrisponde ai filtri.' : 'La tua rosa è vuota.' }}</p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
