<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3'; // <--- IMPORTANTE: AGGIUNTO router
import { ref, computed } from 'vue';

const props = defineProps({ players: Array });

// --- COLORI RUOLI ---
const getRoleClass = (role) => {
    if (role === 'P') return 'role-P';
    if (role === 'D') return 'role-D';
    if (role === 'C') return 'role-C';
    if (role === 'A') return 'role-A';
    return '';
};

const singleForm = useForm({ name: '', role: 'D', real_team: '' });
const submitSingle = () => singleForm.post(route('admin.players.store'), { onSuccess: () => singleForm.reset() });

const bulkText = ref('');
const bulkForm = useForm({ players_list: [] });
const bulkError = ref('');
const bulkSummary = ref('');
const processBulkImport = () => {
    bulkError.value = '';
    bulkSummary.value = '';
    bulkForm.clearErrors();
    const results = [];
    for (const [index, rawLine] of bulkText.value.split(/\r?\n/).entries()) {
        const line = rawLine.trim();
        if (!line) continue;

        const separator = ['\t', ';', '|', ','].find(value => line.includes(value));
        const parts = (separator ? line.split(separator) : line.split(/ {2,}/)).map(value => value.trim());
        const [name, rawRole, team, quotation] = parts;
        const role = rawRole?.toUpperCase();
        if (!results.length && name.toLowerCase() === 'nome' && role === 'RUOLO') continue;

        if (parts.length !== 4 || !name || !['P', 'D', 'C', 'A'].includes(role) || !team || !/^\d+$/.test(quotation)) {
            bulkError.value = 'Riga ' + (index + 1) + ': inserisci nome, ruolo (P/D/C/A), squadra e quotazione intera.';
            return;
        }

        results.push({ name, role, team, quotation });
    }

    if (!results.length) {
        bulkError.value = 'Incolla almeno una riga di giocatori.';
        return;
    }

    bulkForm.players_list = results;
    bulkForm.post(route('admin.players.bulk-import'), {
        preserveScroll: true,
        onSuccess: page => {
            bulkText.value = '';
            bulkSummary.value = page.props.flash.message;
        },
        onError: errors => { bulkError.value = Object.values(errors)[0]; },
    });
};

const deletePlayer = (p) => {
    if (confirm(`Eliminare ${p.name}?`)) {
        // Usiamo l'ID del giocatore (p.id)
        router.delete(route('admin.players.destroy', { player: p.id }), {
            preserveScroll: true,
        });
    }
};

const search = ref('');
const filteredPlayers = computed(() => (props.players || []).filter(p => p.name.toLowerCase().includes(search.value.toLowerCase())));
</script>

<template>
    <Head title="Gestione Listone" />
    <AuthenticatedLayout>
        <template #header><h2 class="font-black text-xl uppercase text-gray-800 tracking-tighter">Gestione Listone Mondiale</h2></template>
        
        <div class="py-12 max-w-7xl mx-auto px-4 space-y-10">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- BOX SINGOLO -->
                <div class="bg-white p-6 shadow-xl rounded-2xl border-t-4 border-indigo-600 h-fit">
                    <h3 class="font-black text-xs uppercase mb-4 text-gray-400 tracking-widest">Aggiunta Singola</h3>
                    <form @submit.prevent="submitSingle" class="space-y-4">
                        <input v-model="singleForm.name" type="text" class="w-full rounded-xl border-gray-300" placeholder="Nome" required>
                        <div class="grid grid-cols-2 gap-2">
                            <select v-model="singleForm.role" class="rounded-xl border-gray-300 text-sm"><option value="P">P</option><option value="D">D</option><option value="C">C</option><option value="A">A</option></select>
                            <input v-model="singleForm.real_team" type="text" class="rounded-xl border-gray-300" placeholder="Squadra" required>
                        </div>
                        <button class="w-full bg-indigo-600 text-white py-3 rounded-xl font-black uppercase text-xs shadow-lg">Salva nel Sistema</button>
                    </form>
                </div>

                <!-- BOX EXCEL -->
                <div class="bg-white p-6 shadow-xl rounded-2xl border-t-4 border-green-600 h-fit">
                    <h3 class="font-black text-xs uppercase mb-2 text-green-600 tracking-widest">Sincronizza da elenco incollato</h3>
                    <label for="bulk-list" class="block text-xs text-gray-600 mb-4">Nome | Ruolo | Squadra | Quota</label>
                    <textarea id="bulk-list" v-model="bulkText" :disabled="bulkForm.processing" rows="4" class="w-full rounded-xl border-gray-300 text-xs font-mono bg-gray-50" placeholder="Lautaro Martinez | A | Inter | 42"></textarea>
                    <button type="button" @click="processBulkImport" :disabled="bulkForm.processing" class="mt-4 w-full bg-green-600 text-white py-3 rounded-xl font-black uppercase text-xs shadow-lg disabled:opacity-60">Sincronizza Listone</button>
                    <p v-if="bulkError" role="alert" class="mt-3 text-sm text-red-700">{{ bulkError }}</p>
                    <p v-if="bulkSummary" role="status" class="mt-3 text-sm text-green-800">{{ bulkSummary }}</p>
                </div>
            </div>

            <!-- TABELLA -->
            <div class="bg-white shadow-2xl rounded-3xl overflow-hidden border border-gray-100">
                <div class="p-4 bg-gray-50 border-b flex justify-between items-center px-8">
                    <input v-model="search" type="text" placeholder="Cerca..." class="w-full max-w-sm rounded-xl border-gray-300 text-sm">
                    <span class="text-[10px] font-black text-gray-400 uppercase">Totale: {{ (players || []).length }}</span>
                </div>
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-100 text-[10px] font-black uppercase text-gray-500">
                            <th class="p-6">Ruolo</th>
                            <th class="p-6">Nome / Squadra</th>
                            <th class="p-6 text-center">Quotazione</th>
                            <th class="p-6 text-right">Azione</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in filteredPlayers" :key="p.id" class="border-b hover:bg-gray-50 transition">
                            <td class="p-6 w-20">
                                <span class="font-black px-3 py-1 rounded-lg text-xs" :class="getRoleClass(p.role)">{{ p.role }}</span>
                            </td>
                            <td class="p-6">
                                <p class="font-black uppercase text-sm text-gray-800">{{ p.name }}</p>
                                <p class="text-[10px] text-gray-400 uppercase font-bold">{{ p.real_team }}</p>
                            </td>
                            <td class="p-6 text-center font-mono font-black text-green-600 text-lg">
                                {{ p.quotation }}
                            </td>
                            <td class="p-6 text-right">
                                <button @click="deletePlayer(p)" class="text-red-500 hover:text-red-700 font-black uppercase text-[10px] border border-red-100 px-4 py-2 rounded-xl hover:bg-red-50 transition">Elimina</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.role-P { color: #856404 !important; background-color: #fff3cd !important; }
.role-D { color: #155724 !important; background-color: #d4edda !important; }
.role-C { color: #004085 !important; background-color: #cce5ff !important; }
.role-A { color: #721c24 !important; background-color: #f8d7da !important; }
</style>