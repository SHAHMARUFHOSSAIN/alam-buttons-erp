<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeftRight, Download, Scale } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{
    report: { rows: any[]; totals: Record<string, number> };
    range: { from: string; to: string };
    baseCurrency: string;
}>();

const from = ref(props.range.from);
const to = ref(props.range.to);

const apply = () => router.get(route('accounts.reports.trial-balance'), { from: from.value, to: to.value }, { preserveState: true, preserveScroll: true });
const print = () => window.print();

const money = (value: number) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);
const balanced = () => Math.abs(props.report.totals.debit - props.report.totals.credit) < 0.01;
</script>

<template>
    <Head title="Trial Balance" />
    <ErpLayout title="Trial Balance">
        <PageHeader eyebrow="Accounts · Reports" title="Trial Balance" :subtitle="`All posted vouchers from ${range.from} to ${range.to} · ${baseCurrency}`">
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
            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="balanced() ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'">
                <Scale class="h-3.5 w-3.5" /> {{ balanced() ? 'Balanced' : 'Out of balance' }}
            </span>
        </div>

        <div class="erp-panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="bg-slate-50/80 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                            <th rowspan="2" class="px-4 py-2">Code</th>
                            <th rowspan="2" class="px-4 py-2">Account</th>
                            <th colspan="2" class="border-l border-slate-200 px-4 py-2 text-center">Opening</th>
                            <th colspan="2" class="border-l border-slate-200 px-4 py-2 text-center">Movement</th>
                            <th colspan="2" class="border-l border-slate-200 px-4 py-2 text-center">Closing</th>
                        </tr>
                        <tr class="bg-slate-50/80 text-right text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                            <th class="border-l border-slate-200 px-4 py-1.5">Debit</th><th class="px-4 py-1.5">Credit</th>
                            <th class="border-l border-slate-200 px-4 py-1.5">Debit</th><th class="px-4 py-1.5">Credit</th>
                            <th class="border-l border-slate-200 px-4 py-1.5">Debit</th><th class="px-4 py-1.5">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in report.rows" :key="row.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono text-xs text-slate-500">{{ row.code }}</td>
                            <td class="px-4 py-2"><Link :href="route('accounts.reports.ledger', { account_id: row.id, from: range.from, to: range.to })" class="font-medium text-slate-700 hover:text-brand-600">{{ row.name }}</Link></td>
                            <td class="border-l border-slate-100 px-4 py-2 text-right tabular-nums text-slate-600">{{ row.opening_debit ? money(row.opening_debit) : '' }}</td>
                            <td class="px-4 py-2 text-right tabular-nums text-slate-600">{{ row.opening_credit ? money(row.opening_credit) : '' }}</td>
                            <td class="border-l border-slate-100 px-4 py-2 text-right tabular-nums text-slate-700">{{ row.debit ? money(row.debit) : '' }}</td>
                            <td class="px-4 py-2 text-right tabular-nums text-slate-700">{{ row.credit ? money(row.credit) : '' }}</td>
                            <td class="border-l border-slate-100 px-4 py-2 text-right font-semibold tabular-nums text-slate-800">{{ row.closing_debit ? money(row.closing_debit) : '' }}</td>
                            <td class="px-4 py-2 text-right font-semibold tabular-nums text-slate-800">{{ row.closing_credit ? money(row.closing_credit) : '' }}</td>
                        </tr>
                        <tr v-if="!report.rows.length"><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-400">No posted transactions in this period.</td></tr>
                    </tbody>
                    <tfoot v-if="report.rows.length" class="bg-slate-50 text-sm font-bold text-slate-800">
                        <tr>
                            <td colspan="2" class="px-4 py-3 text-right text-xs uppercase tracking-wide text-slate-500">Totals</td>
                            <td class="border-l border-slate-200 px-4 py-3 text-right tabular-nums">{{ money(report.totals.opening_debit) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ money(report.totals.opening_credit) }}</td>
                            <td class="border-l border-slate-200 px-4 py-3 text-right tabular-nums">{{ money(report.totals.debit) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ money(report.totals.credit) }}</td>
                            <td class="border-l border-slate-200 px-4 py-3 text-right tabular-nums">{{ money(report.totals.closing_debit) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ money(report.totals.closing_credit) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <p class="mt-3 flex items-center gap-1.5 text-xs text-slate-400"><ArrowLeftRight class="h-3.5 w-3.5" /> Click any account to open its general ledger.</p>
    </ErpLayout>
</template>
