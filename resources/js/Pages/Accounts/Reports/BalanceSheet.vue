<script setup lang="ts">
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download, Landmark, Scale } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{
    report: { assets: any[]; liabilities: any[]; equity: any[]; totals: Record<string, number> };
    asOf: string;
    baseCurrency: string;
}>();

const asOf = ref(props.asOf);

const apply = () => router.get(route('accounts.reports.balance-sheet'), { as_of: asOf.value }, { preserveState: true, preserveScroll: true });
const print = () => window.print();
const money = (value: number) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);
const balanced = () => Math.abs(props.report.totals.difference) < 0.01;
</script>

<template>
    <Head title="Balance Sheet" />
    <ErpLayout title="Balance Sheet">
        <PageHeader eyebrow="Accounts · Reports" title="Balance Sheet" :subtitle="`Financial position as of ${asOf} · ${baseCurrency}`">
            <template #actions>
                <button class="btn-secondary px-3.5 py-2 text-sm" @click="print"><Download class="h-4 w-4" /> Print</button>
            </template>
        </PageHeader>

        <div class="erp-toolbar">
            <div class="flex items-center gap-2 text-sm">
                <label class="text-xs font-semibold uppercase text-slate-400">As of</label>
                <input v-model="asOf" type="date" class="erp-input h-9 px-3 text-sm" />
                <button class="btn-primary px-3 py-2 text-sm" @click="apply">Apply</button>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="balanced() ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'">
                <Scale class="h-3.5 w-3.5" /> {{ balanced() ? 'Balanced' : `Out by ${money(report.totals.difference)}` }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="erp-panel">
                <div class="flex items-center justify-between border-b border-sky-100 bg-sky-50/60 px-5 py-3">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-sky-700"><Landmark class="h-4 w-4" /> Assets</h2>
                    <span class="text-sm font-bold text-sky-700">{{ money(report.totals.assets) }}</span>
                </div>
                <table class="min-w-full text-sm">
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in report.assets" :key="row.id" class="hover:bg-slate-50">
                            <td class="px-5 py-2.5"><span class="font-mono text-xs text-slate-400">{{ row.code }}</span><span class="ml-2 text-slate-700">{{ row.name }}</span></td>
                            <td class="px-5 py-2.5 text-right tabular-nums" :class="row.amount >= 0 ? 'text-slate-700' : 'text-rose-600'">{{ money(row.amount) }}</td>
                        </tr>
                        <tr v-if="!report.assets.length"><td colspan="2" class="px-5 py-8 text-center text-xs text-slate-400">No asset balances.</td></tr>
                    </tbody>
                    <tfoot class="bg-sky-50/40 font-bold text-sky-800">
                        <tr><td class="px-5 py-3 text-xs uppercase tracking-wide">Total assets</td><td class="px-5 py-3 text-right tabular-nums">{{ money(report.totals.assets) }}</td></tr>
                    </tfoot>
                </table>
            </section>

            <div class="space-y-4">
                <section class="erp-panel">
                    <div class="flex items-center justify-between border-b border-rose-100 bg-rose-50/60 px-5 py-3">
                        <h2 class="text-sm font-semibold text-rose-700">Liabilities</h2>
                        <span class="text-sm font-bold text-rose-700">{{ money(report.totals.liabilities) }}</span>
                    </div>
                    <table class="min-w-full text-sm">
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in report.liabilities" :key="row.id" class="hover:bg-slate-50">
                                <td class="px-5 py-2.5"><span class="font-mono text-xs text-slate-400">{{ row.code }}</span><span class="ml-2 text-slate-700">{{ row.name }}</span></td>
                                <td class="px-5 py-2.5 text-right tabular-nums text-slate-700">{{ money(row.amount) }}</td>
                            </tr>
                            <tr v-if="!report.liabilities.length"><td colspan="2" class="px-5 py-6 text-center text-xs text-slate-400">No liabilities.</td></tr>
                        </tbody>
                        <tfoot class="bg-rose-50/40 font-bold text-rose-800">
                            <tr><td class="px-5 py-2.5 text-xs uppercase tracking-wide">Total liabilities</td><td class="px-5 py-2.5 text-right tabular-nums">{{ money(report.totals.liabilities) }}</td></tr>
                        </tfoot>
                    </table>
                </section>

                <section class="erp-panel">
                    <div class="flex items-center justify-between border-b border-violet-100 bg-violet-50/60 px-5 py-3">
                        <h2 class="text-sm font-semibold text-violet-700">Equity</h2>
                        <span class="text-sm font-bold text-violet-700">{{ money(report.totals.equity) }}</span>
                    </div>
                    <table class="min-w-full text-sm">
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(row, index) in report.equity" :key="row.id || `earnings-${index}`" class="hover:bg-slate-50">
                                <td class="px-5 py-2.5"><span class="font-mono text-xs text-slate-400">{{ row.code }}</span><span class="ml-2 text-slate-700">{{ row.name }}</span></td>
                                <td class="px-5 py-2.5 text-right tabular-nums" :class="row.amount >= 0 ? 'text-slate-700' : 'text-rose-600'">{{ money(row.amount) }}</td>
                            </tr>
                            <tr v-if="!report.equity.length"><td colspan="2" class="px-5 py-6 text-center text-xs text-slate-400">No equity balances.</td></tr>
                        </tbody>
                        <tfoot class="bg-violet-50/40 font-bold text-violet-800">
                            <tr><td class="px-5 py-2.5 text-xs uppercase tracking-wide">Total equity</td><td class="px-5 py-2.5 text-right tabular-nums">{{ money(report.totals.equity) }}</td></tr>
                        </tfoot>
                    </table>
                </section>

                <div class="erp-card flex items-center justify-between p-4" :class="balanced() ? 'border-emerald-200 bg-emerald-50/50' : 'border-rose-200 bg-rose-50/50'">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Liabilities + Equity</p>
                        <p class="text-xs text-slate-400">Assets {{ money(report.totals.assets) }}</p>
                    </div>
                    <p class="text-xl font-extrabold tabular-nums" :class="balanced() ? 'text-emerald-700' : 'text-rose-700'">{{ money(report.totals.liabilities_equity) }}</p>
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
