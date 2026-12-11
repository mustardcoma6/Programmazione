<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import CalendarImport from './CalendarImport.vue';
import CupSettings from './CupSettings.vue';

defineProps({ teams: Array, cupSettings: Object, cups: Object, scores: Array });
</script>

<template>
    <Head title="Gestione Calendario" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-bold text-slate-900">Gestione Calendario</h1>
        </template>

        <main class="mx-auto max-w-6xl space-y-5 px-4 py-8">
            <CalendarImport />
            <CupSettings :teams="teams" :cup-settings="cupSettings" :cups="cups" :scores="scores" />
        </main>
    </AuthenticatedLayout>
</template>
