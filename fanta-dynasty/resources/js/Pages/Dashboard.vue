<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { competitions, dateLabel, matchLabel } from '@/League/fixtures';

const props = defineProps({
    leagues: { type: Array, default: () => [] },
    myData: Object,
    stats: Object,
    fixtureBanner: Object,
    leaguePosition: Number,
});

const cupCompetitions = ['champions', 'europa', 'coppa'];
const heroLabel = computed(() => {
    const competition = props.fixtureBanner?.main?.competition;
    return cupCompetitions.includes(competition)
        ? competitions[competition].name
        : props.leagues[0]?.name;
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
const fixtureTitle = (fixture) => fixture.is_formula ? fixture.phase.split(' · ')[0] : matchLabel(fixture);
const fixtureRound = (fixture) => fixture.is_formula ? fixture.phase.split(' · ').at(-1) : fixture.phase;
</script>

<template>
    <Head title="Dashboard" />
    <AuthenticatedLayout
        :class="{ 'dashboard-cup': cupCompetitions.includes(fixtureBanner?.main?.competition) }"
        :data-home-competition="fixtureBanner?.main?.competition"
    >
        <main class="dashboard">
            <template v-if="myData">
                <section class="hero" :class="{ 'hero-fixture': fixtureBanner?.main }" aria-labelledby="team-name">
                    <div v-if="fixtureBanner?.main" class="hero-image" aria-hidden="true">
                        <img :src="`/images/competitions/${fixtureBanner.main.competition}.webp`" alt="">
                    </div>
                    <div v-else class="pitch" aria-hidden="true"></div>
                    <div class="min-w-0 hero-team">
                        <p v-if="heroLabel" class="hero-label">{{ heroLabel }}</p>
                        <h1 id="team-name" class="team-name">{{ myData.team_name }}</h1>
                        <div class="desktop-league-details">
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
                    </div>
                    <div :class="fixtureBanner?.main ? 'hero-value' : 'valuation'">
                        <h2 class="hero-label">Valore societario</h2>
                        <p class="money">
                            {{ stats?.valore_societario == null ? '—' : currency.format(stats.valore_societario) }}
                        </p>
                        <p class="text-sm text-indigo-200">Stima del prezzo di vendita</p>
                    </div>
                    <details class="mobile-league-details">
                        <summary>
                            <span class="league-status">Lega attiva</span>
                            <span>Dettagli lega <i class="details-chevron" aria-hidden="true"></i></span>
                        </summary>
                        <p v-if="leagues[0]?.invite_code" class="invite-code">
                            Codice invito <strong>{{ leagues[0].invite_code }}</strong>
                        </p>
                        <Link v-if="stats?.expiringContracts > 0" :href="route('roster.index')" class="contracts-link">
                            {{ stats.expiringContracts }} {{ stats.expiringContracts === 1 ? 'contratto in scadenza' : 'contratti in scadenza' }}
                        </Link>
                        <p v-else-if="stats?.expiringContracts === 0" class="mobile-no-expirations">Nessun contratto in scadenza</p>
                    </details>
                    <div v-if="fixtureBanner?.main" class="fixture-details" :data-competition="fixtureBanner.main.competition">
                        <div class="fixture-heading">
                            <p class="hero-label">{{ fixtureBanner.main.is_formula ? 'Prossimo turno' : 'Prossima partita' }}</p>
                            <span class="competition-label">{{ competitions[fixtureBanner.main.competition].name }}</span>
                        </div>
                        <h2 class="fixture-teams">{{ fixtureTitle(fixtureBanner.main) }}</h2>
                        <p class="fixture-round mt-2 text-sm text-indigo-100">
                            {{ fixtureRound(fixtureBanner.main) }}
                            <template v-if="!fixtureBanner.main.is_formula"> · {{ fixtureBanner.main.home_id === myData.id ? 'In casa' : 'In trasferta' }}</template>
                            <template v-if="fixtureBanner.main.is_formula"> · {{ fixtureBanner.main.series_round }}ª Serie A</template>
                            <template v-if="fixtureBanner.main.match_date"> · {{ dateLabel(fixtureBanner.main.match_date) }}</template>
                        </p>
                        <Link v-if="fixtureBanner.main.competition === 'campionato' && leaguePosition" :href="route('league.standings')" class="fixture-rank mt-3 inline-flex gap-2 text-sm font-bold text-lime-200 underline underline-offset-4">
                            {{ formatRank(leaguePosition) }} in classifica
                        </Link>
                    </div>
                </section>

                <section class="resources" aria-labelledby="resources-title">
                    <h2 id="resources-title" class="mobile-resources-title">Risorse squadra</h2>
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
                                <dd>{{ formatNumber(myData.remaining_budget) }}<span v-if="myData.remaining_budget != null" class="mobile-credits-unit"> cr</span></dd>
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
                </section>

                <div class="dashboard-content" :class="{ 'dashboard-content-single': !fixtureBanner?.league }">
                    <aside v-if="fixtureBanner?.league" class="league-banner" aria-labelledby="league-match-title">
                        <img src="/images/competitions/campionato.webp" alt="">
                        <div>
                            <p class="league-same-day text-xs font-bold text-lime-200">Nello stesso giorno</p>
                            <h2 id="league-match-title" class="mt-1 text-sm font-bold text-indigo-100">Campionato · {{ leagues[0]?.name }}</h2>
                            <p class="mt-1 text-xl font-extrabold tracking-tight">{{ matchLabel(fixtureBanner.league) }}</p>
                            <p class="league-match-round mt-1 text-sm text-indigo-100">
                                {{ fixtureBanner.league.phase }} · {{ fixtureBanner.league.home_id === myData.id ? 'In casa' : 'In trasferta' }}
                            </p>
                        </div>
                        <Link v-if="leaguePosition" :href="route('league.standings')" class="league-rank">
                            <strong>{{ formatRank(leaguePosition) }}</strong>
                            <span>in classifica</span>
                        </Link>
                    </aside>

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
@media (min-width:901px) { .league-banner { grid-column:2; grid-row:1; } }

.resources { display:contents; }
.mobile-league-details, .mobile-resources-title, .mobile-credits-unit { display:none; }

@media (max-width:640px) {
    .dashboard { display:flex; flex-direction:column; gap:10px; padding:12px 12px 24px; }
    .hero, .hero-fixture {
        grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);
        grid-template-rows:auto auto;
        gap:0 8px;
        min-height:0;
        padding:0;
        overflow:visible;
        background:none;
    }
    .hero::before, .hero-image {
        position:absolute;
        inset:0;
        grid-area:1 / 1 / 3 / -1;
        overflow:hidden;
        border-radius:16px;
    }
    .hero::before {
        content:'';
        z-index:-1;
        background:linear-gradient(112deg,#0e1835 12%,#152957 68%,#233d83);
    }
    .hero-image { width:auto; height:auto; z-index:0; }
    .hero-image img { object-position:center 49%; }
    .hero-image::after {
        background:linear-gradient(90deg,#0b142eea 0%,#101b3b76 45%,#102147e1 100%),
            linear-gradient(0deg,#0e1835df 0%,#0e183520 70%);
    }
    .hero-team, .hero-value, .valuation, .mobile-league-details { position:relative; }
    .pitch, .desktop-league-details { display:none; }
    .hero-team { grid-area:1 / 1; padding:14px 0 0 14px; }
    .hero-team .hero-label { font-size:.7rem; }
    .team-name { margin-top:3px; font-size:clamp(1.65rem,8vw,2.25rem); }
    .hero-value, .valuation { grid-area:1 / 2; padding:14px 14px 0 0; border:0; text-align:right; }
    .hero-value .hero-label, .valuation .hero-label { color:#d7e1ff; font-size:.73rem; letter-spacing:0; text-transform:none; }
    .hero-value .money, .valuation .money { margin:3px 0 0; font-size:clamp(1.14rem,5.6vw,1.48rem); }
    .valuation > p:last-child { display:none; }
    .mobile-league-details { display:block; grid-area:2 / 1 / 3 / -1; margin:11px 14px 7px; border-top:1px solid #ffffff2a; }
    .mobile-league-details summary {
        display:flex; justify-content:space-between; align-items:center; gap:8px;
        min-height:36px; cursor:pointer; color:#dbe4ff; font-size:.78rem; font-weight:650; list-style:none;
    }
    .mobile-league-details summary::-webkit-details-marker { display:none; }
    .mobile-league-details summary:focus-visible { outline:2px solid #fff; outline-offset:3px; }
    .mobile-league-details .league-status { padding:0; border:0; background:none; color:#dbe4ff; }
    .mobile-league-details .contracts-link, .mobile-no-expirations { margin:6px 0 3px; font-size:.78rem; }
    .mobile-no-expirations { color:#dbe4ff; }
    .details-chevron { display:inline-block; width:7px; height:7px; margin-left:6px; border:solid currentColor; border-width:0 1.5px 1.5px 0; transform:translateY(-2px) rotate(45deg); }
    details[open] .details-chevron { transform:translateY(2px) rotate(225deg); }

    .hero-fixture .fixture-details {
        grid-area:3 / 1 / 4 / -1; margin-top:10px; padding:10px 12px;
        background:#fff; color:#15233a; border:1px solid #dce4ef;
        border-left:3px solid #96be60; border-radius:14px;
    }
    .fixture-heading { display:flex; justify-content:space-between; align-items:center; gap:6px; flex-wrap:wrap; }
    .fixture-heading .hero-label { color:#445674; font-size:.77rem; letter-spacing:0; text-transform:none; }
    .competition-label { margin:0; padding:2px 6px; border:0; border-radius:5px; background:#edf5e1; color:#365518; }
    .fixture-details[data-competition="champions"] { border-left-color:#5c6ccd; }
    .fixture-details[data-competition="champions"] .competition-label { background:#ececff; color:#3444a0; }
    .fixture-details[data-competition="europa"] { border-left-color:#d9893e; }
    .fixture-details[data-competition="europa"] .competition-label { background:#fff1df; color:#86441b; }
    .fixture-details[data-competition="coppa"] { border-left-color:#c26483; }
    .fixture-details[data-competition="coppa"] .competition-label { background:#fcebf0; color:#8b2b4e; }
    .fixture-teams { margin:4px 0; font-size:1.1rem; overflow-wrap:anywhere; }
    .fixture-round, .fixture-rank { margin:0; font-size:.77rem; }
    .fixture-round { display:inline; color:#52647a; }
    .fixture-rank { margin-left:8px; color:#345718; white-space:nowrap; }

    .dashboard-content { display:contents; }
    .league-banner { order:1; min-height:0; padding:8px 11px; align-items:center; border-radius:10px; }
    .league-banner h2 { margin:0; font-size:.72rem; }
    .league-banner h2 + p { margin:2px 0 0; font-size:.88rem; overflow-wrap:anywhere; }
    .league-banner .league-same-day, .league-banner .league-match-round { display:none; }
    .league-rank { flex-direction:row; gap:3px; padding:4px 6px; }
    .league-rank strong { font-size:1rem; }

    .resources {
        order:2; display:block; padding:10px 12px; border:1px solid #dce4ef;
        border-radius:14px; background:#fff;
    }
    .mobile-resources-title { display:block; margin-bottom:7px; font-size:1rem; font-weight:790; }
    .metrics { grid-template-columns:repeat(6,minmax(0,1fr)); gap:5px; margin:0; }
    .metric, .metric:last-child {
        grid-column:span 2; min-width:0; padding:7px; border:0;
        border-radius:8px; background:#edf2fa;
    }
    .metric:nth-child(n + 3) { grid-row:1; }
    .metric:nth-child(-n + 2) { grid-row:2; grid-column:span 3; background:none; padding:3px 3px 0; border-radius:0; }
    .metric:nth-child(2) { border-left:1px solid #dce4ef; padding-left:8px; }
    .metric:nth-child(-n + 2) > div { width:100%; display:flex; justify-content:space-between; align-items:center; gap:3px; }
    .metric:nth-child(-n + 2) dd { font-size:.9rem; }
    .metric:nth-child(3), .metric:nth-child(5) { background:#edf2fa; }
    .metric-icon { display:none; }
    .metric dt { color:#415672; font-size:.73rem; line-height:1.15; }
    .metric dd { margin-top:2px; font-size:clamp(1rem,5.2vw,1.28rem); overflow-wrap:anywhere; }
    .mobile-credits-unit { display:inline; font-size:.75rem; }

    .overview, .overview-campionato { order:3; display:flex; flex-direction:column; gap:9px; }
    .overview > .section-title { position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%); }
    .players, .overview-campionato .players { display:grid; gap:8px; }
    .card.player-card, .card.talent-card { padding:9px 10px; }
    .player-card h3, .talent-card h3 { font-size:.73rem; }
    .age-label { display:none; }
    .player-name { margin:3px 0; font-size:1.05rem; }
    .player-values { font-size:.75rem; gap:5px; }
    .card.title-card { padding:9px 12px; }
    .title-card h3 { font-size:.8rem; }
    .title-card p { font-size:1rem; line-height:1.35; }
    .title-card .probability-bar { margin-top:5px; height:5px; }
}

.dashboard-cup[data-home-competition="champions"] {
    --home-light: #17345e;
    --home-dark: #07152d;
    --home-surface: #dce7f8;
    --home-border: #b8cdea;
    --home-ink: #11274b;
    --home-accent: #a9c8ff;
}

.dashboard-cup[data-home-competition="europa"] {
    --home-light: #a04720;
    --home-dark: #391a12;
    --home-surface: #f9e3ce;
    --home-border: #efc29c;
    --home-ink: #4b2519;
    --home-accent: #ffcb9c;
}

.dashboard-cup[data-home-competition="coppa"] {
    --home-light: #74273e;
    --home-dark: #2d101f;
    --home-surface: #f4dce2;
    --home-border: #e7b5c3;
    --home-ink: #502138;
    --home-accent: #ffc0d0;
}

.dashboard-cup {
    position: relative;
    isolation: isolate;
    background: linear-gradient(145deg, var(--home-light), var(--home-dark) 92%);
}

.dashboard-cup::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    background: url('/images/football-pitches.webp') repeat center top / 624px 424px;
    filter: invert(1) brightness(2.5);
    mix-blend-mode: screen;
    opacity: .65;
}

.dashboard-cup .section-title { color: #fff; }

.dashboard-cup .metric,
.dashboard-cup .player-card,
.dashboard-cup .talent-card {
    border-color: var(--home-border);
    color: var(--home-ink);
}

.dashboard-cup .player-card,
.dashboard-cup .talent-card {
    background-color: var(--home-surface);
    border-left-color: var(--home-light);
}

.dashboard-cup .metric dt,
.dashboard-cup .player-card h3,
.dashboard-cup .talent-card h3 { color: var(--home-ink); }

.dashboard-cup .title-card {
    background-color: var(--home-dark);
    border-color: var(--home-light);
}
.dashboard-cup .title-card .probability-bar span { background: var(--home-accent); }

@media (min-width: 641px) {
    .dashboard-cup .metric { background-color: var(--home-surface); }
}

@media (max-width: 640px) {
    .dashboard-cup .resources,
    .dashboard-cup .hero-fixture .fixture-details {
        background-color: var(--home-surface);
        color: var(--home-ink);
    }

    .dashboard-cup .resources { border-color: var(--home-border); }
    .dashboard-cup .metric:nth-child(n + 3) { background-color: var(--home-border); }
}
</style>
