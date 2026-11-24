<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

type LinkItem = { url: string | null; label: string; active: boolean };

defineProps<{
    links: LinkItem[];
    from?: number | null;
    to?: number | null;
    total?: number;
}>();
</script>

<template>
    <div
        v-if="(total ?? 0) > 0"
        class="flex flex-col gap-3 border-t border-slate-100 bg-gradient-to-b from-white to-slate-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <p class="text-xs text-slate-500">
            Showing <span class="font-semibold text-slate-700">{{ from ?? 0 }}</span>
            to <span class="font-semibold text-slate-700">{{ to ?? 0 }}</span>
            of <span class="font-semibold text-slate-700">{{ total }}</span> records
        </p>
        <nav class="flex flex-wrap items-center gap-1">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="min-w-8 rounded-xl border px-2.5 py-1.5 text-center text-xs font-semibold transition duration-200 ease-premium"
                    :class="
                        link.active
                            ? 'border-transparent bg-brand-gradient text-white shadow-glow-sm'
                            : 'border-slate-200 bg-white text-slate-500 hover:-translate-y-px hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700 hover:shadow-sm'
                    "
                    v-html="link.label"
                />
                <span
                    v-else
                    class="min-w-8 cursor-not-allowed rounded-xl border border-slate-100 bg-slate-50/50 px-2.5 py-1.5 text-center text-xs text-slate-300"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
