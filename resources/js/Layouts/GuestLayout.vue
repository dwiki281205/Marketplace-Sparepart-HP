<script setup>
import { provide } from 'vue';
import { Link } from '@inertiajs/vue3';

provide('isDarkTheme', true);
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-900 px-4 py-8 text-slate-100 antialiased">
        <!-- Branding RePart -->
        <div class="flex flex-col items-center">
            <Link href="/" class="group flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-tr from-indigo-600 to-blue-500 shadow-lg shadow-indigo-600/30 transition-transform group-hover:scale-105">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7" />
                        <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8" />
                        <path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4" />
                        <path d="M2 7h20" />
                    </svg>
                </div>
                <div>
                    <span class="block text-2xl font-black leading-tight tracking-tight text-white transition-colors group-hover:text-indigo-300">
                        RePart
                    </span>
                    <span class="block text-xs font-semibold uppercase tracking-wider text-indigo-400">
                        Suku Cadang HP Lokal
                    </span>
                </div>
            </Link>
        </div>

        <!-- Card Form -->
        <div class="mt-6 w-full max-w-md overflow-hidden rounded-2xl border border-slate-700 bg-slate-800 px-6 py-7 shadow-xl sm:px-8">
            <slot />
        </div>

        <!-- Kembali ke Katalog -->
        <Link
            href="/"
            class="mt-6 inline-flex items-center gap-1.5 text-sm font-medium text-slate-400 transition-colors hover:text-indigo-400"
        >
            <span>&larr; Kembali ke Katalog</span>
        </Link>
    </div>
</template>
