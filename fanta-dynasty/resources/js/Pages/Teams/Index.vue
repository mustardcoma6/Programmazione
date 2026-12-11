<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import '../../../css/societa.css';

const props = defineProps({
    teams: { type: Array, default: () => [] },
    leagueName: String,
});

const searchTeam = ref('');
const searchPlayer = ref('');
const teamQuery = computed(() => searchTeam.value.trim().toLowerCase());
const playerQuery = computed(() => searchPlayer.value.trim().toLowerCase());
const matchesPlayer = item => (item.player?.name ?? '').toLowerCase().includes(playerQuery.value);
const filteredTeams = computed(() => props.teams.filter(team => (
    (team.team_name ?? '').toLowerCase().includes(teamQuery.value)
    && (!playerQuery.value || (team.players ?? []).some(matchesPlayer))
)));
const playersCount = computed(() => props.teams.reduce((total, team) => total + (team.players?.length ?? 0), 0));

const number = new Intl.NumberFormat('it-IT');
const format = value => value == null ? '—' : number.format(value);
</script>

<template>
    <Head title="Rose avversarie" />
    <AuthenticatedLayout>
        <div class="societa-page opponents-page">
            <section class="societa-hero" aria-labelledby="opponents-title">
                <div>
                    <p v-if="leagueName" class="societa-team">{{ leagueName }}</p>
                    <h1 id="opponents-title">Rose avversarie</h1>
                </div>
                <dl class="societa-metrics opponents-metrics">
                    <div><dt>Squadre</dt><dd>{{ format(teams.length) }}</dd></div>
                    <div><dt>Calciatori</dt><dd>{{ format(playersCount) }}</dd></div>
                </dl>
            </section>

            <div class="opponents-search" role="search" aria-label="Cerca nelle rose avversarie">
                <label for="opponent-team">Squadra
                    <input id="opponent-team" v-model="searchTeam" type="search" placeholder="Cerca una squadra">
                </label>
                <label for="opponent-player">Calciatore
                    <input id="opponent-player" v-model="searchPlayer" type="search" placeholder="Cerca un calciatore">
                </label>
            </div>

            <p v-if="!filteredTeams.length" class="opponent-team societa-empty" role="status">
                {{ teams.length ? 'Nessuna squadra o calciatore corrisponde alla ricerca.' : 'Non ci sono ancora rose avversarie.' }}
            </p>

            <section
                v-for="team in filteredTeams" :key="team.id" class="opponent-team"
                :aria-labelledby="`opponent-title-${team.id}`"
            >
                <div class="opponent-team-header">
                    <div>
                        <h2 :id="`opponent-title-${team.id}`">{{ team.team_name }}</h2>
                        <p v-if="team.user?.name" class="societa-muted">Presidente {{ team.user.name }}</p>
                    </div>
                    <dl class="opponent-budget">
                        <div><dt>Crediti</dt><dd>{{ format(team.remaining_budget) }}<small v-if="team.remaining_budget != null"> cr</small></dd></div>
                        <div><dt>Anni</dt><dd>{{ format(team.years_budget) }}</dd></div>
                    </dl>
                </div>

                <p v-if="!team.players?.length" class="societa-empty">Nessun calciatore in rosa.</p>
                <ul v-else class="opponent-players">
                    <li
                        v-for="item in team.players" :key="`${item.is_primavera ? 'vivaio' : 'rosa'}-${item.id}`"
                        class="opponent-player"
                        :class="{ 'opponent-player-match': playerQuery && matchesPlayer(item) }"
                    >
                        <div class="opponent-player-top">
                            <span v-if="item.player?.role" class="societa-role" :data-role="item.player.role">{{ item.player.role }}</span>
                            <span v-if="item.is_primavera" class="societa-junior">Vivaio</span>
                        </div>
                        <h3>{{ item.player?.name ?? 'Calciatore non disponibile' }}</h3>
                        <div class="opponent-player-bottom">
                            <span class="societa-muted">{{ item.player?.real_team }}</span>
                            <strong>{{ format(item.purchase_price) }}<small v-if="item.purchase_price != null"> cr</small></strong>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.opponents-page { display: grid; gap: 16px; }
.opponents-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.opponents-search, .opponent-team {
    border: 1px solid var(--societa-line);
    border-radius: 15px;
    background: #fff;
}
.opponents-search {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px 14px;
    padding: 12px 15px;
}
.opponents-search label { display: grid; gap: 4px; font-size: .85rem; font-weight: 700; }
.opponents-search input {
    width: 100%; padding: 7px 10px; border: 1px solid #cbd6e5; border-radius: 8px;
    color: var(--societa-ink); font-size: .9rem;
}
.opponents-search input:focus { outline: 2px solid #385fd0; outline-offset: 1px; }
.opponent-team { overflow: hidden; }
.opponent-team-header {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
    gap: 8px 14px; padding: 12px 15px; background: #eaf0fa;
}
.opponent-team-header h2, .opponent-team-header p { overflow-wrap: anywhere; }
.opponent-budget { display: flex; flex-wrap: wrap; gap: 7px; }
.opponent-budget > div { min-width: 62px; padding: 5px 8px; border-radius: 7px; background: #fff; }
.opponent-budget dt { font-size: .75rem; color: var(--societa-muted); }
.opponent-budget dd { font-size: .95rem; font-weight: 800; font-variant-numeric: tabular-nums; }
.opponent-budget small, .opponent-player small { font-size: .75rem; font-weight: 650; }
.opponent-players {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(135px, 1fr));
    gap: 8px;
    padding: 12px 15px;
}
.opponent-player {
    display: flex; min-width: 0; flex-direction: column; gap: 4px;
    padding: 8px 9px; border: 1px solid var(--societa-line); border-radius: 9px; background: #f7f9fd;
}
.opponent-player-match { background: #eaf0ff; border-color: #708ac8; }
.opponent-player h3 { font-size: .94rem; font-weight: 750; line-height: 1.2; overflow-wrap: anywhere; }
.opponent-player-top, .opponent-player-bottom { display: flex; flex-wrap: wrap; align-items: center; gap: 2px 6px; }
.opponent-player-bottom { justify-content: space-between; margin-top: auto; }
.opponent-player-bottom strong { color: var(--societa-green); font-size: .85rem; white-space: nowrap; }

@media (max-width: 640px) {
    .opponents-page { gap: 12px; }
    .opponents-search { grid-template-columns: minmax(0, 1fr); padding: 10px 12px; }
    .opponent-team-header { padding: 10px 12px; }
    .opponent-players { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 10px 12px; }
}
</style>
