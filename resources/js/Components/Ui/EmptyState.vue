<script setup lang="ts">
import { Inbox } from 'lucide-vue-next';

defineProps<{ title?: string; message?: string }>();
</script>

<template>
    <div
        class="relative flex flex-col items-center justify-center overflow-hidden rounded-2xl border border-dashed border-slate-300 bg-gradient-to-b from-slate-50/80 to-white px-6 py-14 text-center"
    >
        <div class="pointer-events-none absolute -top-16 h-40 w-40 rounded-full bg-brand-200/30 blur-3xl" />
        <div class="relative mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-brand-500 shadow-card ring-1 ring-inset ring-slate-200/70">
            <Inbox class="h-5 w-5" />
        </div>
        <p class="relative text-sm font-semibold text-slate-700">{{ title ?? 'Nothing here yet' }}</p>
        <p class="relative mt-1 max-w-md text-sm leading-6 text-slate-500">{{ message ?? 'Create a new record to get started.' }}</p>
        <div class="relative mt-4">
            <slot />
        </div>
    </div>
</template>
