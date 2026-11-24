<script setup lang="ts">
import { computed, type Component } from 'vue';

const props = defineProps<{
    label: string;
    value: string | number;
    hint?: string;
    tone?: 'default' | 'success' | 'warning' | 'danger';
    icon?: Component;
    trend?: string;
}>();

const tones: Record<string, { text: string; bar: string; glow: string; tile: string }> = {
    default: { text: 'text-slate-900', bar: 'from-brand-500 to-violet-500', glow: 'bg-brand-500/15', tile: 'bg-brand-50 text-brand-600' },
    success: { text: 'text-emerald-600', bar: 'from-emerald-500 to-teal-500', glow: 'bg-emerald-500/15', tile: 'bg-emerald-50 text-emerald-600' },
    warning: { text: 'text-amber-600', bar: 'from-amber-500 to-orange-500', glow: 'bg-amber-500/15', tile: 'bg-amber-50 text-amber-600' },
    danger: { text: 'text-rose-600', bar: 'from-rose-500 to-pink-500', glow: 'bg-rose-500/15', tile: 'bg-rose-50 text-rose-600' },
};

const tone = computed(() => tones[props.tone ?? 'default']);
</script>

<template>
    <div
        class="group relative overflow-hidden rounded-2xl border border-slate-200/70 bg-white p-4 shadow-card transition duration-300 ease-premium hover:-translate-y-1 hover:border-slate-300/80 hover:shadow-lift"
    >
        <div class="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full blur-2xl transition duration-500 group-hover:scale-125" :class="tone.glow" />
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-white to-transparent" />

        <div class="relative flex items-start justify-between gap-2">
            <p class="text-[10px] font-semibold uppercase leading-4 tracking-[0.14em] text-slate-400">{{ label }}</p>
            <span v-if="icon" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset ring-black/5" :class="tone.tile">
                <component :is="icon" class="h-4 w-4" />
            </span>
            <span v-else class="mt-1.5 h-1.5 w-1.5 rounded-full bg-slate-200 transition duration-300 group-hover:bg-brand-400" />
        </div>

        <div class="relative mt-2 flex items-end justify-between gap-2">
            <p class="erp-stat-value" :class="tone.text">{{ value }}</p>
            <span
                v-if="trend"
                class="mb-0.5 inline-flex items-center gap-1 rounded-full bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-500 ring-1 ring-inset ring-slate-200/70"
            >
                {{ trend }}
            </span>
        </div>

        <p v-if="hint" class="relative mt-2 text-[11px] leading-4 text-slate-400">{{ hint }}</p>

        <div class="relative mt-3 h-1 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full w-2/3 rounded-full bg-gradient-to-r transition-all duration-500 group-hover:w-full" :class="tone.bar" />
        </div>
    </div>
</template>
