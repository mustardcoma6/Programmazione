<script setup>
import { ref, computed } from 'vue';
import NavLink from '@/Components/NavLink.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
const openSocieta = ref(false);
const openLega = ref(false);
const openTrasferimenti = ref(false);

const page = usePage();
const user = page.props.auth.user;
const leagues = computed(() => page.props.leagues || []);
const isDashboard = computed(() => page.component === 'Dashboard');
const competitionTheme = computed(() => {
    const competition = isDashboard.value
        ? page.props.fixtureBanner?.main?.competition
        : page.props.competitionTheme;
    return ['champions', 'europa', 'coppa'].includes(competition) ? competition : undefined;
});
const hasLeague = computed(() => leagues.value.length > 0);
const isAdmin = computed(() => hasLeague.value && leagues.value[0]?.admin_id === user.id);

const societaLinks = [
    { name: 'roster.finances', label: 'Finanze' },
    { name: 'roster.index', label: 'La mia rosa' },
    { name: 'roster.primavera', label: 'Primavera' },
    { name: 'societa.trophies', label: 'Sala trofei' },
];

const legaLinks = [
    { name: 'league.calendar', label: 'Calendario' },
    { name: 'league.standings', label: 'Classifica' },
    { name: 'league.ranking', label: 'Ranking' },
    { name: 'teams.index', label: 'Rose Avversarie' },
    { name: 'players.index', label: 'Svincolati' },
];

const trasferimentiLinks = [
    { name: 'market.auctions', label: 'Aste e Scambi' },
    { name: 'market.history', label: 'Cronologia' },
];

const gestioneLinks = [
    { name: 'societa.index', label: 'Anagrafe' },
    { name: 'market.sessions', label: 'Calciomercato' },
    { name: 'admin.credits', label: 'Gestione Budget' },
    { name: 'admin.calendar.edit', label: 'Gestione Calendario' },
    { name: 'admin.campionato.edit', label: 'Gestione Campionato' },
    { name: 'admin.finances', label: 'Gestione Finanze' },
    { name: 'admin.players', label: 'Gestione Listone' },
    { name: 'admin.primavera', label: 'Gestione Primavera' },
    { name: 'admin.rankings.edit', label: 'Gestione Ranking' },
    { name: 'admin.rosters', label: 'Gestione Rose' },
    { name: 'admin.trophies.edit', label: 'Gestione Trofei' },
];
</script>

<template>
    <div
        class="min-h-screen font-sans"
        :class="{ 'competition-theme': competitionTheme }"
        :data-competition-theme="competitionTheme"
    >
        <nav class="bg-white border-b border-gray-200 shadow-sm sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex items-center">
                        <Link :href="route('dashboard')" class="text-2xl font-black text-blue-600 italic mr-8">FANTAgest</Link>
                        <div class="hidden sm:flex sm:items-center sm:space-x-10 h-full">
                            <NavLink :href="route('dashboard')" :active="route().current('dashboard')">HOME</NavLink>
                            <template v-if="hasLeague">
                                <Dropdown align="left" width="48">
                                    <template #trigger><button class="text-sm font-bold uppercase text-gray-500 h-16">Società ▼</button></template>
                                    <template #content>
                                        <DropdownLink v-for="item in societaLinks" :key="item.name" :href="route(item.name)">
                                            {{ item.label }}
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                                <Dropdown align="left" width="48">
                                    <template #trigger><button class="text-sm font-bold uppercase text-gray-500 h-16">Lega ▼</button></template>
                                    <template #content>
                                        <DropdownLink v-for="item in legaLinks" :key="item.name" :href="route(item.name)">
                                            {{ item.label }}
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                                <Dropdown align="left" width="48">
                                    <template #trigger><button class="text-sm font-bold uppercase text-gray-500 h-16">Trasferimenti ▼</button></template>
                                    <template #content>
                                        <DropdownLink v-for="item in trasferimentiLinks" :key="item.name" :href="route(item.name)">
                                            {{ item.label }}
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </template>
                            <NavLink :href="route('history.index')" :active="route().current('history.index')">STORIA</NavLink>
                        </div>
                    </div>
                    <div class="flex items-center space-x-6">
                        <div v-if="isAdmin" class="hidden sm:flex items-center">
                            <Dropdown align="right" width="48">
                                <template #trigger><button class="bg-red-50 text-red-600 px-4 py-2 rounded-xl text-[10px] font-black uppercase">⚙️ Gestione</button></template>
                                <template #content>
                                    <DropdownLink v-for="item in gestioneLinks" :key="item.name" :href="route(item.name)">
                                        {{ item.label }}
                                    </DropdownLink>
                                </template>
                            </Dropdown>
                        </div>
                        <div class="hidden sm:flex sm:items-center"><Dropdown align="right" width="48"><template #trigger><button class="uppercase font-bold text-xs text-gray-500">{{ user.name }} ▼</button></template><template #content><DropdownLink :href="route('logout')" method="post" as="button">Esci</DropdownLink><DropdownLink :href="route('profile.edit')">Profilo</DropdownLink></template></Dropdown></div>
                        <div class="-me-2 flex items-center sm:hidden"><button @click="showingNavigationDropdown = !showingNavigationDropdown" class="p-2 rounded-md text-gray-400"><svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24"><path :class="{'hidden': showingNavigationDropdown, 'inline-flex': !showingNavigationDropdown }" d="M4 6h16M4 12h16M4 18h16" /><path :class="{'hidden': !showingNavigationDropdown, 'inline-flex': showingNavigationDropdown }" d="M6 18L18 6M6 6l18 18" /></svg></button></div>
                    </div>
                </div>
            </div>
            <!-- MOBILE MENU (Corretto e Completo) -->
            <div :class="{'block': showingNavigationDropdown, 'hidden': !showingNavigationDropdown}" class="sm:hidden bg-white border-t border-gray-100 shadow-2xl overflow-y-auto max-h-[90vh]">
                <div class="pt-2 pb-3 space-y-1">
                    <ResponsiveNavLink :href="route('dashboard')" :active="route().current('dashboard')">HOME</ResponsiveNavLink>
                    
                    <template v-if="hasLeague">
                        <!-- TENDINA SOCIETÀ -->
                        <button @click="openSocieta = !openSocieta" class="w-full text-left pl-3 pr-4 py-2 font-bold text-gray-600 uppercase flex justify-between items-center">
                            SOCIETÀ 
                            <svg class="h-4 w-4 transform transition-transform" :class="{'rotate-180': openSocieta}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M19 9l-7 7-7-7" /></svg>
                        </button>
                        <div v-show="openSocieta" class="bg-gray-50 pl-4">
                            <ResponsiveNavLink v-for="item in societaLinks" :key="item.name" :href="route(item.name)" :active="route().current(item.name)">
                                {{ item.label }}
                            </ResponsiveNavLink>
                        </div>

                        <!-- TENDINA LEGA -->
                        <button @click="openLega = !openLega" class="w-full text-left pl-3 pr-4 py-2 font-bold text-gray-600 uppercase flex justify-between items-center">
                            LEGA 
                            <svg class="h-4 w-4 transform transition-transform" :class="{'rotate-180': openLega}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M19 9l-7 7-7-7" /></svg>
                        </button>
                        <div v-show="openLega" class="bg-gray-50 pl-4">
                            <ResponsiveNavLink v-for="item in legaLinks" :key="item.name" :href="route(item.name)" :active="route().current(item.name)">
                                {{ item.label }}
                            </ResponsiveNavLink>
                        </div>

                        <!-- TENDINA TRASFERIMENTI -->
                        <button @click="openTrasferimenti = !openTrasferimenti" class="w-full text-left pl-3 pr-4 py-2 font-bold text-gray-600 uppercase flex justify-between items-center">
                            TRASFERIMENTI
                            <svg class="h-4 w-4 transform transition-transform" :class="{'rotate-180': openTrasferimenti}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M19 9l-7 7-7-7" /></svg>
                        </button>
                        <div v-show="openTrasferimenti" class="bg-gray-50 pl-4">
                            <ResponsiveNavLink v-for="item in trasferimentiLinks" :key="item.name" :href="route(item.name)" :active="route().current(item.name)">
                                {{ item.label }}
                            </ResponsiveNavLink>
                        </div>
                    </template>

                    <ResponsiveNavLink :href="route('history.index')" :active="route().current('history.index')">STORIA</ResponsiveNavLink>

                    <!-- SEZIONE ADMIN (Solo se l'utente è Admin) -->
                    <div v-if="isAdmin" class="border-t border-red-100 mt-4 pt-4">
                        <div class="pl-3 pr-4 py-2 text-xs font-black text-red-500 uppercase">Gestione Lega</div>
                        <ResponsiveNavLink v-for="item in gestioneLinks" :key="item.name" :href="route(item.name)" :active="route().current(item.name)">
                            {{ item.label }}
                        </ResponsiveNavLink>
                    </div>

                    <!-- SEZIONE UTENTE (Profilo ed Esci) -->
                    <div class="border-t border-gray-200 mt-4 pt-4 pb-1">
                        <div class="pl-3 pr-4 py-2 text-xs font-black text-gray-400 uppercase">{{ user.name }}</div>
                        <ResponsiveNavLink :href="route('logout')" method="post" as="button">Esci</ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('profile.edit')">Profilo</ResponsiveNavLink>
                    </div>
                </div>
            </div>
        </nav>
        <main :class="{ 'competition-theme-content': competitionTheme && !isDashboard }">
            <slot />
        </main>
    </div>
</template>
