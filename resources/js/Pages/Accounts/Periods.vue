<script setup lang="ts">
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { CalendarClock, Lock, Unlock } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{
    periods: Array<{
        id: number;
        name: string;
        start_date: string;
        end_date: string;
        status: string;
        locked_at: string | null;
        fiscal_year: string | null;
    }>;
}>();

const grouped = computed(() => {
    const map: Record<string, typeof props.periods> = {};
    for (const period of props.periods) {
        const key = period.fiscal_year ?? 'Unscheduled';
        (map[key] ||= []).push(period);
    }
    return map;
});

const openCount = computed(() => props.periods.filter((p) => p.status === 'open').length);
const lockedCount = computed(() => props.periods.filter((p) => p.status === 'locked').length);

const toggle = (period: any) => {
    const action = period.status === 'open' ? 'lock' : 'reopen';
    if (confirm(`${action === 'lock' ? 'Lock' : 'Reopen'} period ${period.name}?`)) {
        router.post(route('accounts.periods.toggle', period.id), {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Accounting Periods" />
    <ErpLayout title="Accounting Periods">
        <PageHeader
            eyebrow="Accounts · Period Control"
            title="Fiscal Periods"
            subtitle="Lock a period to prevent any new or modified vouchers from affecting closed books."
        />

        <div class="grid grid-cols-3 gap-3">
            <div class="erp-card p-4"><p class="text-[10px] uppercase tracking-wide text-slate-400">Total periods</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ periods.length }}</p></div>
            <div class="erp-card p-4"><p class="text-[10px] uppercase tracking-wide text-slate-400">Open</p><p class="mt-1 text-2xl font-bold text-emerald-600">{{ openCount }}</p></div>
            <div class="erp-card p-4"><p class="text-[10px] uppercase tracking-wide text-slate-400">Locked</p><p class="mt-1 text-2xl font-bold text-rose-600">{{ lockedCount }}</p></div>
        </div>

        <div v-for="(list, year) in grouped" :key="year" class="mt-5">
            <p class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-400"><CalendarClock class="h-3.5 w-3.5" /> {{ year }}</p>
            <div class="erp-panel">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Period</th>
                                <th class="px-4 py-3">Start</th>
                                <th class="px-4 py-3">End</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Locked at</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="period in list" :key="period.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-800">{{ period.name }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ period.start_date }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ period.end_date }}</td>
                                <td class="px-4 py-3"><StatusBadge :status="period.status" /></td>
                                <td class="px-4 py-3 text-xs text-slate-400">{{ period.locked_at ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button class="btn-secondary px-3 py-1.5 text-xs" @click="toggle(period)">
                                        <component :is="period.status === 'open' ? Lock : Unlock" class="h-3.5 w-3.5" />
                                        {{ period.status === 'open' ? 'Lock' : 'Reopen' }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div v-if="!periods.length" class="erp-panel mt-5 p-10 text-center text-sm text-slate-400">No periods configured. Run the ChartOfAccountsSeeder.</div>
    </ErpLayout>
</template>
