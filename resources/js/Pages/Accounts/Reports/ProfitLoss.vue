<script setup lang="ts">
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download, TrendingDown, TrendingUp } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{
    report: { income: any[]; expense: any[]; totals: Record<string, number> };
    range: { from: string; to: string };
    baseCurrency: string;
}>();

const from = ref(props.range.from);
const to = ref(props.range.to);

const apply = () => router.get(route('accounts.reports.profit-loss'), { from: from.value, to: to.value }, { preserveState: true, preserveScroll: true });
const print = () => window.print();

const money = (value: number) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);
</script>

<template>
    <Head title="Profit & Loss" />
    <ErpLayout title="Profit & Loss">
        <PageHeader eyebrow="Accounts · Reports" title="Profit & Loss Statement" :subtitle="`Income and expenses from ${range.from} to ${range.to} · ${baseCurrency}`">
            <template #actions>
                <button class="btn-secondary px-3.5 py-2 text-sm" @click="print"><Download class="h-4 w-4" /> Print</button>
            </template>
        </PageHeader>

        <div class="erp-toolbar">
            <div class="flex items-center gap-2 text-sm">
                <label class="text-xs font-semibold uppercase text-slate-400">From</label>
                <input v-model="from" type="date" class="erp-input h-9 px-3 text-sm" />
                <label class="text-xs font-semibold uppercase text-slate-400">To</label>
                <input v-model="to" type="date" class="erp-input h-9 px-3 text-sm" />
                <button class="btn-primary px-3 py-2 text-sm" @click="apply">Apply</button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="erp-panel">
                <div class="flex items-center justify-between border-b border-emerald-100 bg-emerald-50/60 px-5 py-3">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-emerald-700"><TrendingUp class="h-4 w-4" /> Income</h2>
                    <span class="text-sm font-bold text-emerald-700">{{ money(report.totals.income) }}</span>
                </div>
                <table class="min-w-full text-sm">
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in report.income" :key="row.id" class="hover:bg-slate-50">
                            <td class="px-5 py-2.5"><span class="font-mono text-xs text-slate-400">{{ row.code }}</span><span class="ml-2 text-slate-700">{{ row.name }}</span></td>
                            <td class="px-5 py-2.5 text-right tabular-nums text-slate-700">{{ money(row.amount) }}</td>
                        </tr>
                        <tr v-if="!report.income.length"><td class="px-5 py-8 text-center text-xs text-slate-400">No income recorded.</td></tr>
                    </tbody>
                    <tfoot class="bg-emerald-50/40 font-bold text-emerald-800">
                        <tr><td class="px-5 py-3 text-xs uppercase tracking-wide">Total income</td><td class="px-5 py-3 text-right tabular-nums">{{ money(report.totals.income) }}</td></tr>
                    </tfoot>
                </table>
            </section>

            <section class="erp-panel">
                <div class="flex items-center justify-between border-b border-rose-100 bg-rose-50/60 px-5 py-3">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-rose-700"><TrendingDown class="h-4 w-4" /> Expenses</h2>
                    <span class="text-sm font-bold text-rose-700">{{ money(report.totals.expense) }}</span>
                </div>
                <div class="max-h-[420px] overflow-y-auto">
                    <table class="min-w-full text-sm">
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in report.expense" :key="row.id" class="hover:bg-slate-50">
                                <td class="px-5 py-2.5"><span class="font-mono text-xs text-slate-400">{{ row.code }}</span><span class="ml-2 text-slate-700">{{ row.name }}</span></td>
                                <td class="px-5 py-2.5 text-right tabular-nums text-slate-700">{{ money(row.amount) }}</td>
                            </tr>
                            <tr v-if="!report.expense.length"><td class="px-5 py-8 text-center text-xs text-slate-400">No expenses recorded.</td></tr>
                        </tbody>
                    </table>
                </div>
                <table class="min-w-full text-sm">
                    <tfoot class="border-t border-slate-200 bg-rose-50/40 font-bold text-rose-800">
                        <tr><td class="px-5 py-3 text-xs uppercase tracking-wide">Total expenses</td><td class="px-5 py-3 text-right tabular-nums">{{ money(report.totals.expense) }}</td></tr>
                    </tfoot>
                </table>
            </section>
        </div>

        <div class="erp-card mt-4 flex flex-col items-center justify-between gap-3 p-6 sm:flex-row" :class="report.totals.net_profit >= 0 ? 'border-emerald-200 bg-emerald-50/50' : 'border-rose-200 bg-rose-50/50'">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide" :class="report.totals.net_profit >= 0 ? 'text-emerald-700' : 'text-rose-700'">Net {{ report.totals.net_profit >= 0 ? 'profit' : 'loss' }} for the period</p>
                <p class="mt-1 text-xs text-slate-500">Income {{ money(report.totals.income) }} − Expenses {{ money(report.totals.expense) }}</p>
            </div>
            <p class="text-3xl font-extrabold tabular-nums" :class="report.totals.net_profit >= 0 ? 'text-emerald-700' : 'text-rose-700'">{{ baseCurrency }} {{ money(report.totals.net_profit) }}</p>
        </div>
    </ErpLayout>
</template>
