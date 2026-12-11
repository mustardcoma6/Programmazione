<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import '../../../css/societa.css';

const props = defineProps({
    myData: Object,
    primaveraPlayers: Array,
});

const number = new Intl.NumberFormat('it-IT');
const quotation = item => Number(item.player.quotation ?? item.player.initial_value ?? 0);
const topTalent = computed(() => props.primaveraPlayers.reduce(
    (best, item) => !best || quotation(item) > quotation(best) ? item : best,
    null,
));
</script>

<template>
    <Head title="Primavera" />
    <AuthenticatedLayout>
        <div class="societa-page">
            <section class="societa-hero societa-hero-spring" aria-labelledby="primavera-title">
                <div>
                    <p v-if="myData.team_name" class="societa-team">{{ myData.team_name }}</p>
                    <h1 id="primavera-title">Primavera</h1>
                </div>
                <dl class="societa-metrics">
                    <div><dt>Budget Primavera</dt><dd>{{ number.format(myData.remaining_primavera_budget) }} <small>cr</small></dd></div>
                    <div><dt>Giocatori nel vivaio</dt><dd>{{ number.format(primaveraPlayers.length) }}</dd></div>
                </dl>
            </section>

            <section class="societa-youth-section" aria-labelledby="youth-title">
                <h2 id="youth-title">Giocatori del vivaio</h2>
                <p v-if="!primaveraPlayers.length" class="societa-empty">Il tuo vivaio è attualmente vuoto.</p>
                <div v-else class="societa-youth-grid">
                    <article
                        v-for="item in primaveraPlayers" :key="item.id" class="societa-youth-card"
                        :class="{ 'societa-youth-featured': item.id === topTalent?.id }"
                    >
                        <div class="societa-youth-row">
                            <span class="societa-role" :data-role="item.player.role">{{ item.player.role }}</span>
                            <span v-if="item.id === topTalent?.id" class="societa-talent">Miglior talento</span>
                        </div>
                        <div class="societa-youth-row">
                            <div>
                                <h3>{{ item.player.name }}</h3>
                                <p class="societa-muted">{{ item.player.real_team }}</p>
                            </div>
                            <div class="societa-investment">
                                <strong>{{ number.format(item.purchase_price) }} cr</strong>
                                <span class="societa-muted">Investimento</span>
                            </div>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
