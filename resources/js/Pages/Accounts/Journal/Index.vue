<script setup lang="ts">
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { BookOpen, Plus, Search } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

const props = defineProps<{
    entries: any;
    filters: { from: string; to: string; type: string; status: string; search: string };
    types: Record<string, string>;
    totals: { debit: number; credit: number; count: number };
}>();

const filters = reactive({ ...props.filters });

const money = (value: number) =>
    new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);

const apply = () => {
    router.get(route('journal.index'), { ...filters }, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Journal Register" />
    <ErpLayout title="Journal Register">
        <PageHeader
            eyebrow="Accounts · Ledger"
            title="Journal Register"
            subtitle="Every debit and credit voucher in the double-entry ledger."
        >
            <template #actions>
                <Link :href="route('journal.create')" class="btn-primary px-3.5 py-2 text-sm">
                    <Plus class="h-4 w-4" /> New Voucher
                </Link>
            </template>
        </PageHeader>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <StatCard label="Total Debit" :value="money(totals.debit)" tone="default" :icon="BookOpen" />
            <StatCard label="Total Credit" :value="money(totals.credit)" tone="success" />
            <StatCard label="Vouchers" :value="totals.count" tone="warning" />
        </div>

        <form class="erp-toolbar mt-6" @submit.prevent="apply">
            <input v-model="filters.from" type="date" class="erp-input h-9 px-3 text-sm" />
            <span class="text-xs text-slate-400">to</span>
            <input v-model="filters.to" type="date" class="erp-input h-9 px-3 text-sm" />
            <select v-model="filters.type" class="erp-input h-9 px-3 text-sm">
                <option value="">All types</option>
                <option v-for="(label, key) in types" :key="key" :value="key">{{ label }}</option>
            </select>
            <select v-model="filters.status" class="erp-input h-9 px-3 text-sm">
                <option value="">All statuses</option>
                <option value="posted">Posted</option>
                <option value="draft">Draft</option>
                <option value="void">Void</option>
            </select>
            <div class="relative flex-1 min-w-[180px]">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input v-model="filters.search" type="search" placeholder="Voucher number or narration…" class="erp-input h-9 w-full pl-9 pr-3 text-sm" />
            </div>
            <button type="submit" class="btn-secondary h-9 px-3.5 text-sm">Filter</button>
        </form>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Voucher</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Narration</th>
                            <th class="px-4 py-3 text-center">Lines</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="entry in entries.data" :key="entry.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800">{{ entry.voucher_number }}</p>
                                <p class="text-[11px] text-slate-400">{{ entry.currency_code }} @ {{ Number(entry.exchange_rate).toFixed(4) }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ entry.entry_date }}</td>
                            <td class="px-4 py-3"><span class="erp-chip">{{ types[entry.type] ?? entry.type }}</span></td>
                            <td class="px-4 py-3 max-w-[280px] truncate text-slate-600">{{ entry.description }}</td>
                            <td class="px-4 py-3 text-center text-slate-500">{{ entry.lines_count }}</td>
                            <td class="px-4 py-3 text-right font-medium text-slate-700">{{ money(entry.base_total_debit) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="entry.status" /></td>
                            <td class="px-4 py-3 text-right">
                                <Link :href="route('journal.show', entry.id)" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Open</Link>
                            </td>
                        </tr>
                        <tr v-if="!entries.data.length">
                            <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-400">No vouchers found for this period.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="entries.links" :from="entries.from" :to="entries.to" :total="entries.total" />
        </div>
    </ErpLayout>
</template>
