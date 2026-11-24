<script setup lang="ts">
withDefaults(defineProps<{ title: string; subtitle?: string; eyebrow?: string }>(), {
    eyebrow: 'Alam Buttons ERP',
});
</script>

<template>
    <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="relative pl-4">
            <span class="absolute left-0 top-1.5 h-[calc(100%-0.75rem)] w-[3px] rounded-full bg-brand-gradient shadow-[0_0_14px_rgba(99,102,241,0.55)]" />
            <p class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">
                <span class="h-1 w-1 rounded-full bg-brand-400" />
                {{ eyebrow }}
            </p>
            <h1 class="mt-1.5 text-[23px] font-extrabold tracking-[-0.02em] text-slate-900 sm:text-[25px]">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1.5 max-w-2xl text-sm leading-6 text-slate-500">{{ subtitle }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
