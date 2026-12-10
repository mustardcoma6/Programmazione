<script setup>
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Fantagest | Gestione della lega di fantacalcio">
        <meta
            head-key="description"
            name="description"
            content="Fantagest è il portale per gestire la tua lega di fantacalcio, consultare la rosa e seguire classifica, mercato e finanze."
        />
    </Head>

    <main class="flex min-h-screen items-center bg-slate-100 px-5 py-12 sm:px-8">
        <section
            aria-labelledby="fantagest-title"
            class="mx-auto w-full max-w-4xl rounded-3xl border-b-8 border-indigo-700 bg-indigo-950 px-7 py-12 text-white shadow-xl sm:px-16 sm:py-20"
        >
            <h1 id="fantagest-title" class="text-5xl font-black italic tracking-tight sm:text-7xl">
                FANTAgest
            </h1>
            <p class="mt-5 text-xl font-bold text-indigo-100 sm:text-2xl">
                La tua lega di fantacalcio
            </p>
            <p class="mt-3 max-w-lg text-base leading-relaxed text-indigo-200">
                Gestisci rosa e formazione, segui il calciomercato e consulta classifica e finanze della tua società.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <Link
                    :href="$page.props.auth?.user ? route('dashboard', undefined, false) : route('login', undefined, false)"
                    class="inline-flex rounded-xl bg-indigo-100 px-6 py-3 font-bold text-indigo-950 transition hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                >
                    {{ $page.props.auth?.user ? 'Vai alla dashboard' : 'Accedi' }}
                </Link>
                <a
                    :href="route('leagues.create', undefined, false)"
                    class="inline-flex rounded-xl border border-indigo-300 px-6 py-3 font-bold text-white transition hover:bg-indigo-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                >
                    Crea lega
                </a>
            </div>
        </section>
    </main>
</template>
