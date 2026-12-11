<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';

defineProps({
    ranking: Array,
    lastUpdate: String
});

const user = usePage().props.auth.user;

const isMe = (team) => team.user_id === user.id;
const movementLabel = (movement) => {
    const places = Math.abs(movement);
    return `${movement > 0 ? 'Salita' : 'Scesa'} di ${places} ${places === 1 ? 'posizione' : 'posizioni'}`;
};
</script>

<template>
    <Head title="Ranking storico" />
    <AuthenticatedLayout>
        <div class="ranking-page py-12 max-w-4xl mx-auto px-4">
            <h1 class="mb-4 text-2xl font-extrabold text-slate-900">Ranking storico</h1>
            <p v-if="!ranking.length" class="rounded-xl border bg-white p-4 text-sm text-slate-600">Non ci sono ancora squadre in classifica.</p>
            <div v-else class="ranking-panel bg-white shadow-2xl rounded-[2rem] overflow-x-auto border border-gray-100">
                <table class="ranking-table w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-900 text-white text-[10px] font-black uppercase tracking-[0.2em]">
                            <th class="p-6" scope="col">
                                <span class="sr-only sm:not-sr-only">Posizione</span>
                                <span class="sm:hidden" aria-hidden="true">Pos.</span>
                            </th>
                            <th class="p-6" scope="col">Squadra</th>
                            <th class="p-6 text-right" scope="col">Punti<span class="hidden sm:inline"> totali</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(pres, index) in ranking" :key="pres.id"
                            class="border-b last:border-0 transition-all duration-300"
                            :class="isMe(pres) ? 'bg-indigo-600 text-white shadow-lg z-10 relative' : 'hover:bg-gray-50 text-gray-800'">
                            
                            <!-- POSIZIONE -->
                            <td class="p-6 w-24">
                                <div class="flex items-center gap-2">
                                    <div
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl text-lg font-black"
                                        :class="isMe(pres) ? 'bg-white text-indigo-600' : (index < 3 ? 'bg-yellow-400 text-yellow-900' : 'bg-gray-100 text-gray-400')"
                                    >
                                        {{ pres.position }}
                                    </div>
                                    <span
                                        v-if="pres.movement"
                                        class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-sm font-bold"
                                        :class="pres.movement > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                        :title="movementLabel(pres.movement)"
                                    >
                                        <span aria-hidden="true">{{ pres.movement > 0 ? '↑' : '↓' }}</span>
                                        <span class="sr-only">{{ movementLabel(pres.movement) }}</span>
                                    </span>
                                </div>
                            </td>

                            <!-- NOME PRESIDENTE -->
                            <td class="p-6">
                                <span class="font-black uppercase text-sm tracking-tight" :class="isMe(pres) ? 'text-white' : 'text-gray-900'">
                                    {{ pres.name }}
                                    <span v-if="isMe(pres)" class="ranking-your-team ml-2 text-[8px] bg-white/20 px-2 py-0.5 rounded-full border border-white/30">Il tuo club</span>
                                </span>
                            </td>

                            <!-- PUNTI -->
                            <td class="p-6 text-right">
                                <span class="font-mono font-black text-3xl" :class="isMe(pres) ? 'text-white' : (pres.points > 0 ? 'text-blue-600' : 'text-gray-200')">
                                    {{ pres.points }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- DATA ULTIMO AGGIORNAMENTO -->
            <div class="mt-8 flex flex-col items-center">
                <div class="h-1 w-20 bg-gray-200 rounded-full mb-4"></div>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">
                    Situazione al <span class="text-gray-600">{{ lastUpdate }}</span>
                </p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@media (max-width: 639px) {
    .ranking-page { padding: 18px 12px 24px; }
    .ranking-page > h1 { margin-bottom: 12px; font-size: 1.35rem; }
    .ranking-panel { border-color: #dce4ef; border-radius: 14px; box-shadow: none; }
    .ranking-table { table-layout: fixed; }
    .ranking-table thead tr { background: #162957; font-size: .73rem; letter-spacing: .035em; text-transform: none; }
    .ranking-table th, .ranking-table td { padding: 8px 10px; }
    .ranking-table th:first-child { width: 4.7rem; }
    .ranking-table th:last-child { width: 4.1rem; }
    .ranking-table tbody tr { height: 45px; border-color: #e8edf5; }
    .ranking-table tbody tr.bg-indigo-600 { background: #edf1ff; color: #172b58; box-shadow: inset 3px 0 #5369d2; }
    .ranking-table td:first-child > div { gap: 4px; }
    .ranking-table td:first-child .rounded-2xl {
        width: 28px; height: 28px; border-radius: 7px; font-size: .83rem;
        background: #edf2fa; color: #314874;
    }
    .ranking-table td:first-child .bg-yellow-400 { background: #fff1d2; color: #76520d; }
    .ranking-table td:first-child [title] { width: 19px; height: 19px; font-size: .78rem; }
    .ranking-table td:nth-child(2) > span { display: block; color: inherit; font-size: .86rem; line-height: 1.2; overflow-wrap: anywhere; }
    .ranking-your-team {
        display: table; width: max-content; margin: 3px 0 0; padding: 2px 6px;
        border: 0; background: #dbe4ff; color: #2a4181;
        font-size: .64rem; line-height: 1.16; text-transform: none; white-space: nowrap;
    }
    .ranking-table td:last-child > span {
        font-family: inherit; font-size: 1.12rem; line-height: 1.15;
        color: #234b9a; font-variant-numeric: tabular-nums; overflow-wrap: anywhere;
    }
}
</style>
