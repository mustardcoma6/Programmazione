<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { trophyCompetitions, trophyName, trophySeason } from '@/League/trophies';
import '../../../css/societa.css';

const props = defineProps({ leagueName: String, teamName: String, trophies: Array });
const counts = computed(() => props.trophies.reduce((totals, item) => {
    totals[item.competition] = (totals[item.competition] ?? 0) + 1;
    return totals;
}, {}));
const competition = ref(trophyCompetitions.find(key => counts.value[key]) ?? 'campionato');
const visible = computed(() => props.trophies.filter(item => !competition.value || item.competition === competition.value));
const activeTrophy = ref('');
</script>

<template>
    <Head title="Sala trofei" />
    <AuthenticatedLayout class="trophy-room-layout">
        <div class="societa-page">
            <section class="societa-hero trophy-hero" aria-labelledby="trophy-room-title">
                <div>
                    <p class="societa-team">{{ teamName }} · {{ leagueName }}</p>
                    <h1 id="trophy-room-title">Sala trofei</h1>
                </div>
                <div v-if="trophies.length" class="trophy-shelf" role="group" aria-label="Coppe vinte">
                    <template v-for="key in trophyCompetitions" :key="key">
                        <button
                            v-if="counts[key]"
                            type="button" class="trophy-icon"
                            :aria-label="`${trophyName(key)}, ${counts[key]} ${counts[key] === 1 ? 'titolo' : 'titoli'}`"
                            :aria-expanded="activeTrophy === key"
                            @click="activeTrophy = activeTrophy === key ? '' : key"
                            @blur="activeTrophy = ''" @keydown.esc="activeTrophy = ''"
                        >
                            <svg viewBox="0 0 64 72" aria-hidden="true" focusable="false"><use :href="`/images/trofei.svg#cup-${key}`" /></svg>
                            <span v-if="counts[key] > 1" class="trophy-times" aria-hidden="true">×{{ counts[key] }}</span>
                            <span class="trophy-tip" aria-hidden="true">{{ trophyName(key) }}</span>
                        </button>
                    </template>
                </div>
            </section>

            <section v-if="trophies.length" class="trophy-gallery-panel" aria-labelledby="trophy-gallery-title">
                <div class="trophy-gallery-header">
                    <h2 id="trophy-gallery-title">Albo d’oro</h2>
                    <label class="text-sm font-bold text-slate-600">Competizione
                        <select v-model="competition" class="ml-1 rounded-lg border-slate-300 text-sm">
                            <option value="">Tutte le competizioni</option>
                            <option v-for="key in trophyCompetitions" :key="key" :value="key">{{ trophyName(key) }}</option>
                        </select>
                    </label>
                </div>
                <div v-if="visible.length" class="trophy-gallery" aria-live="polite">
                    <figure v-for="item in visible" :key="item.id" class="trophy-card" :data-competition="item.competition">
                        <div class="trophy-display">
                            <svg viewBox="0 0 64 72" aria-hidden="true" focusable="false">
                                <use :href="`/images/trofei.svg#cup-${item.competition}`" />
                            </svg>
                        </div>
                        <figcaption>
                            {{ trophySeason(item.season) }}
                            <small v-if="!competition">{{ trophyName(item.competition) }}</small>
                        </figcaption>
                    </figure>
                </div>
                <p v-else class="societa-empty" role="status">Nessun titolo per questa competizione.</p>
            </section>
            <p v-else class="trophy-empty">Padre tempo, opera in silenzio...</p>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.trophy-room-layout {
    background: linear-gradient(90deg, #040811ad, #0913231c 50%, #040811ad),
        #080e19 url('/images/trophy-room.webp') center top / cover no-repeat;
}
.trophy-room-layout.competition-theme {
    background-image:
        linear-gradient(145deg, color-mix(in srgb, var(--home-light) 60%, transparent),
            color-mix(in srgb, var(--home-dark) 67%, transparent) 92%),
        linear-gradient(90deg, #040811ad, #0913231c 50%, #040811ad),
        url('/images/trophy-room.webp');
}
.trophy-room-layout::before { display:none; }
.trophy-room-layout :deep(.competition-theme-content) {
    width:100%; max-width:none; margin:0; border:0; background:transparent;
}
.trophy-room-layout .societa-page { padding-bottom:56px; }
.trophy-hero {
    display:flex; justify-content:space-between; overflow:visible;
    background:#101a2cde; border:1px solid #8da1c576;
}
.trophy-hero::after { display:none; }
.trophy-shelf { display:flex; justify-content:flex-end; gap:12px; }
.trophy-icon { position:relative; flex-shrink:0; display:grid; place-items:center; width:76px; height:76px; border-radius:11px; }
.trophy-icon:hover, .trophy-icon[aria-expanded='true'] { background:#ffffff18; }
.trophy-icon svg { width:63px; height:68px; filter:drop-shadow(0 5px 8px #03081679); }
.trophy-times {
    position:absolute; bottom:2px; right:0; border-radius:8px; padding:2px 6px;
    background:#eff3ff; color:#20376a; font-size:.75rem; font-weight:800;
}
.trophy-tip {
    position:absolute; z-index:3; top:calc(100% + 1px); right:0; visibility:hidden;
    padding:4px 7px; border-radius:5px; background:#fff; color:#15254d; box-shadow:0 3px 8px #050d2b45;
    font-size:.73rem; font-weight:750; white-space:nowrap; pointer-events:none;
}
.trophy-icon:hover .trophy-tip, .trophy-icon:focus-visible .trophy-tip, .trophy-icon[aria-expanded='true'] .trophy-tip { visibility:visible; }
.trophy-gallery-panel {
    margin-top:clamp(28px, 7vw, 105px); border:1px solid #8da1c576;
    border-radius:14px; background:#0b1528d9; color:#f4f7ff;
}
.trophy-gallery-header { display:flex; align-items:center; flex-wrap:wrap; justify-content:space-between; gap:8px; padding:13px 15px; }
.trophy-gallery-header label { color:#d5e0f6; }
.trophy-gallery-header select { color:#152641; background:#e8effb; }
.trophy-gallery { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:13px; padding:2px 15px 16px; }
.trophy-card { text-align:center; overflow:hidden; border:1px solid var(--trophy-edge); border-radius:11px; }
.trophy-card[data-competition='campionato'] { --trophy-edge:#dbe5cc; }
.trophy-card[data-competition='coppa'] { --trophy-edge:#edcfda; }
.trophy-card[data-competition='champions'] { --trophy-edge:#d7def6; }
.trophy-card[data-competition='europa'] { --trophy-edge:#efd9be; }
.trophy-display { display:grid; place-items:center; min-height:130px; background:radial-gradient(ellipse at 50% 70%, #344966, #182740 76%); }
.trophy-display svg { width:74px; height:86px; filter:drop-shadow(0 6px 6px #20365738); }
figcaption { padding:9px; background:#182740; color:#f4f7ff; font-weight:780; }
figcaption small { display:block; font-size:.75rem; font-weight:650; }
.trophy-gallery-panel .societa-empty { color:#d5e0f6; }
.trophy-empty { margin:20px auto 0; padding:56px 10px; text-align:center; color:#f1e4ce; font-size:clamp(1.05rem,3vw,1.35rem); font-style:italic; text-shadow:0 2px 6px #000; }

@media (max-width:640px) {
    .trophy-gallery-panel { margin-top:32px; }
    .trophy-hero { flex-direction:column; align-items:flex-start; gap:6px; }
    .trophy-shelf { justify-content:flex-start; flex-wrap:wrap; gap:3px; }
    .trophy-icon { width:60px; height:62px; }
    .trophy-icon svg { width:50px; height:55px; }
    .trophy-tip { right:auto; left:0; }
    .trophy-gallery { grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px; padding-inline:12px; }
    .trophy-gallery-header select { max-width:100%; }
}
</style>
