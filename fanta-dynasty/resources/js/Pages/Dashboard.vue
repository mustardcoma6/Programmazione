<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { competitions, dateLabel, matchLabel } from '@/League/fixtures';

defineProps({
    leagues: { type: Array, default: () => [] },
    myData: Object,
    stats: Object,
    fixtureBanner: Object,
    leaguePosition: Number,
});

const currency = new Intl.NumberFormat('it-IT', {
    style: 'currency',
    currency: 'EUR',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});
const number = new Intl.NumberFormat('it-IT', { maximumFractionDigits: 2 });

const formatRank = (rank) => typeof rank === 'number' ? `${rank}°` : '—';
const formatNumber = (value) => value == null ? '—' : number.format(value);
</script>

<template>
    <Head title="Dashboard" />
    <AuthenticatedLayout>
        <main class="dashboard">
            <template v-if="myData">
                <section class="hero" :class="{ 'hero-fixture': fixtureBanner?.main }" aria-labelledby="team-name">
                    <div v-if="fixtureBanner?.main" class="hero-image" aria-hidden="true">
                        <img :src="`/images/competitions/${fixtureBanner.main.competition}.webp`" alt="">
                    </div>
                    <div v-else class="pitch" aria-hidden="true"></div>
                    <div class="min-w-0">
                        <p v-if="leagues[0]?.name" class="hero-label">{{ leagues[0].name }}</p>
                        <h1 id="team-name" class="team-name">{{ myData.team_name }}</h1>
                        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2">
                            <span class="league-status">Lega attiva</span>
                            <span v-if="leagues[0]?.invite_code" class="invite-code">
                                Codice invito <strong>{{ leagues[0].invite_code }}</strong>
                            </span>
                        </div>
                        <Link v-if="stats?.expiringContracts > 0" :href="route('roster.index')" class="contracts-link">
                            {{ stats.expiringContracts }} {{ stats.expiringContracts === 1 ? 'contratto in scadenza' : 'contratti in scadenza' }} a fine stagione →
                        </Link>
                        <p v-else-if="stats?.expiringContracts === 0" class="mt-3 text-xs text-indigo-200">
                            Nessun contratto in scadenza
                        </p>
                    </div>
                    <div v-if="fixtureBanner?.main" class="fixture-details">
                        <p class="hero-label">{{ fixtureBanner.main.is_formula ? 'Prossimo turno' : 'Prossima partita' }}</p>
                        <span class="competition-label">{{ competitions[fixtureBanner.main.competition].name }}</span>
                        <h2 class="fixture-teams">{{ fixtureBanner.main.is_formula ? 'Formula Uno' : matchLabel(fixtureBanner.main) }}</h2>
                        <p class="mt-2 text-sm text-indigo-100">
                            {{ fixtureBanner.main.is_formula ? fixtureBanner.main.phase.replace('Formula Uno · ', '') : fixtureBanner.main.phase }}
                            <template v-if="!fixtureBanner.main.is_formula"> · {{ fixtureBanner.main.home_id === myData.id ? 'In casa' : 'In trasferta' }}</template>
                            <template v-if="fixtureBanner.main.is_formula"> · {{ fixtureBanner.main.series_round }}ª Serie A</template>
                            <template v-if="fixtureBanner.main.match_date"> · {{ dateLabel(fixtureBanner.main.match_date) }}</template>
                        </p>
                        <Link v-if="fixtureBanner.main.competition === 'campionato' && leaguePosition" :href="route('league.standings')" class="mt-3 inline-flex gap-2 text-sm font-bold text-lime-200 underline underline-offset-4">
                            {{ formatRank(leaguePosition) }} in classifica
                        </Link>
                    </div>
                    <div :class="fixtureBanner?.main ? 'hero-value' : 'valuation'">
                        <h2 class="hero-label">Valore societario</h2>
                        <p class="money">
                            {{ stats?.valore_societario == null ? '—' : currency.format(stats.valore_societario) }}
                        </p>
                        <p class="text-sm text-indigo-200">Stima del prezzo di vendita</p>
                    </div>
                </section>

                <dl class="metrics" aria-label="Ranking e risorse della società">
                    <div class="metric">
                        <span class="metric-icon" aria-hidden="true">↗</span>
                        <div>
                            <dt>Ranking storico</dt>
                            <dd>{{ formatRank(stats?.generalRank) }}</dd>
                        </div>
                    </div>
                    <div class="metric">
                        <span class="metric-icon metric-icon-amber" aria-hidden="true">#</span>
                        <div>
                            <dt>Ranking crediti</dt>
                            <dd>{{ formatRank(stats?.rank) }}</dd>
                        </div>
                    </div>
                    <div class="metric">
                        <span class="metric-icon metric-icon-green" aria-hidden="true">C</span>
                        <div>
                            <dt>Crediti</dt>
                            <dd>{{ formatNumber(myData.remaining_budget) }}</dd>
                        </div>
                    </div>
                    <div class="metric">
                        <span class="metric-icon" aria-hidden="true">A</span>
                        <div>
                            <dt>Anni</dt>
                            <dd>{{ formatNumber(myData.years_budget) }}</dd>
                        </div>
                    </div>
                    <div class="metric">
                        <span class="metric-icon metric-icon-green" aria-hidden="true">M</span>
                        <div>
                            <dt>Monte ingaggi</dt>
                            <dd>{{ formatNumber(stats?.monteIngaggi) }}<span v-if="stats?.monteIngaggi != null" class="ml-1 text-xs">cr</span></dd>
                        </div>
                    </div>
                </dl>

                <div class="dashboard-content" :class="{ 'dashboard-content-single': !fixtureBanner?.league }">
                    <section
                        class="overview"
                        :class="{ 'overview-campionato': fixtureBanner?.main?.competition === 'campionato' }"
                        aria-labelledby="summary-title"
                    >
                        <h2 id="summary-title" class="section-title">Indicatori squadra</h2>
                        <div class="players">
                            <article class="card player-card">
                                <h3>Top player in rosa</h3>
                                <p class="player-name">{{ stats?.topPlayer || 'Nessuno' }}</p>
                                <p class="player-values">
                                    <strong>{{ formatNumber(stats?.topPrice ?? 0) }} cr</strong>
                                    <span>{{ stats?.topEuro || '0,00 €' }}</span>
                                </p>
                            </article>
                            <article class="card talent-card">
                                <h3>Miglior talento <span class="age-label">Under-21</span></h3>
                                <p class="player-name">{{ stats?.topYoung || 'Nessun U21' }}</p>
                                <p class="player-values">
                                    <strong>{{ formatNumber(stats?.topYoungPrice ?? 0) }} cr</strong>
                                    <span>{{ stats?.topYoungEuro || '0,00 €' }}</span>
                                </p>
                            </article>
                        </div>
                        <article class="card title-card">
                            <div class="flex items-center justify-between gap-3">
                                <h3>Probabilità titolo</h3>
                                <p class="text-3xl font-extrabold tracking-tight tabular-nums">
                                    {{ stats?.probabilita_vittoria == null ? '—' : formatNumber(stats.probabilita_vittoria) + '%' }}
                                </p>
                            </div>
                            <div v-if="stats?.probabilita_vittoria != null" class="probability-bar" aria-hidden="true">
                                <span :style="{ width: Math.min(100, Math.max(0, stats.probabilita_vittoria)) + '%' }"></span>
                            </div>
                        </article>
                    </section>

                    <aside v-if="fixtureBanner?.league" class="league-banner" aria-labelledby="league-match-title">
                        <img src="/images/competitions/campionato.webp" alt="">
                        <div>
                            <p class="text-xs font-bold text-lime-200">Nello stesso giorno</p>
                            <h2 id="league-match-title" class="mt-1 text-sm font-bold text-indigo-100">Campionato · {{ leagues[0]?.name }}</h2>
                            <p class="mt-1 text-xl font-extrabold tracking-tight">{{ matchLabel(fixtureBanner.league) }}</p>
                            <p class="mt-1 text-sm text-indigo-100">
                                {{ fixtureBanner.league.phase }} · {{ fixtureBanner.league.home_id === myData.id ? 'In casa' : 'In trasferta' }}
                            </p>
                        </div>
                        <Link v-if="leaguePosition" :href="route('league.standings')" class="league-rank">
                            <strong>{{ formatRank(leaguePosition) }}</strong>
                            <span>in classifica</span>
                        </Link>
                    </aside>
                </div>
            </template>

            <section v-else class="card empty-state" aria-labelledby="empty-title">
                <h1 id="empty-title" class="section-title">Benvenuto su Fantagest</h1>
                <p class="mt-3 text-slate-600">Crea una lega o unisciti a una lega esistente con un codice invito.</p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <Link :href="route('leagues.create')" class="empty-link empty-link-primary">Crea lega</Link>
                    <Link :href="route('leagues.join')" class="empty-link">Unisciti</Link>
                </div>
            </section>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.dashboard {
    max-width: 1280px;
    margin: 0 auto;
    padding: 30px 32px 48px;
    color: #15233a;
}
.hero {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, .8fr);
    align-items: center;
    gap: 20px;
    min-height: 222px;
    padding: 32px 36px;
    border-radius: 20px;
    background: linear-gradient(112deg, #101730, #202e65);
    color: #fff;
}
.pitch {
    position: absolute;
    z-index: -1;
    top: -85px;
    right: 26%;
    width: 365px;
    height: 393px;
    transform: rotate(-25deg);
    border: 1px solid #94a5fe22;
    border-radius: 7px;
    pointer-events: none;
}
.pitch::before, .pitch::after { position: absolute; content: ''; }
.pitch::before { left: 50%; width: 1px; height: 100%; background: #94a5fe27; }
.pitch::after {
    top: 50%;
    left: 50%;
    width: 128px;
    height: 128px;
    transform: translate(-50%, -50%);
    border: 1px solid #94a5fe31;
    border-radius: 50%;
}
.hero-label {
    color: #aab8f0;
    font-size: .75rem;
    font-weight: 750;
    letter-spacing: .12em;
    text-transform: uppercase;
}
.team-name {
    margin-top: 6px;
    font-size: clamp(2.6rem, 5.6vw, 5rem);
    font-weight: 850;
    line-height: 1.04;
    letter-spacing: -.065em;
    overflow-wrap: anywhere;
}
.league-status {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 10px;
    border: 1px solid #64d5a35c;
    border-radius: 999px;
    background: #48ac8130;
    color: #c5f6de;
    font-size: .75rem;
}
.league-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: #77e9aa; }
.invite-code { color: #e0e7ff; font-size: .75rem; }
.invite-code strong { margin-left: .3rem; font-variant-numeric: tabular-nums; }
.contracts-link { display: inline-block; margin-top: 12px; color: #fecdd3; font-size: .8rem; font-weight: 700; }
.contracts-link:hover { text-decoration: underline; }
.contracts-link:focus-visible { outline: 2px solid #fff; outline-offset: 3px; }
.valuation { padding-left: 28px; border-left: 1px solid #9faeff60; }
.money {
    margin: 7px 0 10px;
    font-size: clamp(2rem, 4.5vw, 3.9rem);
    font-weight: 820;
    line-height: 1.06;
    letter-spacing: -.045em;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}
.metrics { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; margin: 17px 0 24px; }
.metric, .card { border: 1px solid #dfe6ef; border-radius: 15px; background: #fff; }
.metric { display: flex; align-items: center; gap: 12px; padding: 15px 19px; }
.metric dt, .card h3 { color: #475b78; font-size: .875rem; font-weight: 700; }
.metric dd { font-size: 1.55rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums; }
.metric-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 33px;
    height: 33px;
    border-radius: 9px;
    background: #edf0ff;
    color: #354fc1;
    font-weight: 800;
}
.metric-icon-green { background: #e4f6ed; color: #12654f; }
.metric-icon-amber { background: #fff2db; color: #84571c; }
.dashboard-content { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 18px; align-items: start; }
.dashboard-content-single { grid-template-columns: minmax(0, 1fr); }
.overview { display: grid; gap: 14px; }
.overview .title-card { grid-row: 2; }
.overview-campionato { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.overview-campionato .section-title { grid-column: 1 / -1; }
.overview-campionato .players { display: contents; }
.overview-campionato .title-card { grid-row: auto; }
.section-title { font-size: 1.15rem; font-weight: 800; letter-spacing: -.02em; }
.card { padding: 17px 19px; }
.probability-bar { margin-top: 11px; height: 7px; overflow: hidden; border-radius: 999px; background: #ebeff5; }
.probability-bar span { display: block; height: 100%; border-radius: inherit; background: #5768e5; }
.players { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 13px; }
.age-label { margin-left: 4px; color: #12654f; font-size: .7rem; white-space: nowrap; }
.player-name { margin: 8px 0 5px; font-size: 1.35rem; font-weight: 800; line-height: 1.2; overflow-wrap: anywhere; }
.player-values { display: flex; flex-wrap: wrap; gap: 7px; color: #4f607a; font-size: .875rem; }
.player-values strong { color: #0d6652; }
.empty-state { padding: 48px 20px; text-align: center; }
.empty-link { padding: 9px 16px; border: 1px solid #c5cfee; border-radius: 10px; color: #253fb5; font-weight: 700; }
.empty-link:hover { background: #edf0ff; }
.empty-link-primary { background: #354fc1; color: #fff; }
.empty-link-primary:hover { background: #253fb5; }
.empty-link:focus-visible { outline: 2px solid #354fc1; outline-offset: 3px; }

@media (max-width: 900px) {
    .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .metric:last-child { grid-column: 1 / -1; }
    .dashboard-content { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 640px) {
    .dashboard { padding: 16px 14px 30px; }
    .overview-campionato { grid-template-columns: minmax(0, 1fr); }
    .hero { grid-template-columns: minmax(0, 1fr); gap: 18px; padding: 22px; }
    .valuation { padding: 15px 0 0; border-top: 1px solid #9faeff60; border-left: 0; }
    .metrics, .players { gap: 9px; }
    .metric { gap: 8px; padding: 12px; }
    .metric dt { font-size: .75rem; }
    .card { padding: 13px; }
}

.hero-fixture { min-height:310px; grid-template-columns:minmax(0,1.05fr) minmax(0,1fr); align-content:center; }
.hero-image,.hero-image img { position:absolute; inset:0; width:100%; height:100%; }
.hero-image { z-index:-1; }
.hero-image img { object-fit:cover; object-position:center 55%; }
.hero-image::after { content:'';position:absolute;inset:0;background:linear-gradient(90deg,#090f23ec 0%,#09142965 43%,#0811289c 65%,#070d20ed 100%); }
.hero-fixture .fixture-details { grid-column:2;grid-row:1 / span 2;padding-left:28px; }
.hero-value { grid-column:1; }
.hero-value .money { font-size:clamp(1.45rem,2.4vw,2.1rem);margin:3px 0; }
.hero-value > p:last-child { display:none; }
.competition-label { display:inline-block;margin:7px 0 9px;padding:4px 9px;border-radius:20px;border:1px solid #ffffff60;background:#ffffff25;font-size:.73rem;font-weight:700; }
.fixture-teams { font-size:clamp(1.4rem,3vw,2.4rem);font-weight:820;line-height:1.13; }
.metric { background:#dce7f3;border-color:#c3d2e6; }
.metric:nth-child(3),.metric:nth-child(5) {background:#d5e0ef;}
.title-card {background:#182d53;border-color:#192e54;color:#f4f7ff;}
.title-card h3 {color:#dbe7fd;}
.title-card .probability-bar {background:#354d77;}
.title-card .probability-bar span {background:#9eafff;}
.player-card {background:#dce2f1;border-color:#c5cfe5;border-left:3px solid #718cc1;}
.talent-card {background:#d9ebe5;border-color:#bcd8ce;border-left:3px solid #4f9c8a;}
.league-banner {
    position:relative;isolation:isolate;overflow:hidden;min-height:180px;
    display:flex;gap:12px;align-items:end;justify-content:space-between;
    padding:17px;border-radius:15px;background:#111e48;color:#fff;
}
.league-banner img { position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:0 56%;z-index:-2; }
.league-banner::after { content:'';position:absolute;inset:0;z-index:-1;background:linear-gradient(90deg,#090f2afa,#090f2abf 44%,#090f2a28 75%); }
.league-rank { display:flex;flex-direction:column;align-items:center;flex-shrink:0;padding:7px 9px;border-radius:10px;border:1px solid #e0f29462;background:#102047e8; }
.league-rank strong {color:#e5f593;font-size:1.5rem;line-height:1.1;}
.league-rank span {font-size:.7rem;}
.league-rank:focus-visible {outline:2px solid #fff;outline-offset:3px;}
@media (max-width:900px) { .league-banner{grid-row:1;min-height:152px;} }
@media (max-width:640px) {
    .hero-fixture{min-height:355px;align-content:space-between;gap:12px;}
    .hero-fixture .fixture-details{grid-column:1;grid-row:3;padding:10px 0 0;border-top:1px solid #ffffff40;}
    .hero-value{grid-row:2;}
    .hero-image::after{background:linear-gradient(180deg,#090f23f0 0%,#09142954 58%,#070d20ec 90%);}
}
</style>
