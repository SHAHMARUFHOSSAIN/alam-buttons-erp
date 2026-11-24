<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CircleDot } from 'lucide-vue-next';
</script>

<template>
    <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-[#f5f6fa] px-4 py-10">
        <div class="pointer-events-none absolute inset-0 bg-grid-light bg-[size:32px_32px] opacity-60" />
        <div class="pointer-events-none absolute -left-32 -top-32 h-96 w-96 rounded-full bg-brand-200/40 blur-3xl" />
        <div class="pointer-events-none absolute -bottom-40 -right-32 h-96 w-96 rounded-full bg-violet-200/40 blur-3xl" />

        <div class="relative w-full sm:max-w-md">
            <Link :href="route('login')" class="mb-6 flex items-center justify-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-gradient shadow-glow">
                    <CircleDot class="h-5 w-5 text-white" />
                </span>
                <span class="text-left">
                    <span class="block text-sm font-bold tracking-tight text-slate-900">Alam Buttons Ltd.</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Manufacturing ERP</span>
                </span>
            </Link>

            <div class="animate-fade-up rounded-2xl border border-slate-200/70 bg-white p-6 shadow-lift sm:p-8">
                <slot />
            </div>

            <p class="mt-6 text-center text-[11px] text-slate-400">
                Alam Buttons Ltd. · 1 GG = 1,728 pcs · 1 Gross = 144 pcs
            </p>
        </div>
    </div>
</template>
