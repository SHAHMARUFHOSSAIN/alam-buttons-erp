<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ status: string | null | undefined }>();

const map: Record<string, { pill: string; dot: string }> = {
    draft: { pill: 'bg-slate-50 text-slate-600 ring-slate-200', dot: 'bg-slate-400' },
    pending: { pill: 'bg-amber-50 text-amber-700 ring-amber-200', dot: 'bg-amber-500' },
    planned: { pill: 'bg-slate-50 text-slate-600 ring-slate-200', dot: 'bg-slate-400' },
    confirmed: { pill: 'bg-sky-50 text-sky-700 ring-sky-200', dot: 'bg-sky-500' },
    in_production: { pill: 'bg-indigo-50 text-indigo-700 ring-indigo-200', dot: 'bg-indigo-500' },
    in_progress: { pill: 'bg-indigo-50 text-indigo-700 ring-indigo-200', dot: 'bg-indigo-500' },
    lab_in_progress: { pill: 'bg-indigo-50 text-indigo-700 ring-indigo-200', dot: 'bg-indigo-500' },
    in_casting: { pill: 'bg-cyan-50 text-cyan-700 ring-cyan-200', dot: 'bg-cyan-500' },
    in_machining: { pill: 'bg-violet-50 text-violet-700 ring-violet-200', dot: 'bg-violet-500' },
    in_polishing: { pill: 'bg-teal-50 text-teal-700 ring-teal-200', dot: 'bg-teal-500' },
    sample_ready: { pill: 'bg-blue-50 text-blue-700 ring-blue-200', dot: 'bg-blue-500' },
    in_qc: { pill: 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200', dot: 'bg-fuchsia-500' },
    completed: { pill: 'bg-emerald-50 text-emerald-700 ring-emerald-200', dot: 'bg-emerald-500' },
    passed: { pill: 'bg-emerald-50 text-emerald-700 ring-emerald-200', dot: 'bg-emerald-500' },
    approved: { pill: 'bg-emerald-50 text-emerald-700 ring-emerald-200', dot: 'bg-emerald-500' },
    converted: { pill: 'bg-purple-50 text-purple-700 ring-purple-200', dot: 'bg-purple-500' },
    posted: { pill: 'bg-sky-50 text-sky-700 ring-sky-200', dot: 'bg-sky-500' },
    dispatched: { pill: 'bg-indigo-50 text-indigo-700 ring-indigo-200', dot: 'bg-indigo-500' },
    delivered: { pill: 'bg-emerald-50 text-emerald-700 ring-emerald-200', dot: 'bg-emerald-500' },
    paid: { pill: 'bg-emerald-50 text-emerald-700 ring-emerald-200', dot: 'bg-emerald-500' },
    prepared: { pill: 'bg-sky-50 text-sky-700 ring-sky-200', dot: 'bg-sky-500' },
    partially_paid: { pill: 'bg-amber-50 text-amber-700 ring-amber-200', dot: 'bg-amber-500' },
    partially_delivered: { pill: 'bg-amber-50 text-amber-700 ring-amber-200', dot: 'bg-amber-500' },
    partially_allocated: { pill: 'bg-amber-50 text-amber-700 ring-amber-200', dot: 'bg-amber-500' },
    available: { pill: 'bg-emerald-50 text-emerald-700 ring-emerald-200', dot: 'bg-emerald-500' },
    blocked: { pill: 'bg-rose-50 text-rose-700 ring-rose-200', dot: 'bg-rose-500' },
    rejected: { pill: 'bg-rose-50 text-rose-700 ring-rose-200', dot: 'bg-rose-500' },
    cancelled: { pill: 'bg-slate-50 text-slate-500 ring-slate-200', dot: 'bg-slate-400' },
    overridden: { pill: 'bg-amber-50 text-amber-800 ring-amber-300', dot: 'bg-amber-500' },
    rework_required: { pill: 'bg-orange-50 text-orange-700 ring-orange-200', dot: 'bg-orange-500' },
    passed_with_minor_defects: { pill: 'bg-lime-50 text-lime-700 ring-lime-200', dot: 'bg-lime-500' },
    exhausted: { pill: 'bg-slate-50 text-slate-500 ring-slate-200', dot: 'bg-slate-400' },
    operational: { pill: 'bg-emerald-50 text-emerald-700 ring-emerald-200', dot: 'bg-emerald-500' },
};

const live = new Set(['confirmed', 'in_production', 'in_progress', 'lab_in_progress', 'in_casting', 'in_machining', 'in_polishing', 'sample_ready', 'in_qc', 'pending']);

const label = (value: string) =>
    value
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());

const style = (status: string) => map[status] ?? { pill: 'bg-slate-50 text-slate-600 ring-slate-200', dot: 'bg-slate-400' };
const isLive = computed(() => live.has(props.status ?? ''));
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold shadow-[inset_0_1px_0_rgba(255,255,255,0.6)] ring-1 ring-inset"
        :class="style(props.status ?? '').pill"
    >
        <span class="relative flex h-1.5 w-1.5">
            <span v-if="isLive" class="absolute inline-flex h-full w-full animate-pulse-ring rounded-full opacity-70" :class="style(props.status ?? '').dot" />
            <span class="relative inline-flex h-1.5 w-1.5 rounded-full" :class="style(props.status ?? '').dot" />
        </span>
        {{ label(props.status ?? '—') }}
    </span>
</template>
